# Champions Sports Gowa

Aplikasi web untuk **Toko Champions Sports Gowa**, toko perlengkapan bulutangkis di Jl. H. Agus Salim No.16, Somba Opu, Kabupaten Gowa. Proyek PjBL mata kuliah Desain dan Pemrograman Web.

## Tentang proyek

Pemilik toko masih mencatat penjualan memakai nota dan tidak mencatat stok. Web ini dibuat untuk dua kebutuhan:

- **Pemilik dan keluarga**: kasir (POS), pencatatan stok masuk dan opname, antrean pasang senar, piutang, dan laporan penjualan.
- **Calon pembeli**: katalog dengan status stok, supaya mereka tahu barang tersedia sebelum datang ke toko.

Pembayaran online dan pengiriman tidak termasuk cakupan. Semua transaksi dilakukan langsung di toko. Rincian lengkap ada di [dokumen PRD](docs/PRD-Champions-Sports-Gowa.pdf).

## Status

Tahap desain UI/UX selesai dalam bentuk halaman HTML statis. Data pada halaman masih berupa contoh dan belum tersimpan.

Tahap berikutnya: dipindahkan ke **Laravel + MySQL** (Blade template, autentikasi, dan basis data).

## Daftar halaman

**Publik**

| Halaman          | File                  |
| ---------------- | --------------------- |
| Beranda          | `index.html`          |
| Katalog          | `katalog.html`        |
| Detail barang    | `detail-barang.html`  |
| Pasang senar     | `senar.html`          |
| Toko kami        | `toko-kami.html`      |
| Masuk dan daftar | `login-register.html` |

**Admin** (folder `admin/`)

| Halaman           | File                           |
| ----------------- | ------------------------------ |
| Dashboard         | `admin/dashboard.html`         |
| Kasir             | `admin/kasir.html`             |
| Produk            | `admin/produk.html`            |
| Stok              | `admin/stok.html`              |
| Pesanan senar     | `admin/pesanan-senar.html`     |
| Piutang           | `admin/piutang.html`           |
| Laporan penjualan | `admin/laporan-penjualan.html` |
| Profil            | `admin/profil.html`            |

## Struktur folder

```
.
├── index.html
├── katalog.html, detail-barang.html, senar.html, toko-kami.html, login-register.html
├── admin/            halaman untuk pemilik dan keluarga
├── assets/
│   ├── css/
│   ├── js/
│   └── img/
├── docs/             dokumen PRD
└── README.md
```

## Menjalankan

Buka `index.html` di browser, atau lihat lewat GitHub Pages. Tidak perlu instalasi apa pun.

## Teknologi

- Sekarang: HTML, CSS, dan JavaScript tanpa framework, font Inter dari Google Fonts.
- Rencana: Laravel, MySQL, dan Tailwind CSS.
