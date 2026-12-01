<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $identityDocumentRule = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'];
        if ($user->account_status === 'rejected') {
            $identityDocumentRule[0] = 'required';
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'nomor_telepon' => ['required', 'string', 'max:20'],
            'nik' => ['required', 'digits:16', 'unique:users,nik,'.$user->id],
            'jenis_kelamin' => ['required', 'in:Laki-laki,Perempuan'],
            'golongan_darah' => ['required', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'alamat' => ['required', 'string', 'max:1000'],
            'identity_document' => $identityDocumentRule,
        ]);

        $identityDocument = $data['identity_document'] ?? null;
        unset($data['identity_document']);
        $previousDocumentPath = $user->identity_document_path;
        $previousAccountStatus = $user->account_status;

        $user->fill($data);
        if ($identityDocument !== null) {
            $user->identity_document_path = $identityDocument->store(
                'identity-documents',
                'local'
            );
        }

        if ($identityDocument !== null) {
            $user->account_status = 'pending';
            $user->account_rejection_reason = null;
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        if ($identityDocument !== null && $previousDocumentPath !== null) {
            Storage::disk('local')->delete($previousDocumentPath);
        }

        $successMessage = 'Data profil berhasil diperbarui.';
        if ($identityDocument !== null && $previousAccountStatus !== 'pending') {
            $successMessage = 'Data dan KTP berhasil diperbarui. Akun Anda dikirim kembali untuk verifikasi admin.';
        } elseif ($identityDocument !== null) {
            $successMessage = 'Data profil dan KTP berhasil diperbarui.';
        }

        return Redirect::route('profile.edit')->with('success', $successMessage);
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
