<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function completed()
    {
        $order = CatalogService::getMockOrder();
        return view('pages.order-completed', compact('order'));
    }

    public function tracking()
    {
        $order = CatalogService::getMockOrder();
        return view('pages.order-tracking', compact('order'));
    }
}
