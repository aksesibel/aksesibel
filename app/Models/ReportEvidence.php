<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ReportEvidence extends Model
{
    /** Foto bukti laporan bersifat privat: hanya dibuka lewat route berizin. */
    public const STORAGE_DISK = 'local';

    /** Disk lama; file di sini dipindah ke disk privat saat pertama kali dibuka. */
    public const LEGACY_DISK = 'public';

    public const STORAGE_DIRECTORY = 'report-evidences';

    protected $table = 'report_evidences';

    protected $primaryKey = 'evidence_id';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'report_id', 'report_id');
    }

    /**
     * Simpan daftar file bukti ke disk privat dan catat ke database.
     *
     * @param  array<int, UploadedFile>  $files
     * @param  array<int, string>  $storedFiles
     */
    public static function storeForReport(Report $report, array $files, array &$storedFiles): void
    {
        foreach ($files as $file) {
            $path = $file->store(self::STORAGE_DIRECTORY, self::STORAGE_DISK);

            if (! $path) {
                throw new RuntimeException('Gagal menyimpan file bukti.');
            }

            $storedFiles[] = $path;

            static::create([
                'report_id' => $report->report_id,
                'file_path' => $path,
                'file_type' => $file->getMimeType(),
                'caption' => null,
            ]);
        }
    }

    /**
     * Hapus file bukti yang terlanjur tersimpan saat transaksi gagal.
     *
     * @param  array<int, string>  $paths
     */
    public static function cleanupStoredFiles(array $paths): void
    {
        if (count($paths) > 0) {
            Storage::disk(self::STORAGE_DISK)->delete($paths);
        }
    }

    /** URL berizin untuk menampilkan foto bukti. */
    public function url(): string
    {
        return route('reports.evidence', [$this->report_id, $this->evidence_id]);
    }

    /**
     * Pastikan file ada di disk privat. File lama di disk publik dipindah dulu
     * agar tidak lagi bisa dibuka lewat /storage tanpa login.
     */
    public function ensurePrivateCopy(): bool
    {
        $private = Storage::disk(self::STORAGE_DISK);

        if ($private->exists($this->file_path)) {
            return true;
        }

        $legacy = Storage::disk(self::LEGACY_DISK);

        if (! $legacy->exists($this->file_path)) {
            return false;
        }

        if (! $private->put($this->file_path, $legacy->get($this->file_path))) {
            return false;
        }

        $legacy->delete($this->file_path);

        return true;
    }
}
