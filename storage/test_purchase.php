<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

use App\Models\Product;
use App\Models\PurchaseClick;
use Illuminate\Http\Request;

$p = Product::where('status', 'active')->first();
$initialClicks = PurchaseClick::count();

$responsePurchase = $kernel->handle(Request::create('/produk/' . $p->slug . '/beli/whatsapp', 'GET'));
echo "GET /produk/{$p->slug}/beli/whatsapp status: " . $responsePurchase->getStatusCode() . "\n";
echo "Redirect Target: " . $responsePurchase->headers->get('Location') . "\n";

$finalClicks = PurchaseClick::count();
echo "PurchaseClick count before: $initialClicks, after: $finalClicks\n";

if ($finalClicks > $initialClicks) {
    echo "✔ Purchase click event berhasil dicatat ke tabel purchase_clicks!\n";
}
