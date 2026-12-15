# SIAKAD - Sistem Informasi Akademik Terintegrasi (Proyek RPL)

PHP 8 + MySQL 8 (PDO) + Bootstrap 5. Berjalan lokal di XAMPP. **Seluruh data bersifat demonstrasi (fiktif).**
Aturan akademik (batas SKS, bobot nilai, ambang peringatan) berlabel `[CONTOH]` di tabel `pengaturan`/`bobot_nilai` dan **belum dikonfirmasi kebijakan kampus**.

## Instalasi
1. Salin folder `siakad` ke `C:\xampp\htdocs\siakad` (nama folder lain? ubah `BASE_URL` di `config/config.php`).
2. Buka XAMPP Control Panel, Start **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin` > tab **Impor** > pilih `database/siakad.sql` > Kirim (database `siakad` dibuat otomatis).
4. Jika MySQL memakai password, ubah `DB_USER`/`DB_PASS` di `config/config.php`.
5. Buka `http://localhost/siakad` di Google Chrome.

## Akun demo (password semua: `Demo#12345`, WAJIB diganti setelah login - menu "Ganti Password")
| Peran | Username |
|---|---|
| Mahasiswa | mhs01 |
| Dosen | dosen01 |
| Dosen PA | dosenpa01 |
| Admin Akademik | admin01 |
| Kaprodi | kaprodi01 |

## Fitur
Login/logout & hak akses 5 peran; master data (CRUD, admin) dengan mode lihat untuk Kaprodi; KRS online (batas SKS, prasyarat, kuota, bentrok jadwal);
penjadwalan (bentrok dosen/ruangan/mahasiswa); input nilai, IPS, IPK, KHS cetak/simpan PDF (lewat dialog cetak browser);
persetujuan KRS Dosen PA; peringatan dini; import CSV; audit log (nilai sebelum/sesudah); notifikasi konflik jadwal; dashboard Kaprodi (kehadiran, kelas tanpa aktivitas, riwayat perubahan).

## Keterbatasan yang diketahui
- Integrasi WhatsApp resmi Prodi **belum ada** (pengembangan lanjutan).
- Data kehadiran hanya data demo; belum ada layar input kehadiran. Grafik muncul bila tabel `data_kehadiran` terisi.
- IPK menghitung semua nilai tercatat (belum ada aturan perbaikan/ulang nilai). Pengaturan dasar diubah lewat phpMyAdmin.
- Folder `uploads/` dicadangkan; import CSV memproses berkas sementara tanpa menyimpannya.
- Kode **belum pernah dijalankan** oleh pembuatnya (lingkungan tanpa PHP). Lihat `tests/TEST_CASES.md`.

## Kesalahan umum
- *Koneksi database gagal*: MySQL belum aktif / password salah di `config/config.php` / SQL belum diimpor.
- *Halaman 404 atau CSS hilang*: `BASE_URL` tidak sama dengan nama folder di htdocs.
- *Import SQL gagal*: pastikan MySQL 8; impor ulang aman (tabel di-drop lebih dulu).
- *Layar putih*: aktifkan `display_errors` di php.ini untuk melihat pesan error, lalu laporkan.
- Uji fungsi hitung: `php tests/unit_test.php` (dari folder XAMPP: `C:\xampp\php\php.exe tests\unit_test.php`).
