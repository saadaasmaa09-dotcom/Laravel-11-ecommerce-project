<?php

use App\Models\CustomerReview;
use Gloudemans\Shoppingcart\Facades\Cart;
use App\Models\Product;
use App\Models\Whishlist;
use Illuminate\Support\Facades\Auth;

function cartTotal()
{
    $cartContent = Cart::content();
    $cartSubtotal = 0;

    foreach ($cartContent as $item) {
        // Check if salePrice exists and is greater than 0
        $price = (!empty($item->options['salePrice']) && $item->options['salePrice'] > 0)
            ? $item->options['salePrice']
            : $item->price;

        $cartSubtotal += $price * $item->qty;
    }

    return number_format($cartSubtotal, 2);
}

if (!function_exists('searchProducts')) {
    function searchProducts($keyword)
    {
        if (!$keyword) {
            return Product::all(); // Return all products if no search keyword is provided
        }

        return Product::where('title', 'LIKE', "%$keyword%")
            ->orWhere('description', 'LIKE', "%$keyword%")
            ->get();
    }
}

function whishlistedProducts()
{
    $userId = Auth::id();

    return once(function () use ($userId) {
        if ($userId === null) {
            return collect([]);
        }

        return Whishlist::where('user_id', $userId)->with('product')->get();
    });
}

function getProductImage($productId)
{
    return once(fn () => Product::select('id', 'image')->find($productId));
}


function getAverageRating($productId)
{
    return round((float) CustomerReview::where('product_id', $productId)
        ->where('approved', 1)
        ->avg('rating'), 1);
}
