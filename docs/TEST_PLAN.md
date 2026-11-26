# Test Plan

## 1. Setup
- Import `database.sql`.
- Atur koneksi database.
- Jalankan melalui Apache pada XAMPP/Laragon.
- Pastikan folder `assets/cards/` dapat ditulis untuk upload.

## 2. Database dan setup
| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| DB-01 | Import schema | Semua tabel terbentuk |
| DB-02 | Koneksi salah | Error aman, tidak menampilkan password |
| DB-03 | Seed kartu | Kartu contoh tampil di admin |

## 3. Admin CRUD
| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| ADM-01 | Tambah kartu valid | Kartu tersimpan dan muncul di list |
| ADM-02 | Rank di luar 1–3 | Ditolak dengan pesan validasi |
| ADM-03 | Power negatif | Ditolak |
| ADM-04 | Edit kartu | Perubahan tersimpan |
| ADM-05 | Upload gambar valid | File tersimpan dengan nama aman |
| ADM-06 | Upload file bukan gambar | Ditolak |
| ADM-07 | Hapus kartu yang belum dipakai | Terhapus/nonaktif sesuai desain |
| ADM-08 | Hapus kartu yang dipakai match | Diblokir atau soft delete |

## 4. Gameplay
| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| GAME-01 | New Game | Match dan 15 tile dibuat |
| GAME-02 | Setup pawn | Kolom 0 player dan kolom 4 enemy mendapat pawn |
| GAME-03 | Select card di hand | Kartu terpilih, petak valid ditandai |
| GAME-04 | Placement valid | Kartu ditempatkan, hand berubah |
| GAME-05 | Placement pada tile lawan | Ditolak |
| GAME-06 | Placement pada tile berisi kartu | Ditolak |
| GAME-07 | Rank 2 dengan 1 pawn | Ditolak |
| GAME-08 | Pattern target di luar board | Diabaikan tanpa error |
| GAME-09 | Pattern pada tile own kosong | Pawn bertambah maksimal 3 |
| GAME-10 | Pattern mengambil tile enemy kosong | Owner berubah, pawn count tetap |
| GAME-11 | Pattern pada tile berisi kartu | Tile tidak berubah |
| GAME-12 | AI memiliki langkah valid | AI menaruh kartu |
| GAME-13 | AI tidak punya langkah valid | AI Pass |
| GAME-14 | Player Pass | Giliran enemy diproses |
| GAME-15 | Dua Pass berturut-turut | Match selesai |
| GAME-16 | Board penuh | Match selesai |
| GAME-17 | Skor baris tie | Kedua pihak mendapat 0 untuk baris tie |
| GAME-18 | Match selesai | Aksi placement/Pass ditolak |

## 5. Security dan usability
| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| SEC-01 | POST tanpa CSRF token | Ditolak |
| SEC-02 | ID card dimanipulasi | Ditolak jika bukan hand match |
| SEC-03 | XSS pada nama kartu | Ditampilkan sebagai teks |
| SEC-04 | Refresh setelah aksi | Tidak mengulang aksi karena PRG |
| UX-01 | Tidak memilih kartu | Tidak ada petak placement |
| UX-02 | Kartu dipilih | Petak valid mudah dibedakan |
| UX-03 | Layar kecil | Layout tidak merusak konten penting |

## 6. Uji demo
Skenario demo:
1. Buka landing.
2. Mulai match.
3. Pilih kartu rank 1.
4. Tempatkan kartu dan lihat pattern.
5. Lihat AI bergerak.
6. Lakukan Pass.
7. Selesaikan match.
8. Tunjukkan skor akhir.
9. Buka admin dan lakukan create/edit kartu.
