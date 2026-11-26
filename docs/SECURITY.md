# Security Checklist

## Input dan database
- Gunakan PDO prepared statements.
- Validasi semua ID sebagai integer positif.
- Validasi `row_pos` 0–2 dan `col_pos` 0–4.
- Validasi rank 1–3, power non-negatif, dan pattern hanya berisi koordinat yang diizinkan.
- Jangan mempercayai `owner`, `turn`, `power`, atau `rank_req` dari form; ambil dari database.

## Form dan request
- Semua perubahan state menggunakan POST.
- Implementasikan CSRF token pada form New Game, placement, Pass, CRUD, dan delete.
- Terapkan POST-Redirect-GET.
- Cegah double submission dengan validasi status dan transaksi.

## Output
- Escape output dengan `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')`.
- Jangan memasukkan data user/database langsung ke HTML tanpa escaping.

## Upload gambar
- Batasi ekstensi dan MIME (misalnya PNG, JPG, WEBP).
- Validasi ukuran file.
- Buat nama file unik dari server; jangan gunakan nama asli sebagai path.
- Simpan hanya file gambar.
- Jangan izinkan upload PHP/script.
- Pastikan folder upload tidak mengeksekusi file.
- Jika upload gagal atau kosong, gunakan gambar default.

## Akses admin
- Lindungi semua halaman admin dengan pemeriksaan autentikasi dan role.
- Jangan hanya menyembunyikan link admin dari UI.
- Password gunakan `password_hash()` dan `password_verify()` jika login diimplementasikan.
- Regenerasi session ID setelah login.
