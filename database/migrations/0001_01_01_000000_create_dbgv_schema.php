<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Menjalankan skema DBGV dari database/sql/script_database_clean.sql.
 * Skema SQL tetap jadi sumber kebenaran tunggal — tidak diduplikasi jadi kode.
 * Script-nya idempoten (DROP ... IF EXISTS + CREATE), aman dijalankan ulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        $sql = File::get(database_path('sql/script_database_clean.sql'));

        // Buang pernyataan CREATE DATABASE/USE beserta lanjutannya sampai ';'.
        // (CREATE DATABASE multi-baris — karakter set & collate ikut terbuang.)
        $sql = preg_replace('/^\s*CREATE\s+DATABASE\b.*?;/mis', '', $sql);
        $sql = preg_replace('/^\s*USE\s+`?\w+`?\s*;/mi', '', $sql);

        DB::unprepared($sql);
    }

    public function down(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        foreach ([
            'data_instagram', 'data_tiktok', 'data_twitter', 'data_thread', 'data_youtube',
            'influencer_categories', 'master_categories', 'influencers', 'region',
            'role_permissions', 'users', 'permissions', 'roles',
        ] as $table) {
            DB::statement("DROP TABLE IF EXISTS `{$table}`");
        }
        DB::statement('SET FOREIGN_KEY_CHECKS = 1');
    }
};
