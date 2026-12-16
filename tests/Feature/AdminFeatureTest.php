<?php

namespace Tests\Feature;

use App\Models\BusinessGroup;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\PurchaseClick;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Pengujian fitur SRS v2.0: FR-16 (Kategori), FR-13 (QR), FR-11 (Preview),
 * FR-21 (Backup SQL), serta higiene keamanan password/backup/histori
 * (TC-30, TC-65, TC-66, TC-67).
 */
class AdminFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'super_admin', 'is_active' => true, 'business_group_id' => null])->save();

        return $user;
    }

    private function operator(?BusinessGroup $group = null): User
    {
        $group ??= BusinessGroup::create(['name' => 'Kelompok Uji']);

        $user = User::factory()->create();
        $user->forceFill(['role' => 'operator', 'is_active' => true, 'business_group_id' => $group->id])->save();

        return $user;
    }

    private function product(User $creator, Category $category, BusinessGroup $group, string $status = 'active'): Product
    {
        $product = new Product([
            'category_id' => $category->id,
            'name' => 'Produk Uji '.Str::random(4),
            'description' => 'Deskripsi uji',
            'price' => 10000,
            'status' => $status,
        ]);
        $product->business_group_id = $group->id;
        $product->created_by = $creator->id;
        $product->slug = Str::slug($product->name).'-'.Str::random(6);
        $product->save();

        return $product;
    }

    public function test_super_admin_can_manage_categories(): void
    {
        $admin = $this->superAdmin();
        Category::create(['name' => 'Makanan', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Kelola Kategori')
            ->assertSee('Makanan');

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), ['name' => 'Elektronik', 'is_active' => '1'])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', ['name' => 'Elektronik', 'is_active' => true]);

        $category = Category::where('name', 'Elektronik')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category->id), ['name' => 'Elektronik Lokal'])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Elektronik Lokal']);
    }

    public function test_operator_cannot_access_category_management(): void
    {
        $operator = $this->operator();

        $this->actingAs($operator)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($operator)
            ->post(route('admin.categories.store'), ['name' => 'Terlarang'])
            ->assertForbidden();

        $this->assertDatabaseMissing('categories', ['name' => 'Terlarang']);
    }

    public function test_category_cannot_be_deactivated_while_used_by_products(): void
    {
        $admin = $this->superAdmin();
        $group = BusinessGroup::create(['name' => 'Kelompok Uji']);
        $category = Category::create(['name' => 'Kerajinan', 'is_active' => true]);
        $this->product($admin, $category, $group, 'draft');

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category->id), ['name' => 'Kerajinan', 'is_active' => '0'])
            ->assertRedirect(route('admin.categories.index', ['edit' => $category->id]))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'is_active' => true]);
    }

    public function test_category_can_be_deactivated_when_unused(): void
    {
        $admin = $this->superAdmin();
        $category = Category::create(['name' => 'Lainnya', 'is_active' => true]);

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category->id), ['name' => 'Lainnya', 'is_active' => '0'])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'is_active' => false]);
    }

    public function test_qr_code_is_available_for_active_products(): void
    {
        Http::fake([
            'api.qrserver.com/*' => Http::response('PNG-BYTES', 200, ['Content-Type' => 'image/png']),
        ]);

        $admin = $this->superAdmin();
        $group = BusinessGroup::create(['name' => 'Kelompok Uji']);
        $category = Category::create(['name' => 'Makanan', 'is_active' => true]);
        $product = $this->product($admin, $category, $group, 'active');

        $response = $this->actingAs($admin)->get(route('admin.products.qr', $product->id));

        $response->assertOk();
        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        $this->assertSame('PNG-BYTES', $response->getContent());

        Http::assertSent(function ($request) use ($product) {
            return str_contains($request->url(), urlencode(route('catalog.show', $product->slug)));
        });

        // Tombol QR hanya dirender untuk produk Aktif.
        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee(route('admin.products.qr', $product->id));
    }

    public function test_qr_code_is_rejected_for_draft_product(): void
    {
        Http::fake();

        $admin = $this->superAdmin();
        $group = BusinessGroup::create(['name' => 'Kelompok Uji']);
        $category = Category::create(['name' => 'Makanan', 'is_active' => true]);
        $draft = $this->product($admin, $category, $group, 'draft');

        $this->actingAs($admin)->get(route('admin.products.qr', $draft->id))->assertNotFound();

        // Tidak ada tombol QR pada baris produk Draft.
        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertDontSee(route('admin.products.qr', $draft->id));

        Http::assertNothingSent();
    }

    public function test_qr_code_forbidden_for_operator_of_other_group(): void
    {
        Http::fake();

        $owner = $this->operator(BusinessGroup::create(['name' => 'Kelompok Pemilik']));
        $other = $this->operator(BusinessGroup::create(['name' => 'Kelompok Lain']));
        $category = Category::create(['name' => 'Makanan', 'is_active' => true]);
        $product = $this->product($owner, $category, $owner->businessGroup, 'active');

        $this->actingAs($other)->get(route('admin.products.qr', $product->id))->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_preview_renders_form_data_without_saving(): void
    {
        $operator = $this->operator();
        $category = Category::create(['name' => 'Minuman', 'is_active' => true]);

        $this->actingAs($operator)
            ->post(route('admin.products.preview'), [
                'name' => 'Produk Pratinjau Baru',
                'category_id' => $category->id,
                'price' => 17500,
                'description' => 'Deskripsi pratinjau',
                'whatsapp_number' => '6281234567890',
                'status' => 'Draft',
                'featured' => '1',
            ])
            ->assertOk()
            ->assertSee('Mode Pratinjau')
            ->assertSee('Produk Pratinjau Baru')
            ->assertSee('17.500')
            ->assertSee('Deskripsi pratinjau');

        // Preview tidak boleh menulis apa pun ke database maupun statistik.
        $this->assertDatabaseMissing('products', ['name' => 'Produk Pratinjau Baru']);
        $this->assertDatabaseCount('product_views', 0);
    }

    /**
     * Regresi bug 404 di browser: form edit memuat input hidden `_method=PUT`
     * (dari @method('PUT')). Jika nilai itu ikut terkirim saat Preview, Laravel
     * melakukan method spoofing sehingga request menjadi
     * `PUT /admin/products/preview`, lalu cocok ke `admin.products.update`
     * dengan {product}="preview" → route model binding gagal → 404.
     */
    public function test_preview_handles_method_spoofing_from_edit_form(): void
    {
        $admin = $this->superAdmin();
        $group = BusinessGroup::create(['name' => 'Kelompok Uji']);
        $category = Category::create(['name' => 'Makanan', 'is_active' => true]);
        $product = $this->product($admin, $category, $group, 'active');

        $this->actingAs($admin)
            ->post(route('admin.products.preview'), [
                'product_id' => $product->id,
                '_method' => 'PUT',
                'name' => 'Produk Pratinjau Edit',
                'category_id' => $category->id,
                'price' => 21000,
                'description' => 'Deskripsi pratinjau edit',
                'status' => 'Aktif',
            ])
            ->assertOk()
            ->assertSee('Mode Pratinjau')
            ->assertSee('Produk Pratinjau Edit')
            ->assertSee('21.000');

        // Pratinjau edit tidak boleh menyimpan perubahan (nama tetap seperti semula).
        $this->assertDatabaseMissing('products', ['name' => 'Produk Pratinjau Edit']);
        $this->assertDatabaseCount('product_views', 0);
    }

    /**
     * Tombol Preview harus memakai submit native ke route preview (POST),
     * bukan tautan GET, agar tidak pernah menghasilkan 404/405 di browser.
     */
    public function test_preview_button_uses_native_post_submit(): void
    {
        $admin = $this->superAdmin();
        $group = BusinessGroup::create(['name' => 'Kelompok Uji']);
        $category = Category::create(['name' => 'Makanan', 'is_active' => true]);
        $product = $this->product($admin, $category, $group, 'active');

        $response = $this->actingAs($admin)->get(route('admin.products.edit', $product->id));

        $response->assertOk()
            ->assertSee('formaction="'.route('admin.products.preview').'"', false)
            ->assertSee('formmethod="POST"', false);
    }

    public function test_super_admin_can_download_sql_backup(): void
    {
        Storage::fake('local');

        $admin = $this->superAdmin();
        $group = BusinessGroup::create(['name' => 'Kelompok Uji']);
        $category = Category::create(['name' => 'Makanan', 'is_active' => true]);
        $this->product($admin, $category, $group, 'active');

        $response = $this->actingAs($admin)->get(route('admin.backup.download'));

        if ($response->isRedirect()) {
            $this->fail('Backup gagal dibuat: '.(string) $response->getSession()->get('error'));
        }

        $response->assertOk();
        $this->assertStringContainsString('attachment;', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.sql', (string) $response->headers->get('Content-Disposition'));

        $file = $response->baseResponse->getFile();
        $sql = file_get_contents($file->getPathname());

        $this->assertStringContainsString('CREATE TABLE', $sql);
        $this->assertStringContainsString('INSERT INTO `products`', $sql);
        $this->assertStringContainsString('Kelompok Uji', $sql);
    }

    public function test_operator_cannot_download_backup(): void
    {
        Storage::fake('local');

        $operator = $this->operator();

        $this->actingAs($operator)->get(route('admin.backup.download'))->assertForbidden();

        $this->assertSame([], Storage::disk('local')->allFiles('backups'));
    }

    /** TC-30 | Backup data: file SQL memuat data terbaru */
    public function test_tc30_backup_sql_memuat_data_terbaru(): void
    {
        Storage::fake('local');

        $admin = $this->superAdmin();
        $group = BusinessGroup::create(['name' => 'Kelompok Backup TC30']);
        $category = Category::create(['name' => 'Kerajinan TC30', 'is_active' => true]);

        $product = $this->product($admin, $category, $group, 'active');
        $product->update(['name' => 'Produk Terbaru TC30']);

        // Statistik terbaru juga harus ikut ter-dump.
        ProductView::create(['product_id' => $product->id, 'viewed_at' => now()]);
        PurchaseClick::create([
            'product_id' => $product->id,
            'channel' => 'whatsapp',
            'clicked_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.backup.download'));

        if ($response->isRedirect()) {
            $this->fail('Backup gagal dibuat: '.(string) $response->getSession()->get('error'));
        }

        $response->assertOk();
        $this->assertStringContainsString('.sql', (string) $response->headers->get('Content-Disposition'));

        $sql = file_get_contents($response->baseResponse->getFile()->getPathname());

        // Header dump + data terbaru (produk, kelompok, view, klik) ada di berkas.
        $this->assertStringContainsString('-- Backup Database Katalog Lokal', $sql);
        $this->assertStringContainsString('INSERT INTO `products`', $sql);
        $this->assertStringContainsString('Produk Terbaru TC30', $sql);
        $this->assertStringContainsString('Kelompok Backup TC30', $sql);
        $this->assertStringContainsString('INSERT INTO `product_views`', $sql);
        $this->assertStringContainsString('INSERT INTO `purchase_clicks`', $sql);
        $this->assertStringContainsString('Kelompok Backup TC30', $sql);
    }

    /** TC-65 | Password hanya tersimpan sebagai hash dan tidak bocor di response */
    public function test_tc65_password_hanya_tersimpan_sebagai_hash(): void
    {
        $admin = $this->superAdmin();
        $group = BusinessGroup::create(['name' => 'Kelompok Uji TC65']);
        $plain = 'rahasia-uji-tc65';

        $this->actingAs($admin)->post(route('admin.operators.store'), [
            'name' => 'Operator Hash TC65',
            'email' => 'operator.tc65@example.com',
            'password' => $plain,
            'password_confirmation' => $plain,
            'business_group_id' => $group->id,
        ])->assertRedirect(route('admin.operators.index'));

        $operator = User::where('email', 'operator.tc65@example.com')->firstOrFail();

        // Nilai tersimpan bukan plaintext, tetap dapat diverifikasi dengan benar.
        $this->assertNotSame($plain, $operator->password);
        $this->assertTrue(Hash::check($plain, $operator->password));
        $this->assertGreaterThan(40, strlen($operator->password));

        // Plaintext password tidak pernah dirender pada halaman admin/operator.
        $this->actingAs($admin)->get(route('admin.operators.index'))
            ->assertOk()
            ->assertDontSee($plain);
    }

    /** TC-66 | Berkas backup tidak dapat diakses dari web root publik */
    public function test_tc66_berkas_backup_tidak_dapat_diakses_publik(): void
    {
        Storage::fake('local');

        $admin = $this->superAdmin();
        $group = BusinessGroup::create(['name' => 'Kelompok Uji TC66']);
        $category = Category::create(['name' => 'Makanan TC66', 'is_active' => true]);
        $this->product($admin, $category, $group, 'active');

        $response = $this->actingAs($admin)->get(route('admin.backup.download'));

        if ($response->isRedirect()) {
            $this->fail('Backup gagal dibuat: '.(string) $response->getSession()->get('error'));
        }

        $response->assertOk();

        $path = $response->baseResponse->getFile()->getPathname();

        // Berkas dump ditulis pada disk `local`, bukan di dalam public/.
        $this->assertStringStartsWith(Storage::disk('local')->path('backups'), $path);
        $this->assertStringNotContainsString(DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR, $path);
        $this->assertDirectoryDoesNotExist(public_path('backups'));

        // Route `storage.local` hanya melayani berkas dengan signed URL; tanpa
        // signature request ditolak (403 di luar production, 404 di production).
        $publicAttempt = $this->get('/storage/backups/'.basename($path));
        $this->assertContains($publicAttempt->getStatusCode(), [403, 404]);
        $publicAttempt->assertDontSee('INSERT INTO `products`', false);

        $this->assertStringContainsString('CREATE TABLE', (string) file_get_contents($path));
    }

    /** TC-67 | Pengarsipan tidak menghapus histori view maupun klik */
    public function test_tc67_arsip_mempertahankan_histori(): void
    {
        $admin = $this->superAdmin();
        $group = BusinessGroup::create(['name' => 'Kelompok Uji TC67']);
        $category = Category::create(['name' => 'Makanan TC67', 'is_active' => true]);
        $product = $this->product($admin, $category, $group, 'active');

        ProductView::create(['product_id' => $product->id, 'viewed_at' => now()]);
        ProductView::create(['product_id' => $product->id, 'viewed_at' => now()]);
        PurchaseClick::create([
            'product_id' => $product->id,
            'channel' => 'whatsapp',
            'clicked_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.products.archive', $product->id))
            ->assertRedirect(route('admin.products.index'));

        $this->assertSame(Product::STATUS_ARCHIVED, $product->fresh()->status);

        // Histori tetap utuh setelah produk diarsipkan.
        $this->assertSame(2, ProductView::where('product_id', $product->id)->count());
        $this->assertSame(1, PurchaseClick::where('product_id', $product->id)->count());

        // Produk arsip hilang dari publik dan tidak menambah event baru.
        $this->get('/produk/'.$product->slug)->assertNotFound();
        $this->get('/produk/'.$product->slug.'/beli/whatsapp')->assertNotFound();

        $this->assertSame(2, ProductView::where('product_id', $product->id)->count());
        $this->assertSame(1, PurchaseClick::where('product_id', $product->id)->count());
    }
}
