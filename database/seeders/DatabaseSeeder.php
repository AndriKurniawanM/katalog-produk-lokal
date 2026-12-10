<?php

namespace Database\Seeders;

use App\Models\BusinessGroup;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database secara idempotent.
     * Sesuai SRS v1.4 §4.2, BR-15, dan kebutuhan pengujian dosen.
     */
    public function run(): void
    {
        // 1. Kategori Awal Wajib (SRS §4.2: Makanan, Minuman, Kerajinan, Pertanian, Lainnya)
        $defaultCategories = ['Makanan', 'Minuman', 'Kerajinan', 'Pertanian', 'Lainnya'];
        $categories = [];
        foreach ($defaultCategories as $catName) {
            $categories[$catName] = Category::firstOrCreate(
                ['name' => $catName],
                ['is_active' => true]
            );
        }

        // 2. Kelompok Usaha Contoh
        // $operatorGroup adalah kelompok usaha pemilik akun operator di bawah.
        // Seluruh produk contoh di-assign ke kelompok ini agar lolos filter BR-04
        // (operator hanya melihat produk dengan business_group_id yang sama).
        $operatorGroup = BusinessGroup::firstOrCreate(
            ['name' => 'KWT Melati Mandiri'],
            [
                'description' => 'Kelompok Wanita Tani pengolah makanan dan kerajinan lokal berkualitas.',
                'contact' => '081234567890',
                'address' => 'Desa Sukamaju No. 12, Jawa Timur',
            ]
        );

        // Kelompok usaha kedua dipertahankan agar Super Admin tetap bisa
        // mendemokan pengelolaan lintas kelompok usaha.
        BusinessGroup::firstOrCreate(
            ['name' => 'Koperasi Pengrajin Bambu'],
            [
                'description' => 'Pengrajin perabot dan anyaman bambu ramah lingkungan.',
                'contact' => '082198765432',
                'address' => 'Dusun Krajan RT 02/01, Jawa Barat',
            ]
        );

        // 3. Akun Pengguna (Super Admin & Operator)
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@kataloglokal.id'],
            [
                'name' => 'Super Administrator',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $superAdmin->role = 'super_admin';
        $superAdmin->is_active = true;
        $superAdmin->business_group_id = null; // Nullable untuk Super Admin
        $superAdmin->save();

        $operator = User::firstOrCreate(
            ['email' => 'operator@kataloglokal.id'],
            [
                'name' => 'Siti Operator KWT',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $operator->role = 'operator';
        $operator->is_active = true;
        // BR-04: akun operator WAJIB terikat ke kelompok usaha yang sama
        // dengan produk yang akan dikelolanya di dashboard admin.
        $operator->business_group_id = $operatorGroup->id;
        $operator->save();

        // 4. Produk Contoh untuk Pengujian Langsung Tampilan
        $sampleProducts = [
            [
                'name' => 'Keripik Singkong Balado Renyah',
                'category_id' => $categories['Makanan']->id,
                'business_group_id' => $operatorGroup->id,
                'created_by' => $operator->id,
                'price' => 15000,
                'description' => 'Keripik singkong olahan renyah dengan bumbu balado khas tanpa bahan pengawet.',
                // Foto placeholder publik agar katalog tidak kosong saat demo.
                'image' => 'https://placehold.co/600x400/7B1F2B/FFFFFF?text=Keripik+Singkong+Balado',
                'whatsapp_number' => '6281234567890',
                'shopee_url' => 'https://shopee.co.id/keripik-singkong-balado',
                'status' => 'active',
                'featured' => true,
            ],
            [
                'name' => 'Sirup Jahe Merah Alami',
                'category_id' => $categories['Minuman']->id,
                'business_group_id' => $operatorGroup->id,
                'created_by' => $operator->id,
                'price' => 25000,
                'description' => 'Minuman herbal jahe merah berkhasiat menghangatkan tubuh dan menjaga imunitas.',
                'image' => 'https://placehold.co/600x400/7B1F2B/FFFFFF?text=Sirup+Jahe+Merah',
                'whatsapp_number' => '6281234567890',
                'shopee_url' => null,
                'status' => 'active',
                'featured' => true,
            ],
            [
                'name' => 'Tas Anyaman Bambu Tradisional',
                'category_id' => $categories['Kerajinan']->id,
                'business_group_id' => $operatorGroup->id,
                'created_by' => $superAdmin->id,
                'price' => 65000,
                'description' => 'Tas jinjing etnik ramah lingkungan dibuat dengan tangan oleh perajin lokal.',
                'image' => 'https://placehold.co/600x400/7B1F2B/FFFFFF?text=Tas+Anyaman+Bambu',
                'whatsapp_number' => null,
                'shopee_url' => 'https://shopee.co.id/tas-anyaman-bambu',
                'status' => 'active',
                'featured' => false,
            ],
            [
                'name' => 'Beras Organik Pandan Wangi 5kg',
                'category_id' => $categories['Pertanian']->id,
                'business_group_id' => $operatorGroup->id,
                'created_by' => $operator->id,
                'price' => 85000,
                'description' => 'Beras pulen harum bebas pestisida langsung dari sawah petani lokal.',
                'image' => 'https://placehold.co/600x400/7B1F2B/FFFFFF?text=Beras+Organik',
                'whatsapp_number' => '6281234567890',
                'shopee_url' => 'https://shopee.co.id/beras-organik-5kg',
                'status' => 'draft',
                'featured' => false,
            ],
        ];

        foreach ($sampleProducts as $pData) {
            $product = Product::firstOrNew(['name' => $pData['name']]);

            if (! $product->exists) {
                $product->created_by = $pData['created_by'];
                $product->slug = Str::slug($pData['name']) . '-' . Str::random(6);
            }

            // Selalu sinkronkan kelompok usaha produk contoh dengan kelompok usaha
            // operator (BR-04). Ini sekaligus memperbaiki data lama yang kelompoknya
            // berbeda atau masih NULL sehingga tidak muncul di dashboard operator.
            $product->business_group_id = $pData['business_group_id'];

            // Field lain diisi ulang agar data demo selalu konsisten saat seeder dijalankan.
            $product->fill($pData);
            $product->save();
        }
    }
}
