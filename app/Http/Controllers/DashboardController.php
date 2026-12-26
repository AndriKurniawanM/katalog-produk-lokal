<?php

namespace App\Http\Controllers;

use App\Models\BusinessGroup;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\PurchaseClick;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $query = Product::query();

        // Operator lokal hanya melihat statistik produk miliknya (SRS BR-04).
        // Cast integer + penolakan eksplisit untuk akun operator tanpa kelompok usaha.
        if ($user && $user->isOperator()) {
            abort_if(blank($user->business_group_id), 403, 'Akun operator belum terhubung ke kelompok usaha. Hubungi Super Admin.');

            $query->where('business_group_id', (int) $user->business_group_id);
        }

        $productIds = (clone $query)->pluck('id');

        $stats = [
            'total_products' => (clone $query)->count(),
            'active_products' => (clone $query)->where('status', Product::STATUS_ACTIVE)->count(),
            'draft_products' => (clone $query)->where('status', Product::STATUS_DRAFT)->count(),
            // Produk arsip tetap dihitung agar statusnya tidak "hilang" dari ringkasan
            // (arsip bukan hard delete, SRS BR-13).
            'archived_products' => (clone $query)->where('status', Product::STATUS_ARCHIVED)->count(),
            'views' => ProductView::whereIn('product_id', $productIds)->count(),
            'wa_clicks' => PurchaseClick::whereIn('product_id', $productIds)->where('channel', 'whatsapp')->count(),
            'shopee_clicks' => PurchaseClick::whereIn('product_id', $productIds)->where('channel', 'shopee')->count(),
            'business_groups' => ($user && $user->isSuperAdmin()) ? BusinessGroup::count() : 0,
            'operators' => ($user && $user->isSuperAdmin()) ? User::where('role', 'operator')->count() : 0,
        ];

        $stats['interactions'] = $stats['views'] + $stats['wa_clicks'] + $stats['shopee_clicks'];

        $percentages = [
            'views' => $stats['interactions'] > 0 ? round(($stats['views'] / $stats['interactions']) * 100, 1) : 0,
            'wa' => $stats['interactions'] > 0 ? round(($stats['wa_clicks'] / $stats['interactions']) * 100, 1) : 0,
            'shopee' => $stats['interactions'] > 0 ? round(($stats['shopee_clicks'] / $stats['interactions']) * 100, 1) : 0,
        ];

        // Produk dengan interaksi tertinggi (SRS FR-19 & Gambar 15.6)
        $topProducts = Product::whereIn('id', $productIds)
            ->withCount(['views', 'purchaseClicks'])
            ->get()
            ->sortByDesc(function ($product) {
                return $product->views_count + $product->purchase_clicks_count;
            })
            ->take(5);

        return view('admin.dashboard', compact('stats', 'percentages', 'topProducts'));
    }
}
