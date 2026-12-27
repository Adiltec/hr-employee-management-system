<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->unique();
            $t->timestamps();
        });
        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $t->foreignId('department_id')->constrained()->restrictOnDelete();
            $t->string('code', 20)->unique();
            $t->string('name', 100);
            $t->string('job_title', 100);
            $t->string('phone', 30)->nullable();
            $t->date('joined_on');
            $t->date('left_on')->nullable();
            $t->unsignedInteger('salary_cents');
            $t->unsignedTinyInteger('leave_days')->default(21);
            $t->timestamps();
        });
        Schema::create('attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained()->restrictOnDelete();
            $t->date('day');
            $t->time('came');
            $t->time('went')->nullable();
            $t->timestamps();
            $t->unique(['employee_id', 'day']);
        });
        Schema::create('leaves', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained()->restrictOnDelete();
            $t->string('type', 10);
            $t->date('first_day');
            $t->date('last_day');
            $t->unsignedTinyInteger('days');
            $t->string('reason')->nullable();
            $t->string('status', 10)->default('pending')->index();
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        // A payslip is a copy of the figures on the day it was made. Later salary changes do not alter it.
        Schema::create('payslips', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained()->restrictOnDelete();
            $t->char('month', 7);
            $t->unsignedInteger('basic_cents');
            $t->unsignedTinyInteger('unpaid_days');
            $t->unsignedInteger('unpaid_cents');
            $t->unsignedInteger('epf_employee_cents');
            $t->unsignedInteger('epf_employer_cents');
            $t->unsignedInteger('etf_cents');
            $t->unsignedInteger('net_cents');
            $t->timestamps();
            $t->unique(['employee_id', 'month']);
        });
    }

    public function down(): void
    {
        foreach (['payslips', 'leaves', 'attendances', 'employees', 'departments'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
