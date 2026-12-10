<?php
namespace App\Providers;

use App\Services\PurchaseChannels\PurchaseChannelService;
use App\Services\PurchaseChannels\WhatsAppPurchaseStrategy;
use App\Services\PurchaseChannels\ShopeePurchaseStrategy;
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
    }
}
