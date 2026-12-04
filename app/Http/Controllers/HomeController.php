<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $categories = CatalogService::getCategories();
        $featuredProducts = CatalogService::getFeaturedProducts(4);
        $newArrivals = CatalogService::getNewArrivals(4);

        return view('pages.home', compact('categories', 'featuredProducts', 'newArrivals'));
    }
}
