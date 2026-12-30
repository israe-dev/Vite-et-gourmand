<?php

namespace App\Repositories;

use App\Models\Horaire;
use Illuminate\Database\Eloquent\Collection;

class HoraireRepository
{
    public function tous(): Collection
    {
        return Horaire::orderBy('jour')->get();
    }
}
