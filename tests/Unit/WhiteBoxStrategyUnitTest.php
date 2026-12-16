<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Services\PurchaseChannels\PurchaseChannelService;
use App\Services\PurchaseChannels\ShopeePurchaseStrategy;
use App\Services\PurchaseChannels\WhatsAppPurchaseStrategy;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * White-box (basis path) untuk WhatsAppPurchaseStrategy, ShopeePurchaseStrategy,
 * dan PurchaseChannelService.
 *
 * Catatan pemetaan SRS vs kode:
 *  - SRS: Product::setPrice() (V(G)=2)  -> TIDAK ADA di kode. Harga disimpan
 *    langsung sebagai atribut; diuji lewat jalur validasi (WB-01..WB-03).
 *  - SRS: Product::setStatus() (V(G)=5) -> TIDAK ADA di kode. Status disimpan
 *    sebagai atribut; aturan "Aktif wajib foto+kanal" ditegakkan di Request
 *    (WB-04..WB-08).
 */
class WhiteBoxStrategyUnitTest extends TestCase
{
    private function whatsApp(): WhatsAppPurchaseStrategy
    {
        return new WhatsAppPurchaseStrategy;
    }

    private function shopee(): ShopeePurchaseStrategy
    {
        return new ShopeePurchaseStrategy;
    }

    private function service(): PurchaseChannelService
    {
        return new PurchaseChannelService([
            new WhatsAppPurchaseStrategy,
            new ShopeePurchaseStrategy,
        ]);
    }

    private function product(array $attributes): Product
    {
        return new Product($attributes);
    }

    /** WB-09 | WhatsApp buildUrl() jalur P1: karakter tidak valid -> null */
    public function test_w_b_09_whatsapp_buildurl_karakter_tidak_valid_mengembalikan_null(): void
    {
        $product = $this->product([
            'name' => 'Produk Uji',
            'price' => 10000,
            'whatsapp_number' => 'abc',
        ]);

        $this->assertNull($this->whatsApp()->buildUrl($product));
    }

    /** WB-10 | WhatsApp buildUrl() jalur P2: "081" terlalu pendek -> null */
    public function test_w_b_10_whatsapp_buildurl_nomor_terlalu_pendek_mengembalikan_null(): void
    {
        $product = $this->product([
            'name' => 'Produk Uji',
            'price' => 10000,
            'whatsapp_number' => '081',
        ]);

        $this->assertNull($this->whatsApp()->buildUrl($product));
    }

    /** WB-11 | WhatsApp buildUrl() jalur P3: awalan 0, valid, harga Rp0 -> "Gratis" */
    public function test_w_b_11_whatsapp_buildurl_harga_gratis(): void
    {
        $product = $this->product([
            'name' => 'Produk Uji',
            'price' => 0,
            'whatsapp_number' => '081234567890',
        ]);

        $url = (string) $this->whatsApp()->buildUrl($product);
        $decoded = urldecode($url);

        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $url);
        $this->assertStringContainsString('Harga: Gratis', $decoded);
        $this->assertStringNotContainsString('Harga: Rp0', $decoded);
    }

    /** WB-12 | WhatsApp buildUrl() jalur P4: awalan 0, valid, harga > 0 -> "Rp15.000" */
    public function test_w_b_12_whatsapp_buildurl_harga_berbayar(): void
    {
        $product = $this->product([
            'name' => 'Produk Uji',
            'price' => 15000,
            'whatsapp_number' => '081234567890',
        ]);

        $url = (string) $this->whatsApp()->buildUrl($product);
        $decoded = urldecode($url);

        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $url);
        $this->assertStringContainsString('Harga: Rp15.000', $decoded);
    }

    /** WB-13 | WhatsApp buildUrl() jalur P5: awalan +62 tanpa substitusi -> valid */
    public function test_w_b_13_whatsapp_buildurl_awalan_plus62(): void
    {
        $product = $this->product([
            'name' => 'Produk Uji',
            'price' => 15000,
            'whatsapp_number' => '+6281234567890',
        ]);

        $url = (string) $this->whatsApp()->buildUrl($product);

        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $url);
    }

    /** WB-14 | Shopee buildUrl() jalur P1: tautan kosong -> null */
    public function test_w_b_14_shopee_buildurl_tautan_kosong_mengembalikan_null(): void
    {
        $product = $this->product([
            'name' => 'Produk Uji',
            'price' => 10000,
            'shopee_url' => '',
        ]);

        $this->assertNull($this->shopee()->buildUrl($product));
    }

    /** WB-15 | Shopee buildUrl() jalur P2: skema bukan HTTPS -> null */
    public function test_w_b_15_shopee_buildurl_skema_bukan_https_mengembalikan_null(): void
    {
        $product = $this->product([
            'name' => 'Produk Uji',
            'price' => 10000,
            'shopee_url' => 'http://shopee.co.id/produk-x',
        ]);

        $this->assertNull($this->shopee()->buildUrl($product));
    }

    /** WB-16 | Shopee buildUrl() jalur P3: HTTPS, host di luar allowlist -> null */
    public function test_w_b_16_shopee_buildurl_host_di_luar_allowlist_mengembalikan_null(): void
    {
        $product = $this->product([
            'name' => 'Produk Uji',
            'price' => 10000,
            'shopee_url' => 'https://example.com/produk-x',
        ]);

        $this->assertNull($this->shopee()->buildUrl($product));
    }

    /** WB-17 | Shopee buildUrl() jalur P4: HTTPS, host dalam allowlist -> URL sama */
    public function test_w_b_17_shopee_buildurl_host_dalam_allowlist_mengembalikan_url(): void
    {
        $product = $this->product([
            'name' => 'Produk Uji',
            'price' => 10000,
            'shopee_url' => 'https://shope.ee/abc123',
        ]);

        $this->assertSame('https://shope.ee/abc123', $this->shopee()->buildUrl($product));
    }

    /** WB-18 | Service url() jalur P1: kanal tidak terdaftar -> exception */
    public function test_w_b_18_service_url_kanal_tidak_didukung(): void
    {
        $product = $this->product([
            'name' => 'Produk Uji',
            'price' => 10000,
            'whatsapp_number' => '081234567890',
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Kanal pembelian tidak didukung.');

        $this->service()->url('lainnya', $product);
    }

    /** WB-19 | Service url() jalur P2: strategi terdaftar tapi URL null -> exception */
    public function test_w_b_19_service_url_kanal_belum_dikonfigurasi(): void
    {
        $product = $this->product([
            'name' => 'Produk Uji',
            'price' => 10000,
            'shopee_url' => '',
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Kanal pembelian belum dikonfigurasi dengan benar.');

        $this->service()->url('shopee', $product);
    }

    /** WB-20 | Service url() jalur P3: nama kanal huruf campuran -> lowercase, URL valid */
    public function test_w_b_20_service_url_nama_kanal_dinormalisasi(): void
    {
        $product = $this->product([
            'name' => 'Produk Uji',
            'price' => 15000,
            'whatsapp_number' => '081234567890',
        ]);

        $url = (string) $this->service()->url('WhatsApp', $product);

        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $url);
    }
}
