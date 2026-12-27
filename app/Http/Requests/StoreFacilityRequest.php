<?php

namespace App\Http\Requests;

use App\Models\Region;
use App\Services\OperatingHours;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFacilityRequest extends FormRequest
{
    private const REGION_LABELS = [
        'province_id' => 'Provinsi',
        'city_region_id' => 'Kota/Kabupaten',
        'district_id' => 'Kecamatan',
        'region_id' => 'Kelurahan',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $regionRules = array_fill_keys(
            array_keys(self::REGION_LABELS),
            ['bail', 'nullable', 'integer', 'exists:regions,region_id'],
        );

        $noteRules = array_fill_keys(
            ['location_note', 'entrance_note', 'nearby_transit'],
            ['nullable', 'string', 'max:300'],
        );

        return array_merge([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['required', 'string', 'max:1000'],
            'category_id' => ['required', 'exists:facility_categories,category_id'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'regex:/^\d{5}$/'],
            'latitude' => ['nullable', 'numeric', 'min:-90', 'max:90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'min:-180', 'max:180', 'required_with:latitude'],
            // Kolomnya wajib terisi, jadi nilai kosong diabaikan agar nilai bawaan atau yang tersimpan tetap dipakai
            'coordinate_source' => [Rule::excludeIf($this->input('coordinate_source') === null), 'in:MANUAL,PIN_PETA,GEOKODING,LOKASI_PERANGKAT'],
            // Spasi, titik, tanda hubung, dan kurung boleh dipakai, mis. (021) 3140050
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\(?(\+62|62|0)([ ().-]*[0-9]){7,13}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'accessibility_status' => ['required', 'in:AKSES_PENUH,AKSES_SEBAGIAN,BELUM_AKSESIBEL,MENUNGGU_KONFIRMASI'],
            'facility_status' => ['sometimes', 'required', 'in:active,inactive'],
            'operating_hours' => ['nullable', 'array:'.implode(',', OperatingHours::DAYS)],
            'operating_hours.*' => ['array'],
            'operating_hours.*.type' => ['nullable', 'in:custom,24jam,tutup'],
            'operating_hours.*.open' => $this->timeRules('close'),
            'operating_hours.*.close' => $this->timeRules('open'),
        ], $regionRules, $noteRules);
    }

    /**
     * Jam hanya diperiksa untuk hari dengan pilihan "Buka", dan harus diisi berpasangan.
     *
     * @return list<string>
     */
    private function timeRules(string $pair): array
    {
        return [
            'exclude_if:operating_hours.*.type,24jam',
            'exclude_if:operating_hours.*.type,tutup',
            'nullable',
            "required_with:operating_hours.*.{$pair}",
            'date_format:H:i',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        $attributes = [];

        foreach (OperatingHours::DAYS as $day) {
            $label = ucfirst($day);
            $attributes["operating_hours.{$day}.type"] = "Pilihan jam {$label}";
            $attributes["operating_hours.{$day}.open"] = "Jam buka {$label}";
            $attributes["operating_hours.{$day}.close"] = "Jam tutup {$label}";
        }

        return $attributes;
    }

    public function messages(): array
    {
        $required = [
            'name' => 'Nama fasilitas wajib diisi.',
            'description' => 'Deskripsi wajib diisi.',
            'category_id' => 'Kategori wajib dipilih.',
            'address' => 'Alamat wajib diisi.',
            'accessibility_status' => 'Status aksesibilitas wajib dipilih.',
        ];

        $messages = [];
        foreach ($required as $field => $text) {
            $messages["{$field}.required"] = $text;
        }

        foreach (self::REGION_LABELS as $field => $label) {
            $messages["{$field}.integer"] = "{$label} yang dipilih tidak valid.";
            $messages["{$field}.exists"] = "{$label} yang dipilih tidak valid.";
        }

        return array_merge($messages, [
            'name.min' => 'Nama fasilitas minimal 3 karakter.',
            'name.max' => 'Nama fasilitas maksimal 120 karakter.',
            'description.max' => 'Deskripsi maksimal 1.000 karakter.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid.',
            'postal_code.regex' => 'Kode pos harus 5 digit angka.',
            'latitude.required_with' => 'Latitude wajib diisi jika longitude diisi.',
            'latitude.min' => 'Latitude harus antara -90 dan 90.',
            'latitude.max' => 'Latitude harus antara -90 dan 90.',
            'longitude.required_with' => 'Longitude wajib diisi jika latitude diisi.',
            'longitude.min' => 'Longitude harus antara -180 dan 180.',
            'longitude.max' => 'Longitude harus antara -180 dan 180.',
            'phone.regex' => 'Format nomor telepon tidak valid. Contoh: 08123456789 atau (021) 3140050.',
            'phone.max' => 'Nomor telepon maksimal 30 karakter.',
            'email.email' => 'Format email tidak valid.',
            'operating_hours.array' => 'Jam operasional tidak valid.',
            'operating_hours.*.array' => 'Jam operasional tidak valid.',
            'operating_hours.*.type.in' => ':attribute tidak valid.',
            'operating_hours.*.*.required_with' => ':attribute wajib diisi.',
            'operating_hours.*.*.date_format' => ':attribute harus berformat JJ:MM, misalnya 08:00.',
            'facility_status.required' => 'Status fasilitas yang dipilih tidak valid.',
            'facility_status.in' => 'Status fasilitas yang dipilih tidak valid.',
            'accessibility_status.in' => 'Status aksesibilitas yang dipilih tidak valid.',
        ]);
    }

    /**
     * Peringatan koordinat di luar Indonesia + validasi konsistensi hierarki wilayah.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($v): void {
            $this->checkCoordinateWarning();
            $this->checkRegionHierarchy($v);
        });
    }

    /**
     * Peringatan (bukan error) jika koordinat di luar kisaran wilayah Indonesia.
     */
    private function checkCoordinateWarning(): void
    {
        $lat = $this->input('latitude');
        $lng = $this->input('longitude');

        if ($lat === null || $lat === '' || $lng === null || $lng === '') {
            return;
        }

        $bbox = config('aksesibel.indonesia_bbox');

        if ((float) $lat < $bbox['minLat'] || (float) $lat > $bbox['maxLat']
            || (float) $lng < $bbox['minLng'] || (float) $lng > $bbox['maxLng']) {
            session()->flash('coord_warning', 'Koordinat yang dimasukkan berada di luar wilayah Indonesia. Pastikan koordinat sudah benar.');
        }
    }

    /**
     * Hierarki wilayah harus konsisten: kelurahan milik kecamatan yang dipilih,
     * kecamatan milik kota/kabupaten, dan kota/kabupaten milik provinsi.
     */
    private function checkRegionHierarchy($v): void
    {
        $levels = [
            ['province_id', Region::LEVEL_PROVINSI, null, null],
            ['city_region_id', Region::LEVEL_KOTA_KABUPATEN, 'province_id', 'provinsi'],
            ['district_id', Region::LEVEL_KECAMATAN, 'city_region_id', 'kota/kabupaten'],
            ['region_id', Region::LEVEL_KELURAHAN, 'district_id', 'kecamatan'],
        ];

        foreach ($levels as $spec) {
            $this->validateRegionNode($v, $spec);
        }
    }

    /** @param array{0: string, 1: string, 2: string|null, 3: string|null} $spec */
    private function validateRegionNode($validator, array $spec): void
    {
        [$field, $expectedLevel, $parentField, $parentLabel] = $spec;
        $label = self::REGION_LABELS[$field];
        $regionId = $this->input($field);
        if (! $regionId || $validator->errors()->has($field)) {
            return;
        }

        $region = Region::find($regionId);
        if (! $region || $region->level !== $expectedLevel) {
            $validator->errors()->add($field, "{$label} yang dipilih tidak valid.");

            return;
        }

        if ($parentField === null || $validator->errors()->has($parentField)) {
            return;
        }

        $parentId = $this->input($parentField);
        if ($parentId && (int) $region->parent_id !== (int) $parentId) {
            $validator->errors()->add($field, "{$label} tidak berada di {$parentLabel} yang dipilih.");
        }
    }
}
