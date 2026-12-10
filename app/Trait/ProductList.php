<?php

namespace App\Trait;

use App\Models\Product;
use Illuminate\Http\Request;


trait ProductList
{
    public function getProductData(Request $request, $status = null)
    {
        $query = Product::orderBy('id', 'desc')->with(['categories', 'brands']);

        if ($status) {
            $query->where('status', $status);
        }

        if (!empty($request->get('keyword'))) {
            $query->where('title', 'like', '%' . $request->get('keyword') . '%');
        }

        $products = $query->paginate(10);
        $counts = Product::selectRaw(
            'COUNT(*) AS total_count, COUNT(CASE WHEN status = ? THEN 1 END) AS published_count, COUNT(CASE WHEN status = ? THEN 1 END) AS draft_count',
            ['publish', 'draft']
        )->first();

        return [
            'products' => $products,
            'count' => (int) $counts->total_count,
            'publishedCount' => (int) $counts->published_count,
            'draftCount' => (int) $counts->draft_count,
        ];
    }
}
