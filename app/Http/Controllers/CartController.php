<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index()
    {
        $cart = CatalogService::getMockCart();
        return view('pages.cart', compact('cart'));
    }
}
