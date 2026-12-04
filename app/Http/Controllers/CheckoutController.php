<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function index()
    {
        $cart = CatalogService::getMockCart();
        return view('pages.checkout', compact('cart'));
    }
}
