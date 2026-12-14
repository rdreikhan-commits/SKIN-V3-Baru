<?php

namespace App\Data;

/**
 * Master referensi Matriks Kriteria dan Klasifikasi Risiko Kegiatan Satgas PPKPT ITG (Desember 2026, v1.1).
 * Mencakup 9 kelompok (J, T, L, F, PS, RK, TR, IN, E), checklist larangan (B01-B22),
 * master rules (BR001-BR036), dan matriks dokumen otomatis (DOC01-DOC18 + K2).
 */
class SatgasMatrixConfig
{
    public const VERSI_MATRIKS = 'v1.1';
    public const VERSI_FORM = '1.0';
    public const VERSI_PERNYATAAN = '1.0';

    public const JAM_OPERASIONAL_MULAI = '08:00';
    public const JAM_OPERASIONAL_SELESAI = '16:00';

    public const LEVEL_ORDER = [
        'R1' => 1,
        'R2' => 2,
        'R3' => 3,
        'R4' => 4,
        'R5' => 5,
    ];

    /**
     * C. Pilihan jenis kegiatan (J01-J40, J99)
     */
    public static function jenisKegiatan(): array
    {
        return [
            'J01' => ['label' => 'Rapat rutin', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'J02' => ['label' => 'Rapat kerja', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'J03' => ['label' => 'Seminar/webinar', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'J04' => ['label' => 'Workshop nonfisik', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'J05' => ['label' => 'Kuliah umum', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'J06' => ['label' => 'Diskusi akademik', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'J07' => ['label' => 'Musyawarah organisasi', 'skor' => 5, 'min' => 'R1', 'tindakan' => null],
            'J08' => ['label' => 'Pelantikan', 'skor' => 10, 'min' => 'R2', 'tindakan' => null],
            'J09' => ['label' => 'Pemilihan pengurus', 'skor' => 5, 'min' => 'R1', 'tindakan' => null],
            'J10' => ['label' => 'Lomba akademik', 'skor' => 5, 'min' => 'R1', 'tindakan' => null],
            'J11' => ['label' => 'Lomba nonakademik', 'skor' => 10, 'min' => 'R2', 'tindakan' => null],
            'J12' => ['label' => 'Pentas seni', 'skor' => 10, 'min' => 'R2', 'tindakan' => null],
            'J13' => ['label' => 'Festival/konser', 'skor' => 15, 'min' => 'R2', 'tindakan' => null],
            'J14' => ['label' => 'Kegiatan keagamaan', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'J15' => ['label' => 'Bakti sosial', 'skor' => 10, 'min' => 'R2', 'tindakan' => null],
            'J16' => ['label' => 'Pengabdian masyarakat', 'skor' => 10, 'min' => 'R2', 'tindakan' => null],
            'J17' => ['label' => 'Kunjungan industri', 'skor' => 20, 'min' => 'R3', 'tindakan' => null],
            'J18' => ['label' => 'Studi banding', 'skor' => 20, 'min' => 'R3', 'tindakan' => null],
            'J19' => ['label' => 'Studi lapangan', 'skor' => 20, 'min' => 'R3', 'tindakan' => null],
            'J20' => ['label' => 'Olahraga', 'skor' => 20, 'min' => 'R3', 'tindakan' => null],
            'J21' => ['label' => 'Gathering', 'skor' => 15, 'min' => 'R2', 'tindakan' => null],
            'J22' => ['label' => 'Outbound', 'skor' => 30, 'min' => 'R3', 'tindakan' => null],
            'J23' => ['label' => 'Malam keakraban', 'skor' => 30, 'min' => 'R4', 'tindakan' => null],
            'J24' => ['label' => 'Kaderisasi', 'skor' => 30, 'min' => 'R4', 'tindakan' => null],
            'J25' => ['label' => 'Latihan dasar kepemimpinan', 'skor' => 30, 'min' => 'R4', 'tindakan' => null],
            'J26' => ['label' => 'Penerimaan anggota baru', 'skor' => 30, 'min' => 'R4', 'tindakan' => null],
            'J27' => ['label' => 'Orientasi mahasiswa baru', 'skor' => 30, 'min' => 'R4', 'tindakan' => null],
            'J28' => ['label' => 'Pendidikan dan latihan organisasi', 'skor' => 25, 'min' => 'R3', 'tindakan' => null],
            'J29' => ['label' => 'Camping', 'skor' => 35, 'min' => 'R4', 'tindakan' => null],
            'J30' => ['label' => 'Pendakian', 'skor' => 40, 'min' => 'R4', 'tindakan' => null],
            'J31' => ['label' => 'Alam bebas', 'skor' => 40, 'min' => 'R4', 'tindakan' => null],
            'J32' => ['label' => 'Bela diri', 'skor' => 25, 'min' => 'R3', 'tindakan' => null],
            'J33' => ['label' => 'Ekspedisi', 'skor' => 40, 'min' => 'R4', 'tindakan' => null],
            'J34' => ['label' => 'Praktikum rutin sesuai SOP', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'J35' => ['label' => 'Praktikum berbahaya di luar SOP rutin', 'skor' => 30, 'min' => 'R3', 'tindakan' => null],
            'J36' => ['label' => 'Magang/kerja praktik', 'skor' => 20, 'min' => 'R3', 'tindakan' => null],
            'J37' => ['label' => 'KKN', 'skor' => 35, 'min' => 'R4', 'tindakan' => null],
            'J38' => ['label' => 'Bimbingan akademik', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'J39' => ['label' => 'Penelitian lapangan', 'skor' => 20, 'min' => 'R3', 'tindakan' => null],
            'J40' => ['label' => 'Rekrutmen/seleksi anggota', 'skor' => 15, 'min' => 'R2', 'tindakan' => null],
            'J99' => ['label' => 'Lainnya (jenis belum tercantum)', 'skor' => 15, 'min' => 'R3', 'tindakan' => 'verifikasi_satgas'],
        ];
    }

    /**
     * D1. Pilihan waktu (T01-T15)
     */
    public static function waktu(): array
    {
        return [
            'T01' => ['label' => 'Dalam jam operasional', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'T02' => ['label' => 'Sebelum jam operasional', 'skor' => 15, 'min' => 'R3', 'tindakan' => null],
            'T03' => ['label' => 'Setelah operasional sampai 18.00', 'skor' => 15, 'min' => 'R3', 'tindakan' => null],
            'T04' => ['label' => 'Setelah 18.00 sampai 21.00', 'skor' => 25, 'min' => 'R3', 'tindakan' => null],
            'T05' => ['label' => 'Setelah 21.00 sampai tengah malam', 'skor' => 35, 'min' => 'R4', 'tindakan' => null],
            'T06' => ['label' => 'Antara 00.00 dan 05.00', 'skor' => 40, 'min' => 'R4', 'tindakan' => null],
            'T07' => ['label' => 'Hari non operasional', 'skor' => 15, 'min' => 'R3', 'tindakan' => null],
            'T08' => ['label' => 'Durasi harian >8 jam', 'skor' => 10, 'min' => 'R2', 'tindakan' => null],
            'T09' => ['label' => 'Durasi harian >12 jam', 'skor' => 20, 'min' => 'R3', 'tindakan' => null],
            'T10' => ['label' => 'Lebih dari satu hari tanpa menginap', 'skor' => 10, 'min' => 'R2', 'tindakan' => null],
            'T11' => ['label' => 'Menginap satu malam', 'skor' => 35, 'min' => 'R4', 'tindakan' => null],
            'T12' => ['label' => 'Menginap lebih dari satu malam', 'skor' => 40, 'min' => 'R4', 'tindakan' => null],
            'T13' => ['label' => 'Perjalanan setelah 21.00', 'skor' => 25, 'min' => 'R4', 'tindakan' => null],
            'T14' => ['label' => 'Istirahat tidak memadai', 'skor' => 25, 'min' => 'R3', 'tindakan' => 'revisi'],
            'T15' => ['label' => 'Waktu belum ditentukan', 'skor' => null, 'min' => null, 'tindakan' => 'belum_lengkap'],
        ];
    }

    /**
     * D2. Pilihan lokasi (L01-L25, L99)
     */
    public static function lokasi(): array
    {
        return [
            'L01' => ['label' => 'Kelas ITG', 'skor' => 0, 'min' => 'R1', 'tindakan' => null, 'luar_kampus' => false],
            'L02' => ['label' => 'Aula ITG', 'skor' => 0, 'min' => 'R1', 'tindakan' => null, 'luar_kampus' => false],
            'L03' => ['label' => 'Ruang rapat resmi ITG', 'skor' => 0, 'min' => 'R1', 'tindakan' => null, 'luar_kampus' => false],
            'L04' => ['label' => 'Laboratorium sesuai SOP', 'skor' => 0, 'min' => 'R1', 'tindakan' => null, 'luar_kampus' => false],
            'L05' => ['label' => 'Lapangan kampus', 'skor' => 5, 'min' => 'R1', 'tindakan' => null, 'luar_kampus' => false],
            'L06' => ['label' => 'Area kampus minim pengawasan', 'skor' => 15, 'min' => 'R3', 'tindakan' => null, 'luar_kampus' => false],
            'L07' => ['label' => 'Kampus lain', 'skor' => 20, 'min' => 'R3', 'tindakan' => null, 'luar_kampus' => true],
            'L08' => ['label' => 'Kantor instansi/perusahaan', 'skor' => 20, 'min' => 'R3', 'tindakan' => null, 'luar_kampus' => true],
            'L09' => ['label' => 'Restoran/kafe', 'skor' => 20, 'min' => 'R3', 'tindakan' => null, 'luar_kampus' => true],
            'L10' => ['label' => 'Gedung pertemuan umum', 'skor' => 20, 'min' => 'R3', 'tindakan' => null, 'luar_kampus' => true],
            'L11' => ['label' => 'Hotel, ruang pertemuan publik', 'skor' => 20, 'min' => 'R3', 'tindakan' => null, 'luar_kampus' => true],
            'L12' => ['label' => 'Hotel, fasilitas menginap', 'skor' => 30, 'min' => 'R4', 'tindakan' => null, 'luar_kampus' => true],
            'L13' => ['label' => 'Vila/penginapan pribadi', 'skor' => 35, 'min' => 'R4', 'tindakan' => null, 'luar_kampus' => true],
            'L14' => ['label' => 'Rumah pribadi', 'skor' => 35, 'min' => 'R4', 'tindakan' => null, 'luar_kampus' => true],
            'L15' => ['label' => 'Kos/kontrakan', 'skor' => 35, 'min' => 'R4', 'tindakan' => null, 'luar_kampus' => true],
            'L16' => ['label' => 'Tempat wisata', 'skor' => 25, 'min' => 'R3', 'tindakan' => null, 'luar_kampus' => true],
            'L17' => ['label' => 'Perkemahan', 'skor' => 35, 'min' => 'R4', 'tindakan' => null, 'luar_kampus' => true],
            'L18' => ['label' => 'Gunung/hutan', 'skor' => 40, 'min' => 'R4', 'tindakan' => null, 'luar_kampus' => true],
            'L19' => ['label' => 'Pantai/sungai/danau', 'skor' => 35, 'min' => 'R4', 'tindakan' => null, 'luar_kampus' => true],
            'L20' => ['label' => 'Lokasi konstruksi/proyek', 'skor' => 30, 'min' => 'R3', 'tindakan' => null, 'luar_kampus' => true],
            'L21' => ['label' => 'Lokasi terpencil', 'skor' => 40, 'min' => 'R4', 'tindakan' => null, 'luar_kampus' => true],
            'L22' => ['label' => 'Ruang privat tanpa pengawasan', 'skor' => 35, 'min' => 'R4', 'tindakan' => null, 'luar_kampus' => false],
            'L23' => ['label' => 'Lokasi berpindah', 'skor' => 25, 'min' => 'R3', 'tindakan' => null, 'luar_kampus' => true],
            'L24' => ['label' => 'Daring melalui kanal resmi', 'skor' => 0, 'min' => 'R1', 'tindakan' => null, 'luar_kampus' => false],
            'L25' => ['label' => 'Daring privat dengan risiko relasi kuasa', 'skor' => 15, 'min' => 'R3', 'tindakan' => null, 'luar_kampus' => false],
            'L99' => ['label' => 'Lokasi belum teridentifikasi', 'skor' => null, 'min' => null, 'tindakan' => 'belum_lengkap', 'luar_kampus' => false],
        ];
    }

    /**
     * E1. Pilihan aktivitas fisik/metode (F01-F27, F99)
     */
    public static function aktivitasFisik(): array
    {
        return [
            'F01' => ['label' => 'Duduk, membaca, menulis', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'F02' => ['label' => 'Presentasi/diskusi', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'F03' => ['label' => 'Berjalan biasa', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'F04' => ['label' => 'Senam/olahraga ringan', 'skor' => 15, 'min' => 'R3', 'tindakan' => null],
            'F05' => ['label' => 'Permainan fisik kelompok', 'skor' => 20, 'min' => 'R3', 'tindakan' => null],
            'F06' => ['label' => 'Berlari', 'skor' => 20, 'min' => 'R3', 'tindakan' => null],
            'F07' => ['label' => 'Olahraga kompetitif', 'skor' => 25, 'min' => 'R3', 'tindakan' => null],
            'F08' => ['label' => 'Kontak fisik', 'skor' => 25, 'min' => 'R3', 'tindakan' => null],
            'F09' => ['label' => 'Aktivitas fisik dengan alat', 'skor' => 25, 'min' => 'R3', 'tindakan' => null],
            'F10' => ['label' => 'Bela diri', 'skor' => 30, 'min' => 'R3', 'tindakan' => null],
            'F11' => ['label' => 'Intensitas tinggi', 'skor' => 35, 'min' => 'R4', 'tindakan' => null],
            'F12' => ['label' => 'Hiking/trekking', 'skor' => 35, 'min' => 'R4', 'tindakan' => null],
            'F13' => ['label' => 'Pendakian', 'skor' => 40, 'min' => 'R4', 'tindakan' => null],
            'F14' => ['label' => 'Berenang', 'skor' => 35, 'min' => 'R4', 'tindakan' => null],
            'F15' => ['label' => 'Aktivitas sungai/laut', 'skor' => 40, 'min' => 'R4', 'tindakan' => null],
            'F16' => ['label' => 'Aktivitas di ketinggian', 'skor' => 40, 'min' => 'R4', 'tindakan' => null],
            'F17' => ['label' => 'Mata tertutup', 'skor' => 30, 'min' => 'R4', 'tindakan' => null],
            'F18' => ['label' => 'Pembatasan komunikasi', 'skor' => 30, 'min' => 'R4', 'tindakan' => null],
            'F19' => ['label' => 'Simulasi keadaan darurat', 'skor' => 25, 'min' => 'R3', 'tindakan' => null],
            'F20' => ['label' => 'Menggunakan api', 'skor' => 35, 'min' => 'R4', 'tindakan' => null],
            'F21' => ['label' => 'Mesin/peralatan berbahaya', 'skor' => 35, 'min' => 'R4', 'tindakan' => null],
            'F22' => ['label' => 'Bahan kimia berbahaya', 'skor' => 35, 'min' => 'R4', 'tindakan' => null],
            'F23' => ['label' => 'Aktivitas fisik sebagai hukuman', 'skor' => null, 'min' => 'R5', 'tindakan' => 'larangan'],
            'F24' => ['label' => 'Pemaksaan yang mengabaikan keselamatan', 'skor' => null, 'min' => 'R5', 'tindakan' => 'larangan'],
            'F25' => ['label' => 'Sengaja menghilangkan hak istirahat', 'skor' => null, 'min' => 'R5', 'tindakan' => 'larangan'],
            'F26' => ['label' => 'Sengaja menghilangkan akses makan/minum', 'skor' => null, 'min' => 'R5', 'tindakan' => 'larangan'],
            'F27' => ['label' => 'Sengaja menimbulkan rasa sakit untuk pembinaan', 'skor' => null, 'min' => 'R5', 'tindakan' => 'larangan'],
            'F99' => ['label' => 'Lainnya (aktivitas belum tercantum)', 'skor' => 15, 'min' => 'R3', 'tindakan' => 'verifikasi_satgas'],
        ];
    }

    /**
     * E2. Pilihan faktor peserta (PS01-PS13)
     */
    public static function peserta(): array
    {
        return [
            'PS01' => ['label' => '1–10 peserta', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'PS02' => ['label' => '11–30 peserta', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'PS03' => ['label' => '31–50 peserta', 'skor' => 5, 'min' => 'R1', 'tindakan' => null],
            'PS04' => ['label' => '51–100 peserta', 'skor' => 10, 'min' => 'R2', 'tindakan' => null],
            'PS05' => ['label' => '101–250 peserta', 'skor' => 15, 'min' => 'R2', 'tindakan' => null],
            'PS06' => ['label' => '251–500 peserta', 'skor' => 20, 'min' => 'R3', 'tindakan' => null],
            'PS07' => ['label' => 'Lebih dari 500 peserta', 'skor' => 25, 'min' => 'R3', 'tindakan' => null],
            'PS08' => ['label' => 'Pembinaan nonrutin mahasiswa baru', 'skor' => 20, 'min' => 'R3', 'tindakan' => null],
            'PS09' => ['label' => 'Calon anggota dalam kaderisasi', 'skor' => 25, 'min' => 'R4', 'tindakan' => null],
            'PS10' => ['label' => 'Peserta di bawah 18 tahun', 'skor' => 15, 'min' => 'R3', 'tindakan' => null],
            'PS11' => ['label' => 'Wajib nonakademik', 'skor' => 15, 'min' => 'R3', 'tindakan' => null],
            'PS12' => ['label' => 'Tidak ada mekanisme izin keluar wajar', 'skor' => 25, 'min' => 'R4', 'tindakan' => null],
            'PS13' => ['label' => 'Kebutuhan aksesibilitas tidak dipenuhi', 'skor' => null, 'min' => null, 'tindakan' => 'revisi'],
        ];
    }

    /**
     * F1. Pilihan relasi kuasa & pembinaan (RK01-RK17)
     */
    public static function relasiKuasa(): array
    {
        return [
            'RK01' => ['label' => 'Antar rekan setara', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'RK02' => ['label' => 'Pengurus dan anggota', 'skor' => 5, 'min' => 'R1', 'tindakan' => null],
            'RK03' => ['label' => 'Panitia dan peserta', 'skor' => 5, 'min' => 'R1', 'tindakan' => null],
            'RK04' => ['label' => 'Senior membina junior', 'skor' => 20, 'min' => 'R3', 'tindakan' => null],
            'RK05' => ['label' => 'Senior membina mahasiswa baru', 'skor' => 25, 'min' => 'R4', 'tindakan' => null],
            'RK06' => ['label' => 'Seleksi kelulusan anggota', 'skor' => 20, 'min' => 'R3', 'tindakan' => null],
            'RK07' => ['label' => 'Dosen dan mahasiswa dalam kegiatan formal rutin', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'RK08' => ['label' => 'Pertemuan individual dosen/mahasiswa di luar kampus atau jam operasional', 'skor' => 30, 'min' => 'R4', 'tindakan' => null],
            'RK09' => ['label' => 'Pertemuan individual ruang privat', 'skor' => 35, 'min' => 'R4', 'tindakan' => null],
            'RK10' => ['label' => 'Penilaian menentukan status anggota', 'skor' => 20, 'min' => 'R3', 'tindakan' => null],
            'RK11' => ['label' => 'Instruksi personal di luar rundown', 'skor' => 25, 'min' => 'R3', 'tindakan' => null],
            'RK12' => ['label' => 'Penugasan di luar lokasi resmi', 'skor' => 25, 'min' => 'R3', 'tindakan' => null],
            'RK13' => ['label' => 'Kerahasiaan metode pembinaan diwajibkan', 'skor' => 30, 'min' => 'R4', 'tindakan' => null],
            'RK14' => ['label' => 'Ancaman kehilangan hak akademik karena absen nonakademik', 'skor' => null, 'min' => 'R5', 'tindakan' => 'larangan'],
            'RK15' => ['label' => 'Intimidasi sebagai pembinaan', 'skor' => null, 'min' => 'R5', 'tindakan' => 'larangan'],
            'RK16' => ['label' => 'Penghinaan sebagai evaluasi', 'skor' => null, 'min' => 'R5', 'tindakan' => 'larangan'],
            'RK17' => ['label' => 'Pemaksaan kegiatan membahayakan', 'skor' => null, 'min' => 'R5', 'tindakan' => 'larangan'],
        ];
    }

    /**
     * F2. Pilihan transportasi/perjalanan (TR01-TR15)
     */
    public static function transportasi(): array
    {
        return [
            'TR01' => ['label' => 'Tanpa transportasi kegiatan', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'TR02' => ['label' => 'Mandiri dalam kota', 'skor' => 5, 'min' => 'R1', 'tindakan' => null],
            'TR03' => ['label' => 'Kendaraan resmi institusi', 'skor' => 5, 'min' => 'R1', 'tindakan' => null],
            'TR04' => ['label' => 'Bus/kendaraan sewa', 'skor' => 10, 'min' => 'R2', 'tindakan' => null],
            'TR05' => ['label' => 'Kendaraan pribadi panitia mengangkut peserta', 'skor' => 15, 'min' => 'R2', 'tindakan' => null],
            'TR06' => ['label' => 'Luar kabupaten/kota', 'skor' => 20, 'min' => 'R3', 'tindakan' => null],
            'TR07' => ['label' => 'Luar provinsi', 'skor' => 25, 'min' => 'R3', 'tindakan' => null],
            'TR08' => ['label' => 'Perjalanan >4 jam', 'skor' => 15, 'min' => 'R2', 'tindakan' => null],
            'TR09' => ['label' => 'Perjalanan >8 jam', 'skor' => 25, 'min' => 'R3', 'tindakan' => null],
            'TR10' => ['label' => 'Perjalanan malam', 'skor' => 25, 'min' => 'R3', 'tindakan' => null],
            'TR11' => ['label' => 'Perjalanan laut', 'skor' => 25, 'min' => 'R3', 'tindakan' => null],
            'TR12' => ['label' => 'Perjalanan wilayah terpencil', 'skor' => 35, 'min' => 'R4', 'tindakan' => null],
            'TR13' => ['label' => 'Manifest tidak tersedia', 'skor' => null, 'min' => null, 'tindakan' => 'lengkapi'],
            'TR14' => ['label' => 'Kapasitas/keselamatan tidak memenuhi', 'skor' => null, 'min' => null, 'tindakan' => 'revisi'],
            'TR15' => ['label' => 'Tidak ada mekanisme pulang aman', 'skor' => null, 'min' => null, 'tindakan' => 'revisi'],
        ];
    }

    /**
     * G1. Menginap (IN01-IN12) — muncul bila W13 = Ya
     */
    public static function menginap(): array
    {
        return [
            'IN01' => ['label' => 'Fasilitas resmi', 'skor' => 0, 'min' => 'R4', 'tindakan' => null],
            'IN02' => ['label' => 'Vila/rumah pribadi', 'skor' => 10, 'min' => 'R4', 'tindakan' => null],
            'IN03' => ['label' => 'Tenda', 'skor' => 10, 'min' => 'R4', 'tindakan' => null],
            'IN04' => ['label' => 'Pembagian kamar belum ditentukan', 'skor' => null, 'min' => null, 'tindakan' => 'lengkapi'],
            'IN05' => ['label' => 'Privasi kamar tidak memadai', 'skor' => null, 'min' => null, 'tindakan' => 'revisi'],
            'IN06' => ['label' => 'Toilet tidak menjamin privasi', 'skor' => null, 'min' => null, 'tindakan' => 'revisi'],
            'IN07' => ['label' => 'Pendamping institusi belum tersedia', 'skor' => null, 'min' => null, 'tindakan' => 'lengkapi'],
            'IN08' => ['label' => 'Pengawasan malam belum tersedia', 'skor' => null, 'min' => null, 'tindakan' => 'lengkapi'],
            'IN09' => ['label' => 'Akses komunikasi darurat tidak ada', 'skor' => null, 'min' => null, 'tindakan' => 'revisi'],
            'IN10' => ['label' => 'Jadwal istirahat tidak layak', 'skor' => null, 'min' => null, 'tindakan' => 'revisi'],
            'IN11' => ['label' => 'Pemaksaan berbagi ruang tanpa privasi', 'skor' => null, 'min' => 'R5', 'tindakan' => 'revisi_atau_larangan'],
            'IN12' => ['label' => 'Akses kamar tidak terkendali', 'skor' => null, 'min' => null, 'tindakan' => 'revisi'],
        ];
    }

    /**
     * G2. Pihak eksternal / mitra (E01-E14)
     */
    public static function mitra(): array
    {
        return [
            'E01' => ['label' => 'Tidak ada pihak eksternal', 'skor' => 0, 'min' => 'R1', 'tindakan' => null],
            'E02' => ['label' => 'Narasumber seminar resmi', 'skor' => 5, 'min' => 'R1', 'tindakan' => null],
            'E03' => ['label' => 'Alumni sebagai narasumber', 'skor' => 5, 'min' => 'R1', 'tindakan' => null],
            'E04' => ['label' => 'Alumni sebagai pembina kaderisasi', 'skor' => 25, 'min' => 'R4', 'tindakan' => null],
            'E05' => ['label' => 'Organisasi eksternal sebagai peserta', 'skor' => 10, 'min' => 'R2', 'tindakan' => null],
            'E06' => ['label' => 'Organisasi eksternal sebagai pelaksana', 'skor' => 20, 'min' => 'R3', 'tindakan' => null],
            'E07' => ['label' => 'Vendor outbound', 'skor' => 25, 'min' => 'R3', 'tindakan' => null],
            'E08' => ['label' => 'Pelatih fisik eksternal', 'skor' => 25, 'min' => 'R3', 'tindakan' => null],
            'E09' => ['label' => 'Mitra industri', 'skor' => 15, 'min' => 'R2', 'tindakan' => null],
            'E10' => ['label' => 'Event organizer', 'skor' => 15, 'min' => 'R2', 'tindakan' => null],
            'E11' => ['label' => 'Masyarakat umum sebagai peserta', 'skor' => 10, 'min' => 'R2', 'tindakan' => null],
            'E12' => ['label' => 'Pihak eksternal memberi instruksi langsung', 'skor' => 25, 'min' => 'R3', 'tindakan' => null],
            'E13' => ['label' => 'Identitas tidak diketahui', 'skor' => null, 'min' => null, 'tindakan' => 'lengkapi'],
            'E14' => ['label' => 'Mitra menolak komitmen PPKPT yang dipersyaratkan', 'skor' => null, 'min' => null, 'tindakan' => 'ditangguhkan'],
        ];
    }

    /**
     * H. Checklist unsur terlarang (B01-B22)
     */
    public static function unsurTerlarang(): array
    {
        return [
            'B01' => 'Hukuman fisik',
            'B02' => 'Perpeloncoan',
            'B03' => 'Pemukulan/penganiayaan',
            'B04' => 'Bentakan untuk intimidasi',
            'B05' => 'Mempermalukan peserta',
            'B06' => 'Julukan merendahkan',
            'B07' => 'Ancaman/teror',
            'B08' => 'Pemerasan atau pungutan dengan ancaman',
            'B09' => 'Pemaksaan aktivitas membahayakan',
            'B10' => 'Pelecehan seksual',
            'B11' => 'Sentuhan tanpa persetujuan yang sah',
            'B12' => 'Pemaksaan membuka pakaian',
            'B13' => 'Dokumentasi seksual tanpa persetujuan',
            'B14' => 'Pengucilan sebagai penghukuman',
            'B15' => 'Ketentuan diskriminatif',
            'B16' => 'Pemaksaan praktik keagamaan yang bertentangan dengan keyakinan',
            'B17' => 'Perampasan kebebasan',
            'B18' => 'Larangan mencari bantuan darurat',
            'B19' => 'Ancaman terhadap pelapor',
            'B20' => 'Kerja paksa eksploitatif',
            'B21' => 'Penghilangan makan/minum/istirahat sebagai hukuman',
            'B22' => 'Pemaksaan atau penghukuman bernuansa seksual',
        ];
    }

    /**
     * J. Master rules BR001-BR036
     */
    public static function masterRules(): array
    {
        return [
            'BR001' => ['kondisi' => 'Kegiatan di luar area kampus', 'ketentuan' => 'Minimal R3', 'min' => 'R3'],
            'BR002' => ['kondisi' => 'Di luar jam operasional', 'ketentuan' => 'Minimal R3', 'min' => 'R3'],
            'BR003' => ['kondisi' => 'Hari nonoperasional', 'ketentuan' => 'Minimal R3', 'min' => 'R3'],
            'BR004' => ['kondisi' => 'Aktivitas fisik khusus', 'ketentuan' => 'Minimal R3', 'min' => 'R3'],
            'BR005' => ['kondisi' => 'Menginap', 'ketentuan' => 'Minimal R4', 'min' => 'R4'],
            'BR006' => ['kondisi' => 'Kegiatan atau perjalanan resmi setelah pukul 21.00', 'ketentuan' => 'Minimal R4', 'min' => 'R4'],
            'BR007' => ['kondisi' => 'Kaderisasi', 'ketentuan' => 'Minimal R4', 'min' => 'R4'],
            'BR008' => ['kondisi' => 'Orientasi anggota baru', 'ketentuan' => 'Minimal R4', 'min' => 'R4'],
            'BR009' => ['kondisi' => 'Aktivitas fisik berisiko tinggi', 'ketentuan' => 'Minimal R4', 'min' => 'R4'],
            'BR010' => ['kondisi' => 'Lokasi terpencil', 'ketentuan' => 'Minimal R4', 'min' => 'R4'],
            'BR011' => ['kondisi' => 'Lokasi privat tanpa pengawasan', 'ketentuan' => 'Minimal R4', 'min' => 'R4'],
            'BR012' => ['kondisi' => 'Perjalanan luar kabupaten/kota', 'ketentuan' => 'Minimal R3', 'min' => 'R3'],
            'BR013' => ['kondisi' => 'Pertemuan individual dengan relasi kuasa di luar lokasi atau jam resmi', 'ketentuan' => 'Minimal R4', 'min' => 'R4'],
            'BR014' => ['kondisi' => 'Jumlah peserta lebih dari 250', 'ketentuan' => 'Minimal R3', 'min' => 'R3'],
            'BR015' => ['kondisi' => 'Pembina kaderisasi eksternal', 'ketentuan' => 'Minimal R4', 'min' => 'R4'],
            'BR016' => ['kondisi' => 'Peserta berusia di bawah 18 tahun', 'ketentuan' => 'Minimal R3', 'min' => 'R3'],
            'BR017' => ['kondisi' => 'Ada unsur terlarang pada salah satu matriks', 'ketentuan' => 'R5; tidak direkomendasikan', 'min' => 'R5'],
            'BR018' => ['kondisi' => 'Skor 60 atau lebih', 'ketentuan' => 'Minimal R4', 'min' => 'R4'],
            'BR019' => ['kondisi' => 'Skor 30–59', 'ketentuan' => 'Minimal R3', 'min' => 'R3'],
            'BR020' => ['kondisi' => 'Skor 15–29', 'ketentuan' => 'Minimal R2', 'min' => 'R2'],
            'BR021' => ['kondisi' => 'Skor kurang dari 15', 'ketentuan' => 'R1 jika tanpa pemicu lain', 'min' => 'R1'],
            'BR022' => ['kondisi' => 'Dokumen wajib belum tersedia', 'ketentuan' => 'Tahan sesuai tahap', 'min' => null],
            'BR023' => ['kondisi' => 'Jumlah pendamping sah kurang dari ketentuan', 'ketentuan' => 'Tahan sampai terpenuhi', 'min' => null],
            'BR024' => ['kondisi' => 'Penugasan pendamping tidak sah', 'ketentuan' => 'Tahan sampai sah', 'min' => null],
            'BR025' => ['kondisi' => 'Rundown belum lengkap', 'ketentuan' => 'Tahan sampai lengkap', 'min' => null],
            'BR026' => ['kondisi' => 'Lokasi belum dikonfirmasi', 'ketentuan' => 'Tahan sampai terkonfirmasi', 'min' => null],
            'BR027' => ['kondisi' => 'Mitigasi yang diwajibkan belum terpenuhi', 'ketentuan' => 'Tahan sampai terpenuhi', 'min' => null],
            'BR028' => ['kondisi' => 'Riwayat insiden kegiatan sejenis yang terverifikasi', 'ketentuan' => 'Minimal R4; penelaahan terbatas', 'min' => 'R4'],
            'BR029' => ['kondisi' => 'Jenis kegiatan lainnya yang belum teridentifikasi', 'ketentuan' => 'Minimal R3; verifikasi Satgas', 'min' => 'R3'],
            'BR030' => ['kondisi' => 'Perubahan data yang memengaruhi risiko', 'ketentuan' => 'Penilaian ulang', 'min' => null],
            'BR031' => ['kondisi' => 'Rekomendasi Satgas wajib tetapi belum tersedia', 'ketentuan' => 'Izin akhir belum dapat diterbitkan', 'min' => null],
            'BR032' => ['kondisi' => 'Kegiatan dibatalkan', 'ketentuan' => 'Pengajuan dibatalkan', 'min' => null],
            'BR033' => ['kondisi' => 'Informasi tidak konsisten atau jawaban wajib belum diketahui', 'ketentuan' => 'Ditangguhkan sementara sampai diklarifikasi', 'min' => null],
            'BR034' => ['kondisi' => 'Persetujuan telah kedaluwarsa', 'ketentuan' => 'Peninjauan ulang', 'min' => null],
            'BR035' => ['kondisi' => 'Rekomendasi periodik sah dan ruang lingkup tidak berubah', 'ketentuan' => 'Gunakan rekomendasi periodik; tetap catat risiko', 'min' => null],
            'BR036' => ['kondisi' => 'Tanggap darurat', 'ketentuan' => 'Tindakan darurat tidak menunggu izin rutin', 'min' => null],
        ];
    }

    /**
     * K1. Matriks kelengkapan dokumen (DOC01-DOC18)
     * W = Wajib pada tahap relevan, K = Kondisional, H = Hasil penilaian/persetujuan, P = Pascapelaksanaan, - = Tidak wajib
     */
    public static function matriksDokumen(): array
    {
        return [
            'DOC01' => ['nama' => 'Identitas kegiatan', 'R1' => 'W', 'R2' => 'W', 'R3' => 'W', 'R4' => 'W'],
            'DOC02' => ['nama' => 'Rundown', 'R1' => 'W', 'R2' => 'W', 'R3' => 'W', 'R4' => 'W'],
            'DOC03' => ['nama' => 'Identitas PIC', 'R1' => 'W', 'R2' => 'W', 'R3' => 'W', 'R4' => 'W'],
            'DOC04' => ['nama' => 'Checklist PPKPT', 'R1' => 'W', 'R2' => 'W', 'R3' => 'W', 'R4' => 'W'],
            'DOC05' => ['nama' => 'Proposal nonrutin', 'R1' => 'K', 'R2' => 'W', 'R3' => 'W', 'R4' => 'W'],
            'DOC06' => ['nama' => 'Pakta integritas panitia', 'R1' => 'K', 'R2' => 'W', 'R3' => 'W', 'R4' => 'W'],
            'DOC07' => ['nama' => 'Daftar peserta', 'R1' => 'K', 'R2' => 'W', 'R3' => 'W', 'R4' => 'W'],
            'DOC08' => ['nama' => 'Identifikasi risiko', 'R1' => 'H', 'R2' => 'H', 'R3' => 'H', 'R4' => 'H'],
            'DOC09' => ['nama' => 'Mitigasi', 'R1' => 'K', 'R2' => 'K', 'R3' => 'W', 'R4' => 'W'],
            'DOC10' => ['nama' => 'Surat tugas pendamping', 'R1' => 'K', 'R2' => 'K', 'R3' => 'W', 'R4' => 'W'],
            'DOC11' => ['nama' => 'Rekomendasi Satgas', 'R1' => '-', 'R2' => '-', 'R3' => 'H', 'R4' => 'H'],
            'DOC12' => ['nama' => 'Rencana tanggap darurat', 'R1' => '-', 'R2' => 'K', 'R3' => 'W', 'R4' => 'W'],
            'DOC13' => ['nama' => 'Kelayakan fasilitas', 'R1' => '-', 'R2' => 'K', 'R3' => 'K', 'R4' => 'W'],
            'DOC14' => ['nama' => 'SOP kegiatan', 'R1' => 'K', 'R2' => 'K', 'R3' => 'W', 'R4' => 'W'],
            'DOC15' => ['nama' => 'Berita acara telaah mendalam', 'R1' => '-', 'R2' => '-', 'R3' => '-', 'R4' => 'H'],
            'DOC16' => ['nama' => 'Laporan pendampingan', 'R1' => '-', 'R2' => '-', 'R3' => 'P', 'R4' => 'P'],
            'DOC17' => ['nama' => 'Evaluasi PPKPT', 'R1' => '-', 'R2' => 'K', 'R3' => 'P', 'R4' => 'P'],
            'DOC18' => ['nama' => 'Izin pejabat', 'R1' => 'H', 'R2' => 'H', 'R3' => 'H', 'R4' => 'H'],
        ];
    }

    /**
     * K2. Lampiran kondisional berdasarkan pemicu
     */
    public static function lampiranKondisional(): array
    {
        return [
            'luar_kampus' => 'Bukti lokasi, PIC, alamat, kepulangan',
            'luar_jam_operasional' => 'Jadwal, akses fasilitas, keamanan, kepulangan',
            'aktivitas_fisik' => 'SOP, instruktur, P3K, alternatif aktivitas',
            'fisik_berisiko_tinggi' => 'Asesmen teknis, kompetensi, evakuasi',
            'menginap' => 'Denah, pembagian kamar, pengawasan malam',
            'kaderisasi' => 'Materi, metode evaluasi, tata tertib, pembina',
            'transportasi_bersama' => 'Manifest, kendaraan, pengemudi',
            'mitra' => 'Komitmen PPKPT, PIC',
            'peserta_anak' => 'Pelindungan anak dan izin wali/orang tua bila dipersyaratkan',
            'akomodasi_khusus' => 'Rencana pemenuhan akomodasi',
            'lokasi_terpencil' => 'Evakuasi, komunikasi, fasilitas kesehatan',
            'riwayat_insiden' => 'Evaluasi terbatas dan pencegahan keberulangan',
        ];
    }

    public static function maxCategory(string $a, string $b): string
    {
        $order = self::LEVEL_ORDER;
        return ($order[$a] ?? 1) >= ($order[$b] ?? 1) ? $a : $b;
    }

    public static function labelKategori(string $kategori): array
    {
        return match ($kategori) {
            'R1' => [
                'kode' => 'R1',
                'nama' => 'R1 Rendah',
                'skor_rentang' => '0–14',
                'tindakan' => 'Persetujuan reguler (tanpa telaah Satgas)',
                'badge_class' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            ],
            'R2' => [
                'kode' => 'R2',
                'nama' => 'R2 Sedang',
                'skor_rentang' => '15–29',
                'tindakan' => 'Checklist dan notifikasi otomatis ke Satgas PPKPT',
                'badge_class' => 'bg-sky-100 text-sky-800 border-sky-300',
            ],
            'R3' => [
                'kode' => 'R3',
                'nama' => 'R3 Tinggi',
                'skor_rentang' => '30–59',
                'tindakan' => 'Wajib telaah dan rekomendasi tertulis Satgas PPKPT',
                'badge_class' => 'bg-amber-100 text-amber-900 border-amber-300',
            ],
            'R4' => [
                'kode' => 'R4',
                'nama' => 'R4 Sangat Tinggi',
                'skor_rentang' => '≥60 / Pemicu Khusus',
                'tindakan' => 'Wajib telaah mendalam, berita acara, dan rekomendasi tertulis Satgas PPKPT',
                'badge_class' => 'bg-rose-100 text-rose-900 border-rose-300',
            ],
            'R5' => [
                'kode' => 'R5',
                'nama' => 'R5 Terlarang',
                'skor_rentang' => 'Tidak berlaku',
                'tindakan' => 'Diblokir — tidak direkomendasikan sampai unsur terlarang dihapus',
                'badge_class' => 'bg-red-700 text-white border-red-800',
            ],
            default => [
                'kode' => $kategori,
                'nama' => $kategori,
                'skor_rentang' => '-',
                'tindakan' => '-',
                'badge_class' => 'bg-slate-100 text-slate-800 border-slate-300',
            ],
        };
    }
}
