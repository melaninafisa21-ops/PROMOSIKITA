**BLUEPRINT ARSITEKTUR ENTERPRISE**

**PromosiKita**

Dosen Pengampu : Mujibul Hakim, S.KOM., M.M.

<img src="./media/image1.png"
style="width:3.13439in;height:3.66009in"
alt="Universitas Islam Negeri K.H. Abdurrahman Wahid Pekalongan ..." />

Disusun oleh:

| Nama        | : Melani Nafisa       |
|-------------|-----------------------|
| NIM         | : 60225077            |
| Mata Kuliah | : Pemograman Web I -D |

**KELAS D**

> **PROGRAM STUDI INFORMATIKA**
>
> **FAKULTAS SAINS DAN TEKNOLOGI**
>
> **UNIVERSITAS ISLAM NEGERI KH. ABDURRAHMAN** **PEKALONGAN**

# 1. Ringkasan Eksekutif

PromosiKita adalah platform agregator promosi untuk pelaku UMKM lintas
kategori (Pakaian, Makanan, Tas, Kosmetik, Kerajinan, Buku). Alih-alih
menjadi marketplace transaksi (checkout, pembayaran, pengiriman),
PromosiKita berperan sebagai etalase publik: penjual memajang foto
produk dan tautan tujuan (Shopee, Tokopedia, WhatsApp), sementara
pembeli menemukan produk lalu diarahkan (redirect) ke kanal jualan asli
milik penjual.

Karena tidak menangani transaksi/pembayaran, kompleksitas inti berada
pada manajemen konten (listing), pencarian/kategori, moderasi, dan
pengalaman lintas perangkat (web + PWA installable) — bukan pada payment
gateway atau logistik.

Dokumen ini menyusun blueprint pada empat lapisan: (1) modul fungsional,
(2) arsitektur sistem, (3) stack teknologi, (4) diagram UML sebagai
spesifikasi teknis.

# 2. Tujuan & Ruang Lingkup

## Tujuan

- Memungkinkan siapa saja (individu/UMKM) mendaftar dan memajang produk
  secara mandiri (self-service listing).

- Menyediakan navigasi berbasis kategori dan pencarian agar pembeli
  cepat menemukan produk.

- Mengarahkan pembeli ke kanal transaksi asli penjual
  (Shopee/Tokopedia/WhatsApp) — bukan memproses transaksi sendiri.

- Dapat diinstal sebagai aplikasi (PWA) di HP tanpa perlu publish ke
  Play Store/App Store.

## Di luar ruang lingkup (out of scope) versi 1

- Payment gateway & checkout.

- Manajemen stok/inventori penjual.

- Logistik/pengiriman.

- Chat internal (komunikasi tetap lewat WhatsApp/marketplace pihak
  ketiga).

## 2.3 Analisis Kebutuhan — Stakeholder

| **Aktor**            | **Peran**                  | **Kepentingan**                                 |
|----------------------|----------------------------|-------------------------------------------------|
| Pengunjung (Visitor) | Mencari produk             | Menemukan produk & menghubungi penjual          |
| Penjual (Seller)     | Promosi produk             | Mendapat eksposur & closing lewat kanal sendiri |
| Admin                | Pemilik/pengelola platform | Moderasi konten & menjaga kualitas platform     |

## 2.4 Functional Requirements (FR)

| **ID** | **Requirement**                                                    | **Prioritas** |
|--------|--------------------------------------------------------------------|---------------|
| FR-01  | Pengguna dapat registrasi & login                                  | Must          |
| FR-02  | Penjual dapat upload produk (foto, judul, harga, kategori, link)   | Must          |
| FR-03  | Pengunjung dapat browse & mencari produk                           | Must          |
| FR-04  | Pengunjung dapat klik tombol untuk redirect ke WA/Shopee/Tokopedia | Must          |
| FR-05  | Admin dapat memoderasi (approve/reject) listing baru               | Must          |
| FR-06  | Penjual dapat melihat statistik dasar (views, klik)                | Should        |
| FR-07  | Pengunjung dapat menyimpan produk ke favorit                       | Should        |
| FR-08  | Sistem mendukung kategori & sub-kategori                           | Must          |
| FR-09  | Satu listing dapat memiliki lebih dari satu link tujuan            | Should        |
| FR-10  | Notifikasi ke penjual saat listing disetujui/ditolak               | Could         |

