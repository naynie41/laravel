<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->string('activity_code')->nullable();
            $table->string('title');
            $table->text('description');
            $table->foreignId('sector_id')->nullable()->constrained('sectors')->nullOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->string('activity_type')->nullable(); // emergency, recovery, development, capacity_building
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status')->default('planned'); // planned, ongoing, completed, on_hold, cancelled
            $table->unsignedBigInteger('total_budget')->nullable(); // in kobo/cents
            $table->string('funding_status')->nullable(); // fully_funded, partially_funded, unfunded
            $table->string('security_level')->default('low'); // low, medium, high, critical
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->text('location_description')->nullable();
            $table->boolean('is_collaborative')->default(false);
            $table->string('activity_plan_path')->nullable();
            $table->string('completion_report_path')->nullable();
            $table->string('beneficiaries_file_path')->nullable();
            $table->unsignedInteger('beneficiaries_reached')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['partner_id', 'status']);
            $table->index('sector_id');
            $table->index('state_id');
            $table->index(['start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
