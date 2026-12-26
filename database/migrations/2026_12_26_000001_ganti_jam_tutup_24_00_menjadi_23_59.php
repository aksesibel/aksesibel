<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| Input jam (type="time") hanya menerima 00:00–23:59, sehingga jam tutup "24:00"
| tampil kosong di formulir ubah fasilitas dan bisa terhapus saat disimpan.
*/
return new class extends Migration
{
    public function up(): void
    {
        DB::table('facilities')
            ->where('operating_hours', 'like', '%"24:00"%')
            ->orderBy('facility_id')
            ->each(function (object $facility): void {
                DB::table('facilities')
                    ->where('facility_id', $facility->facility_id)
                    ->update(['operating_hours' => str_replace('"24:00"', '"23:59"', $facility->operating_hours)]);
            });
    }

    public function down(): void
    {
        // Tidak dikembalikan: 24:00 bukan nilai yang valid untuk input jam.
    }
};
