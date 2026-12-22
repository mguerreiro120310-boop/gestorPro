<?php

declare(strict_types=1);

namespace App\Controllers\Storefront;

use App\Core\Request;
use App\Core\Response;
use App\Core\TenantContext;
use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use App\Services\CartService;

final class StorefrontController
{
    public function __construct(
        private readonly ProductRepository $products = new ProductRepository(),
        private readonly CategoryRepository $categories = new CategoryRepository(),
        private readonly CartService $cart = new CartService()
    ) {
    }

    public function home(Request $request): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();

        return View::render('loja_home', $this->baseData($store, $store['name']) + [
            'featured' => $this->products->listForStore($storeId, ['only_active' => true, 'featured' => true], 1, 8)['items'],
            'newest' => $this->products->listForStore($storeId, ['only_active' => true, 'sort' => 'newest'], 1, 8)['items'],
            'onSale' => $this->products->listForStore($storeId, ['only_active' => true, 'on_sale' => true], 1, 8)['items'],
        ], 'storefront');
    }

    public function catalog(Request $request): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();

        $filters = [
            'only_active' => true,
            'search' => trim((string) $request->query('q', '')),
            'category_slug' => trim((string) $request->query('categoria', '')),
            'sort' => (string) $request->query('ordem', 'newest'),
            'on_sale' => $request->query('promocao') === '1',
        ];
        $page = max(1, (int) $request->query('pagina', 1));
        $result = $this->products->listForStore($storeId, $filters, $page, 12);

        return View::render('loja_catalogo', $this->baseData($store, 'Catálogo — ' . $store['name']) + [
            'result' => $result,
            'filters' => $filters,
            'activeCategorySlug' => $filters['category_slug'],
        ], 'storefront');
    }

    public function category(Request $request, array $params): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();
        $slug = (string) ($params['slug'] ?? '');

        $filters = [
            'only_active' => true,
            'category_slug' => $slug,
            'search' => trim((string) $request->query('q', '')),
            'sort' => (string) $request->query('ordem', 'newest'),
        ];
        $page = max(1, (int) $request->query('pagina', 1));
        $result = $this->products->listForStore($storeId, $filters, $page, 12);

        return View::render('loja_catalogo', $this->baseData($store, ucfirst($slug) . ' — ' . $store['name']) + [
            'result' => $result,
            'filters' => $filters,
            'activeCategorySlug' => $slug,
        ], 'storefront');
    }

    public function product(Request $request, array $params): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();
        $slug = (string) ($params['slug'] ?? '');

        $product = $this->products->findBySlugForStore($slug, $storeId, true);
        if ($product === null) {
            $rendered = View::render('erro_404', $this->baseData($store, 'Produto não encontrado — ' . $store['name']) + [
                'message' => 'Este produto não está disponível nesta loja.',
            ], 'storefront');
            return new Response($rendered->body(), 404);
        }

        $related = $this->products->listForStore($storeId, [
            'only_active' => true,
            'category_id' => $product['category_id'],
        ], 1, 5)['items'];
        $related = array_values(array_filter($related, fn (array $p): bool => (int) $p['id'] !== (int) $product['id']));
        $related = array_slice($related, 0, 4);

        return View::render('loja_produto', $this->baseData($store, $product['name'] . ' — ' . $store['name']) + [
            'product' => $product,
            'related' => $related,
        ], 'storefront');
    }

    private function baseData(array $store, string $title): array
    {
        $storeId = (int) $store['id'];
        return [
            'title' => $title,
            'store' => $store,
            'categories' => $this->categories->listForStore($storeId, true),
            'cartSummary' => $this->cart->getSummary($storeId),
        ];
    }
}
