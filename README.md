# PROMOSIKITA

**Etalase digital untuk membantu usaha mikro, kecil, dan menengah (UMKM) mempromosikan produknya.**

Aplikasi web untuk tugas UTS Pemrograman Website yang mempertemukan calon pembeli dengan produk UMKM. Backend utama memakai PHP dan MySQL/MariaDB; pengunjung dapat menjelajahi katalog dan melanjutkan ke kanal penjualan seller seperti WhatsApp atau marketplace. Versi HTML, CSS, dan JavaScript yang di-host di Vercel adalah demo statis yang terpisah.

**Backend utama:** PHP + MySQL/MariaDB di folder `php_app/`.

**Demo statis:** [promosikita-948t.vercel.app](https://promosikita-948t.vercel.app/). Versi HTML/CSS/JavaScript ini hanya demo; akun dan data tersimpan di `localStorage` browser dan tidak terhubung ke backend PHP atau database.
## Fitur

- **Beranda dan katalog produk** — menampilkan listing yang telah disetujui serta menyediakan filter kategori.
- **Login dan registrasi seller** — antarmuka autentikasi untuk akun seller dan admin.
- **Dashboard seller** — menambahkan listing produk, mencantumkan satu atau beberapa tautan penjualan, serta melihat status dan jumlah klik listing.
- **Panel admin** — meninjau dan memoderasi listing yang diajukan seller.
- **Tautan ke kanal penjualan** — mengarahkan pengunjung ke tautan WhatsApp atau marketplace seller.
- **Demo front-end statis** — versi HTML/CSS/JavaScript di Vercel menggunakan `localStorage` untuk data demo pada browser.
- **Backend aplikasi utama** — versi PHP/MySQL menyimpan akun, listing, moderasi, dan hitungan klik di database.
- **Dukungan PWA dasar** — dilengkapi web app manifest dan service worker untuk cache aset serta akses offline dasar.
- **Tampilan responsif** — antarmuka dirancang untuk digunakan pada berbagai ukuran layar.

## Teknologi

- HTML5
- CSS3
- JavaScript murni (Vanilla JavaScript)
- `localStorage` dan Web App Manifest / Service Worker
- PHP dan MySQL/MariaDB untuk backend aplikasi utama pada folder `php_app/`
- HTML, CSS, dan JavaScript murni untuk demo statis Vercel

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

### Akun Demo

Akun admin berikut sama untuk demo front-end dan backend PHP/MySQL:

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | `admin@promosikita.id` | `admin123` |

Pada demo statis Vercel tersedia juga akun seller `seller@demo.com` dengan kata sandi `seller123`. Akun ini hanya ada di data demo browser; seller backend PHP/MySQL harus mendaftar melalui aplikasi.

Data demo statis tersimpan di browser yang digunakan, dapat berbeda antarbrowser atau perangkat, dan bukan penyimpanan akun yang aman untuk penggunaan produksi.

## Menjalankan Backend PHP/MySQL

Folder `php_app/` berisi backend aplikasi utama yang menggunakan PHP dan MySQL/MariaDB. Pada Windows dengan XAMPP, jalankan `JALANKAN-PROMOSIKITA.bat` untuk menyiapkan database dan memulai server lokal. Skrip tersebut mengasumsikan XAMPP berada di `C:\xampp`.

Jika perlu menyiapkan database secara manual, impor `database/promosikita_xampp.sql` ke MySQL/MariaDB, lalu sesuaikan konfigurasi koneksi pada `php_app/config.php`. Jalur PHP ini memerlukan PHP serta MySQL/MariaDB aktif.

Backend PHP/MySQL memakai akun admin di tabel di atas; password seed disimpan sebagai hash. Seller dapat membuat akun melalui `register.php`. Demo statis dapat dibuka di [Vercel](https://promosikita-948t.vercel.app/), tetapi datanya tidak dibagikan dengan backend.

## Struktur Folder

```text
PROMOSIKITA/
├── index.html                    # Beranda dan katalog produk
├── login.html                    # Halaman login
├── register.html                 # Halaman registrasi seller
├── dashboard.html                # Dashboard seller dan formulir listing
├── admin.html                    # Panel moderasi admin
├── css/
│   └── styles.css                # Gaya dan tata letak
├── js/
│   └── app.js                    # Logika aplikasi front-end
├── manifest.webmanifest          # Metadata Progressive Web App
├── sw.js                         # Service worker dan cache aset
├── tools/
│   └── share-server.js           # Server berbagi lokal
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

**URL demo statis:** [PROMOSIKITA di Vercel](https://promosikita-948t.vercel.app/)

Vercel menyajikan demo front-end berbasis HTML, CSS, dan JavaScript. Backend PHP/MySQL utama berjalan terpisah dan tidak di-host oleh deployment statis ini.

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

- Autentikasi dan data demo front-end disimpan di `localStorage`; mekanisme ini hanya untuk demonstrasi, bukan autentikasi atau penyimpanan aman untuk produksi.
- Transaksi tidak diproses di PromosiKita. Pengunjung melanjutkan pembelian melalui kanal penjualan eksternal milik seller.
- Demo front-end statis Vercel tidak terhubung ke backend PHP/MySQL utama.

## Identitas
- Nama: Melani Nafisa
- NIM: 60225077
- Mata Kuliah: Pemrograman Website - D