<div align="center">

# 🗓️ SmartScheduling — Sistem Manajemen & Penjadwalan Aset Kampus

**Platform terpadu peminjaman fasilitas, inventaris, dan kendaraan operasional kampus berbasis Laravel dengan validasi anti-bentrok otomatis, manajemen multi-supir, serta tiket digital QR E-Pass.**

[![Laravel](https://img.shields.io/badge/Laravel-11.x%20%7C%2012.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.x-38B2AC?style=flat-square&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![Alpine.js](https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=flat-square&logo=alpine.js&logoColor=white)](https://alpinejs.dev)
[![SQLite](https://img.shields.io/badge/Database-SQLite%20%7C%20MySQL-003B57?style=flat-square&logo=sqlite&logoColor=white)](https://sqlite.org)

🌐 **Live Demo:** [smartscheduling.alwaysdata.net](https://smartscheduling.alwaysdata.net/)

</div>

---

## ✨ Fitur Utama

### 1. Public Live Availability Dashboard (`/`)
* Menampilkan katalog fasilitas, barang inventaris, dan kendaraan operasional secara *real-time* tanpa perlu login.
* Status ketersediaan dinamis: **Tersedia**, **Dipinjam**, **Buffer (Inspeksi/Cuci)**, dan **Perbaikan**.

### 2. Smart Conflict Resolver & Auto-Buffer
* **Deteksi Bentrok Real-Time:** Mencegah *double-booking* baik di sisi antarmuka (Alpine.js) maupun transaksi database (`lockForUpdate`).
* **Rekomendasi Cerdas Otomatis:** Jika jadwal yang dipilih bertabrakan, sistem otomatis menyarankan **slot waktu kosong terdekat** dengan durasi yang sama serta **aset sejenis yang tersedia**.
* **Dynamic Buffer Time:** Jeda otomatis **30 menit** untuk aset/ruangan standar dan **60 menit** untuk kategori kendaraan (cuci unit, pengisian BBM, pengecekan mesin, serta jeda istirahat supir).
* **SLA & No-Show Auto-Release:** Pembebasan slot otomatis apabila pengajuan melewati batas SLA persetujuan Admin (24 jam) atau peminjam tidak hadir (*no-show*).

### 3. Fleet & Multi-Driver Dispatch (Pola A — Admin Dispatch)
* **Opsi Layanan Fleksibel:** Peminjam dapat memilih **Dengan Supir Kampus** atau **Lepas Kunci** (wajib mencantumkan nomor SIM aktif).
* **Pengecekan Bentrok Ganda (*Dual-Resource*):** Validasi ketersediaan unit kendaraan sekaligus jadwal supir aktif yang memiliki kualifikasi SIM sesuai (`SIM A` / `SIM B1`).
* **Dashboard Khusus Supir (`/supir/dashboard`):** Tampilan *mobile-first* untuk melihat jadwal keberangkatan aktif, mengubah status dinas (`Siap Tugas` / `Libur`), dan tombol kontak cepat WhatsApp ke peminjam.

### 4. Digital QR E-Pass & Inspeksi Lapangan
* **Tiket QR Terenkripsi:** Setiap pengajuan yang disetujui menghasilkan tiket **QR E-Pass** (`TRX-{ID}-{HMAC}`) yang menampilkan detail jadwal, pelat nomor kendaraan, serta nama & kontak supir yang ditugaskan.
* **Scanner Kamera Petugas (`html5-qrcode`):** Petugas Gudang/Pool memindai QR E-Pass melalui kamera perangkat untuk proses **Serah Terima Awal** (*Check-Out*) dan **Pengembalian** (*Check-In*), termasuk pencatatan odometer (`KM Awal/Akhir`) dan level BBM.

---

## 👥 Pembagian Hak Akses (Multi-Role)

| Role | Hak Akses & Tanggung Jawab Utama |
| :--- | :--- |
| **Admin (Sarpras)** | Verifikasi & persetujuan pengajuan, penugasan supir (*dispatch*), pengelolaan master aset, kategori, pengguna, dan jam operasional. |
| **Petugas (Gudang/Pool)** | Pemindaian QR E-Pass saat serah terima & pengembalian, inspeksi fisik aset, odometer, serta pencatatan pelanggaran keterlambatan. |
| **Peminjam** | Cek jadwal kosong, pengajuan peminjaman aset/kendaraan, memantau status SLA, serta mengakses kartu QR E-Pass. |
| **Supir** | Melihat daftar tugas mengemudi aktif, mengatur status kesiapan tugas (`Siap Tugas` / `Libur`), dan koordinasi WhatsApp dengan peminjam. |
| **Pimpinan** | Pemantauan ringkasan utilisasi aset, armada kendaraan, dan statistik peminjaman kampus. |

---

## 🛠️ Teknologi yang Digunakan

* **Backend:** PHP 8.2+, Laravel Framework
* **Frontend:** Blade Templates, Tailwind CSS, Alpine.js
* **Database:** SQLite / MariaDB / MySQL
* **Library Pendukung:** `html5-qrcode` (pemindaian QR berbasis kamera web), Carbon (kalkulasi interval & buffer waktu)

---

## 🚀 Panduan Instalasi Lokal / Codespace

1. **Clone repositori & masuk ke direktori proyek**
   ```bash
   git clone [https://github.com/username-anda/nama-repo-anda.git](https://github.com/username-anda/nama-repo-anda.git)
   cd nama-repo-anda
   ```

2. **Instal dependensi PHP & JavaScript**
   ```bash
   composer install
   npm install && npm run build
   ```
<<<<<<< HEAD

3. **Konfigurasi environment & database**
   ```bash
   cp .env.example .env
   php artisan key:generate
   touch database/database.sqlite
   php artisan migrate
   ```

4. **Jalankan server aplikasi**
   ```bash
   php artisan serve
   ```

---

=======

3. **Konfigurasi environment & database**
   ```bash
   cp .env.example .env
   php artisan key:generate
   touch database/database.sqlite
   php artisan migrate
   ```

4. **Jalankan server aplikasi**
   ```bash
   php artisan serve
   ```

---
>>>>>>> main
