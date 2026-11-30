<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('donor_registrations', function (Blueprint $table) {
            $table->text('registration_rejection_reason')->nullable();
            $table->text('payment_rejection_reason')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('donor_registrations', function (Blueprint $table) {
            $table->dropColumn([
                'registration_rejection_reason',
                'payment_rejection_reason',
            ]);
        });
    }
};
