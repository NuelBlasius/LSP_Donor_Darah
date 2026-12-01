<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminAccountVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_must_provide_a_reason_to_reject_a_donor_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $donor = User::factory()->create(['account_status' => 'pending']);

        $response = $this
            ->actingAs($admin)
            ->patch(route('admin.accounts.status', $donor), [
                'account_status' => 'rejected',
            ]);

        $response->assertSessionHasErrors('account_rejection_reason');
        $this->assertSame('pending', $donor->fresh()->account_status);
        $this->assertNull($donor->fresh()->account_rejection_reason);
    }

    public function test_admin_can_reject_a_donor_account_with_a_reason(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $donor = User::factory()->create(['account_status' => 'pending']);

        $response = $this
            ->actingAs($admin)
            ->patch(route('admin.accounts.status', $donor), [
                'account_status' => 'rejected',
                'account_rejection_reason' => 'Foto KTP tidak terbaca.',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $donor->id,
            'account_status' => 'rejected',
            'account_rejection_reason' => 'Foto KTP tidak terbaca.',
        ]);
    }

    public function test_approving_a_donor_clears_a_previous_rejection_reason(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $donor = User::factory()->create([
            'account_status' => 'rejected',
            'account_rejection_reason' => 'Foto KTP tidak terbaca.',
        ]);

        $response = $this
            ->actingAs($admin)
            ->patch(route('admin.accounts.status', $donor), [
                'account_status' => 'approved',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $donor->id,
            'account_status' => 'approved',
            'account_rejection_reason' => null,
        ]);
    }

    public function test_only_admin_can_view_a_donor_identity_document(): void
    {
        Storage::fake('local');
        $donor = User::factory()->create([
            'identity_document_path' => 'identity-documents/ktp.pdf',
        ]);
        Storage::disk('local')->put('identity-documents/ktp.pdf', '%PDF-1.4');
        $otherDonor = User::factory()->create();

        $this
            ->actingAs($otherDonor)
            ->get(route('admin.accounts.identity-document', $donor))
            ->assertForbidden();
    }

    public function test_admin_can_view_a_donor_identity_document(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $donor = User::factory()->create([
            'identity_document_path' => 'identity-documents/ktp.pdf',
        ]);
        Storage::disk('local')->put('identity-documents/ktp.pdf', '%PDF-1.4');

        $this
            ->actingAs($admin)
            ->get(route('admin.accounts.identity-document', $donor))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
