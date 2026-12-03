<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\DonorNotification;
use App\Models\DonorRegistration;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nomor_telepon' => ['required', 'string', 'max:20'],
            'nik' => ['required', 'digits:16', 'unique:users,nik'],
            'jenis_kelamin' => ['required', 'in:Laki-laki,Perempuan'],
            'golongan_darah' => ['required', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'alamat' => ['required', 'string', 'max:1000'],
            'identity_document' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:5120',
            ],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);

        $user = new User;
        $user->name = $data['name'];
        $user->nomor_telepon = $data['nomor_telepon'];
        $user->nik = $data['nik'];
        $user->jenis_kelamin = $data['jenis_kelamin'];
        $user->golongan_darah = $data['golongan_darah'];
        $user->tanggal_lahir = $data['tanggal_lahir'];
        $user->alamat = $data['alamat'];
        $user->email = $data['email'];
        $user->password = Hash::make($data['password']);
        $user->role = 'donor';
        $user->account_status = 'pending';
        $user->identity_document_path = $data['identity_document']->store(
            'identity-documents',
            'local'
        );
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', 'Registrasi berhasil. Akun Anda menunggu verifikasi admin.');
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        if (Auth::user()->role === 'admin') {
            $destination = route('admin.dashboard');
        } else {
            $destination = route('dashboard');
        }

        return redirect($destination)->with('success', 'Login berhasil.');
    }

    public function dashboard()
    {
        if (Auth::user()->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        $user = Auth::user();
        $registrations = DonorRegistration::where('user_id', $user->id)
            ->with('schedule')
            ->latest()
            ->take(5)
            ->get();
        $totalRegistrations = DonorRegistration::where('user_id', $user->id)->count();
        $pendingRegistrations = DonorRegistration::where('user_id', $user->id)
            ->where('registration_status', 'pending')
            ->count();
        $pendingPayments = DonorRegistration::where('user_id', $user->id)
            ->whereNotNull('payment_proof')
            ->where('payment_status', 'pending')
            ->count();
        $announcements = Announcement::latest()->take(4)->get();
        $notifications = DonorNotification::where('user_id', $user->id)->latest()->take(5)->get();

        return view('dashboard', compact(
            'user', 'registrations', 'totalRegistrations',
            'pendingRegistrations', 'pendingPayments', 'announcements', 'notifications'
        ));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda berhasil logout.');
    }
}
