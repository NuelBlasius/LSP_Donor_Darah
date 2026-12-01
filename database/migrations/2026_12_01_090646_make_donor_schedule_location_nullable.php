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
        Schema::table('donor_schedules', function (Blueprint $table) {
            $table->string('location', 2048)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('donor_schedules')
            ->whereNull('location')
            ->update(['location' => '']);

        Schema::table('donor_schedules', function (Blueprint $table) {
            $table->string('location', 2048)->nullable(false)->change();
        });
    }
};
