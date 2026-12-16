<?php
namespace App\Providers;

use App\Services\PurchaseChannels\PurchaseChannelService;
use App\Services\PurchaseChannels\WhatsAppPurchaseStrategy;
use App\Services\PurchaseChannels\ShopeePurchaseStrategy;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PurchaseChannelService::class, function ($app) {
            return new PurchaseChannelService([
                $app->make(WhatsAppPurchaseStrategy::class),
                $app->make(ShopeePurchaseStrategy::class),
            ]);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // Pengaman tambahan untuk deployment di balik reverse proxy (Render):
        // bila berjalan di production dengan APP_URL https, paksa seluruh URL
        // yang dihasilkan (QR Code produk, WhatsApp, Shopee, aset) memakai https.
        if ($this->app->environment('production') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
