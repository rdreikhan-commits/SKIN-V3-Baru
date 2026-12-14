<?php

namespace App\Models;

use App\Data\SatgasMatrixConfig;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SatgasRiskAssessment extends Model
{
    protected $table = 'satgas_risk_assessments';

    protected $fillable = [
        'pengajuan_id',
        'versi_matriks',
        'versi_form',
        'identitas_json',
        'waktu_json',
        'lokasi_json',
        'peserta_json',
        'pendamping_json',
        'transportasi_json',
        'mitra_json',
        'menginap_json',
        'kode_j',
        'kode_t',
        'kode_l',
        'kode_f',
        'kode_ps',
        'kode_rk',
        'kode_tr',
        'kode_in',
        'kode_e',
        'jawaban_b',
        'uraian_j99',
        'uraian_f99',
        'skor_kelompok',
        'skor_total',
        'kategori_skor',
        'kategori_akhir',
        'status_kelayakan',
        'pemicu_br',
        'alasan_tahan',
        'kontrol_status',
        'perlu_satgas_review',
        'perlu_notifikasi_satgas',
        'diblokir_larangan',
        'butuh_izin_orang_tua',
        'dokumen_files',
        'pernyataan_ketua_org',
        'pernyataan_ketua_pelaksana',
        'satgas_hasil',
        'satgas_catatan_syarat',
        'satgas_mitigasi_checklist',
        'satgas_berita_acara',
        'satgas_nomor_rekomendasi',
        'satgas_masa_berlaku',
        'satgas_penelaah_id',
        'satgas_ditelaah_at',
        'hash_substansi',
    ];

    protected $casts = [
        'identitas_json' => 'array',
        'waktu_json' => 'array',
        'lokasi_json' => 'array',
        'peserta_json' => 'array',
        'pendamping_json' => 'array',
        'transportasi_json' => 'array',
        'mitra_json' => 'array',
        'menginap_json' => 'array',
        'kode_j' => 'array',
        'kode_t' => 'array',
        'kode_l' => 'array',
        'kode_f' => 'array',
        'kode_ps' => 'array',
        'kode_rk' => 'array',
        'kode_tr' => 'array',
        'kode_in' => 'array',
        'kode_e' => 'array',
        'jawaban_b' => 'array',
        'skor_kelompok' => 'array',
        'skor_total' => 'integer',
        'pemicu_br' => 'array',
        'alasan_tahan' => 'array',
        'kontrol_status' => 'array',
        'perlu_satgas_review' => 'boolean',
        'perlu_notifikasi_satgas' => 'boolean',
        'diblokir_larangan' => 'boolean',
        'butuh_izin_orang_tua' => 'boolean',
        'dokumen_files' => 'array',
        'pernyataan_ketua_org' => 'array',
        'pernyataan_ketua_pelaksana' => 'array',
        'satgas_mitigasi_checklist' => 'array',
        'satgas_ditelaah_at' => 'datetime',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class);
    }

    public function penelaah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'satgas_penelaah_id');
    }

    public function requiresSatgasReview(): bool
    {
        return in_array($this->kategori_akhir, ['R3', 'R4'], true) || $this->perlu_satgas_review;
    }

    public function isBlocked(): bool
    {
        return $this->kategori_akhir === 'R5' || $this->diblokir_larangan;
    }

    public function isHeld(): bool
    {
        return in_array($this->status_kelayakan, ['tahan_kelengkapan', 'revisi', 'ditangguhkan'], true);
    }

    public function getKategoriMetaAttribute(): array
    {
        return SatgasMatrixConfig::labelKategori($this->kategori_akhir ?? 'R1');
    }
}
