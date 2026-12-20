# MODUL PANDUAN ALUR DAN PENGGUNAAN SISTEM (SKIN ITG)
**Sistem Informasi Kemahasiswaan, Tata Kelola Ormawa (SOTK Dua Kamar), Satgas PPKPT, Persuratan Digital, dan Layanan Publik**  
*Institut Teknologi Garut — Versi Mutakhir 2026*

---

## DAFTAR ISI
1. [Pendahuluan & Arsitektur Peran (12 Aktor Sistem)](#1-pendahuluan--arsitektur-peran-12-aktor-sistem)
2. [Struktur SOTK Dua Kamar (2 Fakultas & 5 Prodi/HIMA)](#2-struktur-sotk-dua-kamar-2-fakultas--5-prodihima)
3. [Alur Bisnis Utama (Workflow)](#3-alur-bisnis-utama-workflow)
   - [3.1 Alur Pengajuan Kegiatan & Klasifikasi Risiko Satgas PPKPT (R1–R5)](#31-alur-pengajuan-kegiatan--klasifikasi-risiko-satgas-ppkpt-r1r5)
   - [3.2 Alur Program Kerja HIMA (ACC Kaprodi) & Monitoring](#32-alur-program-kerja-hima-acc-kaprodi--monitoring)
   - [3.3 Alur Peminjaman Sarana Prasarana & Peralatan](#33-alur-peminjaman-sarana-prasarana--peralatan)
   - [3.4 Alur Pelaporan Pertanggungjawaban (LPJ HIMA vs UKM)](#34-alur-pelaporan-pertanggungjawaban-lpj-hima-vs-ukm)
   - [3.5 Transparansi Dana HIMA & Pencairan Bendahara](#35-transparansi-dana-hima--pencairan-bendahara)
   - [3.6 Generator Proposal, TOR Kegiatan, & Surat Izin PDF](#36-generator-proposal-tor-kegiatan--surat-izin-pdf)
4. [Matriks Hak Akses Ringkas](#4-matriks-hak-akses-ringkas)
5. [Daftar Kredensial Uji Coba Default](#5-daftar-kredensial-uji-coba-default)

---

## 1. PENDAHULUAN & ARSITEKTUR PERAN (12 AKTOR SISTEM)

Sistem Informasi Kemahasiswaan Terpadu (**SKIN ITG**) menerapkan arsitektur **SOTK Dua Kamar** untuk menyelaraskan pengawasan akademik-kemahasiswaan di tingkat Program Studi/Fakultas bagi **HIMA**, serta jalur kelembagaan mahasiswa di tingkat institut bagi **UKM / BEM / BPM**.

### 12 Aktor / Role Sistem:
1. **ORMAWA — HIMA (5 Himpunan Prodi):** Mengajukan Proker, proposal/TOR kegiatan, peminjaman sarpras, pencairan dana, serta LPJ melalui jalur **Kaprodi &rarr; Dekanat**.
2. **ORMAWA — UKM:** Unit Kegiatan Mahasiswa tingkat institut yang mengajukan kegiatan melalui jalur **BEM &rarr; BPM &rarr; BKHM &rarr; WR3**.
3. **PRODI (Kaprodi — 5 Akun Prodi):** Pembina langsung HIMA Program Studi. Berwenang memberi **ACC Program Kerja**, verifikasi proposal kegiatan HIMA, verifikasi tahap awal **peminjaman sarpras & alat HIMA**, verifikasi tahap awal **LPJ HIMA**, dan mengawasi **Transparansi Dana HIMA** (`SI`, `IF`, `TI`, `TS`, `AR`).
4. **DEKANAT (2 Fakultas):** Pimpinan Fakultas Ilmu Komputer (`dekanat_ilkom`) dan Fakultas Teknik Perencanaan (`dekanat_ftp`). Mengesahkan proposal kegiatan HIMA lintas Prodi fakultasnya, mengesahkan final **LPJ HIMA** dengan TTD Digital QR, serta memantau dana, SP, arsip, dan prestasi HIMA fakultas.
5. **BEM (Badan Eksekutif Mahasiswa):** Verifikator tahap 1 untuk pengajuan UKM serta kurator berita/agenda ormawa.
6. **BPM (Badan Perwakilan Mahasiswa):** Verifikator tahap 2 untuk pengajuan UKM, pengawas anggaran UKM/BEM, pengelola aspirasi mahasiswa, dan penerbit SP parlemen.
7. **SATGAS PPKPT (`satgas_ppks`):** Menilai dan menerbitkan rekomendasi tertulis untuk kegiatan dengan tingkat risiko **R3** dan **R4** (beserta Berita Acara R4), menerima notifikasi pemantauan untuk **R2**, serta menerbitkan usulan SP pelanggaran etika/PPKPT.
8. **BKHM (Biro Kemahasiswaan & Hubungan Alumni):** Verifikator utama UKM tingkat institut, penerima status *Mengetahui* pada perizinan HIMA SOTK Dua Kamar, pengatur matriks visibilitas fitur HIMA, pengelola pagu dana ormawa, dan verifikator tiket prestasi mandiri.
9. **WR3 (Wakil Rektor III Bidang Kemahasiswaan):** Pengesahan tertinggi tingkat kampus dan penandatangan digital QR (SHA-256) pada surat izin kegiatan maupun SP institusional.
10. **BENDAHARA:** Eksekutor pencairan dana bertahap (termin) ke rekening ormawa dan pengunggah bukti transfer.
11. **SARPRAS:** Pengelola master ruangan, barang inventaris, jadwal kuliah anti-bentrok, dan persetujuan akhir peminjaman sarpras/alat (setelah ACC Prodi untuk HIMA).
12. **ADMIN & MAHASISWA UMUM (Portal Publik):** Admin mengelola user dan konfigurasi pejabat; Mahasiswa Umum mengakses layanan aspirasi, konseling rahasia, dan pelaporan prestasi tanpa login.

---

## 2. STRUKTUR SOTK DUA KAMAR (2 FAKULTAS & 5 PRODI/HIMA)

| Fakultas | Dekanat | Program Studi (Kode) | Akun Kaprodi | Akun HIMA Binaan |
|---|---|---|---|---|
| **Fakultas Ilmu Komputer** | `dekanat_ilkom` | Sistem Informasi (`SI` / SISFO) | `prodi_si` | `himasi` |
| **Fakultas Ilmu Komputer** | `dekanat_ilkom` | Teknik Informatika (`IF` / INFOR) | `prodi_if` | `himaif` |
| **Fakultas Teknik Perencanaan** | `dekanat_ftp` | Teknik Industri (`TI`) | `prodi_ti` | `himati` |
| **Fakultas Teknik Perencanaan** | `dekanat_ftp` | Teknik Sipil (`TS`) | `prodi_ts` | `himats` |
| **Fakultas Teknik Perencanaan** | `dekanat_ftp` | Arsitektur (`AR`) | `prodi_ar` | `himaar` |

Setiap akun `prodi` hanya dapat melihat dan memproses HIMA di Program Studinya sendiri, dan setiap akun `dekanat` hanya membawahi Prodi & HIMA di Fakultasnya masing-masing.

---

## 3. ALUR BISNIS UTAMA (WORKFLOW)

### 3.1 Alur Pengajuan Kegiatan & Klasifikasi Risiko Satgas PPKPT (R1–R5)

Pada formulir pengajuan kegiatan (selain pengadaan barang murni), sistem menjalankan `App\Services\SatgasRiskEngine` secara otomatis untuk menentukan kategori risiko (`R1`–`R5`):

```mermaid
flowchart TD
    Start([Pengajuan Kegiatan]) --> Risk{SatgasRiskEngine R1-R5}
    Risk -->|R5: Unsur Terlarang B01-B22 / F / RK| Blocked([Diblokir Otomatis - R5])
    Risk -->|R1-R4 Lolos Screening| Tipe{Jenis Pengaju}

    Tipe -->|HIMA| Prodi[1. Kaprodi Review]
    Prodi --> Dekan[2. Dekanat Fakultas Review]
    Dekan --> CekRisikoH{Risiko R3 atau R4?}
    CekRisikoH -->|Ya: R3/R4| SatgasH[3a. Telaah Satgas PPKPT]
    SatgasH -.->|Info Tanpa Verifikasi| InfoBW[Notifikasi Info ke BKHM & WR3]
    CekRisikoH -->|Tidak: R1/R2| InfoBW
    SatgasH --> DanaH{Butuh Dana?}
    CekRisikoH -->|Tidak: R1/R2| DanaH
    DanaH -->|Ya| Bend[6. Bendahara Cairkan Termin]
    DanaH -->|Tidak / Izin Saja| LPJ

    Tipe -->|UKM / Non-HIMA| BEM[1. BEM Review]
    BEM --> BPM[2. BPM Review]
    BPM --> CekRisikoU{Risiko R3 atau R4?}
    CekRisikoU -->|Ya: R3/R4| SatgasU[3a. Telaah Satgas PPKPT]
    SatgasU --> BKHM_U[4. BKHM Persetujuan]
    CekRisikoU -->|Tidak: R1/R2| BKHM_U
    BKHM_U --> WR3[5. Pengesahan WR3 + TTD QR]

    WR3 --> Dana{Butuh Pencairan Dana?}
    Dana -->|Ya| Bend
    Dana -->|Tidak / Izin Saja| LPJ
    Bend --> LPJ[7. Pelaksanaan & Pengajuan LPJ]
```

Ringkasan syarat risiko:
- **R1:** Kegiatan rutin dalam kampus risiko sangat rendah.
- **R2:** Wajib lampirkan **Pakta Integritas PPKPT**; notifikasi pemantauan terkirim otomatis ke Satgas PPKPT.
- **R3:** Wajib **Pakta Integritas + SOP Kegiatan** dan melalui telaah aktif Satgas PPKPT (`ppks_review`).
- **R4:** Wajib **Pakta Integritas + SOP Kegiatan + Rencana Tanggap Darurat** (+ Izin Orang Tua bila dipersyaratkan) dan **Berita Acara R4** dari Satgas PPKPT.
- **R5:** Kegiatan otomatis tertahan/diblokir apabila terdapat unsur terlarang `B01–B22` = `Ya` atau indikator larangan mutlak.

---

### 3.2 Alur Program Kerja HIMA (ACC Kaprodi) & Monitoring

1. Pengurus **HIMA** mendaftarkan Program Kerja pada menu **Program Kerja (`/proker`)**.
2. Sistem mengirim notifikasi ke **Kaprodi** pembina HIMA tersebut.
3. **Kaprodi** meninjau jadwal rencana agar tidak bertabrakan dengan agenda akademik lalu klik **ACC Proker** atau memberi catatan revisi via `PUT /proker/{proker}/acc-prodi`.
4. **Dekanat** dan **BKHM** dapat memantau status seluruh Proker HIMA pada lingkup kewenangannya.

---

### 3.3 Alur Peminjaman Sarana Prasarana & Peralatan

```mermaid
flowchart LR
    HIMA([HIMA Ajukan Ruangan / Alat]) --> ProdiACC[1. ACC Kaprodi Prodi Terkait]
    ProdiACC -->|Disetujui + Catatan/Surat Prodi| SarprasACC[2. Verifikasi Akhir Sarpras]
    SarprasACC -->|Anti-Bentrok Jadwal Kuliah| Cetak([Cetak Surat Izin / Bukti Alat])

    UKM([UKM / BEM / BPM]) --> SarprasB[BKHM / Sarpras]
    SarprasB --> Cetak
```

- Peminjaman **Ruangan (`PeminjamanTempat`)** dan **Barang/Alat (`PeminjamanBarang`)** oleh **HIMA** memiliki status awal `status_prodi = menunggu` sehingga masuk terlebih dahulu ke antrean **Kaprodi** (`/peminjaman/verifikasi`).
- Setelah disetujui Kaprodi (`status_prodi = disetujui`), barulah antrean tampil di **Sarpras** (`status_sarpras = menunggu`) untuk validasi akhir dan cetak surat izin/bukti peminjaman.

---

### 3.4 Alur Pelaporan Pertanggungjawaban (LPJ HIMA vs UKM)

```mermaid
flowchart LR
    HIMA_U([HIMA Upload LPJ]) --> LPJProdi[1. Verifikasi Kaprodi<br/>lpj_prodi_review]
    LPJProdi -->|ACC Kaprodi| LPJDekan[2. Pengesahan Dekanat + QR<br/>lpj_dekanat_review]
    LPJDekan -->|Disahkan Dekan| DoneH([Selesai & Arsip<br/>completed])

    UKM_U([UKM Upload LPJ]) --> LPJBKHM[Verifikasi BKHM<br/>lpj_review]
    LPJBKHM -->|Disahkan| DoneU([Selesai & Arsip<br/>completed])
```

- HIMA dapat mencetak **Lembar Pengesahan LPJ PDF** (`/lpj/{pengajuan}/cetak-pengesahan`) yang menampilkan kolom pengesahan **Ketua HIMA**, **Ketua Program Studi**, dan **Dekan Fakultas** beserta tanda tangan digital QR.

---

### 3.5 Transparansi Dana HIMA & Pencairan Bendahara

- Kaprodi & Dekanat memiliki akses khusus ke menu **Transparansi Dana HIMA** (`/monitoring/dana-hima` dan `/monitoring/dana-hima/{user}`):
  - Menampilkan total pagu, total dana terpakai/dicairkan, persentase serapan, dan sisa saldo kas HIMA binaan.
  - Menampilkan daftar pengajuan dana beserta **Bukti Transfer Bendahara** (`/dokumen/bukti-transfer/{dana}`) dan **Histori Mutasi Saldo Kas** secara *real-time*.
- Pembatasan akses terisolasi per Prodi/Fakultas: Kaprodi SI tidak dapat mengakses rincian dana HIMA IF; Dekanat Ilkom tidak dapat mengakses rincian dana HIMA FTP.

---

### 3.6 Generator Proposal, TOR Kegiatan, & Surat Izin PDF

- Pada **Generator Proposal** (`/proposal-otomatis`), pengurus dapat mengisi **TOR Kegiatan** terstruktur (latar belakang/tujuan, target peserta, susunan acara/sesi, indikator keberhasilan, penanggung jawab) dan menggabungkannya (*merge*) ke dokumen PDF proposal.
- Pada detail pengajuan, tersedia **Cetak Surat Izin Kegiatan PDF** (`/pengajuan/{pengajuan}/surat-izin-pdf`) yang menampilkan klasifikasi risiko Satgas PPKPT, status rekomendasi Satgas, serta tanda tangan/pengesahan sesuai alur SOTK Dua Kamar.

---

## 4. MATRIKS HAK AKSES RINGKAS

| Fitur / Modul | HIMA | UKM | Prodi | Dekanat | BEM | BPM | Satgas PPKPT | BKHM | WR3 | Bendahara | Sarpras |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| Pengajuan Kegiatan & Risiko R1–R5 | ✅ | ✅ | ❌ | ❌ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ |
| ACC Program Kerja HIMA | ❌ | ❌ | ✅ | View | View | View | ❌ | View | ❌ | ❌ | ❌ |
| Verifikasi Proposal HIMA | ❌ | ❌ | Tahap 1 | Tahap 2 | ❌ | ❌ | R3/R4 | Mengetahui | Sahkan | ❌ | ❌ |
| Verifikasi Proposal UKM | ❌ | ❌ | ❌ | ❌ | Tahap 1 | Tahap 2 | R3/R4 | Setujui | Sahkan | ❌ | ❌ |
| Peminjaman Sarpras & Alat HIMA | Ajukan | Ajukan | Tahap 1 | View | ❌ | ❌ | ❌ | Non-HIMA | ❌ | ❌ | Final |
| Verifikasi & Pengesahan LPJ HIMA | Upload | Upload | Tahap 1 | Final QR | ❌ | ❌ | ❌ | Non-HIMA | View | ❌ | ❌ |
| Transparansi Dana HIMA | Saldo Sendiri | Saldo Sendiri | ✅ Prodi | ✅ Fakultas | ❌ | UKM/BEM | ❌ | ✅ Semua | ✅ | ✅ | ❌ |
| Kontrol Fitur HIMA | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ | ❌ | ❌ |

---

## 5. DAFTAR KREDENSIAL UJI COBA DEFAULT

Kata sandi default seluruh akun seeder lokal: **`password`**

| Peran | Username | Email | Lingkup |
|---|---|---|---|
| Admin | `admin` | `admin@test.com` | Global Sistem |
| BKHM | `bkhm` | `bkhm@test.com` | Institusi |
| WR3 | `wr3` | `wr3@test.com` | Institusi |
| Satgas PPKPT | `satgas_ppks` | `satgas.ppks@test.com` | Risiko R2–R5 & SP |
| Dekanat Ilkom | `dekanat_ilkom` | `dekanat.ilkom@test.com` | Fakultas Ilmu Komputer |
| Dekanat FTP | `dekanat_ftp` | `dekanat.ftp@test.com` | Fakultas Teknik Perencanaan |
| Kaprodi SI / IF / TI / TS / AR | `prodi_si`, `prodi_if`, `prodi_ti`, `prodi_ts`, `prodi_ar` | `prodi.{si,if,ti,ts,ar}@test.com` | Masing-masing Prodi |
| HIMA (5 Prodi) | `himasi`, `himaif`, `himati`, `himats`, `himaar` | `hima{si,if,ti,ts,ar}@test.com` | HIMA masing-masing Prodi |
| UKM Olahraga | `ukmolahraga` | `ukm.olahraga@test.com` | UKM Tingkat Institut |
| BEM / BPM / Bendahara / Sarpras | `bem`, `bpm`, `bendahara`, `sarpras` | `{bem,bpm,bendahara,sarpras}@test.com` | Tingkat Institut |

---
*Dokumen ini diperbarui mengikuti arsitektur SOTK Dua Kamar & Mesin Risiko Satgas PPKPT SKIN ITG — Hak Cipta © 2026 Institut Teknologi Garut.*
