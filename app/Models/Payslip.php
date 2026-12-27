<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payslip extends Model
{
    protected $fillable = ['employee_id', 'month', 'basic_cents', 'unpaid_days', 'unpaid_cents', 'epf_employee_cents', 'epf_employer_cents', 'etf_cents', 'net_cents'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
