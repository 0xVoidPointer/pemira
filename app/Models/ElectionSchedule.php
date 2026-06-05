<?php

namespace App\Models;

use Database\Factories\ElectionScheduleFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ElectionSchedule extends Model
{
    /** @use HasFactory<ElectionScheduleFactory> */
    use HasFactory, HasUuids;

    protected $table = 'election_schedules';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'period_id',
        'scope_faculty_id',
        'vote_start_at',
        'vote_end_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vote_start_at' => 'datetime',
            'vote_end_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Election period this schedule belongs to.
     *
     * @return BelongsTo<ElectionPeriod, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(ElectionPeriod::class, 'period_id');
    }

    /**
     * Faculty this schedule applies to.
     *
     * @return BelongsTo<Faculty, $this>
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class, 'scope_faculty_id');
    }
}
