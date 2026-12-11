<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    private const PER_PAGE = 12;

    public function index(Request $request)
    {
        $categories = CatalogService::getCategories();
        $filters = [
            'category' => $request->query('categoria'),
            'subcategory' => $request->query('subcategoria'),
            'family' => $request->query('familia'),
            'availability' => $request->query('disponibilidade'),
            'min_price' => $request->query('preco_min'),
            'max_price' => $request->query('preco_max'),
            'sort' => $request->query('ordenar', 'relevance'),
            'query' => $request->query('q'),
        ];

        $subcategories = CatalogService::getSubcategories($filters['category']);
        $paginator = CatalogService::getPaginatedProducts($filters, self::PER_PAGE);

        if ($request->boolean('partial') || $request->ajax()) {
            return view('pages.partials.catalog-results', [
                'products' => $paginator->items(),
                'paginator' => $paginator,
                'totalCount' => $paginator->total(),
            ]);
        }

        return view('pages.catalog', [
            'products' => $paginator->items(),
            'paginator' => $paginator,
            'categories' => $categories,
            'subcategories' => $subcategories,
            'filters' => $filters,
            'totalCount' => $paginator->total(),
            'currentCategory' => null,
            'title' => 'Catálogo Completo de Cosméticos',
        ]);
    }

    public function category(Request $request, string $slug)
    {
        $category = CatalogService::getCategoryBySlug($slug);
        if (! $category) {
            return redirect()->route('catalog.index');
        }

        $categories = CatalogService::getCategories();
        $filters = [
            'category' => $slug,
            'subcategory' => $request->query('subcategoria'),
            'family' => $request->query('familia'),
            'availability' => $request->query('disponibilidade'),
            'min_price' => $request->query('preco_min'),
            'max_price' => $request->query('preco_max'),
            'sort' => $request->query('ordenar', 'relevance'),
        ];

        $subcategories = CatalogService::getSubcategories($slug);
        $paginator = CatalogService::getPaginatedProducts($filters, self::PER_PAGE);

        if ($request->boolean('partial') || $request->ajax()) {
            return view('pages.partials.catalog-results', [
                'products' => $paginator->items(),
                'paginator' => $paginator,
                'totalCount' => $paginator->total(),
            ]);
        }

        return view('pages.category', [
            'category' => $category,
            'products' => $paginator->items(),
            'paginator' => $paginator,
            'categories' => $categories,
            'subcategories' => $subcategories,
            'filters' => $filters,
            'totalCount' => $paginator->total(),
            'title' => $category['name'],
        ]);
    }

    public function search(Request $request)
    {
        $query = $request->query('q', '');
        $categories = CatalogService::getCategories();
        $filters = [
            'query' => $query,
            'availability' => $request->query('disponibilidade'),
            'min_price' => $request->query('preco_min'),
            'max_price' => $request->query('preco_max'),
            'sort' => $request->query('ordenar', 'relevance'),
        ];

        $paginator = $query !== '' ? CatalogService::getPaginatedProducts($filters, self::PER_PAGE) : null;

        return view('pages.search', [
            'products' => $paginator ? $paginator->items() : [],
            'paginator' => $paginator,
            'categories' => $categories,
            'filters' => $filters,
            'totalCount' => $paginator ? $paginator->total() : 0,
            'query' => $query,
            'title' => 'Busca por: ' . ($query ?: 'Todos os produtos'),
        ]);
    }
}
