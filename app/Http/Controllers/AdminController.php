<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\DonorRegistration;
use App\Models\DonorSchedule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    /**
     * Pastikan pengguna yang mengakses adalah admin.
     */
    private function authorizeAdmin(): void
    {
        abort_unless(
            Auth::user()?->role === 'admin',
            403,
            'Akses hanya untuk admin.'
        );
    }

    /**
     * Dashboard admin.
     */
    public function dashboard()
    {
        $this->authorizeAdmin();

        $stats = [
            'pending_accounts' => User::query()
                ->where('role', 'donor')
                ->where('account_status', 'pending')
                ->count(),

            'pending_registrations' => DonorRegistration::query()
                ->where('registration_status', 'pending')
                ->count(),

            'pending_payments' => DonorRegistration::query()
                ->whereNotNull('payment_proof')
                ->where('payment_status', 'pending')
                ->count(),

            'open_schedules' => DonorSchedule::query()
                ->where('registration_closes_at', '>', now())
                ->whereDate('schedule_date', '>=', today())
                ->count(),

            'announcements' => Announcement::count(),
        ];

        $stats['pending_work'] =
            $stats['pending_registrations']
            + $stats['pending_payments'];

        return view('admin.dashboard', compact('stats'));
    }

    /**
     * Daftar akun pendonor.
     *
     * Filter:
     * - Nama pendonor
     * - Tanggal pembuatan akun
     */
    public function accounts(Request $request)
    {
        $this->authorizeAdmin();

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $query = User::query()
            ->where('role', 'donor');

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where('name', 'like', "%{$search}%");
        }

        if (! empty($filters['date'])) {
            $query->whereDate(
                'created_at',
                $filters['date']
            );
        }

        $users = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view(
            'admin.accounts.index',
            compact('users')
        );
    }

    /**
     * Setujui atau tolak akun pendonor.
     */
    public function updateAccountStatus(
        Request $request,
        User $user
    ) {
        $this->authorizeAdmin();

        abort_unless(
            $user->role === 'donor',
            404,
            'Akun pendonor tidak ditemukan.'
        );

        $rules = [
            'account_status' => [
                'required',
                'in:approved,rejected',
            ],
        ];

        if ($request->input('account_status') === 'rejected') {
            $rules['account_rejection_reason'] = [
                'required',
                'string',
                'max:1000',
            ];
        } else {
            $rules['account_rejection_reason'] = ['nullable', 'string', 'max:1000'];
        }

        $data = $request->validate($rules);

        $rejectionReason = null;
        if ($data['account_status'] === 'rejected') {
            $rejectionReason = trim($data['account_rejection_reason']);
        }

        $user->update([
            'account_status' => $data['account_status'],
            'account_rejection_reason' => $rejectionReason,
        ]);

        if ($data['account_status'] === 'approved') {
            $message = 'Akun pendonor berhasil disetujui.';
        } else {
            $message = 'Akun pendonor berhasil ditolak.';
        }

        return back()->with('success', $message);
    }

    /**
     * Tampilkan dokumen identitas yang hanya dapat diakses admin.
     */
    public function identityDocument(User $user)
    {
        $this->authorizeAdmin();

        abort_unless(
            $user->role === 'donor' && $user->identity_document_path !== null,
            404,
            'Dokumen KTP tidak ditemukan.'
        );

        $disk = Storage::disk('local');
        abort_unless($disk->exists($user->identity_document_path), 404);

        return response()->download(
            $disk->path($user->identity_document_path),
            basename($user->identity_document_path),
            ['X-Content-Type-Options' => 'nosniff']
        );
    }
}
