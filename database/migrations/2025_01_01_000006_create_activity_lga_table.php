<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_lga', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->cascadeOnDelete();
            $table->foreignId('lga_id')->constrained('lgas')->cascadeOnDelete();
            $table->unsignedInteger('target_beneficiaries')->default(0);
            $table->unsignedInteger('beneficiaries_reached')->default(0);
            $table->timestamps();

            $table->unique(['activity_id', 'lga_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_lga');
    }
};
