<?php

namespace App\Services;

use App\Models\Report;
use App\Models\ReportEvidence;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReportSubmission
{
    /**
     * Menyimpan laporan beserta bukti pendukung dalam satu transaksi.
     * File yang sudah terunggah dihapus kembali bila penyimpanan gagal.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<int, UploadedFile>  $evidences
     */
    public function submit(array $attributes, array $evidences): Report
    {
        $storedFiles = [];

        try {
            return DB::transaction(function () use ($attributes, $evidences, &$storedFiles): Report {
                $report = Report::create([
                    ...Arr::except($attributes, ['evidences']),
                    'report_number' => 'LAP-'.$attributes['created_at']->format('Ymd').'-'.Str::upper(Str::random(8)),
                ]);

                foreach ($evidences as $file) {
                    $path = $file->store(ReportEvidence::STORAGE_DIRECTORY, ReportEvidence::STORAGE_DISK);

                    if (! $path) {
                        throw new \RuntimeException('Gagal menyimpan file bukti.');
                    }

                    $storedFiles[] = $path;

                    ReportEvidence::create([
                        'report_id' => $report->report_id,
                        'file_path' => $path,
                        'file_type' => $file->getMimeType(),
                        'caption' => null,
                    ]);
                }

                return $report;
            });
        } catch (\Throwable $e) {
            if (count($storedFiles)) {
                Storage::disk(ReportEvidence::STORAGE_DISK)->delete($storedFiles);
            }

            throw $e;
        }
    }
}
