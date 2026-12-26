<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    public function test_bahasa_bawaan_aplikasi_adalah_indonesia(): void
    {
        $this->assertSame('id', config('app.locale'));
    }

    public function test_nama_bulan_dan_waktu_relatif_berbahasa_indonesia(): void
    {
        Carbon::setTestNow('2026-12-26 10:00:00');

        $this->assertSame('24 Des 2026', Carbon::parse('2026-12-24')->translatedFormat('d M Y'));
        $this->assertSame('25 Desember 2026', Carbon::parse('2026-12-25')->translatedFormat('d F Y'));
        $this->assertSame('1 hari yang lalu', Carbon::parse('2026-12-25 10:00:00')->diffForHumans());

        Carbon::setTestNow();
    }

    public function test_teks_pagination_berbahasa_indonesia(): void
    {
        $paginator = new LengthAwarePaginator(range(1, 10), 25, 10, 1, ['path' => '/uji']);
        $html = (string) $paginator->links();

        $this->assertStringContainsString('Menampilkan', $html);
        $this->assertStringContainsString('Berikutnya', $html);
        $this->assertStringNotContainsString('Showing', $html);
    }
}
