<?php

namespace App\Models;

use App\Enums\ElectionPeriodStatus;
use Database\Factories\ElectionPeriodFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ElectionPeriod extends Model
{
    /** @use HasFactory<ElectionPeriodFactory> */
    use HasFactory, HasUuids;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'year',
        'theme_config',
        'status',
        'created_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'theme_config' => 'array',
            'status' => ElectionPeriodStatus::class,
        ];
    }

    /**
     * Scope: only active periods.
     *
     * @param  Builder<ElectionPeriod>  $query
     * @return Builder<ElectionPeriod>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ElectionPeriodStatus::Voting);
    }

    /**
     * Scope to election periods currently in the voting status.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVoting(Builder $query): Builder
    {
        return $query->where('status', ElectionPeriodStatus::Voting);
    }

    /**
     * Admin who created this period.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * All faculty schedules for this election period.
     *
     * @return HasMany<ElectionSchedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(ElectionSchedule::class, 'period_id');
    }

    /**
     * Election schedule (One-to-One) — kept for backward compatibility.
     *
     * @return HasOne<ElectionSchedule, $this>
     */
    public function schedule(): HasOne
    {
        return $this->hasOne(ElectionSchedule::class, 'period_id');
    }

    /**
     * Categories belonging to this election period.
     *
     * @return HasMany<ElectionCategory, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(ElectionCategory::class, 'period_id');
    }

    /**
     * Alias for categories() used by implicit route model binding scoping.
     *
     * @return HasMany<ElectionCategory, $this>
     */
    public function kategoris(): HasMany
    {
        return $this->categories();
    }
}
