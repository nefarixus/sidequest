<?php

namespace App\Http\Controllers;

use App\Models\News;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    public function latest()
    {
        $news = News::published()
            ->with('author:id,login')
            ->select('id', 'title', 'slug', 'body', 'img', 'published_at')
            ->orderByDesc('published_at')
            ->first();

        if (!$news) {
            return response()->json(null);
        }

        return response()->json($news);
    }

    public function index()
    {
        $news = News::published()
            ->with('author:id,login')
            ->select('id', 'title', 'slug', 'body', 'img', 'user_id', 'published_at')
            ->orderByDesc('published_at')
            ->limit(10)
            ->get();
        return response()->json($news);
    }

    public function show($slug)
    {
        $news = News::where('slug', $slug)
            ->whereBool('is_published', true)
            ->with('author:id,login')
            ->firstOrFail();
        return response()->json($news);
    }
}