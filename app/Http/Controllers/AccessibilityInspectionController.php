<?php

namespace App\Http\Controllers;

use App\Models\AccessibilityInspection;
use App\Models\FacilityAccessibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccessibilityInspectionController extends Controller
{
    public function store(Request $request, FacilityAccessibility $facilityAccessibility)
    {
        $validated = $request->validate([
            'inspection_date' => ['required', 'date', 'before_or_equal:today'],
            'condition_result' => [
                'required',
                Rule::in(array_keys(FacilityAccessibility::CONDITION_LABELS)),
            ],
            'notes' => ['nullable', 'string'],
            'information_source' => ['nullable', 'string', 'max:255'],
        ], [
            'inspection_date.before_or_equal' => 'Tanggal pemeriksaan tidak boleh di masa depan.',
        ]);

        DB::transaction(function () use ($facilityAccessibility, $validated, $request) {

            // Menyimpan riwayat pemeriksaan
            AccessibilityInspection::create([
                'facility_accessibility_id' => $facilityAccessibility->facility_accessibility_id,
                'inspector_id' => $request->user()->getKey(),
                'inspection_date' => $validated['inspection_date'],
                'condition_result' => $validated['condition_result'],
                'notes' => $validated['notes'] ?? null,
                'information_source' => $validated['information_source'] ?? null,
            ]);

            // Kondisi terkini mengikuti pemeriksaan dengan tanggal paling baru,
            // sehingga input susulan bertanggal lama tidak menimpanya.
            $latest = $facilityAccessibility->inspections()
                ->orderByDesc('inspection_date')
                ->orderByDesc('inspection_id')
                ->first();

            // Sarana yang tidak tersedia tetap tanpa kondisi; riwayat pemeriksaan tetap tersimpan.
            $facilityAccessibility->update([
                'condition_status' => $facilityAccessibility->availability_status === FacilityAccessibility::AVAILABILITY_UNAVAILABLE
                    ? null
                    : $latest->condition_result,
            ]);
        });

        return redirect()
            ->route('facility-accessibilities.show', $facilityAccessibility->facility_accessibility_id)
            ->with('success', 'Hasil pemeriksaan berhasil dicatat.');
    }
}
