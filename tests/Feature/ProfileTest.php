<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profil');

        $response
            ->assertOk()
            ->assertSee('Data Profil Pendonor');
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profil', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'nomor_telepon' => '081234567890',
                'nik' => '1671010101011234',
                'jenis_kelamin' => 'Laki-laki',
                'golongan_darah' => 'O+',
                'tanggal_lahir' => '2000-04-12',
                'alamat' => 'Jl. Contoh No. 10, Palembang',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertSame('1671010101011234', $user->nik);
        $this->assertSame('O+', $user->golongan_darah);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profil', [
                'name' => 'Test User',
                'email' => $user->email,
                'nomor_telepon' => $user->nomor_telepon,
                'nik' => '1671010101011234',
                'jenis_kelamin' => 'Laki-laki',
                'golongan_darah' => 'O+',
                'tanggal_lahir' => '2000-04-12',
                'alamat' => 'Jl. Contoh No. 10, Palembang',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_guest_is_redirected_to_login_when_opening_profile(): void
    {
        $this->get('/profil')->assertRedirect(route('login'));
    }

    public function test_profile_update_requires_all_donor_information(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profil')
            ->patch('/profil', []);

        $response
            ->assertSessionHasErrors([
                'name',
                'email',
                'nomor_telepon',
                'nik',
                'jenis_kelamin',
                'golongan_darah',
                'tanggal_lahir',
                'alamat',
            ])
            ->assertRedirect('/profil');

        $this->assertSame($user->name, $user->fresh()->name);
    }

    public function test_rejected_donor_can_resubmit_profile_with_a_new_ktp(): void
    {
        Storage::fake('local');

        $user = User::factory()->create([
            'account_status' => 'rejected',
            'account_rejection_reason' => 'Foto KTP tidak terbaca.',
            'identity_document_path' => 'identity-documents/old-ktp.pdf',
        ]);
        Storage::disk('local')->put('identity-documents/old-ktp.pdf', 'old document');

        $response = $this
            ->actingAs($user)
            ->patch('/profil', [
                'name' => 'Test User',
                'email' => $user->email,
                'nomor_telepon' => $user->nomor_telepon,
                'nik' => '1671010101011234',
                'jenis_kelamin' => 'Laki-laki',
                'golongan_darah' => 'O+',
                'tanggal_lahir' => '2000-04-12',
                'alamat' => 'Jl. Contoh No. 10, Palembang',
                'identity_document' => UploadedFile::fake()->create('ktp-baru.pdf', 300, 'application/pdf'),
            ]);

        $response->assertRedirect(route('profile.edit'));
        $user->refresh();

        $this->assertSame('pending', $user->account_status);
        $this->assertNull($user->account_rejection_reason);
        $this->assertNotSame('identity-documents/old-ktp.pdf', $user->identity_document_path);
        Storage::disk('local')->assertExists($user->identity_document_path);
        Storage::disk('local')->assertMissing('identity-documents/old-ktp.pdf');
    }

    public function test_rejected_donor_must_upload_a_new_ktp_to_resubmit(): void
    {
        $user = User::factory()->create([
            'account_status' => 'rejected',
            'account_rejection_reason' => 'Data tidak sesuai.',
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/profil')
            ->patch('/profil', [
                'name' => $user->name,
                'email' => $user->email,
                'nomor_telepon' => $user->nomor_telepon,
                'nik' => '1671010101011234',
                'jenis_kelamin' => 'Laki-laki',
                'golongan_darah' => 'O+',
                'tanggal_lahir' => '2000-04-12',
                'alamat' => 'Jl. Contoh No. 10, Palembang',
            ]);

        $response->assertSessionHasErrors('identity_document');
        $this->assertSame('rejected', $user->fresh()->account_status);
    }
}