## 2.5 Non-Functional Requirements (NFR)

| **Aspek**    | **Target**                                                       |
|--------------|------------------------------------------------------------------|
| Performance  | LCP \< 2.5 detik, TTI \< 3 detik                                 |
| Availability | Uptime 99.5%                                                     |
| Skalabilitas | Siap 10.000 pengguna awal, dapat ditingkatkan ke 100.000         |
| Keamanan     | HTTPS wajib, mengikuti prinsip OWASP Top 10                      |
| SEO          | Skor Lighthouse SEO \> 90 (listing dapat ditemukan lewat Google) |
| PWA          | Installable, mendukung mode offline dasar                        |
| Responsif    | Mobile-first, mendukung lebar layar 320px–1920px                 |

# 3. Modul Aplikasi

| **\#** | **Modul**                    | **Fungsi Utama**                                                                               | **Prioritas**          |
|--------|------------------------------|------------------------------------------------------------------------------------------------|------------------------|
| M1     | Autentikasi & Manajemen Akun | Registrasi/login penjual & pembeli, verifikasi email/HP, reset password, login sosial (Google) | Wajib (MVP)            |
| M2     | Manajemen Profil Toko        | Profil penjual: nama toko, deskripsi, kontak WA, logo, lokasi                                  | Wajib (MVP)            |
| M3     | Manajemen Listing/Lapak      | CRUD produk: judul, foto (multi-gambar), harga, kategori, link tujuan, status aktif/nonaktif   | Wajib (MVP)            |
| M4     | Kategori & Katalog           | Struktur kategori (Pakaian, Makanan, Tas, Kosmetik, Kerajinan, Buku) + sub-kategori            | Wajib (MVP)            |
| M5     | Pencarian & Filter           | Full-text search nama produk/toko, filter kategori, harga, lokasi                              | Wajib (MVP)            |
| M6     | Redirect & Tracking Klik     | Tombol "Lihat & Beli" mencatat klik-out sebelum redirect ke link eksternal (Shopee/WA)         | Wajib (MVP)            |
| M7     | Moderasi Konten              | Antrean review listing baru, deteksi link berbahaya/spam, laporan dari pengguna                | Wajib (MVP)            |
| M8     | Media & Penyimpanan Gambar   | Upload, kompresi, resize otomatis, CDN delivery                                                | Wajib (MVP)            |
| M9     | Dashboard Penjual            | Statistik: jumlah tayang (impression), klik-out, listing aktif                                 | Fase 2                 |
| M10    | Panel Admin (Backoffice)     | Kelola pengguna, moderasi massal, kelola kategori, laporan pelanggaran                         | Wajib (MVP, sederhana) |
| M11    | Notifikasi                   | Push notification (PWA) untuk status moderasi, promo kategori favorit                          | Fase 2                 |
| M12    | PWA & Mode Offline           | Installable app, caching aset statis, fallback offline                                         | Wajib (MVP)            |
| M13    | Rating & Ulasan Toko         | Ulasan kredibilitas penjual (bukan ulasan produk transaksi)                                    | Fase 3                 |
| M14    | Multi-bahasa/Lokal           | Bahasa Indonesia default, siap ekstensi bahasa daerah/Inggris                                  | Fase 3                 |

# 4. Arsitektur Sistem (Enterprise View)

Arsitektur mengikuti pola layered + microservice-ready modular monolith
— dimulai dari modular monolith agar cepat dibangun tim kecil/individu,
namun dipisah per domain agar mudah dipecah jadi microservice saat skala
membesar.

