<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('aria-controls="password"', false)
            ->assertSee('aria-controls="password_confirmation"', false);
    }

    public function test_new_donor_can_register_with_phone_and_is_pending_verification(): void
    {
        Storage::fake('local');

        $response = $this->post('/register', [
            'name' => 'Test Donor',
            'nomor_telepon' => '081234567890',
            'nik' => '1671010101011234',
            'jenis_kelamin' => 'Laki-laki',
            'golongan_darah' => 'O+',
            'tanggal_lahir' => '2000-04-12',
            'alamat' => 'Jl. Contoh No. 10, Palembang',
            'identity_document' => UploadedFile::fake()->create('ktp.pdf', 300, 'application/pdf'),
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'nomor_telepon' => '081234567890',
            'nik' => '1671010101011234',
            'golongan_darah' => 'O+',
            'role' => 'donor',
            'account_status' => 'pending',
        ]);

        $user = User::query()
            ->where('email', 'test@example.com')
            ->firstOrFail();

        Storage::disk('local')->assertExists($user->identity_document_path);
    }

    public function test_registration_requires_a_ktp_document(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test Donor',
            'nomor_telepon' => '081234567890',
            'nik' => '1671010101011234',
            'jenis_kelamin' => 'Laki-laki',
            'golongan_darah' => 'O+',
            'tanggal_lahir' => '2000-04-12',
            'alamat' => 'Jl. Contoh No. 10, Palembang',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('identity_document');
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }

    public function test_registration_rejects_an_unsupported_ktp_file_type(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test Donor',
            'nomor_telepon' => '081234567890',
            'nik' => '1671010101011234',
            'jenis_kelamin' => 'Laki-laki',
            'golongan_darah' => 'O+',
            'tanggal_lahir' => '2000-04-12',
            'alamat' => 'Jl. Contoh No. 10, Palembang',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'identity_document' => UploadedFile::fake()->create('ktp.txt', 10, 'text/plain'),
        ]);

        $response->assertSessionHasErrors('identity_document');
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }
}
