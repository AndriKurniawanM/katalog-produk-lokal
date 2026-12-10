<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);

use App\Models\Product;
use App\Models\ProductView;
use Illuminate\Http\Request;

$responseHome = $kernel->handle(Request::create('/', 'GET'));
echo "GET / status: " . $responseHome->getStatusCode() . "\n";

$p = Product::where('status', 'active')->first();
echo "Testing detail for slug: {$p->slug}\n";

$initialViews = ProductView::count();
$responseDetail = $kernel->handle(Request::create('/produk/' . $p->slug, 'GET'));
echo "GET /produk/{$p->slug} status: " . $responseDetail->getStatusCode() . "\n";

$finalViews = ProductView::count();
echo "ProductView count before: $initialViews, after: $finalViews\n";

if ($finalViews > $initialViews) {
    echo "✔ View event berhasil dicatat secara otomatis ke tabel product_views!\n";
}
