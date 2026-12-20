# SKIN ITG — Sistem Informasi Kemahasiswaan Terpadu
**Institut Teknologi Garut (Versi 3.0 — Arsitektur SOTK Dua Kamar & Satgas PPKPT Terintegrasi)**

[![Laravel CI](https://github.com/rhizu05/SISTEM-ORMAWA-BARU-ITG/actions/workflows/laravel-ci.yml/badge.svg)](https://github.com/rhizu05/SISTEM-ORMAWA-BARU-ITG/actions/workflows/laravel-ci.yml)
[![Playwright Tests](https://github.com/rhizu05/SISTEM-ORMAWA-BARU-ITG/actions/workflows/playwright.yml/badge.svg)](https://github.com/rhizu05/SISTEM-ORMAWA-BARU-ITG/actions/workflows/playwright.yml)
[![PHP Version](https://img.shields.io/badge/PHP-8.3%20%7C%208.4-777BB4?logo=php)](https://www.php.net/)
[![Laravel Version](https://img.shields.io/badge/Laravel-12%20%2F%2013-FF2D20?logo=laravel)](https://laravel.com/)
[![Tailwind CSS](https://img.shields.io/badge/TailwindCSS-v3%20%2F%20v4-38B2AC?logo=tailwind-css)](https://tailwindcss.com/)

Aplikasi terpadu tata kelola kemahasiswaan, persuratan digital ormawa, pengajuan anggaran berbasis saldo riil, sistem otorisasi **SOTK Dua Kamar** (jalur HIMA via Prodi–Dekanat vs UKM via BEM–BPM), **Mesin Klasifikasi Risiko Satgas PPKPT (R1–R5)**, peminjaman sarana prasarana cerdas, serta portal layanan publik mahasiswa berbasis **Laravel + Tailwind CSS + Alpine.js + Spatie Permission + DomPDF + PhpSpreadsheet**.

---

## 📌 Struktur Tata Kelola & Arsitektur Versi 3.0

Sistem ini menerapkan **SOTK Dua Kamar** untuk memisahkan secara tegas alur pembinaan organisasi mahasiswa tingkat Program Studi/Fakultas (**HIMA**) dan organisasi tingkat Institusi (**UKM / BEM / BPM**):

### Pembagian 2 Fakultas & 5 Program Studi / HIMA (`App\Data\FakultasProdiConfig`)
1. **Fakultas Ilmu Komputer (Ilkom)** (`dekanat_ilkom`)
   - **Sistem Informasi (`SI` / SISFO)** &rarr; `prodi_si` membina `himasi` (*HIMA Sistem Informasi*)
   - **Teknik Informatika (`IF` / INFOR)** &rarr; `prodi_if` membina `himaif` (*HIMA Informatika ITG*)
2. **Fakultas Teknik Perencanaan** (`dekanat_ftp`)
   - **Teknik Industri (`TI`)** &rarr; `prodi_ti` membina `himati` (*HIMA Teknik Industri ITG*)
   - **Teknik Sipil (`TS`)** &rarr; `prodi_ts` membina `himats` (*HIMA Teknik Sipil ITG*)
   - **Arsitektur (`AR`)** &rarr; `prodi_ar` membina `himaar` (*HIMA Arsitektur ITG*)

---

## 🌟 Pilar & Alur Utama Sistem

### 1. Alur Pengajuan Kegiatan & Mesin Risiko Satgas PPKPT (`R1–R5`)
Setiap pengajuan kegiatan (kecuali pengadaan barang murni) otomatis dinilai melalui instrumen **Identifikasi Risiko & Rekomendasi Satgas PPKPT (`SatgasRiskEngine`)**:
- **R1 (Risiko Sangat Rendah)** &rarr; Jalur reguler langsung sesuai kamar masing-masing.
- **R2 (Risiko Rendah)** &rarr; Jalur reguler + notifikasi otomatis ke Satgas PPKPT & kewajiban Pakta Integritas PPKPT.
- **R3 (Risiko Sedang)** &rarr; Wajib telaah & rekomendasi tertulis **Satgas PPKPT** + SOP Kegiatan.
- **R4 (Risiko Tinggi)** &rarr; Wajib telaah **Satgas PPKPT**, **Berita Acara R4**, SOP Kegiatan, Rencana Tanggap Darurat, & Izin Orang Tua bila dipersyaratkan.
- **R5 (Unsur Terlarang / Ditolak Otomatis)** &rarr; Diblokir sistem apabila terdapat jawaban `Ya` pada unsur terlarang `B01–B22` atau pemicu terlarang `F`/`RK`.

**Alur Persetujuan Proposal:**
- **Jalur HIMA (Kamar Akademik-Kemahasiswaan):**  
  `HIMA` &rarr; `Kaprodi` &rarr; `Dekanat Fakultas` &rarr; `[Satgas PPKPT jika R3/R4]` &rarr; `Bendahara (jika butuh dana) / Selesai Izin (jika non-dana)` + **Notifikasi Informasi ke BKHM & WR3 (tanpa verifikasi)** &rarr; `LPJ HIMA`
- **Jalur UKM / Non-HIMA (Kamar Eksekutif-Legislatif):**  
  `UKM` &rarr; `BEM` &rarr; `BPM` &rarr; `[Satgas PPKPT jika R3/R4]` &rarr; `BKHM (Persetujuan)` &rarr; `WR3 (TTD Digital QR)` &rarr; `Bendahara (Jika butuh dana)` &rarr; `LPJ UKM`

### 2. Peminjaman Sarana, Prasarana & Peralatan
- **Jalur HIMA:** `HIMA` &rarr; **ACC Kaprodi** (`prodi`) &rarr; **Persetujuan Sarpras** (`sarpras`) &rarr; Cetak Surat Izin/Bukti Peminjaman.
- **Jalur UKM / BEM / BPM:** `Ormawa` &rarr; `BKHM` (untuk ruangan BEM/BPM/umum) / `Sarpras`.
- Dilengkapi pengecekan otomatis jadwal perkuliahan (`JadwalKuliah`) dan antrean ruangan agar tidak bentrok dengan kelas akademik.

### 3. Alur Pelaporan Pertanggungjawaban (LPJ) & Pengesahan QR
- **LPJ HIMA:** `HIMA` (unggah LPJ 3 format: Kegiatan, Barang, atau Lomba) &rarr; **Kaprodi** (`lpj_prodi_review`) &rarr; **Dekanat Fakultas** (`lpj_dekanat_review` + TTD Digital QR Dekanat) &rarr; **Selesai** (`completed`).
- **LPJ UKM / BEM / BPM:** `Ormawa` &rarr; `BKHM` &rarr; **Selesai**.
- Tersedia cetak **Lembar Pengesahan LPJ PDF** ber-QR Code dan **Surat Izin Kegiatan HIMA PDF** standar (`pengajuan.surat-izin-pdf`).

### 4. Fitur Pembinaan & Pengawasan Prodi & Dekanat
- **Dashboard Pembina HIMA (Kaprodi)** & **Dashboard Dekanat Fakultas** (`dashboard/prodi_dekanat`).
- **ACC Program Kerja HIMA:** Kaprodi menyetujui atau memberi arahan revisi Program Kerja HIMA (`proker.acc-prodi`) sebelum diajukan sebagai kegiatan.
- **Transparansi Dana HIMA (`/monitoring/dana-hima`):** Kaprodi dan Dekanat memantau pagu awal, dana terpakai, persentase serapan, sisa saldo kas, bukti transfer pencairan, serta histori mutasi kas HIMA sesuai lingkup Prodi/Fakultasnya (dengan kontrol akses ketat lintas Prodi/Fakultas).
- **Monitoring Terpadu:** Tracking Kegiatan HIMA (`/monitoring/kegiatan-hima`), Rekap Peminjaman Sarpras (`/monitoring/peminjaman-hima`), Monitoring SP (`/monitoring/sp`), Arsip Digital (`/archive`), dan Capaian Prestasi (`/prestasi`).

### 5. Generator Dokumen Proposal, TOR Kegiatan & Persuratan Digital
- **Generator Proposal + TOR Kegiatan Otomatis:** Ormawa dapat menyusun naskah proposal resmi sekaligus melampirkan **Term of Reference (TOR) Kegiatan** (tujuan, indikator keberhasilan, jadwal sesi, narasumber/PJ, dan rincian kebutuhan) yang otomatis di-merge ke PDF proposal & dapat dicetak ulang.
- **Kustomisasi Fitur HIMA oleh BKHM:** BKHM dapat mengaktifkan/menonaktifkan modul layanan yang muncul bagi HIMA melalui matriks pengaturan fitur BKHM.
- **Generator 13 Kategori Surat & TTD QR:** Pembuatan surat tugas, izin, undangan, mandat, hingga kop surat mandiri HIMA/UKM dengan pengamanan tanda tangan digital.

### 6. Portal Layanan Publik Mahasiswa (Guest Ticketing)
- Aspirasi Mahasiswa (opsi anonim), Konseling Rahasia BKHM (enkripsi *at-rest*), serta Lapor Capaian Prestasi & Pengajuan Dana Delegasi (Individu/Tim) lengkap dengan pelacakan kode tiket (`SKIN-TKT-YYYY-XXXX`).

---

## 🚀 Panduan Inisialisasi Proyek (Lokal)

### 1. Kloning Repositori
```bash
git clone https://github.com/rhizu05/SISTEM-ORMAWA-BARU-ITG.git sistem_keuangan
cd sistem_keuangan
```

### 2. Instalasi Dependensi Backend & Frontend
Pastikan PHP minimal **8.3 / 8.4** dan Node.js minimal **v18+**:
```bash
composer install
npm install
```

### 3. Konfigurasi Environment (`.env`) & Database
```bash
copy .env.example .env   # Windows (atau cp .env.example .env di Linux/macOS)
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
npm run build
```

### 4. Jalankan Server Lokal
```bash
php artisan serve --host=127.0.0.1 --port=8000
```
Akses aplikasi melalui peramban: **`http://127.0.0.1:8000`**

---

## 🔑 Kredensial Akun Default (Lingkungan Lokal / Pengujian)

Seluruh akun seeder (`Database\Seeders\UserSeeder`) menggunakan kata sandi default: **`password`**

| Peran / Aktor | Email Login | Username | Lingkup & Keterangan Akses |
| :--- | :--- | :--- | :--- |
| **Admin Sistem** | `admin@test.com` | `admin` | Pengelolaan pengguna & konfigurasi institusi. |
| **BKHM** | `bkhm@test.com` | `bkhm` | Saldo ormawa, kontrol fitur HIMA, verifikasi UKM/prestasi, mengetahui izin HIMA. |
| **Wakil Rektor III** | `wr3@test.com` | `wr3` | Pengesahan final tingkat kampus & TTD Digital QR SHA-256. |
| **Satgas PPKPT** | `satgas.ppks@test.com` | `satgas_ppks` | Telaah kegiatan risiko R3/R4, berita acara R4, & penerbitan SP etika. |
| **Dekanat Ilkom** | `dekanat.ilkom@test.com` | `dekanat_ilkom` | Dekanat Fakultas Ilmu Komputer (`SI`, `IF`) & pengesahan LPJ HIMA Ilkom. |
| **Dekanat FTP** | `dekanat.ftp@test.com` | `dekanat_ftp` | Dekanat Fakultas Teknik Perencanaan (`TI`, `TS`, `AR`) & pengesahan LPJ HIMA FTP. |
| **Kaprodi SISFO** | `prodi.si@test.com` | `prodi_si` | Pembina `himasi`: ACC Proker, proposal, sarpras, LPJ, & dana HIMA SI. |
| **Kaprodi INFOR** | `prodi.if@test.com` | `prodi_if` | Pembina `himaif`: ACC Proker, proposal, sarpras, LPJ, & dana HIMA IF. |
| **Kaprodi Industri** | `prodi.ti@test.com` | `prodi_ti` | Pembina `himati`: ACC Proker, proposal, sarpras, LPJ, & dana HIMA TI. |
| **Kaprodi Sipil** | `prodi.ts@test.com` | `prodi_ts` | Pembina `himats`: ACC Proker, proposal, sarpras, LPJ, & dana HIMA TS. |
| **Kaprodi Arsitektur** | `prodi.ar@test.com` | `prodi_ar` | Pembina `himaar`: ACC Proker, proposal, sarpras, LPJ, & dana HIMA AR. |
| **BEM ITG** | `bem@test.com` | `bem` | Verifikasi tahap 1 UKM/Ormawa tingkat institut & kurasi berita. |
| **BPM ITG** | `bpm@test.com` | `bpm` | Verifikasi tahap 2 UKM, monitoring anggaran UKM/BEM, & aspirasi. |
| **Sarpras** | `sarpras@test.com` | `sarpras` | Persetujuan akhir peminjaman tempat/barang & jadwal perkuliahan. |
| **Bendahara** | `bendahara@test.com` | `bendahara` | Pencairan dana termin & upload bukti transfer. |
| **HIMA (5 Prodi)** | `himasi@test.com` / `himaif@test.com` / `himati@test.com` / `himats@test.com` / `himaar@test.com` | `himasi`, `himaif`, `himati`, `himats`, `himaar` | Akun masing-masing HIMA di bawah Prodi & Fakultas terkait. |
| **UKM Olahraga** | `ukm.olahraga@test.com` | `ukmolahraga` | Contoh akun UKM tingkat institut (jalur BEM &rarr; BPM &rarr; BKHM &rarr; WR3). |

---

## 🧪 Pengujian Otomatis

```bash
# Menjalankan seluruh unit & feature test PHPUnit:
php artisan test

# Menjalankan pengujian khusus SOTK Dua Kamar, Satgas Risk, Peminjaman HIMA, LPJ HIMA, & Transparansi Dana:
php artisan test tests/Feature/SatgasRiskAndSotkDuaKamarTest.php
```

---

## 👥 Tim Pengembang & Inisiator Proyek

Proyek ini diinisiasi, dikembangkan bersama, dan disempurnakan hingga siap operasional oleh mahasiswa Institut Teknologi Garut:

- **Pencetus, Arsitek Awal & Lead Penyempurna Akhir Sistem (S1 Sistem Informasi ITG):**
  - **Rd Moch Reikhan Ibnu** (NIM: `2407013` — S1 Sistem Informasi) &mdash; Pencetus konsep & arsitek awal proyek sekaligus pengembang yang menuntaskan penyempurnaan akhir sistem (SOTK Dua Kamar, Satgas PPKPT R1–R5, Transparansi Dana HIMA, Generator TOR, & finalisasi operasional) &bull; [LinkedIn](https://www.linkedin.com/in/rdhanss) &bull; [GitHub](https://github.com/rdreikhan-commits)
- **Tim Pengembang Lanjutan v3.0 (S1 Teknik Informatika ITG):**
  - **Muhamad Ar Rasyid Rizki Oktavian** (NIM: `2306045` — S1 Teknik Informatika) &mdash; [GitHub: @rhizu05](https://github.com/rhizu05) &bull; [LinkedIn](https://www.linkedin.com/in/rasyidoktavian)
  - **Sep Naufal Dzimar Sadli** (NIM: `2306078` — S1 Teknik Informatika) &mdash; [GitHub: @SepNaufal](https://github.com/SepNaufal) &bull; [LinkedIn](https://www.linkedin.com/in/sep-naufal-dzimar-sadli-616035348)

---

## 📁 Referensi Dokumentasi Proyek

- **Panduan Alur & Penggunaan Sistem:** [`PANDUAN_PENGGUNAAN_DAN_ALUR_SISTEM.md`](PANDUAN_PENGGUNAAN_DAN_ALUR_SISTEM.md)
- **Naskah Lengkap Dashboard & SOP Fitur:** [`NASKAH_ALUR_PENGGUNAAN_DAN_DASHBOARD_SKIN_ITG.md`](NASKAH_ALUR_PENGGUNAAN_DAN_DASHBOARD_SKIN_ITG.md)
- **Panduan Deployment Produksi:** [`PRODUCTION_DEPLOYMENT_GUIDE.md`](PRODUCTION_DEPLOYMENT_GUIDE.md)
- **Spesifikasi Frontend & Standar Desain UI/UX:** [`FRONTEND_UIUX_REQUIREMENTS.md`](FRONTEND_UIUX_REQUIREMENTS.md)

---

## 📄 Lisensi & Hak Cipta

Hak Cipta &copy; 2026 **Institut Teknologi Garut (ITG)**. Seluruh hak cipta dilindungi undang-undang.
