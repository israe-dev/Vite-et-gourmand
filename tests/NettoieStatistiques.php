<?php

namespace Tests;

use Illuminate\Support\Facades\DB;

// À utiliser dans les tests qui écrivent dans MongoDB, que DatabaseTransactions n'annule pas.
trait NettoieStatistiques
{
    // Laravel appelle seul setUp + nom du trait, avant chaque test et après le garde-fou.
    protected function setUpNettoieStatistiques(): void
    {
        // deleteMany garde la collection, ses index et sa validation.
        DB::connection('mongodb')->getCollection('commandes_stats')->deleteMany([]);
    }
}
