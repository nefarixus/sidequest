<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DatabaseController extends Controller
{
    public function checkIndexes()
    {
        $tables = ['products', 'categories', 'filters', 'product_filters', 'product_screenshots'];
        $indexes = DB::select("SELECT * FROM pg_indexes WHERE tablename IN ('" . implode("', '", $tables) . "')");
        
        return response()->json(['indexes' => $indexes]);
    }

    public function checkRelationships()
    {
        $results = DB::select("
            SELECT
                p.id as product_id,
                p.name as product_name,
                COUNT(DISTINCT pf.filter_id) as filter_count,
                COUNT(DISTINCT ps.id) as screenshot_count
            FROM
                products p
            LEFT JOIN
                product_filters pf ON p.id = pf.product_id
            LEFT JOIN
                product_screenshots ps ON p.id = ps.product_id
            GROUP BY
                p.id, p.name
            ORDER BY
                filter_count DESC
        ");
        
        return response()->json(['relationships' => $results]);
    }

    public function getDatabaseStats()
    {
        $stats = [
            'total_products' => DB::table('products')->count(),
            'total_filters' => DB::table('filters')->count(),
            'total_categories' => DB::table('categories')->count(),
            'products_with_filters' => DB::table('product_filters')->distinct('product_id')->count(),
            'products_with_screenshots' => DB::table('product_screenshots')->distinct('product_id')->count(),
        ];
        
        return response()->json(['stats' => $stats]);
    }

    public function checkOrphanedRecords()
    {
        $orphanedFilters = DB::select("
            SELECT COUNT(*) as count 
            FROM product_filters pf 
            WHERE NOT EXISTS (SELECT 1 FROM products WHERE id = pf.product_id)
        ");
        
        $orphanedScreenshots = DB::select("
            SELECT COUNT(*) as count 
            FROM product_screenshots ps 
            WHERE NOT EXISTS (SELECT 1 FROM products WHERE id = ps.product_id)
        ");
        
        return response()->json([
            'orphaned_filters' => $orphanedFilters[0]->count ?? 0,
            'orphaned_screenshots' => $orphanedScreenshots[0]->count ?? 0
        ]);
    }
}