<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_components', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->enum('type', ['earning', 'deduction']);
            $table->enum('calc_method', [
                'fixed',
                'per_attendance',
                'per_late_minute',
                'per_overtime_hour',
                'per_absent_day',
                'percentage_of_base',
            ])->default('fixed');
            $table->decimal('default_amount', 14, 2)->default(0);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('salary_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('position_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('base_salary', 14, 2)->default(0);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('salary_template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salary_template_id')->constrained()->cascadeOnDelete();
            $table->foreignId('salary_component_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 14, 2)->default(0);
            $table->timestamps();

            $table->unique(['salary_template_id', 'salary_component_id'], 'sti_template_component_unique');
        });

        Schema::create('employee_salary_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('salary_component_id')->nullable()->constrained()->cascadeOnDelete();
            $table->decimal('custom_base_salary', 14, 2)->nullable();
            $table->decimal('amount', 14, 2)->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'salary_component_id'], 'eso_emp_comp_unique');
        });

        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['draft', 'finalized', 'paid'])->default('draft');
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payslips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->decimal('base_salary', 14, 2)->default(0);
            $table->decimal('total_earnings', 14, 2)->default(0);
            $table->decimal('total_deductions', 14, 2)->default(0);
            $table->decimal('cash_advance_deduction', 14, 2)->default(0);
            $table->decimal('kpi_bonus', 14, 2)->default(0);
            $table->decimal('net_salary', 14, 2)->default(0);
            $table->json('snapshot_json')->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamps();

            $table->unique(['payroll_period_id', 'employee_id']);
        });

        Schema::create('payslip_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payslip_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('type', ['earning', 'deduction']);
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('rate', 14, 2)->default(0);
            $table->decimal('amount', 14, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('cash_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 14, 2);
            $table->unsignedSmallInteger('installments')->default(1);
            $table->text('reason');
            $table->enum('status', ['pending', 'approved', 'rejected', 'paid_off'])->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('disbursed_at')->nullable();
            $table->text('rejection_note')->nullable();
            $table->timestamps();
        });

        Schema::create('cash_advance_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_advance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payslip_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('installment_number');
            $table->decimal('amount', 14, 2);
            $table->date('due_date')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_advance_installments');
        Schema::dropIfExists('cash_advances');
        Schema::dropIfExists('payslip_items');
        Schema::dropIfExists('payslips');
        Schema::dropIfExists('payroll_periods');
        Schema::dropIfExists('employee_salary_overrides');
        Schema::dropIfExists('salary_template_items');
        Schema::dropIfExists('salary_templates');
        Schema::dropIfExists('salary_components');
    }
};
