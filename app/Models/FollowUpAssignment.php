<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FollowUpAssignment extends Model
{
    protected $table = 'follow_up_assignments';

    protected $primaryKey = 'assignment_id';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'due_date' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'assignment_id';
    }

    /**
     * Scope: hanya penugasan dengan status tertentu.
     */
    public function scopeWithStatus($query, string $status)
    {
        return $query->where('assignment_status', $status);
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'report_id', 'report_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to', 'id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by', 'id');
    }

    public function reworkOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'rework_of_assignment_id', 'assignment_id');
    }

    public function reworkAssignments(): HasMany
    {
        return $this->hasMany(self::class, 'rework_of_assignment_id', 'assignment_id');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(FollowUpProgress::class, 'assignment_id', 'assignment_id');
    }
}
