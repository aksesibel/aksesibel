<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Verification extends Model
{
    protected $table = 'verifications';

    protected $primaryKey = 'verification_id';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'report_id', 'report_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifier_id', 'id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(VerificationHistory::class, 'verification_id', 'verification_id');
    }

    /**
     * Susun entri kronologi dari riwayat perubahan status verifikasi.
     *
     * @return array<int, array{label: string, date: mixed}>
     */
    public function timelineEntries(): array
    {
        $entries = [];

        foreach ($this->histories as $entry) {
            if ($entry->newStatus) {
                $entries[] = ['label' => $entry->newStatus->status_name, 'date' => $entry->changed_at];
            }
        }

        return $entries;
    }
}
