<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\ReportEvidence;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportEvidenceController extends Controller
{
    /** Tampilkan foto bukti laporan hanya kepada pihak yang berhak. */
    public function show(Request $request, Report $report, ReportEvidence $evidence)
    {
        abort_unless((int) $evidence->report_id === (int) $report->getKey(), 404);
        abort_unless($report->canBeViewedBy($request->user()), 403);
        abort_unless($evidence->ensurePrivateCopy(), 404, 'File bukti tidak ditemukan.');

        return Storage::disk(ReportEvidence::STORAGE_DISK)
            ->response($evidence->file_path, null, ['Cache-Control' => 'private, max-age=600']);
    }
}
