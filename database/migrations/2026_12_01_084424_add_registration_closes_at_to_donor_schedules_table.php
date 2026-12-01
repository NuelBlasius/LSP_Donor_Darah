<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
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
            $table->timestamp('registration_closes_at')->nullable();
        });

        DB::table('donor_schedules')
            ->select(['id', 'schedule_date', 'start_time', 'status'])
            ->orderBy('id')
            ->chunkById(100, function ($schedules): void {
                foreach ($schedules as $schedule) {
                    if ($schedule->status === 'closed') {
                        $closesAt = now();
                    } else {
                        $closesAt = Carbon::parse(
                            $schedule->schedule_date.' '.$schedule->start_time
                        );
                    }

                    DB::table('donor_schedules')
                        ->where('id', $schedule->id)
                        ->update([
                            'registration_closes_at' => $closesAt,
                        ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('donor_schedules', function (Blueprint $table) {
            $table->dropColumn('registration_closes_at');
        });
    }
};
