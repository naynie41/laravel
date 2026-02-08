<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_beneficiaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->cascadeOnDelete();
            $table->foreignId('lga_id')->nullable()->constrained('lgas')->nullOnDelete();
            $table->boolean('is_target')->default(false);
            $table->unsignedInteger('male_children_0_5')->default(0);
            $table->unsignedInteger('female_children_0_5')->default(0);
            $table->unsignedInteger('male_children_6_17')->default(0);
            $table->unsignedInteger('female_children_6_17')->default(0);
            $table->unsignedInteger('male_adults')->default(0);
            $table->unsignedInteger('female_adults')->default(0);
            $table->unsignedInteger('male_elderly')->default(0);
            $table->unsignedInteger('female_elderly')->default(0);
            $table->unsignedInteger('persons_with_disabilities')->default(0);
            $table->unsignedInteger('pregnant_lactating_women')->default(0);
            $table->timestamps();

            $table->index('activity_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_beneficiaries');
    }
};
