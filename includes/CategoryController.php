<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\TenantContext;
use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Services\AuditService;
use InvalidArgumentException;

final class CategoryController
{
    public function __construct(
        private readonly CategoryRepository $categories = new CategoryRepository(),
        private readonly AuditService $audit = new AuditService()
    ) {
    }

    public function index(Request $request): Response
    {
        $storeId = TenantContext::storeId();
        $list = $this->categories->listForStore($storeId);

        return View::render('painel_categorias', [
            'title' => 'Categorias — GestorPro',
            'pageTitle' => 'Categorias',
            'store' => TenantContext::store(),
            'categories' => $list,
        ], 'admin');
    }

    public function store(Request $request): Response
    {
        $post = $request->post();
        try {
            $post['name'] = \App\Helpers\Validator::stringLength((string) ($post['name'] ?? ''), 'nome da categoria', \App\Helpers\Validator::CATEGORY_NAME_MIN, \App\Helpers\Validator::CATEGORY_NAME_MAX);
            $post['description'] = \App\Helpers\Validator::stringLength((string) ($post['description'] ?? ''), 'descrição da categoria', 0, \App\Helpers\Validator::CATEGORY_DESC_MAX, false);
            $post['sort_order'] = \App\Helpers\Validator::integer($post['sort_order'] ?? 0, 'ordem', \App\Helpers\Validator::SORT_ORDER_MIN, \App\Helpers\Validator::SORT_ORDER_MAX, false) ?? 0;

            $id = $this->categories->create(TenantContext::storeId(), $post);
            $this->audit->record('category.created', 'category', $id, ['name' => $post['name']], $request);
            Session::flash('success', 'Categoria criada com sucesso!');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/painel/categorias');
    }

    public function update(Request $request, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $post = $request->post();
        try {
            $post['name'] = \App\Helpers\Validator::stringLength((string) ($post['name'] ?? ''), 'nome da categoria', \App\Helpers\Validator::CATEGORY_NAME_MIN, \App\Helpers\Validator::CATEGORY_NAME_MAX);
            $post['description'] = \App\Helpers\Validator::stringLength((string) ($post['description'] ?? ''), 'descrição da categoria', 0, \App\Helpers\Validator::CATEGORY_DESC_MAX, false);
            $post['sort_order'] = \App\Helpers\Validator::integer($post['sort_order'] ?? 0, 'ordem', \App\Helpers\Validator::SORT_ORDER_MIN, \App\Helpers\Validator::SORT_ORDER_MAX, false) ?? 0;

            $this->categories->update($id, TenantContext::storeId(), $post);
            $this->audit->record('category.updated', 'category', $id, ['name' => $post['name']], $request);
            Session::flash('success', 'Categoria atualizada!');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/painel/categorias');
    }

    public function delete(Request $request, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $storeId = TenantContext::storeId();
        $cat = $this->categories->findForStore($id, $storeId);
        if ($cat === null) {
            Session::flash('error', 'Categoria não encontrada.');
            return Response::redirect('/painel/categorias');
        }

        $targetCategoryId = $request->post('target_category_id', '');
        $confirmUnlink = (string) $request->post('confirm_unlink', '') === '1';

        if ((int) $cat['product_count'] > 0 && $targetCategoryId === '' && !$confirmUnlink) {
            Session::flash('warning', "A categoria \"{$cat['name']}\" possui {$cat['product_count']} produto(s) associado(s). Escolha uma categoria de destino ou marque a opção para desassociar os produtos antes de excluir.");
            return Response::redirect('/painel/categorias');
        }

        try {
            $target = $targetCategoryId !== '' ? (int) $targetCategoryId : null;
            $this->categories->reassignProductsAndDelete($id, $storeId, $target);
            $this->audit->record('category.deleted', 'category', $id, ['target_category_id' => $target], $request);
            Session::flash('success', 'Categoria excluída com segurança.');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }

        return Response::redirect('/painel/categorias');
    }
}
