<?php

namespace App\Services;

/**
 * Format tunggal jam operasional per hari: ['closed' => true], ['buka_24_jam' => true],
 * atau ['open' => 'HH:MM', 'close' => 'HH:MM'].
 */
class OperatingHours
{
    public const DAYS = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];

    /**
     * Ubah isian form (type: custom, 24jam, tutup) ke format penyimpanan.
     *
     * @param  array<string, mixed>  $hours
     * @return array<string, array<string, mixed>>
     */
    public static function normalize(array $hours): array
    {
        return array_map(self::normalizeDay(...), array_filter($hours, is_array(...)));
    }

    /**
     * Baca jam operasional tersimpan, termasuk data lama yang masih berformat form.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function fromJson(?string $json): array
    {
        $hours = json_decode($json ?? '', true);

        return is_array($hours) ? self::normalize($hours) : [];
    }

    /**
     * Hari tanpa pilihan "Tutup" atau "24 Jam" yang jam buka dan tutupnya kosong.
     *
     * @param  array<string, mixed>  $day
     */
    public static function isEmpty(array $day): bool
    {
        return ! isset($day['closed']) && ! isset($day['buka_24_jam'])
            && blank($day['open'] ?? null) && blank($day['close'] ?? null);
    }

    /**
     * @param  array<string, mixed>  $day
     * @return array<string, mixed>
     */
    private static function normalizeDay(array $day): array
    {
        $type = $day['type'] ?? null;

        return match (true) {
            $type === 'tutup' || isset($day['closed']) => ['closed' => true],
            $type === '24jam' || isset($day['buka_24_jam']) => ['buka_24_jam' => true],
            default => ['open' => self::time($day['open'] ?? null), 'close' => self::time($day['close'] ?? null)],
        };
    }

    private static function time(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
