<?php

namespace App\Data;

class FakultasProdiConfig
{
    public const FAKULTAS_ILKOM = 'Fakultas Ilmu Komputer';
    public const FAKULTAS_TEKNIK_PERENCANAAN = 'Fakultas Teknik Perencanaan';

    /**
     * Daftar resmi 2 Fakultas di Institut Teknologi Garut.
     */
    public static function fakultasList(): array
    {
        return [
            self::FAKULTAS_ILKOM => [
                'nama' => self::FAKULTAS_ILKOM,
                'label' => 'Fakultas Ilmu Komputer (Ilkom)',
                'prodi_kodes' => ['SI', 'IF'],
            ],
            self::FAKULTAS_TEKNIK_PERENCANAAN => [
                'nama' => self::FAKULTAS_TEKNIK_PERENCANAAN,
                'label' => 'Fakultas Teknik Perencanaan',
                'prodi_kodes' => ['TI', 'TS', 'AR'],
            ],
        ];
    }

    /**
     * Pemetaan 5 Program Studi & Himpunan Mahasiswa (HIMA) di bawah masing-masing Fakultas.
     */
    public static function prodiList(): array
    {
        return [
            'SI' => [
                'kode' => 'SI',
                'nama' => 'Sistem Informasi',
                'singkatan' => 'SISFO',
                'hima_default' => 'HIMA Sistem Informasi (HIMASI)',
                'fakultas' => self::FAKULTAS_ILKOM,
                'aliases' => ['si', 'sisfo', 'sistem informasi', 's1 sistem informasi', 'himasi'],
            ],
            'IF' => [
                'kode' => 'IF',
                'nama' => 'Teknik Informatika',
                'singkatan' => 'INFOR',
                'hima_default' => 'HIMA Teknik Informatika (HIMATIF)',
                'fakultas' => self::FAKULTAS_ILKOM,
                'aliases' => ['if', 'infor', 'informatika', 'teknik informatika', 's1 teknik informatika', 'himaif', 'himatif'],
            ],
            'TI' => [
                'kode' => 'TI',
                'nama' => 'Teknik Industri',
                'singkatan' => 'Industri',
                'hima_default' => 'HIMA Teknik Industri (HMTI)',
                'fakultas' => self::FAKULTAS_TEKNIK_PERENCANAAN,
                'aliases' => ['ti', 'industri', 'teknik industri', 's1 teknik industri', 'hmti', 'himati'],
            ],
            'TS' => [
                'kode' => 'TS',
                'nama' => 'Teknik Sipil',
                'singkatan' => 'Sipil',
                'hima_default' => 'HIMA Teknik Sipil (HMS)',
                'fakultas' => self::FAKULTAS_TEKNIK_PERENCANAAN,
                'aliases' => ['ts', 'sipil', 'teknik sipil', 's1 teknik sipil', 'hms', 'himats'],
            ],
            'AR' => [
                'kode' => 'AR',
                'nama' => 'Arsitektur',
                'singkatan' => 'Arsitektur',
                'hima_default' => 'HIMA Arsitektur (HMA)',
                'fakultas' => self::FAKULTAS_TEKNIK_PERENCANAAN,
                'aliases' => ['ar', 'ars', 'arsitektur', 'teknik arsitektur', 's1 arsitektur', 'hma', 'himaar'],
            ],
        ];
    }

    /**
     * Resolve kode prodi kanonikal ('SI', 'IF', 'TI', 'TS', 'AR') dari kode atau nama prodi.
     */
    public static function resolveProdiKode(?string $kodeProdi, ?string $namaProdi = null): ?string
    {
        $candidates = array_filter([
            $kodeProdi ? strtolower(trim($kodeProdi)) : null,
            $namaProdi ? strtolower(trim($namaProdi)) : null,
        ]);

        foreach (self::prodiList() as $kode => $meta) {
            foreach ($candidates as $cand) {
                if (in_array($cand, $meta['aliases'], true)) {
                    return $kode;
                }
            }
        }

        return $kodeProdi ? strtoupper(trim($kodeProdi)) : null;
    }

    /**
     * Ambil metadata prodi lengkap berdasarkan kode atau nama prodi.
     */
    public static function resolveProdiData(?string $kodeProdi, ?string $namaProdi = null): ?array
    {
        $kode = self::resolveProdiKode($kodeProdi, $namaProdi);
        if (! $kode) {
            return null;
        }

        return self::prodiList()[$kode] ?? null;
    }

    /**
     * Normalisasi string nama fakultas menjadi 2 fakultas resmi ITG bila cocok dengan alias.
     */
    public static function normalizeFakultas(?string $fakultas): ?string
    {
        if ($fakultas === null) {
            return null;
        }

        $clean = strtolower(trim($fakultas));
        if ($clean === '') {
            return null;
        }

        if (in_array($clean, ['fakultas ilmu komputer', 'ilkom', 'fakultas ilkom', 'ilmu komputer', 'fik'], true)) {
            return self::FAKULTAS_ILKOM;
        }

        if (in_array($clean, ['fakultas teknik perencanaan', 'teknik perencanaan', 'ftp', 'ft', 'fakultas teknik', 'teknik dan perencanaan'], true)) {
            return self::FAKULTAS_TEKNIK_PERENCANAAN;
        }

        return trim($fakultas);
    }

