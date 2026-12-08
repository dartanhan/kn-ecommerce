<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function show(string $slugWithId)
    {
        // Extrai o ID do início (ex: 1-gel-construtor-autonivelante...)
        preg_match('/^(\d+)/', $slugWithId, $matches);
        $id = isset($matches[1]) ? (int) $matches[1] : 0;

        // Produto inativo, sem estoque ou inexistente não pode ser exibido (nunca cair em outro produto).
        $product = CatalogService::getProductById($id);
        abort_if(! $product, 404);

        $relatedProducts = CatalogService::getRelatedProducts($product['id'], $product['category_slug'], 4);

        return view('pages.product', compact('product', 'relatedProducts'));
    }
}