<img src="./media/image2.png"
style="width:6.19792in;height:1.57292in" />

Gambar 1. Diagram Arsitektur Sistem (Layered Enterprise Architecture)

## Catatan Arsitektur

- API Gateway/BFF jadi satu pintu masuk agar frontend PWA tidak perlu
  tahu detail internal service.

- Search Service terpisah dari database utama karena pencarian
  kategori/nama produk butuh performa berbeda dari transaksi CRUD biasa
  (opsional untuk MVP — bisa pakai query SQL biasa dulu, upgrade ke
  Meilisearch saat data membesar).

- Redis dipakai untuk cache hasil pencarian populer dan rate-limiting
  anti-spam posting.

# 5. Stack Teknologi

| **Layer**           | **Teknologi Pilihan**                   | **Alasan**                                                        |
|---------------------|-----------------------------------------|-------------------------------------------------------------------|
| Frontend Web + PWA  | Next.js (React) + TypeScript            | SSR/SSG untuk SEO produk UMKM, dukungan PWA matang via next-pwa   |
| Styling/UI          | Tailwind CSS                            | Konsisten, cepat untuk desain kartu produk & grid kategori        |
| State Management    | React Query / TanStack Query            | Cocok untuk data listing yang sering berubah (cache + revalidate) |
| Backend API         | Node.js + NestJS (alternatif: Express)  | Struktur modular per domain selaras dengan modul aplikasi         |
| Database Utama      | PostgreSQL                              | Relasional, cocok untuk relasi User–Toko–Listing–Kategori         |
| Search (Fase 2)     | Meilisearch                             | Ringan & cepat untuk pencarian produk dibanding Elasticsearch     |
| Object Storage Foto | Cloudflare R2 / AWS S3                  | Murah, terintegrasi CDN untuk foto produk                         |
| Autentikasi         | NextAuth.js / Firebase Auth             | Login email + Google OAuth tanpa membangun sistem auth dari nol   |
| Cache & Rate Limit  | Redis                                   | Cache kategori populer, throttle anti-spam posting                |
| Hosting Frontend    | Vercel                                  | Native untuk Next.js, edge network otomatis                       |
| Hosting Backend     | Railway / Render / Fly.io               | Deploy Node.js sederhana tanpa kelola server sendiri              |
| CI/CD               | GitHub Actions                          | Build & deploy otomatis tiap push                                 |
| Monitoring          | Sentry                                  | Pantau error di production                                        |
| Analitik            | Google Analytics / Plausible            | Data trafik & perilaku pengguna                                   |
| PWA Toolkit         | Workbox (via next-pwa)                  | Service worker, caching strategi, offline fallback                |
| Notifikasi Push     | Web Push API + Firebase Cloud Messaging | Notifikasi tanpa app native                                       |

# 6. Desain PWA (Progressive Web App)

Karena aplikasi ini menyasar pelaku UMKM yang mayoritas mengakses lewat
HP, mode PWA menjadikan web ini bisa "diinstal" ke home screen tanpa
proses submit ke Play Store/App Store.

## Komponen Wajib PWA

- manifest.json — nama aplikasi, ikon (192x192, 512x512), warna tema,
  display: standalone.

- Service Worker (via Workbox): CacheFirst untuk aset statis,
  StaleWhileRevalidate untuk foto produk, NetworkFirst untuk data
  listing terbaru.

- Offline fallback page — tetap tampilkan listing yang sudah pernah
  dibuka saat koneksi hilang.

- Add to Home Screen prompt — dipicu setelah interaksi (browsing 2+
  kategori), bukan langsung di halaman pertama.

- Push Notification (opsional) — status "lapak disetujui" atau promo
  kategori favorit.

# 7. Diagram UML

## 7.1 Use Case Diagram

