<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Helpers\Validator;
use InvalidArgumentException;

final class PlanRepository
{
    public function listAllPlans(): array
    {
        $stmt = Database::connection()->query("SELECT * FROM plans ORDER BY sort_order ASC, price_monthly ASC");
        $plans = $stmt->fetchAll();
        foreach ($plans as &$plan) {
            $plan['features'] = json_decode((string) ($plan['features_json'] ?? '[]'), true) ?: [];
        }
        return $plans;
    }

    public function listActivePlans(): array
    {
        $stmt = Database::connection()->query("SELECT * FROM plans WHERE is_active = 1 ORDER BY sort_order ASC, price_monthly ASC");
        $plans = $stmt->fetchAll();
        foreach ($plans as &$plan) {
            $plan['features'] = json_decode((string) ($plan['features_json'] ?? '[]'), true) ?: [];
        }
        return $plans;
    }

    public function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM plans WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['features'] = json_decode((string) ($row['features_json'] ?? '[]'), true) ?: [];
        return $row;
    }

    public function getActiveSubscriptionForCompany(int $companyId): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT sub.*, p.slug AS plan_slug, p.name AS plan_name, p.description AS plan_description,
                   p.price_monthly, p.price_yearly, p.max_stores, p.max_products,
                   p.custom_domain_allowed, p.advanced_reports, p.coupons_allowed, p.priority_support
            FROM subscriptions sub
            INNER JOIN plans p ON p.id = sub.plan_id
            WHERE sub.company_id = :cid AND sub.status IN ('active', 'trialing')
            ORDER BY sub.id DESC
            LIMIT 1
        ");
        $stmt->execute(['cid' => $companyId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getPendingSubscriptionForCompany(int $companyId): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT sub.*, p.name AS plan_name, p.slug AS plan_slug,
                   (SELECT pay.payment_url FROM payments pay WHERE pay.subscription_id = sub.id ORDER BY pay.id DESC LIMIT 1) AS payment_url
            FROM subscriptions sub
            INNER JOIN plans p ON p.id = sub.plan_id
            WHERE sub.company_id = :cid AND sub.status = 'pending_payment'
            ORDER BY sub.id DESC
            LIMIT 1
        ");
        $stmt->execute(['cid' => $companyId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function listSubscriptionHistory(int $companyId): array
    {
        $stmt = Database::connection()->prepare("
            SELECT sub.*, p.name AS plan_name, p.slug AS plan_slug
            FROM subscriptions sub
            INNER JOIN plans p ON p.id = sub.plan_id
            WHERE sub.company_id = :cid
            ORDER BY sub.created_at DESC
        ");
        $stmt->execute(['cid' => $companyId]);
        return $stmt->fetchAll();
    }

    /**
     * Solicita mudança de plano pela interface do lojista.
     * - Planos gratuitos são ativados imediatamente.
     * - Planos pagos NUNCA são liberados sem pagamento: são criados como `pending_payment` mantendo o plano atual ativo até confirmação via gateway/webhook.
     */
    public function requestPlanChange(int $companyId, int $planId, string $cycle = 'monthly'): array
    {
        $plan = $this->findById($planId);
        if ($plan === null || empty($plan['is_active'])) {
            throw new InvalidArgumentException('Plano selecionado não encontrado ou indisponível.');
        }

        $cycle = $cycle === 'yearly' ? 'yearly' : 'monthly';
        $amount = $cycle === 'yearly' ? (float) $plan['price_yearly'] : (float) $plan['price_monthly'];
        $interval = $cycle === 'yearly' ? 'INTERVAL 1 YEAR' : 'INTERVAL 30 DAY';
        $requiresPayment = $amount > 0.0;

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            // Cancela eventuais solicitações pendentes anteriores
            $pdo->prepare("
                UPDATE subscriptions SET status = 'cancelled', cancelled_at = NOW()
                WHERE company_id = :cid AND status = 'pending_payment'
            ")->execute(['cid' => $companyId]);

            if (!$requiresPayment) {
                $pdo->prepare("
                    UPDATE subscriptions SET status = 'cancelled', cancelled_at = NOW()
                    WHERE company_id = :cid AND status IN ('active', 'trialing', 'past_due')
                ")->execute(['cid' => $companyId]);
            }

            $status = $requiresPayment ? 'pending_payment' : 'active';
            $stmt = $pdo->prepare("
                INSERT INTO subscriptions (company_id, plan_id, status, billing_cycle, amount, current_period_start, current_period_end)
                VALUES (:cid, :pid, :st, :cycle, :amt, NOW(), DATE_ADD(NOW(), {$interval}))
            ");
            $stmt->execute([
                'cid' => $companyId,
                'pid' => $planId,
                'st' => $status,
                'cycle' => $cycle,
                'amt' => $amount,
            ]);
            $subId = (int) $pdo->lastInsertId();
            $pdo->commit();

            return [
                'id' => $subId,
                'company_id' => $companyId,
                'plan_id' => $planId,
                'status' => $status,
                'billing_cycle' => $cycle,
                'amount' => $amount,
                'requires_payment' => $requiresPayment,
                'plan' => $plan,
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Ativa uma assinatura após confirmação real de pagamento (webhook ou aprovação administrativa).
     */
    public function activateSubscription(int $subscriptionId, ?string $externalRef = null): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $this->activateSubscriptionInTransaction($subscriptionId, $externalRef);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function activateSubscriptionInTransaction(int $subscriptionId, ?string $externalRef = null): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT * FROM subscriptions WHERE id = :id FOR UPDATE");
        $stmt->execute(['id' => $subscriptionId]);
        $sub = $stmt->fetch();
        if (!$sub) {
            throw new InvalidArgumentException('Assinatura não encontrada.');
        }

        $interval = $sub['billing_cycle'] === 'yearly' ? 'INTERVAL 1 YEAR' : 'INTERVAL 30 DAY';

        // Cancela outras assinaturas ativas anteriores da mesma empresa
        $pdo->prepare("
            UPDATE subscriptions SET status = 'cancelled', cancelled_at = NOW()
            WHERE company_id = :cid AND id != :id AND status IN ('active', 'trialing', 'past_due', 'pending_payment')
        ")->execute(['cid' => (int) $sub['company_id'], 'id' => $subscriptionId]);

        $pdo->prepare("
            UPDATE subscriptions
            SET status = 'active',
                external_subscription_id = COALESCE(:ext, external_subscription_id),
                current_period_start = NOW(),
                current_period_end = DATE_ADD(NOW(), {$interval})
            WHERE id = :id
        ")->execute(['ext' => $externalRef, 'id' => $subscriptionId]);
    }

    /**
     * Atualiza valores, limites e recursos de um plano (exclusivo do Administrador da Plataforma).
     */
    public function updatePlan(int $planId, array $data): void
    {
        $name = Validator::stringLength((string) ($data['name'] ?? ''), 'nome do plano', 2, 60);
        $desc = Validator::stringLength((string) ($data['description'] ?? ''), 'descrição do plano', 0, 250, false);
        $priceMonthly = (float) Validator::decimal($data['price_monthly'] ?? 0, 'preço mensal', 0, 99999.99);
        $priceYearly = (float) Validator::decimal($data['price_yearly'] ?? 0, 'preço anual', 0, 999999.99);
        $maxStores = (int) Validator::integer($data['max_stores'] ?? 1, 'limite de lojas', 1, 1000);
        $maxProducts = (int) Validator::integer($data['max_products'] ?? 30, 'limite de produtos', 1, 500000);

        $featuresRaw = trim((string) ($data['features_text'] ?? ''));
        $features = array_values(array_filter(array_map(
            static fn (string $line): string => mb_substr(trim($line), 0, 120),
            preg_split('/\r\n|\r|\n/', $featuresRaw) ?: []
        )));

        $stmt = Database::connection()->prepare("
            UPDATE plans
            SET name = :name,
                description = :desc,
                price_monthly = :pm,
                price_yearly = :py,
                max_stores = :ms,
                max_products = :mp,
                custom_domain_allowed = :cd,
                advanced_reports = :ar,
                coupons_allowed = :ca,
                priority_support = :ps,
                features_json = :fj,
                is_active = :act
            WHERE id = :id
        ");
        $stmt->execute([
            'name' => $name,
            'desc' => $desc !== '' ? $desc : null,
            'pm' => $priceMonthly,
            'py' => $priceYearly,
            'ms' => $maxStores,
            'mp' => $maxProducts,
            'cd' => !empty($data['custom_domain_allowed']) ? 1 : 0,
            'ar' => !empty($data['advanced_reports']) ? 1 : 0,
            'ca' => !empty($data['coupons_allowed']) ? 1 : 0,
            'ps' => !empty($data['priority_support']) ? 1 : 0,
            'fj' => json_encode($features, JSON_UNESCAPED_UNICODE),
            'act' => !empty($data['is_active']) ? 1 : 0,
            'id' => $planId,
        ]);
    }
}
