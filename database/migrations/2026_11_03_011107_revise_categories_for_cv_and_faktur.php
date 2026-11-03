<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Pastikan kategori "Faktur" ada
        $fakturId = DB::table('categories')->where('slug', 'faktur')->value('id');
        if (! $fakturId) {
            $fakturId = DB::table('categories')->insertGetId([
                'name'       => 'Faktur',
                'slug'       => 'faktur',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 2. Pastikan kategori "CV Karyawan" ada
        $cvId = DB::table('categories')->where('slug', 'cv-karyawan')->value('id');
        if (! $cvId) {
            $cvId = DB::table('categories')->insertGetId([
                'name'       => 'CV Karyawan',
                'slug'       => 'cv-karyawan',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 3. Pindahkan semua dokumen di kategori lain ke "Faktur"
        $keepIds = DB::table('categories')->whereIn('slug', ['faktur', 'cv-karyawan'])->pluck('id')->toArray();

        DB::table('documents')
            ->whereNotNull('category_id')
            ->whereNotIn('category_id', $keepIds)
            ->update(['category_id' => $fakturId]);

        // 4. Hapus kategori yang tidak dipakai
        DB::table('categories')->whereNotIn('id', $keepIds)->delete();
    }

    public function down(): void
    {
        // Rollback tidak diperlukan
    }
};
