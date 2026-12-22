<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\TenantContext;
use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use App\Services\AuditService;
use App\Services\PlanLimitService;
use App\Services\UploadService;
use DomainException;
use InvalidArgumentException;

final class ProductController
{
    public function __construct(
        private readonly ProductRepository $products = new ProductRepository(),
        private readonly CategoryRepository $categories = new CategoryRepository(),
        private readonly UploadService $uploads = new UploadService(),
        private readonly PlanLimitService $planLimits = new PlanLimitService(),
        private readonly AuditService $audit = new AuditService()
    ) {
    }

    public function index(Request $request): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();
        $filters = [
            'search' => $request->query('q', ''),
            'category_id' => $request->query('categoria', ''),
            'status' => $request->query('status', ''),
            'sort' => $request->query('ordem', 'newest'),
        ];
        $page = max(1, (int) $request->query('pagina', 1));
        $result = $this->products->listForStore($storeId, $filters, $page, 15);
        $categories = $this->categories->listForStore($storeId);
        $plan = $this->planLimits->getActivePlan((int) $store['company_id']);

        return View::render('painel_produtos', [
            'title' => 'Produtos — GestorPro',
            'pageTitle' => 'Produtos',
            'store' => $store,
            'result' => $result,
            'categories' => $categories,
            'filters' => $filters,
            'plan' => $plan,
        ], 'admin');
    }

    public function createForm(Request $request): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();
        $categories = $this->categories->listForStore($storeId);

        return View::render('painel_produto_form', [
            'title' => 'Novo produto — GestorPro',
            'pageTitle' => 'Cadastrar produto',
            'store' => $store,
            'product' => null,
            'categories' => $categories,
        ], 'admin');
    }

    public function store(Request $request): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();
        $data = $request->post();

        try {
            $this->planLimits->assertCanCreateProduct((int) $store['company_id'], $storeId);
            $this->validateProductInput($data);

            $productId = $this->products->create($storeId, $data);

            $initialStock = max(0, (int) ($data['stock_quantity'] ?? 0));
            if ($initialStock > 0) {
                Database::connection()->prepare("
                    INSERT INTO inventory_movements (store_id, product_id, user_id, type, quantity_change, previous_quantity, new_quantity, reason)
                    VALUES (:s, :p, :u, 'in', :qty1, 0, :qty2, 'Estoque inicial no cadastro do produto')
                ")->execute([
                    's' => $storeId,
                    'p' => $productId,
                    'u' => TenantContext::userId(),
                    'qty1' => $initialStock,
                    'qty2' => $initialStock,
                ]);
            }

            $files = $this->uploads->normalizeMultipleFiles($request->file('images'));
            foreach ($files as $idx => $file) {
                $path = $this->uploads->uploadImage($file, 'products');
                $this->products->addImage($storeId, $productId, $path, (string) $data['name'], $idx === 0);
            }

            $this->audit->record('product.created', 'product', $productId, ['name' => $data['name']], $request);
            Session::flash('success', 'Produto cadastrado com sucesso!');
            return Response::redirect('/painel/produtos/' . $productId . '/editar');
        } catch (DomainException|InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            return Response::redirect('/painel/produtos/novo');
        }
    }

    public function editForm(Request $request, array $params): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();
        $product = $this->products->findForStore((int) ($params['id'] ?? 0), $storeId);
        if ($product === null) {
            Session::flash('error', 'Produto não encontrado.');
            return Response::redirect('/painel/produtos');
        }

        return View::render('painel_produto_form', [
            'title' => 'Editar produto — GestorPro',
            'pageTitle' => 'Editar produto',
            'store' => $store,
            'product' => $product,
            'categories' => $this->categories->listForStore($storeId),
        ], 'admin');
    }

    public function update(Request $request, array $params): Response
    {
        $storeId = TenantContext::storeId();
        $id = (int) ($params['id'] ?? 0);
        $product = $this->products->findForStore($id, $storeId);
        if ($product === null) {
            Session::flash('error', 'Produto não encontrado.');
            return Response::redirect('/painel/produtos');
        }

        $data = $request->post();
        try {
            $this->validateProductInput($data);
            $this->products->update($id, $storeId, $data);

            $files = $this->uploads->normalizeMultipleFiles($request->file('images'));
            $hasImages = !empty($product['images']);
            foreach ($files as $idx => $file) {
                $path = $this->uploads->uploadImage($file, 'products');
                $this->products->addImage($storeId, $id, $path, (string) $data['name'], !$hasImages && $idx === 0);
            }

            $this->audit->record('product.updated', 'product', $id, ['name' => $data['name']], $request);
            Session::flash('success', 'Alterações salvas com sucesso!');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }

        return Response::redirect('/painel/produtos/' . $id . '/editar');
    }

    public function toggleStatus(Request $request, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $next = $this->products->toggleStatus($id, TenantContext::storeId());
        if ($next !== null) {
            Session::flash('success', $next === 'active' ? 'Produto ativado na vitrine.' : 'Produto desativado.');
        }
        return Response::redirect('/painel/produtos');
    }

    public function delete(Request $request, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $images = $this->products->deleteForStore($id, TenantContext::storeId());
        foreach ($images as $img) {
            $this->uploads->deletePublicFile($img['file_path'] ?? null);
        }
        $this->audit->record('product.deleted', 'product', $id, [], $request);
        Session::flash('success', 'Produto excluído com sucesso.');
        return Response::redirect('/painel/produtos');
    }

    public function setPrimaryImage(Request $request, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $imageId = (int) ($params['imageId'] ?? 0);
        $this->products->setPrimaryImage($imageId, $id, TenantContext::storeId());
        Session::flash('success', 'Imagem principal atualizada.');
        return Response::redirect('/painel/produtos/' . $id . '/editar');
    }

    public function deleteImage(Request $request, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $imageId = (int) ($params['imageId'] ?? 0);
        $path = $this->products->deleteImage($imageId, $id, TenantContext::storeId());
        $this->uploads->deletePublicFile($path);
        Session::flash('success', 'Imagem removida.');
        return Response::redirect('/painel/produtos/' . $id . '/editar');
    }

    private function validateProductInput(array &$data): void
    {
        $data['name'] = \App\Helpers\Validator::stringLength(
            (string) ($data['name'] ?? ''),
            'nome do produto',
            \App\Helpers\Validator::PRODUCT_NAME_MIN,
            \App\Helpers\Validator::PRODUCT_NAME_MAX
        );
        $data['description'] = \App\Helpers\Validator::stringLength(
            (string) ($data['description'] ?? ''),
            'descrição',
            0,
            \App\Helpers\Validator::PRODUCT_DESC_MAX,
            false
        );
        $data['sku'] = \App\Helpers\Validator::stringLength(
            (string) ($data['sku'] ?? ''),
            'código SKU',
            0,
            \App\Helpers\Validator::SKU_MAX,
            false
        );
        if ($data['sku'] !== '' && !preg_match('/^[A-Za-z0-9._\-\/]+$/', $data['sku'])) {
            throw new InvalidArgumentException('O código SKU deve conter apenas letras, números, ponto, hífen ou barra.');
        }

        $barcode = trim((string) ($data['barcode'] ?? ''));
        if ($barcode !== '') {
            if (!preg_match('/^\d{' . \App\Helpers\Validator::BARCODE_MIN . ',' . \App\Helpers\Validator::BARCODE_MAX . '}$/', $barcode)) {
                throw new InvalidArgumentException('O código de barras deve conter apenas números (entre ' . \App\Helpers\Validator::BARCODE_MIN . ' e ' . \App\Helpers\Validator::BARCODE_MAX . ' dígitos).');
            }
        }
        $data['barcode'] = $barcode;

        $price = (float) \App\Helpers\Validator::decimal(
            $data['price'] ?? null,
            'preço',
            \App\Helpers\Validator::PRICE_MIN,
            \App\Helpers\Validator::PRICE_MAX
        );
        $data['price'] = $price;

        $promo = \App\Helpers\Validator::decimal(
            $data['promo_price'] ?? null,
            'preço promocional',
            \App\Helpers\Validator::PRICE_MIN,
            \App\Helpers\Validator::PRICE_MAX,
            false
        );
        if ($promo !== null && $promo >= $price) {
            throw new InvalidArgumentException('O preço promocional deve ser menor que o preço original.');
        }
        $data['promo_price'] = $promo ?? '';

        if (isset($data['stock_quantity']) && $data['stock_quantity'] !== '') {
            $data['stock_quantity'] = \App\Helpers\Validator::integer($data['stock_quantity'], 'estoque inicial', 0, \App\Helpers\Validator::STOCK_MAX);
        }
        $data['low_stock_threshold'] = \App\Helpers\Validator::integer($data['low_stock_threshold'] ?? 5, 'alerta de estoque mínimo', 0, \App\Helpers\Validator::STOCK_MAX, false) ?? 5;

        $data['weight_kg'] = \App\Helpers\Validator::decimal($data['weight_kg'] ?? null, 'peso (kg)', 0, \App\Helpers\Validator::WEIGHT_MAX, false) ?? '';
        $data['width_cm'] = \App\Helpers\Validator::decimal($data['width_cm'] ?? null, 'largura (cm)', 0, \App\Helpers\Validator::DIMENSION_MAX, false) ?? '';
        $data['height_cm'] = \App\Helpers\Validator::decimal($data['height_cm'] ?? null, 'altura (cm)', 0, \App\Helpers\Validator::DIMENSION_MAX, false) ?? '';
        $data['length_cm'] = \App\Helpers\Validator::decimal($data['length_cm'] ?? null, 'comprimento (cm)', 0, \App\Helpers\Validator::DIMENSION_MAX, false) ?? '';
    }
}
