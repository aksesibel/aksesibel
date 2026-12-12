
@extends('layouts.masyarakat')

@section('title', 'Detail Laporan')
@section('breadcrumb', 'Detail Laporan')

@section('content')
<div class="page-heading">
    <div>
        <h1>Detail Laporan</h1>
        <p>{{ $report->report_number }}</p>
    </div>
    <a href="{{ route('reports.index') }}" class="button-secondary">Kembali</a>
</div>

<section class="panel" aria-labelledby="report-summary">
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h2 id="report-summary">{{ $report->report_title ?? $report->report_number }}</h2>
            <p class="text-sm text-slate-600">Dibuat {{ $report->created_at?->format('d M Y H:i') ?? '-' }}</p>
        </div>
        <x-verification-status-badge :status="$report->status?->status_name" />
    </div>

    <dl class="grid gap-4 md:grid-cols-2">
        <div>
            <dt class="text-sm text-slate-600">Fasilitas</dt>
            <dd class="font-semibold">{{ $report->facility->name ?? '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-slate-600">Item Aksesibilitas</dt>
            <dd class="font-semibold">{{ $report->facilityAccessibility?->accessibilityType?->type_name ?? 'Tidak terkait item aksesibilitas tertentu' }}</dd>
            @if($report->facilityAccessibility?->location_description)
                <dd class="text-sm text-slate-600">{{ $report->facilityAccessibility->location_description }}</dd>
            @endif
        </div>
        <div>
            <dt class="text-sm text-slate-600">Kategori Kendala</dt>
            <dd class="font-semibold">{{ $report->issueCategory->category_name ?? '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-slate-600">Tanggal Kejadian</dt>
            <dd class="font-semibold">{{ $report->incident_date?->format('d M Y') ?? '-' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-slate-600">Lokasi Spesifik</dt>
            <dd class="font-semibold">{{ $report->specific_location ?? '-' }}</dd>
        </div>
        <div class="md:col-span-2">
            <dt class="text-sm text-slate-600">Deskripsi Kendala</dt>
            <dd class="whitespace-pre-line">{{ $report->description }}</dd>
        </div>
        <div class="md:col-span-2">
            <dt class="text-sm text-slate-600">Privasi</dt>
            <dd>{{ $report->is_anonymous ? 'Nama disembunyikan pada tampilan publik' : 'Nama tidak disembunyikan' }}</dd>
        </div>
    </dl>
</section>

<section class="panel" aria-labelledby="report-timeline">
    <h2 id="report-timeline">Kronologi laporan</h2>
    <ol class="mt-5 grid gap-5 border-l-2 border-blue-100 pl-5">
        @foreach($timeline as $entry)
            <li class="relative">
                <span class="absolute top-1.5 -left-[27px] size-3 rounded-full border-2 border-white bg-primary" aria-hidden="true"></span>
                <p class="text-sm font-semibold">{{ $entry['label'] }}</p>
                @if($entry['date'])<time class="text-xs text-slate-600" datetime="{{ $entry['date']->toIso8601String() }}">{{ $entry['date']->translatedFormat('j M Y, H.i') }}</time>@endif
            </li>
        @endforeach
    </ol>
</section>
<section class="panel" aria-labelledby="report-evidence">
    <h2 id="report-evidence">Bukti Pendukung</h2>

    @if($report->evidences->isEmpty())
        <p class="mt-3 text-slate-600">Belum ada bukti pendukung.</p>
    @else
        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            @foreach($report->evidences as $evidence)
                <a href="{{ asset('storage/' . $evidence->file_path) }}" target="_blank">
                    <img src="{{ asset('storage/' . $evidence->file_path) }}" alt="Bukti laporan" class="h-auto max-w-full rounded-lg border border-slate-300">
                </a>
            @endforeach
        </div>
    @endif
</section>
@endsection
