# PROMOSIKITA - Aplikasi Promosi

Aplikasi web ini dibuat untuk memenuhi tugas UTS Pemrograman Website. Aplikasi berjalan menggunakan HTML, CSS, dan JavaScript murni (Front-End).

## Fitur Utama
* Halaman Login & Register
* Dashboard Pengguna
* Halaman Admin
* Penyimpanan data menggunakan LocalStorage

## Link Deployment (Live Demo)
Aplikasi dapat diakses secara langsung melalui link berikut:
**[Klik di sini untuk membuka PROMOSIKITA](https://promosikita-948t.vercel.app/)**

## Cara Menjalankan di Lokal
1. Download repository ini (Code -> Download ZIP) atau lakukan `git clone`.
2. Buka folder proyek.
3. Klik dua kali pada file `index.html` untuk membukanya di browser.

# PROMOSIKITA

**Etalase digital untuk membantu usaha mikro, kecil, dan menengah (UMKM) mempromosikan produknya.**

PromosiKita adalah aplikasi web yang mempertemukan calon pembeli dengan produk UMKM melalui katalog berbasis kategori. Pengunjung dapat melihat produk dan melanjutkan ke kanal penjualan milik seller, seperti WhatsApp atau marketplace. Aplikasi utama dibangun menggunakan HTML, CSS, dan JavaScript murni tanpa framework.

> **Catatan implementasi:** Versi front-end menyimpan data demo pada `localStorage` browser. Repositori ini juga menyertakan implementasi PHP/MySQL terpisah di folder `php_app/`.

## Fitur

- **Beranda dan katalog produk** — menampilkan listing yang telah disetujui serta menyediakan filter kategori.
- **Login dan registrasi seller** — antarmuka autentikasi untuk akun seller dan admin.
- **Dashboard seller** — menambahkan listing produk, mencantumkan satu atau beberapa tautan penjualan, serta melihat status dan jumlah klik listing.
- **Panel admin** — meninjau dan memoderasi listing yang diajukan seller.
- **Tautan ke kanal penjualan** — mengarahkan pengunjung ke tautan WhatsApp atau marketplace seller.
- **Penyimpanan data lokal** — versi front-end menggunakan `localStorage` untuk menyimpan data demo pada browser.
- **Dukungan PWA dasar** — dilengkapi web app manifest dan service worker untuk cache aset serta akses offline dasar.
- **Tampilan responsif** — antarmuka dirancang untuk digunakan pada berbagai ukuran layar.

## Teknologi

- HTML5
- CSS3
- JavaScript murni (Vanilla JavaScript)
- `localStorage` dan Web App Manifest / Service Worker
- **Opsional:** PHP dan MySQL/MariaDB untuk implementasi pada folder `php_app/`

## Menjalankan Versi Front-End di Localhost

Versi front-end tidak memerlukan instalasi dependensi atau proses build. Jalankan melalui server lokal agar fitur seperti service worker dapat berfungsi.

### Opsi 1: Visual Studio Code Live Server

1. Buka folder proyek di Visual Studio Code.
2. Pasang ekstensi **Live Server** jika belum tersedia.
3. Klik kanan `index.html`, lalu pilih **Open with Live Server**.
4. Buka alamat localhost yang ditampilkan ekstensi, biasanya `http://127.0.0.1:5500`.

### Opsi 2: Python

Pastikan Python tersedia, lalu jalankan perintah berikut dari direktori utama proyek:

```bash
python -m http.server 5500
```

Kemudian buka [http://localhost:5500](http://localhost:5500) di browser. Hentikan server dengan menekan `Ctrl+C` pada terminal.

### Akun Demo Front-End

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | `admin@promosikita.id` | `admin123` |
| Seller | `seller@demo.com` | `seller123` |

Data versi demo tersimpan di browser yang digunakan. Data dapat berbeda antarbrowser atau perangkat dan bukan penyimpanan akun yang aman untuk penggunaan produksi.

## Menjalankan Implementasi PHP/MySQL (Opsional)

Folder `php_app/` berisi implementasi terpisah yang menggunakan PHP dan MySQL/MariaDB. Pada Windows dengan XAMPP, jalankan `JALANKAN-PROMOSIKITA.bat` untuk menyiapkan database dan memulai server lokal. Skrip tersebut mengasumsikan XAMPP berada di `C:\xampp`.

Jika perlu menyiapkan database secara manual, impor `database/promosikita_xampp.sql` ke MySQL/MariaDB, lalu sesuaikan konfigurasi koneksi pada `php_app/config.php`. Jalur PHP ini memerlukan PHP serta MySQL/MariaDB aktif.

Akun admin PHP:
- Email: `admin@promosikita.com`
- Password: `admin123`

## Struktur Folder

```text
PROMOSIKITA/
├── index.html                    # Beranda dan katalog produk
├── login.html                    # Halaman login
├── register.html                 # Halaman registrasi seller
├── dashboard.html                # Dashboard seller dan formulir listing
├── admin.html                    # Panel moderasi admin
├── app.js                        # Logika aplikasi front-end
├── styles.css                    # Gaya dan tata letak
├── manifest.webmanifest          # Metadata Progressive Web App
├── sw.js                         # Service worker dan cache aset
├── share-server.js               # Server berbagi lokal
├── JALANKAN-PROMOSIKITA.bat      # Skrip menjalankan implementasi PHP di XAMPP
├── database/
│   └── promosikita_xampp.sql     # Skema dan data awal MySQL
├── docs/
│   ├── Blueprint-PromosiKita.md  # Dokumen blueprint proyek
│   ├── screenshots/               # Bukti tangkapan layar aplikasi
│   └── 60225077_MelaniNafisa_Blueprint-PromosiKita_PemWebI-D.docx
│                                 # Dokumen blueprint dalam format Word
└── php_app/                      # Implementasi PHP/MySQL terpisah
    ├── config.php                # Konfigurasi database
    ├── db.php                    # Koneksi database
    ├── functions.php             # Fungsi pendukung
    └── *.php                     # Halaman dan proses aplikasi PHP
```

## Deployment

**URL aplikasi:** [PROMOSIKITA di Vercel](https://promosikita-948t.vercel.app/)

Versi front-end berbasis HTML, CSS, dan JavaScript dapat diakses langsung melalui tautan Vercel di atas. Tidak diperlukan instalasi atau server lokal untuk mencoba aplikasi.

## Screenshot

### Beranda

![Beranda PROMOSIKITA](docs/screenshots/01-beranda.png)

### Katalog Produk

![Katalog produk PROMOSIKITA](docs/screenshots/02-katalog.png)

### Registrasi Seller

![Registrasi seller PROMOSIKITA](docs/screenshots/03-daftar-seller.png)

### Panel Admin

![Panel admin moderasi produk](docs/screenshots/04-panel-admin.png)

### Dashboard Admin

![Dashboard admin PROMOSIKITA](docs/screenshots/05-dashboard-admin.png)

### Dashboard Seller

![Dashboard seller PROMOSIKITA](docs/screenshots/06-dashboard-seller.png)

## Batasan Versi Demo

- Autentikasi dan data front-end disimpan di `localStorage`; mekanisme ini hanya untuk demonstrasi, bukan autentikasi atau penyimpanan aman untuk produksi.
- Transaksi tidak diproses di PromosiKita. Pengunjung melanjutkan pembelian melalui kanal penjualan eksternal milik seller.
- Implementasi PHP/MySQL merupakan jalur aplikasi terpisah dari front-end statis.
