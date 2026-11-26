# Operasional Crewing

## Data awal untuk hosting

Seeder bawaan membuat satu contoh untuk setiap jenis master dan data operasional, satu akun untuk setiap role, serta seluruh hak akses. Akun bawaan: Super Admin (`admin@crewing.test`, dapat diganti melalui konfigurasi), Staff Crewing (`crewing@crewing.test`), Staff Payroll (`payroll@crewing.test`), Staff Travel (`travel@crewing.test`), Manager (`manager@crewing.test`), dan Crew Operator (`operator@crewing.test`). Fleet contoh dipimpin Manager dan kapal contoh dipegang Crew Operator. Contoh meliputi crew, kapal, fleet, penempatan, kontrak, payroll, training, dan perjalanan beserta detailnya. Blacklist contoh berupa riwayat yang sudah dicabut. Dokumen contoh belum diverifikasi dan tidak menyertakan file asli. Matrix sertifikat hanya contoh pengisian; lengkapi master dan persyaratan operasional sebelum dipakai.

Pada `.env` hosting, atur `SEED_ADMIN_EMAIL` dan `SEED_ADMIN_PASSWORD` untuk admin awal, serta `SEED_USER_PASSWORD` untuk password awal lima akun lainnya (bawaan: `password`). Atur `SEED_DEMO=true` agar contoh operasional dibuat. Gunakan `SEED_DEMO=false` bila hanya memerlukan akun tiap role, pengaturan perusahaan, dan satu contoh per direktori. Seeder menggunakan konfigurasi Laravel sehingga opsi ini juga bekerja setelah `config:cache`.

Untuk database hosting baru/kosong:

```text
php artisan migrate --force
php artisan db:seed --force
```

Seeder dapat diulang tanpa menggandakan contoh atau mengembalikan password pengguna yang sudah diubah. Seeder tidak menghapus data yang sudah ada; untuk database berisi demo lama, buat backup sebelum melakukan reset. Data skenario pengujian yang lebih banyak berada di `tests/Fixtures/Seeders` dan tidak dipanggil oleh seeder aplikasi. Seeder aplikasi tidak memerlukan Faker sehingga dapat berjalan setelah `composer install --no-dev`.

## Berkas sensitif

Dokumen, sertifikat, medical, kontrak, CV pelamar, tiket, dan visa baru disimpan di `storage/app/private-documents`. Pembacaan melalui `/files/{type}/{id}` memerlukan login aktif dan izin modul. Logo perusahaan dan foto profil tetap menggunakan disk publik.

Untuk pemasangan atau pembaruan server lain:

1. Hentikan sementara perubahan data dan buat backup dengan `php artisan crewing:backup`.
2. Jalankan `php artisan migrate --force`.
3. Periksa `php artisan crewing:secure-files --dry-run`, lalu jalankan `php artisan crewing:secure-files`.
4. Perintah tersebut menyalin berkas sensitif lama, mencocokkan SHA-256, lalu menghapus salinan publik yang cocok. Foto dan logo tidak dipindahkan. Proses dapat diulang. Referensi berkas yang hilang dilaporkan dan tidak dihapus dari database.

Pastikan document root web server menunjuk ke direktori `public`, dan direktori `storage/app` tidak diekspos oleh web server.

## Verifikasi dan sign on

Manager dan Super Admin memiliki izin verifikasi. Admin dapat memberikan `crews.verify` kepada petugas pemeriksa lain melalui Role & Hak Akses. Izin mengedit crew tidak otomatis memberi izin verifikasi.

Buka **Crew → Verifikasi Dokumen**. Periksa berkas atau sumber dokumen asli, kemudian buka profil crew dan pilih **Periksa** pada tab Dokumen, Sertifikat, atau Medical. Penolakan memerlukan alasan. Jika file belum diunggah, catatan dasar pemeriksaan wajib diisi. Riwayat pemeriksaan mencatat petugas, waktu, keputusan, dan snapshot data.

Data lama tetap berstatus **Belum diperiksa**; aplikasi tidak menganggapnya otomatis sah. Perubahan data atau penggantian file mengembalikan status ke **Belum diperiksa**. Halaman lama ditolak jika data sudah berubah sebelum keputusan pemeriksaan disimpan.

