<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\CacheService;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = CacheService::getCategories();
        return response()->json($categories);
    }

    public function show(Request $request, $slug)
    {
        $category = Category::where('slug', $slug)->firstOrFail();

        $productsQuery = Product::select('id', 'name', 'img', 'price', 'rating')
            ->byCategory($slug);

        $sort = $request->get('sort');
        if ($sort === 'rating_desc') {
            $productsQuery->orderByDesc('rating')->orderBy('name');
        } elseif ($sort === 'price_asc') {
            $productsQuery->orderBy('price')->orderBy('name');
        } elseif ($sort === 'price_desc') {
            $productsQuery->orderByDesc('price')->orderBy('name');
        } elseif ($sort === 'name_asc') {
            $productsQuery->orderBy('name');
        } else {
            $productsQuery->orderBy('id');
        }

        $products = $productsQuery->get();

        return response()->json([
            'category' => $category,
            'products' => $products,
        ]);
    }
}