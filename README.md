# OnlineLifeSim

Game simulasi kehidupan berbasis web. Buat karakter dari masa kecil, jalani pilihan setiap tahun, lalu bangun karier, keuangan, aset, dan hubungan hingga generasi berikutnya. README ini menjelaskan cara menjalankan proyek secara lokal dan hal-hal yang perlu disiapkan sebelum memasukkannya ke GitHub.

> **Status:** proyek PHP sederhana untuk dijalankan dengan Apache dan MySQL/MariaDB. Antarmuka game saat ini menggunakan bahasa Inggris.

## Fitur

- Registrasi dan login menggunakan username, email, dan password; Google Sign-In tersedia sebagai opsi.
- Maksimal tiga slot kehidupan untuk setiap akun.
- Simulasi tahunan dengan statistik, pilihan peristiwa, aktivitas, kesehatan, dan catatan riwayat.
- Pendidikan, 18 pilihan karier, pekerjaan, promosi, serta pensiun.
- Hubungan sosial, percintaan, pernikahan, keluarga, adopsi, dan melanjutkan permainan sebagai anak (heir).
- Pembelian dan pengelolaan barang, kendaraan, properti, bisnis, serta hewan peliharaan.
- Tabungan, deposito berjangka, pinjaman, saham, emas, dan mata uang kripto.
- Peristiwa kehidupan yang dibuat OpenRouter (opsional; memerlukan API key).
- Tema terang/gelap yang tersimpan di browser.

## Teknologi

- PHP 8.0 atau lebih baru
- Apache
- MySQL atau MariaDB
- HTML, CSS, dan JavaScript tanpa proses build frontend
- PDO MySQL; ekstensi PHP `mbstring` diperlukan
- Ekstensi PHP `curl` diperlukan untuk peristiwa OpenRouter

Proyek ini tidak menggunakan Composer maupun npm untuk instalasi.

## Menjalankan secara lokal dengan XAMPP

1. Pasang XAMPP yang menyertakan PHP 8.0+, Apache, dan MySQL/MariaDB.
2. Salin atau clone repositori ke folder web, misalnya:

   ```text
   C:\xampp\htdocs\lifesim
   ```

3. Jalankan **Apache** dan **MySQL** melalui XAMPP Control Panel.
4. Buka phpMyAdmin di `http://localhost/phpmyadmin`, pilih **Import**, lalu impor file `database.sql`.
   Skrip tersebut membuat database `onlinelifesim` beserta tabel yang diperlukan.
5. Periksa pengaturan database pada `config.php`. Nilai awal ditujukan untuk konfigurasi XAMPP lokal (`127.0.0.1`, pengguna `root`, tanpa password). Sesuaikan jika konfigurasi MySQL Anda berbeda.
6. Buka `http://localhost/lifesim/`, buat akun, lalu mulai permainan.

Pastikan ekstensi `pdo_mysql` dan `mbstring` aktif di PHP. Untuk menggunakan fitur AI, aktifkan juga `curl`.

## Konfigurasi opsional

### Peristiwa AI dengan OpenRouter

Fitur ini membuat peristiwa kehidupan menggunakan API OpenRouter. Tanpa konfigurasi API key, permainan akan menampilkan error saat perlu membuat peristiwa AI.

1. Buat API key di OpenRouter.
2. Tambahkan environment variable ke konfigurasi Apache XAMPP, biasanya di `C:\xampp\apache\conf\httpd.conf`:

   ```apache
   SetEnv OPENROUTER_API_KEY "isi-api-key-anda"
   ```

3. Restart Apache setelah mengubah konfigurasi.
4. Model bawaan adalah `openai/gpt-4o-mini`. Untuk menggantinya, atur `OPENROUTER_MODEL` sebagai environment variable Apache, misalnya:

   ```apache
   SetEnv OPENROUTER_MODEL "openai/gpt-4o-mini"
   ```

Peristiwa AI pertama dijadwalkan pada tahun pertama kehidupan, lalu setiap dua tahun dalam permainan (tahun 3, 5, dan seterusnya). **Jangan simpan API key di `config.php`, README, atau repositori GitHub.**

