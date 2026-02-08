<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_type_fields', function (Blueprint $table) {
            $table->id();
            $table->string('activity_type'); // emergency, recovery, development, capacity_building
            $table->string('field_name');
            $table->string('field_type')->default('text'); // text, number, date, select, etc.
            $table->string('label');
            $table->text('options')->nullable(); // JSON for select options
            $table->boolean('required')->default(false);
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();

            $table->index(['activity_type', 'display_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_type_fields');
    }
};
