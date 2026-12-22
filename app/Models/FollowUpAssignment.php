<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    /**
     * Susun entri kronologi penugasan dan progres tindak lanjut.
     *
     * @return array<int, array{label: string, date: mixed}>
     */
    public function timelineEntries(): array
    {
        $entries = [['label' => 'Ditugaskan kepada petugas', 'date' => $this->assigned_at]];

        foreach ($this->progress as $progress) {
            $entries[] = ['label' => 'Progres: '.$progress->progress_status, 'date' => $progress->recorded_at];
        }

        return $entries;
    }

    public static function statusLabel(?string $status): string
    {
        return match (strtoupper(trim((string) $status))) {
            'ASSIGNED' => 'Ditugaskan',
            'IN_PROGRESS' => 'Dalam penanganan',
            'COMPLETED' => 'Selesai',
            'REWORK' => 'Perlu pengerjaan ulang',
            default => (string) $status,
        };
    }

    public function isCancelled(): bool
    {
        return in_array(strtolower(trim((string) $this->assignment_status)), ['cancelled', 'dibatalkan'], true);
    }

    public function isCompleted(): bool
    {
        return $this->assignment_status === 'completed';
    }

    public function isOpen(): bool
    {
        return in_array($this->assignment_status, ['assigned', 'in_progress'], true);
    }

    public function canBeAccessedBy(?User $user): bool
    {
        if (! $user || $user->account_status !== 'active') {
            return false;
        }

        $user->loadMissing('role');
        $roleName = $user->role?->role_name;

        if (in_array($roleName, [Role::ADMIN, Role::FACILITY_MANAGER], true)) {
            return true;
        }

        return $roleName === Role::FOLLOW_UP_OFFICER
            && (int) $this->assigned_to === (int) $user->getKey();
    }
}