<img src="./media/image3.png"
style="width:3.09375in;height:8.5in" />

Gambar 2. Use Case Diagram — Aktor Penjual, Pembeli, dan Admin

## 7.2 Class Diagram

<img src="./media/image4.png"
style="width:5.84375in;height:8.5in" />

Gambar 3. Class Diagram — Entitas Inti Sistem

## 7.3 Entity Relationship Diagram (ERD)

<img src="./media/image5.png"
style="width:6.03125in;height:8.5in" />

Gambar 4. ERD — Struktur Basis Data Relasional

## 7.4 Sequence Diagram — Penjual Memposting Lapak

<img src="./media/image6.png"
style="width:6.19792in;height:2.64583in" />

Gambar 5. Sequence Diagram — Alur Posting Listing Baru

## 7.5 Sequence Diagram — Pembeli Klik "Lihat & Beli"

<img src="./media/image7.png"
style="width:6.19792in;height:2.5625in" />

Gambar 6. Sequence Diagram — Alur Redirect ke Kanal Eksternal

## 7.6 Component Diagram

<img src="./media/image8.png"
style="width:6.19792in;height:2.32292in" />

Gambar 7. Component Diagram — Pembagian Komponen Frontend, Backend,
Infrastruktur

## 7.7 Deployment Diagram

<img src="./media/image9.png"
style="width:6.19792in;height:7.53125in" />

Gambar 8. Deployment Diagram — Topologi Hosting & Infrastruktur

## 7.8 Activity Diagram — Alur Moderasi Konten

<img src="./media/image10.png"
style="width:4.67708in;height:8.5in" />

Gambar 9. Activity Diagram — Proses Moderasi Listing

## 7.9 State Diagram — Status Listing

<img src="./media/image11.png"
style="width:3.95833in;height:8.5in" />

Gambar 10. State Diagram — Siklus Status Listing Produk

# 8. API Design

Format: REST + JSON. Autentikasi memakai header Authorization: Bearer
\<JWT\>. Setiap response mengikuti format standar { success, data, meta
}.

## 8.1 Auth

- POST /api/auth/register

- POST /api/auth/login

- POST /api/auth/logout

- POST /api/auth/refresh

- GET /api/auth/me

## 8.2 Listing (Produk)

- GET /api/listings — publik, mendukung filter & pagination

- GET /api/listings/:slug — publik, detail listing

- POST /api/listings — penjual, buat listing baru

- PUT /api/listings/:id — penjual, edit listing

- DELETE /api/listings/:id — penjual, hapus listing

- GET /api/listings/me — penjual, daftar listing milik sendiri

## 8.3 Kategori & Pencarian

- GET /api/categories

- GET /api/categories/:slug/listings

- GET /api/search?q=&category=&min_price=&max_price=

## 8.4 Klik & Tracking

- POST /api/listings/:id/click — publik, dicatat sebelum redirect ke
  link eksternal

## 8.5 Admin

- GET /api/admin/listings/pending

- PATCH /api/admin/listings/:id/approve

- PATCH /api/admin/listings/:id/reject

- GET /api/admin/users

- PATCH /api/admin/users/:id/ban

- GET /api/admin/reports

# 9. Keamanan & Non-Functional Requirements

## 9.1 Kebutuhan Umum

| **Aspek**     | **Kebutuhan**                                                                         |
|---------------|---------------------------------------------------------------------------------------|
| Autentikasi   | Password di-hash (bcrypt/argon2), session via JWT dengan refresh token                |
| Validasi Link | Cek domain tujuan terhadap daftar hitam (blacklist) sebelum listing tayang            |
| Rate Limiting | Batasi jumlah listing baru per akun per jam (anti-spam)                               |
| Upload Gambar | Validasi tipe file, kompresi otomatis, batas ukuran (mis. 5MB)                        |
| Skalabilitas  | Modular monolith di awal → siap dipecah jadi microservice per domain saat trafik naik |
| Ketersediaan  | Target uptime 99.5% untuk MVP, health check di setiap service                         |
| Privasi Data  | Nomor WA/kontak penjual ditampilkan sesuai persetujuan (opsional disamarkan sebagian) |
| Aksesibilitas | Kontras warna memadai, navigasi keyboard, alt text pada foto produk                   |

