<?php

namespace App\Models;

use App\Support\WorkTime;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = ['employee_id', 'day', 'came', 'went'];

    protected $casts = ['day' => 'date'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function minutes(): int
    {
        return $this->went ? WorkTime::minutesBetween($this->came, $this->went) : 0;
    }
}