### Google Sign-In

Google Sign-In tidak wajib. Untuk mengaktifkannya:

1. Buat OAuth Client ID bertipe **Web application** di Google Cloud Console.
2. Daftarkan origin tempat aplikasi dibuka di bagian **Authorized JavaScript origins**. Untuk alamat lokal di atas, gunakan `http://localhost`.
3. Isi konstanta `GOOGLE_CLIENT_ID` di `config.php` dengan Client ID milik proyek Google Anda.
4. Pastikan server dapat mengakses internet. Ekstensi PHP `curl` digunakan untuk verifikasi token bila tersedia.

Client ID adalah identifier publik, bukan secret. Jangan memasukkan client secret atau kredensial privat ke kode yang dipublikasikan.

## Mata uang

Antarmuka menampilkan nominal dalam USD sampai dua angka desimal. Data saldo yang tersimpan tetap menggunakan Rupiah dengan konversi tetap **US$1 = Rp16.000**. Konversi ini ditetapkan di `includes/data.php`; saldo simpanan yang sudah ada tetap dapat digunakan tanpa migrasi database.

## Menjalankan pengujian

Dari folder proyek, jalankan:

```powershell
php tests\economy.php
```

Tes ini memeriksa konversi uang, penghasilan sesuai usia, migrasi data saham lama, dan validasi pilihan peristiwa untuk karakter anak. Tes menggunakan PHP CLI dan tidak memerlukan server web.

## Struktur proyek

```text
.
├── assets/
│   ├── app.js             # Interaksi browser dan komunikasi dengan API
│   └── style.css          # Gaya dan tema antarmuka
├── includes/
│   ├── boot.php           # Sesi, koneksi database, dan helper
│   ├── data.php           # Data game: pekerjaan, aktivitas, barang, dan peristiwa
│   ├── engine.php         # Aturan dan logika simulasi
│   ├── layout.php         # Helper layout halaman
│   └── openrouter.php     # Integrasi dan validasi respons OpenRouter
├── tests/
│   └── economy.php        # Tes logika ekonomi dan peristiwa
├── api.php                # Endpoint JSON untuk aksi permainan
├── auth.php               # Registrasi, login, dan Google Sign-In
├── config.php             # Pengaturan database dan Google Client ID
├── database.sql           # Skema database
├── game.php               # Halaman permainan
└── index.php              # Halaman utama
```

Tabel database utama:

- `users`: akun pengguna dan kredensial autentikasi.
- `sims`: slot permainan, status karakter, saldo, dan state simulasi.
- `bots`: karakter lain dan data hubungan dalam setiap simulasi.
- `life_logs`: riwayat kejadian dalam permainan.

## Sebelum mengunggah ke GitHub

- Jangan commit API key, password database, token, atau kredensial privat. Gunakan environment variable untuk secret dan pastikan konfigurasi lokal tidak berisi kredensial produksi.
- Tinjau `config.php`; ganti pengaturan Google dengan Client ID milik Anda atau kosongkan jika tidak menggunakan Google Sign-In.
- Untuk deployment publik, gunakan HTTPS, akun database khusus dengan hak akses minimum, password kuat, serta perlindungan terhadap percobaan login berulang.
- Periksa konfigurasi Apache dan PHP di server hosting. File `.htaccess` proyek membatasi akses langsung ke file `.sql` dan `.md`; pastikan hosting menjalankan Apache dan mengizinkan aturan `.htaccess`.
- Tentukan dan tambahkan file lisensi sebelum menyatakan proyek ini sebagai open source. Saat ini repositori belum menyertakan file lisensi.

## Informasi repositori GitHub

Contoh deskripsi singkat repositori:

> Game simulasi kehidupan berbasis PHP dan MySQL dengan karier, relasi, ekonomi, dan peristiwa AI opsional.

Topik GitHub yang bisa digunakan: `php`, `mysql`, `life-simulation`, `browser-game`, `xampp`, `openrouter`.
