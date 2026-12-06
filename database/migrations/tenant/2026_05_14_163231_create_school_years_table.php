<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::create('school_years', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(DB::raw('(UUID())'));
            $table->string('slug')->unique();
            $table->integer('active_period')->nullable();
            $table->float('min_average_to_pass')->default(10.0);
            $table->float('module_interro_percentage_for_moy')->default(0.3);
            $table->float('module_dev_percentage_for_moy')->default(0.7);
            $table->float('percentage_to_be_declared_successed')->default(50.0);
            $table->float('default_module_limit_to_be_validated')->default(10.0);
            $table->float('rattrap_exam_limit_value')->default(10.0);
            $table->string('devoirs_type')->default('devoir1-devoir2');
            $table->integer('min_year')->unique();
            $table->integer('max_year')->unique();
            $table->enum('periode_type', ['semestre', 'trimestre'])->default('semestre');
            $table->boolean('is_active')->default(false);
            $table->boolean('is_current_school_year')->default(false);
            $table->boolean('yearly_average_is_visible')->default(false);
            $table->boolean('is_closed')->default(false);
            $table->string('locked_for_period')->nullable();
            $table->json('marks_locked_for_periods')->nullable();
            $table->json('periods')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('is_active');
        });
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('school_years');
    }
};
