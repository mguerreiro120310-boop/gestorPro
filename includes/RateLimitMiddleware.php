<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/**
 * Rate limiter persistido em banco para proteger login e recuperação de senha contra força bruta.
 */
final class RateLimitMiddleware
{
    private const MAX_ATTEMPTS = 8;
    private const WINDOW_SECONDS = 900; // 15 minutos
    private const LOCK_SECONDS = 900;

    public function handle(Request $request, callable $next): Response
    {
        $ipKey = 'auth:' . $request->path() . ':ip:' . $request->ip();
        $email = mb_strtolower(trim((string) $request->post('email', '')), 'UTF-8');
        $emailKey = $email !== '' ? 'auth:' . $request->path() . ':email:' . substr($email, 0, 120) : null;

        if ($this->isBlocked($ipKey) || ($emailKey !== null && $this->isBlocked($emailKey))) {
            if ($request->wantsJson()) {
                return Response::json(['error' => 'Muitas tentativas. Aguarde alguns minutos e tente novamente.'], 429);
            }
            Session::flash('error', 'Muitas tentativas em sequência. Por segurança, aguarde alguns minutos antes de tentar novamente.');
            return Response::redirect($request->path());
        }

        $this->hit($ipKey);
        if ($emailKey !== null) {
            $this->hit($emailKey);
        }
        return $next($request);
    }

    public static function clearFor(string $path, string $ip, string $email = ''): void
    {
        $stmt = Database::connection()->prepare("DELETE FROM rate_limits WHERE rate_key = :k");
        $stmt->execute(['k' => 'auth:' . $path . ':ip:' . $ip]);
        if (trim($email) !== '') {
            $stmt->execute(['k' => 'auth:' . $path . ':email:' . substr(mb_strtolower(trim($email), 'UTF-8'), 0, 120)]);
        }
    }

    private function isBlocked(string $key): bool
    {
        $stmt = Database::connection()->prepare("SELECT blocked_until FROM rate_limits WHERE rate_key = :k LIMIT 1");
        $stmt->execute(['k' => $key]);
        $row = $stmt->fetch();
        if (!$row || empty($row['blocked_until'])) {
            return false;
        }
        return strtotime((string) $row['blocked_until']) > time();
    }

    private function hit(string $key): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT * FROM rate_limits WHERE rate_key = :k LIMIT 1");
        $stmt->execute(['k' => $key]);
        $row = $stmt->fetch();

        $now = date('Y-m-d H:i:s');
        if (!$row) {
            $pdo->prepare("INSERT INTO rate_limits (rate_key, attempts, window_start) VALUES (:k, 1, :now)")
                ->execute(['k' => $key, 'now' => $now]);
            return;
        }

        $windowStart = strtotime((string) $row['window_start']);
        if (time() - $windowStart > self::WINDOW_SECONDS) {
            $pdo->prepare("UPDATE rate_limits SET attempts = 1, window_start = :now, blocked_until = NULL WHERE rate_key = :k")
                ->execute(['now' => $now, 'k' => $key]);
            return;
        }

        $attempts = ((int) $row['attempts']) + 1;
        $blockedUntil = $attempts >= self::MAX_ATTEMPTS ? date('Y-m-d H:i:s', time() + self::LOCK_SECONDS) : null;
        $pdo->prepare("UPDATE rate_limits SET attempts = :a, blocked_until = :b WHERE rate_key = :k")
            ->execute(['a' => $attempts, 'b' => $blockedUntil, 'k' => $key]);
    }
}
