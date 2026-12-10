<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    /**
     * Pre-authorization check sebelum method spesifik dijalankan.
     *
     * SRS BR-13: Tidak ada hard delete pada aplikasi, hanya pengarsipan (status Arsip).
     * Jika ability adalah 'delete' atau 'forceDelete', SELALU kembalikan false.
     * Jika user adalah super_admin, berikan hak penuh untuk ability lainnya.
     */
    public function before(User $user, string $ability): ?bool
    {
        if (in_array($ability, ['delete', 'forceDelete'], true)) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return null;
    }

    /**
     * Menentukan apakah pengguna dapat melihat daftar produk.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Menentukan apakah pengguna dapat melihat detail produk tertentu.
     */
    public function view(User $user, Product $product): bool
    {
        // Operator hanya dapat melihat produk kelompok usahanya sendiri (SRS BR-04)
        return (int) $product->business_group_id === (int) $user->business_group_id;
    }

    /**
     * Menentukan apakah pengguna dapat membuat produk baru.
     */
    public function create(User $user): bool
    {
        // Operator wajib terikat pada kelompok usaha valid (SRS BR-04, BR-16)
        return ! empty($user->business_group_id);
    }

    /**
     * Menentukan apakah pengguna dapat mengubah produk.
     */
    public function update(User $user, Product $product): bool
    {
        // Operator HANYA boleh mengelola produk jika kelompok usaha cocok (SRS BR-04)
        return (int) $product->business_group_id === (int) $user->business_group_id;
    }

    /**
     * Menentukan apakah pengguna dapat mengarsipkan produk.
     */
    public function archive(User $user, Product $product): bool
    {
        // Operator HANYA boleh mengarsipkan produk jika kelompok usaha cocok (SRS BR-04)
        return (int) $product->business_group_id === (int) $user->business_group_id;
    }

    /**
     * Menentukan apakah pengguna dapat membuat/melihat QR Code produk (SRS FR-13).
     *
     * Operator hanya untuk produk kelompok usahanya sendiri (BR-04);
     * Super Admin memperoleh akses penuh melalui `before()`.
     */
    public function qr(User $user, Product $product): bool
    {
        return (int) $product->business_group_id === (int) $user->business_group_id;
    }

    /**
     * Menentukan apakah produk dapat dihapus secara permanen.
     * Selalu ditolak demi menjaga riwayat statistik (SRS BR-13, D-17).
     */
    public function delete(User $user, Product $product): bool
    {
        return false;
    }

    /**
     * Menentukan apakah produk dapat dipulihkan.
     */
    public function restore(User $user, Product $product): bool
    {
        return false;
    }

    /**
     * Menentukan apakah produk dapat dihapus paksa.
     */
    public function forceDelete(User $user, Product $product): bool
    {
        return false;
    }
}
