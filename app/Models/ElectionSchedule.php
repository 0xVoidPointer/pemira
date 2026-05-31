<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ElectionSchedule extends Model
{
    use HasUuids;

    protected $table = 'election_schedules';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'periode_id',
        'registration_start_at',
        'registration_end_at',
        'verification_start_at',
        'verification_end_at',
        'campaign_start_at',
        'campaign_end_at',
        'voting_start_at',
        'voting_end_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'registration_start_at' => 'datetime',
            'registration_end_at' => 'datetime',
            'verification_start_at' => 'datetime',
            'verification_end_at' => 'datetime',
            'campaign_start_at' => 'datetime',
            'campaign_end_at' => 'datetime',
            'voting_start_at' => 'datetime',
            'voting_end_at' => 'datetime',
        ];
    }

    /**
     * Election period this schedule belongs to.
     *
     * @return BelongsTo<ElectionPeriod, $this>
     */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(ElectionPeriod::class, 'periode_id');
    }
}
