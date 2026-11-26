# User Flow

## 1. Flow pemain

```mermaid
flowchart TD
    A[Landing page] --> B[Game Queen's Blood]
    B --> C{Pilih mode}
    C --> D[Play vs Bot]
    C --> E[Online - Coming Soon]
    D --> F[Deck Builder]
    F --> G[Pilih 15 kartu]
    G --> H[Pilih difficulty]
    H --> I[Mulai match]
    I --> J[Draw 5 kartu awal]
    J --> K{Mulligan?}
    K -- Ya --> L[Pilih maksimal 5 kartu untuk diganti]
    L --> M[Kartu kembali ke draw pool, shuffle, draw pengganti]
    M --> N[Hand 5 kartu]
    K -- Tidak --> N
    N --> O[Gameplay turn-based]
    O --> P{Match selesai?}
    P -- Tidak --> O
    P -- Ya --> Q[Hasil dan skor]
    Q --> R{Login?}
    R -- Ya --> S[Simpan/lihat riwayat]
    R -- Tidak --> T[Hasil sementara]
```

## 2. Flow deck builder
1. Tampilkan card pool yang unlocked.
2. Pemain menambahkan/menghapus kartu dari deck melalui form.
3. PHP menghitung jumlah kartu yang dipilih.
4. Pemain tidak dapat memulai match sebelum deck berisi tepat 15 kartu.
5. Simpan deck untuk akun login; guest menggunakan penyimpanan sementara sesuai implementasi.

## 3. Flow match
- New Match membuat record match, board, deck match, hand, dan draw pile.
- Opening hand berisi 5 kartu.
- Mulligan opsional, maksimal 5 kartu.
- Kartu yang di-mulligan dikembalikan ke draw pool dan diacak; draw pengganti menjaga hand 5 kartu.
- Pemain melakukan aksi melalui POST.
- Server memvalidasi dan memperbarui database.
- Bot menjalankan aksi sesuai difficulty.
- Setelah match selesai, simpan hasil dan tampilkan summary.

## 4. Flow login dan riwayat
- Pengunjung dapat memilih Login/Register.
- Setelah login, match baru dikaitkan dengan user.
- Halaman History menampilkan match milik akun tersebut saja.
- Guest match tidak otomatis menjadi riwayat akun kecuali fitur migrasi guest history ditambahkan.

## 5. Flow online
- Tombol Online membuka halaman Coming Soon.
- Tidak membuat match online dan tidak menyimulasikan koneksi multiplayer.
