<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpi_indicators', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->enum('source', ['auto_attendance', 'manual'])->default('manual');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('kpi_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('position_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('kpi_template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kpi_template_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kpi_indicator_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('weight');
            $table->timestamps();

            $table->unique(['kpi_template_id', 'kpi_indicator_id'], 'kti_template_indicator_unique');
        });

        Schema::create('kpi_grade_rules', function (Blueprint $table) {
            $table->id();
            $table->string('grade', 10)->unique();
            $table->decimal('min_score', 5, 2);
            $table->decimal('max_score', 5, 2);
            $table->decimal('bonus_amount', 14, 2)->default(0);
            $table->string('label')->nullable();
            $table->timestamps();
        });

        Schema::create('kpi_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('period_month', 7); // YYYY-MM
            $table->foreignId('evaluator_id')->constrained('users')->restrictOnDelete();
            $table->decimal('total_score', 5, 2)->default(0);
            $table->string('grade', 10)->nullable();
            $table->decimal('bonus_amount', 14, 2)->default(0);
            $table->text('feedback')->nullable();
            $table->text('improvement_target')->nullable();
            $table->enum('status', ['draft', 'finalized'])->default('draft');
            $table->timestamps();

            $table->unique(['employee_id', 'period_month']);
        });

        Schema::create('kpi_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kpi_evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kpi_indicator_id')->constrained()->cascadeOnDelete();
            $table->decimal('score', 5, 2)->default(0);
            $table->unsignedSmallInteger('weight');
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_scores');
        Schema::dropIfExists('kpi_evaluations');
        Schema::dropIfExists('kpi_grade_rules');
        Schema::dropIfExists('kpi_template_items');
        Schema::dropIfExists('kpi_templates');
        Schema::dropIfExists('kpi_indicators');
    }
};
