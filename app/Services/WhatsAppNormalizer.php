<?php

namespace App\Services;

class WhatsAppNormalizer
{
    /**
     * Normalisasi nomor telepon WhatsApp ke format standar 628... (11-14 digit).
     * Sesuai SRS v1.4 §5.2 dan BR-06.
     *
     * @param  string|null  $raw
     * @return string|null Mengembalikan nomor ternormalisasi (628...) atau null jika tidak valid
     */
    public static function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $raw = trim($raw);

        // Hanya menerima angka dan pemisah umum (+, spasi, tanda kurung, titik, strip)
        if ($raw === '' || ! preg_match('/^\+?[0-9\s().-]+$/', $raw)) {
            return null;
        }

        // Hapus semua karakter non-digit
        $phone = preg_replace('/\D+/', '', $raw);

        // Ubah awalan 0 menjadi 62
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }

        // Validasi format akhir wajib 628... dengan total panjang 11 sampai 14 digit
        if (! preg_match('/^628[1-9][0-9]{7,10}$/', $phone)) {
            return null;
        }

        return $phone;
    }
}
