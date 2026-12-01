# PROMOSIKITA

Etalase digital untuk membantu UMKM mempromosikan produk dan mengarahkan calon pembeli ke kanal penjualan seller. Backend utama menggunakan PHP dan MySQL/MariaDB; versi HTML/CSS/JavaScript merupakan demo statis terpisah.

## Live Demo

[Buka demo PROMOSIKITA di Vercel](https://promosikita-948t.vercel.app/)

## Fitur

- Katalog produk dengan pencarian judul dan kategori serta filter kategori.
- Registrasi dan login seller, dashboard untuk menambah, mengedit, dan menghapus listing.
- Panel admin untuk memoderasi listing seller.
- Tautan penjualan eksternal, termasuk marketplace dan WhatsApp, dengan pencatatan klik pada versi PHP.
- Demo front-end menyimpan data di `localStorage`; backend PHP/MySQL menyimpan data di database.
- Web app manifest, service worker, dan tata letak responsif.

## Teknologi

- HTML5, CSS3, dan JavaScript murni untuk demo front-end.
- `localStorage`, Web App Manifest, dan Service Worker.
- PHP serta MySQL/MariaDB untuk backend utama.

## Struktur Folder

```text
PROMOSIKITA/
├── index.html, login.html, register.html
├── dashboard.html, admin.html
├── css/
│   └── styles.css
├── js/
│   └── app.js
├── tools/
│   └── share-server.js
├── php_app/
│   ├── config.example.php
│   ├── config.php                 # Salinan lokal; dibuat sebelum menjalankan PHP
│   ├── accessibility.css
│   └── *.php                      # Halaman dan proses backend
├── database/
│   └── promosikita_xampp.sql
├── docs/
│   ├── Blueprint-PromosiKita.md
│   ├── 60225077_MelaniNafisa_Blueprint-PromosiKita_PemWebI-D.docx
│   └── screenshots/               # Screenshot 01 sampai 08
├── manifest.webmanifest
├── sw.js
├── JALANKAN-PROMOSIKITA.bat
└── README.md
```

`php_app/config.php` merupakan konfigurasi lokal yang diabaikan Git. Buat file tersebut dari `config.example.php` saat menyiapkan backend.

## Cara Menjalankan Versi Front-End

Versi demo statis tidak memerlukan build atau instalasi dependency. Dari direktori utama proyek, jalankan server lokal:

```bash
python -m http.server 5500
```

Buka [http://localhost:5500](http://localhost:5500). Hentikan server dengan `Ctrl+C`.

## Cara Menjalankan Versi PHP/MySQL

1. Pastikan XAMPP terpasang, lalu salin folder proyek ke direktori `htdocs`.
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buka phpMyAdmin dan impor `database/promosikita_xampp.sql`.
4. Salin `php_app/config.example.php` menjadi `php_app/config.php`. Konfigurasi contoh memakai `localhost`, user `root`, password kosong, database `promosikita`, dan port `3306`; sesuaikan bila konfigurasi lokal berbeda.
5. Buka [http://localhost/NAMA-FOLDER/php_app/](http://localhost/NAMA-FOLDER/php_app/), ganti `NAMA-FOLDER` dengan nama folder proyek di `htdocs`.

## Akun Demo

Akun berikut hanya untuk uji coba versi front-end:

| Peran  | Email                  | Kata sandi  |
| ------ | ---------------------- | ----------- |
| Admin  | `admin@promosikita.id` | `admin123`  |
| Seller | `seller@demo.com`      | `seller123` |

Database PHP/MySQL menyertakan akun admin `admin@promosikita.id` dengan kata sandi awal `admin123`. Seller pada backend PHP membuat akun melalui halaman registrasi; akun PHP dan demo front-end tidak berbagi data.

## Screenshot

### 01-beranda.png — Halaman beranda

![Halaman beranda PROMOSIKITA](docs/screenshots/01-beranda.png)

### 02-katalog.png — Katalog produk

![Katalog produk dengan daftar produk UMKM](docs/screenshots/02-katalog.png)

### 03-daftar-seller.png — Halaman register

![Formulir pendaftaran seller](docs/screenshots/03-daftar-seller.png)

### 04-panel-admin.png — Panel admin

![Panel admin untuk moderasi produk](docs/screenshots/04-panel-admin.png)

### 05-dashboard-admin.png — Dashboard admin

![Dashboard admin PROMOSIKITA](docs/screenshots/05-dashboard-admin.png)

### 06-dashboard-seller.png — Dashboard seller

![Dashboard seller dengan listing produk](docs/screenshots/06-dashboard-seller.png)

### 07-mobile.png — Beranda di layar HP

![Tampilan beranda PROMOSIKITA pada layar HP](docs/screenshots/07-mobile.png)

### 08-versi-php.png — Versi PHP/MySQL: halaman moderasi admin

![Halaman moderasi admin PHP/MySQL dengan listing Produk Demo](docs/screenshots/08-versi-php.png)

## Batasan Versi Demo

- Akun dan data versi front-end disimpan di `localStorage` browser dan hanya untuk demonstrasi, bukan autentikasi atau penyimpanan aman untuk produksi.
- Data demo front-end bersifat lokal per browser dan tidak tersambung ke backend PHP/MySQL.
- PromosiKita tidak memproses transaksi; pembeli melanjutkan ke kanal penjualan eksternal milik seller.

## Identitas

- Nama: Melani Nafisa
- NIM: 60225077
- Mata Kuliah: Pemrograman Website
