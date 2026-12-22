<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VerificationStatus extends Model
{
    public const PENDING = 'Menunggu Verifikasi';

    public const VERIFIED = 'Terverifikasi';

    public const REJECTED = 'Ditolak';

    public const CANCELLED = 'Dibatalkan';

    public const COMPLETED = 'Selesai';

    protected $table = 'verification_statuses';

    protected $primaryKey = 'status_id';

    public $timestamps = false;

    protected $guarded = [];

    public static function pendingStatus(): ?self
    {
        return static::where('status_name', self::PENDING)->first();
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'status_id', 'status_id');
    }
}
