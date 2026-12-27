<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Leave extends Model
{
    public const TYPES = ['annual', 'sick', 'unpaid'];

    protected $fillable = ['type', 'first_day', 'last_day', 'days', 'reason'];

    protected $attributes = ['status' => 'pending'];

    protected $casts = ['first_day' => 'date', 'last_day' => 'date'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