    /**
     * Tentukan Fakultas efektif untuk user (memprioritaskan pemetaan resmi Prodi jika prodi terdaftar di ITG).
     */
    public static function resolveFakultas(?string $kodeProdi, ?string $namaProdi = null, ?string $explicitFakultas = null): ?string
    {
        $prodiData = self::resolveProdiData($kodeProdi, $namaProdi);
        if ($prodiData) {
            return $prodiData['fakultas'];
        }

        return self::normalizeFakultas($explicitFakultas);
    }

    /**
     * Dapatkan semua kode prodi dan nama/alias prodi di bawah suatu Fakultas.
     */
    public static function prodiCriteriaForFakultas(string $fakultas): array
    {
        $canonicalFakultas = self::normalizeFakultas($fakultas);
        $kodes = [];
        $aliases = [];

        foreach (self::prodiList() as $kode => $meta) {
            if ($meta['fakultas'] === $canonicalFakultas) {
                $kodes[] = $kode;
                foreach ($meta['aliases'] as $alias) {
                    $aliases[] = $alias;
                }
            }
        }

        $fakultasAliases = match ($canonicalFakultas) {
            self::FAKULTAS_ILKOM => ['fakultas ilmu komputer', 'ilkom', 'fakultas ilkom', 'ilmu komputer', 'fik'],
            self::FAKULTAS_TEKNIK_PERENCANAAN => ['fakultas teknik perencanaan', 'teknik perencanaan', 'ftp', 'ft', 'fakultas teknik', 'teknik dan perencanaan'],
            default => [strtolower(trim($fakultas))],
        };

        $otherKodes = array_values(array_diff(array_keys(self::prodiList()), $kodes));

        return [
            'canonical' => $canonicalFakultas,
            'kodes' => $kodes,
            'other_kodes' => $otherKodes,
            'prodi_aliases' => array_values(array_unique($aliases)),
            'fakultas_aliases' => $fakultasAliases,
        ];
    }

    /**
     * Terapkan filter Prodi pada query builder model `User` (atau `whereHas('user', ...)`).
     */
    public static function applyProdiFilterToUserQuery($uq, \App\Models\User $prodiUser): void
    {
        if (! $prodiUser->kode_prodi && ! $prodiUser->prodi) {
            return;
        }

        $prodiMeta = self::resolveProdiData($prodiUser->kode_prodi, $prodiUser->prodi);

        $uq->where(function ($sub) use ($prodiUser, $prodiMeta) {
            if ($prodiMeta) {
                $sub->orWhereRaw('UPPER(kode_prodi) = ?', [$prodiMeta['kode']]);
                $aliases = $prodiMeta['aliases'];
                $placeholders = implode(',', array_fill(0, count($aliases), '?'));
                $sub->orWhereRaw("LOWER(prodi) IN ({$placeholders})", $aliases);
            } else {
                if ($prodiUser->kode_prodi) {
                    $sub->orWhereRaw('UPPER(kode_prodi) = ?', [strtoupper(trim($prodiUser->kode_prodi))]);
                }
                if ($prodiUser->prodi) {
                    $sub->orWhereRaw('LOWER(prodi) = ?', [strtolower(trim($prodiUser->prodi))]);
                }
            }
        });
    }

    /**
     * Terapkan filter Fakultas (Dekanat) pada query builder model `User` (atau `whereHas('user', ...)`).
     */
    public static function applyDekanatFilterToUserQuery($uq, \App\Models\User $dekanatUser): void
    {
        if (! $dekanatUser->fakultas) {
            return;
        }

        $criteria = self::prodiCriteriaForFakultas($dekanatUser->fakultas);

        $uq->where(function ($sub) use ($criteria) {
            if (! empty($criteria['kodes'])) {
                $kodePh = implode(',', array_fill(0, count($criteria['kodes']), '?'));
                $sub->orWhereRaw("UPPER(kode_prodi) IN ({$kodePh})", $criteria['kodes']);
            }

            if (! empty($criteria['prodi_aliases'])) {
                $aliasPh = implode(',', array_fill(0, count($criteria['prodi_aliases']), '?'));
                $sub->orWhereRaw("LOWER(prodi) IN ({$aliasPh})", $criteria['prodi_aliases']);
            }

            if (! empty($criteria['fakultas_aliases'])) {
                $fakPh = implode(',', array_fill(0, count($criteria['fakultas_aliases']), '?'));
                $sub->orWhere(function ($fakSub) use ($fakPh, $criteria) {
                    $fakSub->whereRaw("LOWER(fakultas) IN ({$fakPh})", $criteria['fakultas_aliases']);
                    if (! empty($criteria['other_kodes'])) {
                        $otherPh = implode(',', array_fill(0, count($criteria['other_kodes']), '?'));
                        $fakSub->where(function ($guard) use ($otherPh, $criteria) {
                            $guard->whereNull('kode_prodi')
                                ->orWhere('kode_prodi', '')
                                ->orWhereRaw("UPPER(kode_prodi) NOT IN ({$otherPh})", $criteria['other_kodes']);
                        });
                    }
                });
            }
        });
    }
}
