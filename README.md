# Sistem Inventory Gudang Internal (Laravel + Vue 3 Inertia TypeScript)

Sistem Inventory Gudang Internal adalah aplikasi manajemen inventaris real-time premium yang dirancang untuk mengelola produk, multi-satuan (multi-unit), supplier/vendor, transaksi stok masuk-keluar dengan barcode scanner, serta alur kerja Purchase Order (PO) hingga penerimaan barang secara dinamis.

Aplikasi ini dibangun menggunakan stack modern:
- **Backend:** Laravel 12 (PHP 8.2) & MySQL 8.0
- **Frontend:** Vue 3 (Inertia.js, TypeScript, Tailwind CSS)
- **Containerization:** Docker Compose (Nginx, Node, MySQL)

---

## 🌟 Fitur Utama

1. **Dashboard Premium & KPI:**
   - Ringkasan KPI utama (Total Produk, Total Supplier, PO Menunggu, Produk Low Stock).
   - Live Alerts untuk stok yang menipis (di bawah stok minimal).
   - Tabel aktivitas Purchase Order terupdate.

2. **Manajemen Produk & Multi-Satuan:**
   - Pengelompokan produk berdasarkan Kategori & Supplier default.
   - Upload gambar produk.
   - **Sistem Multi-Unit Dinamis:** Konfigurasi unit dasar (misal: `pcs` dengan conversion factor `1`) dan unit konversi lainnya (misal: `box` = `10 pcs`, `lusin` = `12 pcs`).

3. **Ledger Transaksi Stok Aktual:**
   - Riwayat pergerakan stok dicatat menggunakan sistem *Ledger* (`stock_transactions`) untuk menjamin akurasi audit data.
   - **Pencegahan Stok Minus:** Sistem otomatis memblokir transaksi keluar jika proyeksi stok akhir bernilai negatif.

4. **Integrasi Barcode Scanner:**
   - Kolom pencarian barcode pada modul transaksi stok memfasilitasi pencatatan cepat menggunakan perangkat hardware scanner maupun input teks keyboard standar.

5. **Workflow Purchase Order (PO):**
   - Pembuatan draft PO dengan estimasi harga.
   - Konfirmasi pemesanan (`Draft` ➔ `Ordered`).
   - **Penerimaan Barang Dinamis:** Petugas dapat menginput jumlah barang yang datang secara bertahap (`Ordered` ➔ `Partial` ➔ `Received`). Stok produk otomatis bertambah berdasarkan unit yang dipilih saat barang diterima.

6. **Laporan Mutasi & Ekspor CSV:**
   - Filter mutasi stok berdasarkan tanggal, tipe transaksi, dan produk.
   - **Export CSV / Excel** instan untuk kebutuhan pelaporan eksternal.
   - Desain layout cetak ramah printer (Print-friendly CSS).

---

## 📂 Struktur Database Utama

Aplikasi menggunakan 8 tabel utama yang saling berelasi:
- `users`: Data pengguna beserta tingkatan hak akses (`admin`, `gudang`, `viewer`).
- `categories`: Kategori produk.
- `suppliers`: Kontak & alamat supplier/vendor.
- `products`: Katalog produk (SKU, Nama, Barcode, Gambar, Stok Minimal).
- `product_units`: Matriks multi-satuan pendukung konversi.
- `stock_transactions`: Buku kas mutasi pergerakan stok.
- `purchase_orders`: Kepala transaksi pemesanan barang.
- `purchase_order_items`: Detail item barang pesanan PO beserta riwayat penerimaan.

---

## 🚀 Panduan Menjalankan Aplikasi (Docker)

Pastikan Docker & Docker Compose sudah terpasang di komputer Anda.

### 1. Kloning & Persiapan Environment
Pindahkan direktori kerja ke folder project:
```bash
cd /home/gogoropc/inventory
```

### 2. Nyalakan Container Docker
Nyalakan container database MySQL, Node, dan Laravel Application:
```bash
docker compose up -d
```

### 3. Eksekusi Migrasi & Data Seeder
Jalankan perintah migrasi dan pengisian data dummy awal di dalam container PHP:
```bash
docker compose exec app php artisan migrate:fresh --seed
```

### 4. Buat Symlink Storage Gambar
Hubungkan folder storage agar foto produk dapat diakses di publik:
```bash
docker compose exec app php artisan storage:link
```

### 5. Jalankan Server Frontend Vite
Nyalakan Vite compiler untuk merender tampilan Vue 3:
```bash
docker compose exec node npm run dev
```

---

## 🔑 Akun Uji Coba (Credentials)

Sistem telah dilengkapi dengan data *dummy* awal. Gunakan akun berikut untuk masuk ke aplikasi (Password untuk semua akun adalah **`password`**):

| Role / Tingkat Akses | Email | Deskripsi Hak Akses |
| :--- | :--- | :--- |
| **Administrator** | `admin@inventory.test` | Memiliki akses penuh terhadap seluruh menu, input data, modifikasi, dan konfirmasi PO. |
| **Petugas Gudang** | `gudang@inventory.test` | Dapat mencatat mutasi barang keluar/masuk dan memproses penerimaan PO. |
| **Viewer** | `viewer@inventory.test` | Akses hanya-baca (*read-only*), tidak dapat menambah/mengedit data, namun dapat memantau stok dan mencetak laporan. |

---

## 🌐 Akses Aplikasi
- Web Utama: [http://localhost:8000](http://localhost:8000)
- Vite Asset Server (CORS Enabled): [http://localhost:5173](http://localhost:5173)

---

## 🤝 Lisensi
Sistem dikembangkan untuk penggunaan internal perusahaan.
