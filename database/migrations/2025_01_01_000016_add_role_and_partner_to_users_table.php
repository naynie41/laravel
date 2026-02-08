<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('read_only')->after('email');
            $table->foreignId('organization_partner_id')->nullable()->after('role')->constrained('partners')->nullOnDelete();
            $table->timestamp('suspended_at')->nullable()->after('organization_partner_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['organization_partner_id']);
            $table->dropColumn(['role', 'organization_partner_id', 'suspended_at']);
        });
    }
};
