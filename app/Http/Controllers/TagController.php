<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use App\Models\Product;
use App\Services\CacheService;
use Illuminate\Http\Request;

class TagController extends Controller
{
    public function index()
    {
        $tags = CacheService::getTags();
        return response()->json($tags);
    }

    public function show(Request $request, $slug)
    {
        $tag = Tag::where('slug', $slug)->firstOrFail();

        $productsQuery = Product::select('id', 'name', 'img', 'price', 'rating')
            ->byTag($slug);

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
            'tag' => $tag,
            'products' => $products,
        ]);
    }
}