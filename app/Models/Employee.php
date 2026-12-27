<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $fillable = ['user_id', 'department_id', 'code', 'name', 'job_title', 'phone', 'joined_on', 'left_on', 'salary_cents', 'leave_days'];

    protected $attributes = ['leave_days' => 21];

    protected $casts = ['joined_on' => 'date', 'left_on' => 'date'];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class)->latest('first_day');
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class)->latest('month');
    }

    /** People who were employed on at least one day of the period. */
    public function scopeEmployedBetween(Builder $query, string $from, string $to): void
    {
        $query->whereDate('joined_on', '<=', $to)->where(fn ($q) => $q->whereNull('left_on')->orWhereDate('left_on', '>=', $from));
    }

    /** Annual leave days still free in a year. Pending requests count as used. */
    public function leaveLeft(int $year): int
    {
        return $this->leave_days - (int) $this->leaves()->where('type', 'annual')->whereIn('status', ['pending', 'approved'])
            ->whereYear('first_day', $year)->sum('days');
    }
}
