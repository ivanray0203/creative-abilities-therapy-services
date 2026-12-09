<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SINs move from a one-way SHA-256 hash to app-key encryption, so admins can
 * read them back. An encrypted value is longer than a string column holds.
 *
 * A stored hash cannot be turned back into the number, so those are cleared:
 * a candidate still onboarding is asked for their SIN again, and anyone else
 * can enter it again from their profile.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_members', function (Blueprint $table) {
            $table->text('sin_number')->nullable()->change();
        });

        DB::table('team_members')
            ->whereNotNull('sin_number')
            ->whereRaw('LENGTH(sin_number) = 64')
            ->update(['sin_number' => null]);
    }

    public function down(): void
    {
        // Encrypted values do not fit the old column, and a hash cannot be
        // rebuilt from them, so going back clears the SINs.
        DB::table('team_members')->update(['sin_number' => null]);

        Schema::table('team_members', function (Blueprint $table) {
            $table->string('sin_number')->nullable()->change();
        });
    }
};
