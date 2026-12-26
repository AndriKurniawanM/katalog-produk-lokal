<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>413 - Ukuran Unggahan Terlalu Besar - Katalog Lokal</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
               background: #FCF8F8; color: #1F2937; font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; padding: 24px; box-sizing: border-box; }
        .card { background: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 16px; max-width: 560px; width: 100%;
                padding: 32px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06); box-sizing: border-box; }
        .badge { display: inline-block; background: #FAF1F2; color: #7B1F2B; border: 1px solid #E9C6CA;
                 font-size: 12px; font-weight: 700; letter-spacing: 0.08em; padding: 4px 10px; border-radius: 999px; }
        h1 { color: #7B1F2B; font-size: 24px; line-height: 1.25; margin: 16px 0 8px; }
        p { font-size: 14px; line-height: 1.6; color: #4B5563; margin: 0 0 12px; }
        ul { font-size: 14px; line-height: 1.6; color: #4B5563; margin: 0 0 20px; padding-left: 20px; }
        li { margin-bottom: 4px; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 24px; }
        button, a.btn { display: inline-block; font-size: 13px; font-weight: 600; padding: 10px 18px; border-radius: 8px;
                        text-decoration: none; cursor: pointer; font-family: inherit; }
        .primary { background: #7B1F2B; color: #FFFFFF; border: 1px solid #7B1F2B; }
        .secondary { background: #FFFFFF; color: #7B1F2B; border: 1px solid #7B1F2B; }
        .note { font-size: 12px; color: #9CA3AF; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">413 &middot; CONTENT TOO LARGE</span>
        <h1>Ukuran Unggahan Terlalu Besar</h1>
        <p>
            Berkas yang dikirim melebihi batas yang diizinkan server, sehingga permintaan ditolak
            sebelum diproses. Foto produk dibatasi <strong>maksimal 5 MB</strong>.
        </p>
        <p>Yang dapat dilakukan:</p>
        <ul>
            <li>Perkecil atau kompres foto (mis. perkecil dimensi menjadi &plusmn;1600 px) hingga di bawah 5 MB.</li>
            <li>Gunakan format JPG, JPEG, PNG, atau WEBP.</li>
            <li>Kirim ulang form; isian yang belum tersimpan perlu diisi kembali.</li>
        </ul>
        <div class="actions">
            <button type="button" class="primary" onclick="window.history.back()">Kembali ke Halaman Sebelumnya</button>
            <a class="btn secondary" href="{{ url('/admin/products') }}">Buka Daftar Produk</a>
        </div>
        <p class="note">Kode kesalahan: 413. Bila tetap terjadi, hubungi pengelola server.</p>
    </div>
</body>
</html>
