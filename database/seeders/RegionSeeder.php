<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Seed wilayah Indonesia lengkap: 1 negara + 38 provinsi + 514 kabupaten/kota.
 * Idempoten (INSERT IGNORE) dan aman dijalankan ulang.
 */
class RegionSeeder extends Seeder
{
    public function run(): void
    {
        // seed_region.sql sudah lengkap: negara + provinsi + 514 kabupaten/kota.
        $sql = File::get(database_path('sql/seed_region.sql'));
        $sql = preg_replace('/^\s*SELECT\b.*?;/mis', '', $sql);

        DB::unprepared($sql);
    }
}
