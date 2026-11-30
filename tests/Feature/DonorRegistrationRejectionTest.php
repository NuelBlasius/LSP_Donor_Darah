<?php

namespace Tests\Feature;

use App\Models\DonorRegistration;
use App\Models\DonorSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonorRegistrationRejectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_must_provide_a_reason_to_reject_a_registration(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        $registration = $this->createRegistration();

        $response = $this
            ->actingAs($admin)
            ->patch(route('admin.registrations.status', $registration), [
                'registration_status' => 'rejected',
            ]);

        $response->assertSessionHasErrors('registration_rejection_reason');
        $this->assertSame('pending', $registration->fresh()->registration_status);
    }

    public function test_admin_can_reject_a_registration_with_a_reason(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        $registration = $this->createRegistration();

        $response = $this
            ->actingAs($admin)
            ->patch(route('admin.registrations.status', $registration), [
                'registration_status' => 'rejected',
                'registration_rejection_reason' => 'Data profil belum lengkap.',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('donor_registrations', [
            'id' => $registration->id,
            'registration_status' => 'rejected',
            'registration_rejection_reason' => 'Data profil belum lengkap.',
        ]);
        $this->assertDatabaseHas('donor_notifications', [
            'user_id' => $registration->user_id,
            'message' => 'Pendaftaran jadwal Donor Akhir Pekan ditolak. Alasan: Data profil belum lengkap.',
        ]);
    }

    public function test_admin_must_provide_a_reason_to_reject_a_payment(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        $registration = $this->createRegistration([
            'registration_status' => 'approved',
            'payment_proof' => 'payment-proofs/bukti.jpg',
        ]);

        $response = $this
            ->actingAs($admin)
            ->patch(route('admin.payments.status', $registration), [
                'payment_status' => 'rejected',
            ]);

        $response->assertSessionHasErrors('payment_rejection_reason');
        $this->assertSame('pending', $registration->fresh()->payment_status);
    }

    public function test_admin_can_reject_a_payment_with_a_reason(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        $registration = $this->createRegistration([
            'registration_status' => 'approved',
            'payment_proof' => 'payment-proofs/bukti.jpg',
        ]);

        $response = $this
            ->actingAs($admin)
            ->patch(route('admin.payments.status', $registration), [
                'payment_status' => 'rejected',
                'payment_rejection_reason' => 'Nominal transfer tidak sesuai.',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('donor_registrations', [
            'id' => $registration->id,
            'payment_status' => 'rejected',
            'payment_rejection_reason' => 'Nominal transfer tidak sesuai.',
        ]);
        $this->assertDatabaseHas('donor_notifications', [
            'user_id' => $registration->user_id,
            'message' => 'Pembayaran pendaftaran Donor Akhir Pekan ditolak. Alasan: Nominal transfer tidak sesuai. Silakan periksa bukti pembayaran dan kirim ulang.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createRegistration(array $attributes = []): DonorRegistration
    {
        $donor = User::factory()->create();
        $schedule = DonorSchedule::create([
            'title' => 'Donor Akhir Pekan',
            'location' => 'https://maps.google.com/maps?q=Palembang',
            'schedule_date' => today()->addDays(3),
            'start_time' => '09:00',
            'end_time' => '12:00',
            'quota' => 10,
            'status' => 'open',
            'amount' => 50000,
        ]);

        return DonorRegistration::create(array_merge([
            'user_id' => $donor->id,
            'donor_schedule_id' => $schedule->id,
            'registration_status' => 'pending',
            'payment_status' => 'pending',
        ], $attributes));
    }
}