Saat sign on, aplikasi memuat ulang dan mengunci penempatan, crew, dan dokumen yang diperiksa. Kontrak wajib tersedia. Kelayakan diperiksa kembali sampai akhir kontrak yang dihitung dari tanggal sign on aktual, termasuk blacklist, penempatan aktif lain, masa berlaku, medical, serta verifikasi dokumen/sertifikat/medical. Kegagalan tidak mengubah status menjadi onboard.

## Backup dan pemulihan

Jalankan:

```text
php artisan crewing:backup
```

Arsip ZIP menggunakan AES-256 dan disimpan di `storage/app/backups`, di luar folder publik. Arsip berisi database dan berkas pada disk publik serta privat. Setiap arsip diperiksa ulang terhadap checksum database dan seluruh file. Cache, lock, dan sesi dikosongkan dalam snapshot agar pemulihan tidak menghidupkan sesi atau lock lama. Backup hanya mencakup database aplikasi yang sedang digunakan.

Kunci enkripsi menggunakan `BACKUP_PASSWORD` jika diatur; jika tidak, menggunakan `APP_KEY`. **Simpan kunci tersebut secara terpisah dan aman. Arsip tidak dapat dipulihkan tanpa kunci yang sama.** Konfigurasi `.env` dan kode aplikasi tidak dimasukkan ke dalam arsip. Simpan juga versi kode/migrasi dan salinan konfigurasi rahasia secara terpisah.

Periksa arsip tanpa mengubah data:

```text
php artisan crewing:restore crewing-YYYYMMDD-HHMMSS-xxxxxxxx.zip --check-only
```

Pemeriksaan mencakup dekripsi, checksum, dan kecocokan tabel serta kolom. Pemulihan memerlukan versi migrasi yang sesuai. Arsip yang dibuat sebelum perubahan struktur perlu dipulihkan menggunakan versi aplikasi yang sesuai dengannya.

Pemulihan mengganti seluruh isi database. Hentikan scheduler/queue worker serta akses penulisan lain, buat salinan keadaan saat ini, lalu jalankan dalam maintenance:

```text
php artisan down
php artisan crewing:restore NAMA-ARSIP.zip --confirm-database=NAMA_DATABASE_TUJUAN
php artisan up
```

Gunakan nama database tujuan yang tepat. Tanpa konfirmasi dan maintenance, perintah menolak pemulihan. Berkas yang tercantum dalam snapshot dipulihkan; berkas tambahan yang tidak tercantum tidak dihapus. Pengujian otomatis melakukan pemulihan database dan berkas di lingkungan test, termasuk penolakan kunci salah dan arsip rusak.

Backup lokal belum melindungi dari kehilangan seluruh server. Salin arsip terenkripsi secara berkala ke media/server terpisah, simpan kunci terpisah, atur retensi sesuai kapasitas, dan lakukan latihan pemulihan berkala di lingkungan terisolasi.

## Scheduler dan email

Scheduler menjalankan heartbeat setiap menit, backup setiap 01:00, serta pengingat kedaluwarsa setiap 07:00 mengikuti zona waktu aplikasi.

Linux: pasang cron yang menjalankan `php artisan schedule:run` setiap menit dari direktori proyek. Windows: gunakan Task Scheduler untuk menjalankan `php.exe` dengan argumen `artisan schedule:run`, direktori kerja proyek, berulang setiap menit. Untuk pengembangan lokal, `php artisan schedule:work` harus tetap berjalan.

Konfigurasikan transport email nyata (`MAIL_MAILER`, host, port, kredensial, dan pengirim) pada server. Isi penerima pada **Pengaturan Perusahaan**. Mode `log` atau `array` tidak dianggap pengiriman nyata. Jangan menaruh kredensial pada repository.

Periksa data tanpa mengirim email:

```text
php artisan crewing:expiry-reminder --dry-run
```

Perintah tanpa `--dry-run` melakukan pengiriman nyata ke penerima terkonfigurasi. Kegagalan atau konfigurasi yang belum siap dicatat sebagai gagal; sukses berarti layanan email menerima pengiriman, bukan konfirmasi email sudah dibaca. Hasil dry run tidak dicatat sebagai keberhasilan pengiriman.

Buka **Pengaturan Perusahaan → Kesehatan Sistem** untuk memantau backup, heartbeat scheduler, dan riwayat pengingat. Scheduler tanpa heartbeat lima menit terakhir ditandai belum terdeteksi. Backup tanpa keberhasilan dalam 36 jam ditandai perlu perhatian. Halaman ini tidak menampilkan kredensial.
