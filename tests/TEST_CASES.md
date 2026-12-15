# Test Case SIAKAD

**Status awal: SEMUA 'Belum dijalankan'.** Isi kolom Status (Lulus/Gagal) dan Catatan Bug setelah pengujian manual di XAMPP.

| ID | Area | Langkah | Hasil diharapkan | Status | Catatan Bug |
|---|---|---|---|---|---|
| TC-01 | Login & Akses | Login mhs01 dengan password benar | Masuk ke dashboard mahasiswa | Belum dijalankan | |
| TC-02 | Login & Akses | Login dengan password salah | Pesan 'Username atau password salah' | Belum dijalankan | |
| TC-03 | Login & Akses | Kirim form login kosong | Pesan wajib diisi | Belum dijalankan | |
| TC-04 | Login & Akses | Login tiap peran (5 akun) | Tiap peran masuk ke dashboard berbeda | Belum dijalankan | |
| TC-05 | Login & Akses | Mahasiswa membuka /admin/master.php langsung | Akses ditolak (403) | Belum dijalankan | |
| TC-06 | Login & Akses | Tanpa login membuka /mahasiswa/krs.php | Diarahkan ke halaman login | Belum dijalankan | |
| TC-07 | Login & Akses | Logout lalu tombol Back browser | Tidak bisa membuka halaman terproteksi | Belum dijalankan | |
| TC-08 | Login & Akses | Kirim POST tanpa token CSRF | Ditolak (419) | Belum dijalankan | |
| TC-09 | Login & Akses | Ganti password dengan password lama salah | Ditolak dengan pesan | Belum dijalankan | |
| TC-10 | Login & Akses | Ganti password valid lalu login ulang | Login dengan password baru; peringatan demo hilang | Belum dijalankan | |
| TC-11 | Data Master | Admin tambah mata kuliah valid | Data tersimpan & tampil | Belum dijalankan | |
| TC-12 | Data Master | Admin tambah MK dengan kode duplikat | Pesan duplikat, data tidak tersimpan | Belum dijalankan | |
| TC-13 | Data Master | Admin ubah ruangan | Perubahan tersimpan | Belum dijalankan | |
| TC-14 | Data Master | Admin hapus data yang dipakai relasi | Pesan gagal, data tetap ada | Belum dijalankan | |
| TC-15 | Data Master | Admin tambah akun pengguna baru | Password tersimpan sebagai hash | Belum dijalankan | |
| TC-16 | Data Master | Kaprodi membuka Data Master | Tampil tanpa tombol tambah/ubah/hapus | Belum dijalankan | |
| TC-17 | Data Master | Kaprodi POST langsung ke master.php | Ditolak (403) | Belum dijalankan | |
| TC-18 | Data Master | Aktifkan tahun akademik baru | Hanya satu tahun akademik aktif | Belum dijalankan | |
| TC-19 | KRS | Mahasiswa memilih MK yang memenuhi syarat | MK masuk KRS, total SKS bertambah | Belum dijalankan | |
| TC-20 | KRS | Pilih MK melebihi batas SKS (set batas kecil di pengaturan) | Ditolak dengan pesan batas SKS | Belum dijalankan | |
| TC-21 | KRS | mhs01 memilih TI302 (prasyarat TI202 min B, nilai C) | Ditolak, pesan prasyarat belum terpenuhi | Belum dijalankan | |
| TC-22 | KRS | Pilih MK yang sudah lulus | Ditolak | Belum dijalankan | |
| TC-23 | KRS | Pilih TI301 lalu TI302 (jadwal bentrok Senin) | Ditolak + notifikasi muncul di dashboard | Belum dijalankan | |
| TC-24 | KRS | Ajukan KRS kosong | Ditolak | Belum dijalankan | |
| TC-25 | KRS | Ajukan KRS berisi MK | Status berubah menjadi diajukan | Belum dijalankan | |
| TC-26 | KRS | Ubah KRS setelah diajukan | Ditolak, KRS terkunci | Belum dijalankan | |
| TC-27 | Prasyarat | Informasi prasyarat pada daftar kelas | Prasyarat & status terpenuhi/belum tampil | Belum dijalankan | |
| TC-28 | Jadwal | Admin tambah jadwal tanpa konflik | Tersimpan | Belum dijalankan | |
| TC-29 | Jadwal | Jadwal dosen sama, jam beririsan | Ditolak: bentrok dosen | Belum dijalankan | |
| TC-30 | Jadwal | Ruangan sama, jam beririsan | Ditolak: bentrok ruangan | Belum dijalankan | |
| TC-31 | Jadwal | Jam selesai <= jam mulai | Ditolak validasi | Belum dijalankan | |
| TC-32 | Jadwal | Jadwal bentrok dengan MK lain milik mahasiswa terdaftar | Ditolak + notifikasi ke mahasiswa | Belum dijalankan | |
| TC-33 | Nilai | Dosen input nilai kelas yang diampu | Nilai & huruf tersimpan | Belum dijalankan | |
| TC-34 | Nilai | Dosen membuka kelas yang bukan miliknya (ubah parameter URL) | Ditolak/tidak tampil | Belum dijalankan | |
| TC-35 | Nilai | Input nilai 101 atau 'abc' | Ditolak, tidak ada yang tersimpan | Belum dijalankan | |
| TC-36 | IPS/IPK | Hitung IPS mhs01 TA 2025/2026 Ganjil | 3,50 | Belum dijalankan | |
| TC-37 | IPS/IPK | Hitung IPK mhs01 | 3,00 (A,B,B,C masing-masing 3 SKS) | Belum dijalankan | |
| TC-38 | IPS/IPK | php tests/unit_test.php | Semua LULUS | Belum dijalankan | |
| TC-39 | KHS | Mahasiswa buka Nilai & KHS | Nilai, IPS, IPK per semester tampil | Belum dijalankan | |
| TC-40 | KHS | Cetak KHS lalu Simpan sebagai PDF | PDF berisi data benar | Belum dijalankan | |
| TC-41 | KHS | Buka khs_cetak.php dengan ta milik orang lain/tidak ada | 404 | Belum dijalankan | |
| TC-42 | Persetujuan PA | Dosen PA menyetujui KRS dengan komentar | Status disetujui, mahasiswa melihat komentar | Belum dijalankan | |
| TC-43 | Persetujuan PA | Dosen PA menolak tanpa komentar | Ditolak validasi | Belum dijalankan | |
| TC-44 | Persetujuan PA | Dosen PA memproses KRS mahasiswa non-bimbingan | Ditolak | Belum dijalankan | |
| TC-45 | Import CSV | Import tests/sample_csv/mahasiswa.csv | 2 berhasil; 3 gagal (duplikat, prodi, angkatan) | Belum dijalankan | |
| TC-46 | Import CSV | Import tests/sample_csv/mata_kuliah.csv | 2 berhasil; 2 gagal | Belum dijalankan | |
| TC-47 | Import CSV | Unggah berkas bukan .csv / header salah | Ditolak dengan pesan | Belum dijalankan | |
| TC-48 | Audit Log | Ubah nilai yang sudah ada | Audit mencatat pengguna, waktu, nilai sebelum & sesudah | Belum dijalankan | |
| TC-49 | Audit Log | Ubah data master | Tercatat di audit log | Belum dijalankan | |
| TC-50 | Peringatan Dini | Buka dashboard peringatan Kaprodi | M0001 & M0002 ditandai sesuai data demo | Belum dijalankan | |
| TC-51 | Kaprodi | Dashboard Kaprodi | Grafik kehadiran, kelas tanpa aktivitas tampil | Belum dijalankan | |
