<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    protected $table = 'reports';

    protected $primaryKey = 'report_id';

    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'facility_id', 'facility_id');
    }

    public function issueCategory(): BelongsTo
    {
        return $this->belongsTo(IssueCategory::class, 'issue_category_id', 'issue_category_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(VerificationStatus::class, 'status_id', 'status_id');
    }

    public function changeStatus(VerificationStatus $status): bool
    {
        $this->status()->associate($status);

        return $this->save();
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(ReportingPeriod::class, 'period_id', 'period_id');
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(ReportEvidence::class, 'report_id', 'report_id');
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(Verification::class, 'report_id', 'report_id');
    }

    public function followUpAssignments(): HasMany
    {
        return $this->hasMany(FollowUpAssignment::class, 'report_id', 'report_id');
    }

    public function scopeEligibleForFollowUpAssignment(Builder $query): Builder
    {
        return $query
            ->whereRelation('status', 'status_name', 'Dalam Tindak Lanjut')
            ->whereHas('verifications.histories', function (Builder $histories): void {
                $histories
                    ->whereRelation('previousStatus', 'status_name', 'Terverifikasi')
                    ->whereRelation('newStatus', 'status_name', 'Dalam Tindak Lanjut');
            });
    }

    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
            'is_anonymous' => 'boolean',
        ];
    }

    public function facilityAccessibility(): BelongsTo
    {
        return $this->belongsTo(
            FacilityAccessibility::class,
            'facility_accessibility_id',
            'facility_accessibility_id'
        );
    }
}
