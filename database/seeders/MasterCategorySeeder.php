<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Seed master kategori: 23 kategori utama + 115 subkategori (138 baris).
 * Idempoten (ON DUPLICATE KEY UPDATE) dan aman dijalankan ulang.
 */
class MasterCategorySeeder extends Seeder
{
    public function run(): void
    {
        $sql = File::get(database_path('sql/seed_master_categories.sql'));
        $sql = preg_replace('/^\s*SELECT\b.*?;/mis', '', $sql);

        DB::unprepared($sql);
    }
}
