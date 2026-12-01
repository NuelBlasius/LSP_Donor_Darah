<?php

namespace Tests\Feature;

use App\Models\DonorRegistration;
use App\Models\DonorSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ScheduleRegistrationDeadlineTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_registration_deadline_hides_schedule_and_blocks_registration(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 11:00:00'));

        $schedule = $this->createSchedule([
            'title' => 'Jadwal Pendaftaran Kedaluwarsa',
            'registration_closes_at' => Carbon::parse('2026-12-01 10:59:00'),
        ]);

        $this->get(route('services'))
            ->assertOk()
            ->assertDontSee($schedule->title);

        $donor = User::factory()->create([
            'nik' => '1234567890123456',
            'jenis_kelamin' => 'Perempuan',
            'golongan_darah' => 'A+',
            'tanggal_lahir' => '1995-01-01',
            'alamat' => 'Jalan Contoh',
        ]);

        $this->actingAs($donor)
            ->post(route('donor.registrations.store'), [
                'donor_schedule_id' => $schedule->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('error', 'Jadwal ini sudah tidak tersedia.');

        $this->assertSame(0, DonorRegistration::query()->count());
    }

    public function test_admin_can_extend_an_expired_registration_deadline(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 11:00:00'));

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        $schedule = $this->createSchedule([
            'registration_closes_at' => Carbon::parse('2026-12-01 10:00:00'),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.schedules.edit', $schedule))
            ->assertOk()
            ->assertSee('datetime-local')
            ->assertSee('2026-12-01T10:00');

        $this->actingAs($admin)
            ->put(route('admin.schedules.update', $schedule), [
                'title' => $schedule->title,
                'location' => $schedule->location,
                'address' => $schedule->address,
                'schedule_date' => $schedule->schedule_date->format('Y-m-d'),
                'start_time' => '09:00',
                'end_time' => '12:00',
                'quota' => 10,
                'amount' => 0,
                'registration_closes_at' => '2026-12-03T12:30',
            ])
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('donor_schedules', [
            'id' => $schedule->id,
            'registration_closes_at' => '2026-12-03 12:30:00',
        ]);
        $this->assertTrue($schedule->fresh()->isRegistrationOpen());
    }

    public function test_entered_address_is_displayed_and_links_to_google_maps(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 11:00:00'));

        $schedule = $this->createSchedule([
            'location' => 'https://www.google.com/maps/place/Maps+Address',
            'address' => 'Alamat yang Diinput, Jakarta',
        ]);
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        $donor = User::factory()->create([
            'nik' => '1234567890123456',
            'jenis_kelamin' => 'Perempuan',
            'golongan_darah' => 'A+',
            'tanggal_lahir' => '1995-01-01',
            'alamat' => 'Jalan Contoh',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.schedules.index'))
            ->assertOk()
            ->assertSee('Alamat yang Diinput, Jakarta')
            ->assertSee('href="https://www.google.com/maps/place/Maps+Address"', false);

        $this->actingAs($donor)
            ->get(route('donor.registrations.create', $schedule))
            ->assertOk()
            ->assertSee('Alamat yang Diinput, Jakarta')
            ->assertSee('href="https://www.google.com/maps/place/Maps+Address"', false);
    }

    public function test_admin_can_save_a_schedule_without_a_google_maps_link(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 11:00:00'));

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.schedules.store'), [
                'title' => 'Jadwal Tanpa Tautan Maps',
                'address' => 'Alamat yang Diinput, Jakarta',
                'schedule_date' => '2026-12-04',
                'start_time' => '09:00',
                'end_time' => '12:00',
                'quota' => 10,
                'amount' => 0,
                'registration_closes_at' => '2026-12-03T12:00',
            ])
            ->assertRedirect(route('admin.schedules.index'))
            ->assertSessionHas('success');

        $schedule = DonorSchedule::query()
            ->where('title', 'Jadwal Tanpa Tautan Maps')
            ->firstOrFail();

        $this->assertNull($schedule->location);
        $this->assertSame('Alamat yang Diinput, Jakarta', $schedule->display_address);
    }

    public function test_registration_deadline_must_precede_schedule_start(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 11:00:00'));

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        $schedule = $this->createSchedule();

        $this->actingAs($admin)
            ->put(route('admin.schedules.update', $schedule), [
                'title' => $schedule->title,
                'location' => '',
                'address' => $schedule->address,
                'schedule_date' => $schedule->schedule_date->format('Y-m-d'),
                'start_time' => '09:00',
                'end_time' => '12:00',
                'quota' => 10,
                'amount' => 0,
                'registration_closes_at' => $schedule->schedule_date->format('Y-m-d').'T09:00',
            ])
            ->assertSessionHasErrors('registration_closes_at');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createSchedule(array $attributes = []): DonorSchedule
    {
        return DonorSchedule::create(array_merge([
            'title' => 'Jadwal Donor',
            'location' => 'https://maps.google.com/maps?q=Palembang',
            'address' => 'Palembang',
            'schedule_date' => today()->addDays(3),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'quota' => 10,
            'status' => 'open',
            'amount' => 0,
            'registration_closes_at' => now()->addDay(),
        ], $attributes));
    }
}
