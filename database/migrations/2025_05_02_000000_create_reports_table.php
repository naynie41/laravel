<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Create enum types for PostgreSQL (if they don't exist)
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("DO $$ BEGIN CREATE TYPE report_type AS ENUM ('monthly', 'quarterly', 'annual', 'sitrep', 'ad_hoc'); EXCEPTION WHEN duplicate_object THEN null; END $$;");
            DB::statement("DO $$ BEGIN CREATE TYPE report_status AS ENUM ('pending', 'submitted', 'approved', 'overdue', 'rejected'); EXCEPTION WHEN duplicate_object THEN null; END $$;");
        }

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->string('report_code')->unique();
            $table->string('report_period');
            $table->integer('year');
            $table->integer('quarter')->nullable();
            $table->integer('month')->nullable();
            $table->date('submission_date')->nullable();
            $table->date('due_date');
            $table->string('report_file_path')->nullable();
            $table->integer('activities_count')->default(0);
            $table->integer('total_beneficiaries')->default(0);
            $table->text('comments')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('partner_id');
            $table->index('year');
            $table->index('quarter');
            $table->index('month');
            $table->index('due_date');
        });

        // Add enum columns for PostgreSQL
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE reports ADD COLUMN report_type report_type NOT NULL");
            DB::statement("ALTER TABLE reports ADD COLUMN status report_status NOT NULL DEFAULT 'pending'");
            DB::statement("ALTER TABLE reports ADD COLUMN report_data JSONB");
            DB::statement('CREATE INDEX reports_report_data_gin_index ON reports USING GIN (report_data)');
            DB::statement('CREATE INDEX IF NOT EXISTS idx_reports_status ON reports(status)');
        } else {
            // For other databases, use regular enum
            Schema::table('reports', function (Blueprint $table) {
                $table->enum('report_type', ['monthly', 'quarterly', 'annual', 'sitrep', 'ad_hoc'])->after('report_code');
                $table->enum('status', ['pending', 'submitted', 'approved', 'overdue', 'rejected'])->default('pending')->after('due_date');
                $table->json('report_data')->nullable()->after('status');
                $table->index('status');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
        
        // Drop enum types for PostgreSQL
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('DROP TYPE IF EXISTS report_status');
            DB::statement('DROP TYPE IF EXISTS report_type');
        }
    }
};
