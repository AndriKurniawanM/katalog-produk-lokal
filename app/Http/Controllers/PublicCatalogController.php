<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\PurchaseClick;
use App\Services\PurchaseChannels\PurchaseChannelService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class PublicCatalogController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::where('status', Product::STATUS_ACTIVE)->with(['category', 'businessGroup']);

        if ($request->filled('q')) {
            $query->where('name', 'like', '%'.$request->q.'%');
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        if ($request->sort === 'price_asc') {
            $query->orderBy('price', 'asc');
        } elseif ($request->sort === 'price_desc') {
            $query->orderBy('price', 'desc');
        } else {
            $query->latest();
        }

        $products = $query->get();

        $featuredProducts = Product::where('status', Product::STATUS_ACTIVE)
            ->where('featured', true)
            ->with(['category', 'businessGroup'])
            ->latest()
            ->take(8)
            ->get();

        $categories = Category::where('is_active', true)->orderBy('name')->get();

        // Total seluruh produk aktif (tanpa filter) untuk teks "Menampilkan X dari Y produk".
        $totalActive = Product::where('status', Product::STATUS_ACTIVE)->count();

        return view('catalog.index', compact('products', 'featuredProducts', 'categories', 'totalActive'));
    }

    public function show($slug)
    {
        $product = Product::where('slug', $slug)
            ->where('status', Product::STATUS_ACTIVE) // SRS BR-12: draft/archived menghasilkan 404 pada rute publik
            ->with(['category', 'businessGroup'])
            ->firstOrFail();

        // SRS FR-14 & BR-18: Catat event View ke tabel product_views
        ProductView::create([
            'product_id' => $product->id,
            'viewed_at' => now(),
        ]);

        return view('catalog.show', compact('product'));
    }

    public function purchase($slug, $channel, PurchaseChannelService $channels)
    {
        $product = Product::where('slug', $slug)->firstOrFail();

        if (! $product->isActive()) {
            abort(404, 'Produk tidak tersedia untuk pembelian.');
        }

        try {
            // Validasi & normalisasi link kanal transaksi lewat Strategy Pattern
            $url = $channels->url($channel, $product);
        } catch (InvalidArgumentException $e) {
            abort(404, $e->getMessage());
        }

        // SRS FR-14: Catat event Klik Kanal ke tabel purchase_clicks sebelum redirect
        PurchaseClick::create([
            'product_id' => $product->id,
            'channel' => strtolower($channel),
            'clicked_at' => now(),
        ]);

        return redirect()->away($url);
    }
}
