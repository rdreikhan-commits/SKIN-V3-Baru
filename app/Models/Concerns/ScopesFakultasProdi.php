<?php

namespace App\Models\Concerns;

use App\Data\FakultasProdiConfig;
use App\Models\User;

trait ScopesFakultasProdi
{
    public function scopeForProdiUser($query, User $prodiUser)
    {
        if (! $prodiUser->kode_prodi && ! $prodiUser->prodi) {
            return $query;
        }

        return $query->whereHas('user', fn ($uq) => FakultasProdiConfig::applyProdiFilterToUserQuery($uq, $prodiUser));
    }

    public function scopeForDekanatUser($query, User $dekanatUser)
    {
        if (! $dekanatUser->fakultas) {
            return $query;
        }

        return $query->whereHas('user', fn ($uq) => FakultasProdiConfig::applyDekanatFilterToUserQuery($uq, $dekanatUser));
    }
}