## 9.2 Ancaman & Mitigasi

| **Ancaman**                | **Mitigasi**                                                                  |
|----------------------------|-------------------------------------------------------------------------------|
| SQL Injection              | Gunakan ORM dengan parameterized query (mis. Prisma/TypeORM)                  |
| XSS (Cross-Site Scripting) | Sanitasi input HTML, terapkan Content-Security-Policy header                  |
| CSRF                       | SameSite cookie + CSRF token pada form sensitif                               |
| Brute force login          | Rate limiting berbasis Redis, lockout sementara setelah percobaan gagal       |
| Spam listing/bot           | reCAPTCHA saat submit + antrean moderasi manual                               |
| Penyalahgunaan upload file | Validasi tipe MIME, batas ukuran, pemindaian dasar sebelum disimpan           |
| Link tujuan berbahaya      | Whitelist/blacklist domain, peringatan sebelum redirect ke domain tak dikenal |

# 10. Risiko Proyek & Mitigasi

| **Risiko**                                            | **Dampak**                                                       | **Mitigasi**                                                                              |
|-------------------------------------------------------|------------------------------------------------------------------|-------------------------------------------------------------------------------------------|
| Cold start — sedikit penjual di awal                  | Katalog terlihat sepi, pengunjung tidak kembali                  | Onboarding manual UMKM lokal, isi katalog awal secara kuratif sebelum peluncuran publik   |
| Konten spam/penipuan lolos moderasi                   | Merusak kepercayaan pengguna terhadap platform                   | Moderasi berlapis: validasi otomatis + review manual + sistem laporan pengguna            |
| Biaya hosting membengkak seiring trafik               | Beban biaya operasional naik tanpa pemasukan sepadan             | Mulai dari tingkat gratis (Vercel/Railway free tier), pantau penggunaan, upgrade bertahap |
| Keterlambatan pengembangan (scope creep)              | Fitur tambahan menunda peluncuran MVP                            | Kunci scope Fase 1 sesuai roadmap, fitur lain ditunda ke Fase 2/3                         |
| Ketergantungan pada platform pihak ketiga (Shopee/WA) | Perubahan kebijakan link/API pihak ketiga dapat memutus redirect | Simpan link sebagai data fleksibel, mudah diperbarui tanpa ubah kode                      |

# 11. Roadmap Pengembangan

| **Fase**     | **Cakupan**                                                                                                                       |
|--------------|-----------------------------------------------------------------------------------------------------------------------------------|
| Fase 1 — MVP | M1–M8, M10, M12 (auth, listing, kategori, pencarian dasar, moderasi manual, PWA dasar)                                            |
| Fase 2       | M9 (dashboard statistik), M11 (notifikasi), search engine terpisah (Meilisearch), moderasi semi-otomatis                          |
| Fase 3       | M13 (rating toko), M14 (multi-bahasa), rekomendasi produk berbasis perilaku, kemungkinan model monetisasi (listing premium/boost) |

# 12. Penutup

Blueprint ini menempatkan PromosiKita sebagai modular monolith yang bisa
dibangun bertahap oleh tim kecil, namun strukturnya (pemisahan Auth,
Listing, Search, Moderation, Click-Tracking sebagai service/domain
terpisah) memudahkan migrasi ke microservice penuh jika platform
berkembang lintas kota/wilayah UMKM.

Prioritaskan Fase 1 (MVP) untuk memvalidasi apakah model "etalase +
redirect" ini benar-benar dipakai UMKM sebelum berinvestasi ke fitur
lanjutan seperti dashboard statistik atau rating toko.
