<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessibilityInspection extends Model
{
    protected $table = 'accessibility_inspections';

    protected $primaryKey = 'inspection_id';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'facility_accessibility_id',
        'inspector_id',
        'inspection_date',
        'condition_result',
        'notes',
        'information_source',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'inspection_date' => 'date',
    ];

    public function facilityAccessibility(): BelongsTo
    {
        return $this->belongsTo(FacilityAccessibility::class, 'facility_accessibility_id', 'facility_accessibility_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_id', 'id');
    }
}
