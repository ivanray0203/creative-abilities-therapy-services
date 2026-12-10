<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marks an application an admin typed in for someone already onboarding on
 * the clinic's old system, and records who entered it. Those applications
 * skip the career form, interview and offer letter.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->foreignId('entered_manually_by_id')->nullable()->after('reference_number')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('entered_manually_by_id');
        });
    }
};
