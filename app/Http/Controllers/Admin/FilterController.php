<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Filter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FilterController extends Controller
{
    public function index()
    {
        $filters = Filter::orderBy('name')->get();
        return view('admin.filters.index', compact('filters'));
    }

    public function create()
    {
        return view('admin.filters.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        Filter::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
        ]);

        return redirect()->route('admin.filters.index')->with('success', 'Фильтр создан');
    }

    public function edit($id)
    {
        $filter = Filter::findOrFail($id);
        return view('admin.filters.edit', compact('filter'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $filter = Filter::findOrFail($id);
        $filter->update([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
        ]);

        return redirect()->route('admin.filters.index')->with('success', 'Фильтр обновлен');
    }

    public function destroy($id)
    {
        $filter = Filter::findOrFail($id);
        $filter->delete();
        return redirect()->route('admin.filters.index')->with('success', 'Фильтр удален');
    }
}