<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Display a listing of products.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $fields = ['id', 'name', 'img', 'price', 'rating'];

        if ($request->filled('search')) {
            $fields[] = 'description';
        }

        $query = Product::select($fields);

        // Filter by category
        if ($request->filled('category')) {
            $query->byCategory($request->category);
        }

        // Filter by tag
        if ($request->filled('tag')) {
            $query->byTag($request->tag);
        }

        if ($request->filled('search')) {
            $search = mb_strtolower($request->search, 'UTF-8');
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%' . $search . '%'])
                  ->orWhereRaw('LOWER(description) LIKE ?', ['%' . $search . '%']);
            });
        }

        $sort = $request->get('sort');
        if ($sort === 'rating_desc') {
            $query->orderByDesc('rating')->orderBy('name');
        } elseif ($sort === 'price_asc') {
            $query->orderBy('price')->orderBy('name');
        } elseif ($sort === 'price_desc') {
            $query->orderByDesc('price')->orderBy('name');
        } elseif ($sort === 'name_asc') {
            $query->orderBy('name');
        } else {
            $query->orderBy('id');
        }

        return response()->json($query->get());
    }

    /**
     * Display the specified product.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        $product = Product::with('categories:id,name,slug', 'tags:id,name,slug,color')->find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        return response()->json($product);
    }

    /**
     * Get similar products for a given product.
     */
    public function similar($id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        $similar = Product::select('id', 'name', 'img', 'price', 'rating')
            ->similar($product)
            ->get();

        return response()->json($similar);
    }
}
