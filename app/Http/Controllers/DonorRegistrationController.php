<?php

namespace App\Http\Controllers;

use App\Models\DonorNotification;
use App\Models\DonorRegistration;
use App\Models\DonorSchedule;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DonorRegistrationController extends Controller
{
    /**
     * Hak akses admin.
     */
    private function authorizeAdmin(): void
    {
        abort_unless(
            Auth::user()->role === 'admin',
            403,
            'Akses hanya untuk admin.'
        );
    }

    /**
     * Hak akses pendonor.
     */
    private function authorizeDonor(): void
    {
        abort_unless(
            Auth::user()->role === 'donor',
            403,
            'Fitur ini hanya untuk pendonor.'
        );
    }

    /**
     * Riwayat pendaftaran pendonor.
     */
    public function index()
    {
        $this->authorizeDonor();

        $filters = request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $query = DonorRegistration::query()
            ->with('schedule')
            ->where('user_id', Auth::id());

        if (! empty($filters['search'])) {
            $query->whereHas('schedule', function ($scheduleQuery) use ($filters) {
                $scheduleQuery->where('title', 'like', '%'.trim($filters['search']).'%');
            });
        }

        if (! empty($filters['date'])) {
            $query->whereHas('schedule', function ($scheduleQuery) use ($filters) {
                $scheduleQuery->whereDate('schedule_date', $filters['date']);
            });
        }

        $registrations = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view(
            'donor.registrations.index',
            compact('registrations')
        );
    }

    /**
     * Form pendaftaran jadwal donor.
     */
    public function create(DonorSchedule $schedule)
    {
        $this->authorizeDonor();

        $user = Auth::user();

        if ($user->account_status !== 'approved') {
            return redirect()
                ->route('services')
                ->with(
                    'error',
                    'Akun harus diverifikasi admin sebelum mendaftar jadwal donor.'
                );
        }

        if (
            ! $user->nik ||
            ! $user->jenis_kelamin ||
            ! $user->golongan_darah ||
            ! $user->tanggal_lahir ||
            ! $user->alamat ||
            ! $user->nomor_telepon
        ) {
            return redirect()
                ->route('profile.edit')
                ->with(
                    'error',
                    'Lengkapi data profil pendonor terlebih dahulu.'
                );
        }

        if (
            ! $schedule->isRegistrationOpen()
            || $schedule->schedule_date->lt(today())
        ) {
            return redirect()
                ->route('services')
                ->with(
                    'error',
                    'Jadwal ini sudah tidak tersedia.'
                );
        }

        $registeredCount = DonorRegistration::query()
            ->where('donor_schedule_id', $schedule->id)
            ->whereIn('registration_status', [
                'pending',
                'approved',
            ])
            ->count();

        if ($registeredCount >= $schedule->quota) {
            return redirect()
                ->route('services')
                ->with(
                    'error',
                    'Kuota jadwal sudah penuh.'
                );
        }

        $alreadyRegistered = DonorRegistration::query()
            ->where('user_id', $user->id)
            ->where('donor_schedule_id', $schedule->id)
            ->whereIn('registration_status', [
                'pending',
                'approved',
            ])
            ->exists();

        if ($alreadyRegistered) {
            return redirect()
                ->route('donor.registrations.index')
                ->with(
                    'error',
                    'Anda sudah mendaftar pada jadwal ini.'
                );
        }

        if ($schedule->isRegistrationOpen()) {
            $scheduleStatusText = 'Jadwal dibuka';
        } else {
            $scheduleStatusText = 'Jadwal ditutup';
        }

        return view(
            'donor.registrations.create',
            compact('schedule', 'scheduleStatusText', 'user')
        );
    }

    /**
     * Simpan pendaftaran donor.
     */
    public function store(Request $request)
    {
        $this->authorizeDonor();

        $user = Auth::user();

        if ($user->account_status !== 'approved') {
            return back()->with(
                'error',
                'Akun harus diverifikasi admin sebelum mendaftar jadwal donor.'
            );
        }

        if (
            ! $user->nik ||
            ! $user->jenis_kelamin ||
            ! $user->golongan_darah ||
            ! $user->tanggal_lahir ||
            ! $user->alamat ||
            ! $user->nomor_telepon
        ) {
            return redirect()
                ->route('profile.edit')
                ->with(
                    'error',
                    'Lengkapi data profil pendonor terlebih dahulu.'
                );
        }

        $data = $request->validate([
            'donor_schedule_id' => [
                'required',
                'exists:donor_schedules,id',
            ],
        ]);

        $schedule = DonorSchedule::findOrFail(
            $data['donor_schedule_id']
        );

        if (
            ! $schedule->isRegistrationOpen()
            || $schedule->schedule_date->lt(today())
        ) {
            return back()->with(
                'error',
                'Jadwal ini sudah tidak tersedia.'
            );
        }

        $registeredCount = DonorRegistration::query()
            ->where('donor_schedule_id', $schedule->id)
            ->whereIn('registration_status', [
                'pending',
                'approved',
            ])
            ->count();

        if ($registeredCount >= $schedule->quota) {
            return back()->with(
                'error',
                'Kuota jadwal sudah penuh.'
            );
        }

        $alreadyRegistered = DonorRegistration::query()
            ->where('user_id', Auth::id())
            ->where('donor_schedule_id', $schedule->id)
            ->whereIn('registration_status', [
                'pending',
                'approved',
            ])
            ->exists();

        if ($alreadyRegistered) {
            return back()->with(
                'error',
                'Anda sudah mendaftar pada jadwal ini.'
            );
        }

        DonorRegistration::create([
            'user_id' => Auth::id(),
            'donor_schedule_id' => $schedule->id,
            'registration_status' => 'pending',
            'payment_status' => 'pending',
        ]);

        return redirect()
            ->route('donor.registrations.index')
            ->with(
                'success',
                'Pendaftaran jadwal berhasil dikirim dan menunggu verifikasi admin.'
            );
    }

    /**
     * Halaman pembayaran pendonor.
     */
    public function paymentForm(
        DonorRegistration $registration
    ) {
        $this->authorizeDonor();

        abort_unless(
            $registration->user_id === Auth::id(),
            403
        );

        if (
            $registration->registration_status !== 'approved'
        ) {
            return redirect()
                ->route('donor.registrations.index')
                ->with(
                    'error',
                    'Pembayaran dapat dikonfirmasi setelah pendaftaran disetujui admin.'
                );
        }

        if ($registration->payment_status === 'approved') {
            return redirect()
                ->route('donor.registrations.index')
                ->with(
                    'success',
                    'Pembayaran Anda sudah diverifikasi admin.'
                );
        }

        if (
            $registration->payment_proof &&
            $registration->payment_status === 'pending'
        ) {
            return redirect()
                ->route('donor.registrations.index')
                ->with(
                    'success',
                    'Bukti pembayaran sedang menunggu verifikasi admin.'
                );
        }

        if (
            ! $registration->payment_expires_at ||
            $registration->payment_expires_at->isPast()
        ) {
            $registration->payment_reference =
                '880'.str_pad(
                    (string) $registration->id,
                    10,
                    '0',
                    STR_PAD_LEFT
                );

            $registration->payment_expires_at =
                now()->addMinutes(15);

            $registration->save();
        }

        return view(
            'donor.registrations.payment',
            compact('registration')
        );
    }

    /**
     * Simpan bukti pembayaran pendonor.
     */
    public function paymentStore(
        Request $request,
        DonorRegistration $registration
    ) {
        $this->authorizeDonor();

        abort_unless(
            $registration->user_id === Auth::id(),
            403
        );

        if (
            $registration->registration_status !== 'approved'
        ) {
            return back()->with(
                'error',
                'Pendaftaran belum disetujui admin.'
            );
        }

        if ($registration->payment_status === 'approved') {
            return back()->with(
                'error',
                'Pembayaran sudah diverifikasi admin.'
            );
        }

        if (
            $registration->payment_proof &&
            $registration->payment_status === 'pending'
        ) {
            return back()->with(
                'error',
                'Bukti pembayaran sedang menunggu verifikasi admin.'
            );
        }

        $data = $request->validate([
            'payment_method' => [
                'required',
                'in:virtual_account,qris',
            ],

            'payment_proof' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ]);

        if (
            ! $registration->payment_expires_at ||
            $registration->payment_expires_at->isPast()
        ) {
            return back()->with(
                'error',
                'Kode pembayaran telah kedaluwarsa. Muat ulang halaman untuk membuat kode baru.'
            );
        }

        $oldProof = $registration->payment_proof;

        $newProof = $data['payment_proof']->store(
            'payment-proofs',
            'public'
        );

        if (! $newProof) {
            return back()->with(
                'error',
                'Gagal menyimpan bukti pembayaran.'
            );
        }

        $registration->update([
            'payment_proof' => $newProof,
            'payment_method' => $data['payment_method'],
            'payment_status' => 'pending',
        ]);

        if ($oldProof) {
            Storage::disk('public')->delete($oldProof);
        }

        return redirect()
            ->route('donor.registrations.index')
            ->with(
                'success',
                'Bukti pembayaran berhasil dikirim untuk diperiksa admin.'
            );
    }

    /**
     * Menampilkan detail pendaftaran dari detail jadwal donor.
     */
    public function adminShow(
        DonorSchedule $schedule,
        DonorRegistration $registration
    ): View {
        $this->authorizeAdmin();

        abort_unless($registration->donor_schedule_id === $schedule->id, 404);

        $registration->load(['user', 'schedule']);

        return view('admin.registrations.show', compact('registration', 'schedule'));
    }

    /**
     * Setujui atau tolak pendaftaran donor.
     */
    public function adminUpdateStatus(
        Request $request,
        DonorRegistration $registration
    ): RedirectResponse {
        $this->authorizeAdmin();

        $data = $request->validate([
            'registration_status' => [
                'required',
                'in:approved,rejected',
            ],
            'registration_rejection_reason' => [
                'required_if:registration_status,rejected',
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        DB::transaction(function () use (
            $registration,
            $data
        ) {
            $rejectionReason = null;

            if ($data['registration_status'] === 'rejected') {
                $rejectionReason = trim($data['registration_rejection_reason']);
            }

            $registration->update([
                'registration_status' => $data['registration_status'],
                'registration_rejection_reason' => $rejectionReason,
            ]);

            $approved =
                $data['registration_status'] === 'approved';
            $scheduleTitle = $registration->schedule?->title ?? '';

            if ($approved) {
                $notificationTitle = 'Pendaftaran disetujui';
                $notificationMessage = 'Pendaftaran jadwal '
                    .$scheduleTitle
                    .' disetujui. Silakan lanjutkan pembayaran.';
            } else {
                $notificationTitle = 'Pendaftaran ditolak';
                $notificationMessage = 'Pendaftaran jadwal '
                    .$scheduleTitle
                    .' ditolak. Alasan: '
                    .$rejectionReason;
            }

            DonorNotification::create([
                'user_id' => $registration->user_id,
                'title' => $notificationTitle,
                'message' => $notificationMessage,
            ]);
        });

        return back()->with(
            'success',
            'Status pendaftaran berhasil diperbarui.'
        );
    }

    /**
     * Setujui atau tolak bukti pembayaran.
     */
    public function adminUpdatePayment(
        Request $request,
        DonorRegistration $registration
    ): RedirectResponse {
        $this->authorizeAdmin();

        abort_unless(
            $registration->payment_proof,
            404,
            'Bukti pembayaran tidak ditemukan.'
        );

        $data = $request->validate([
            'payment_status' => [
                'required',
                'in:approved,rejected',
            ],
            'payment_rejection_reason' => [
                'required_if:payment_status,rejected',
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        DB::transaction(function () use (
            $registration,
            $data
        ) {
            $approved =
                $data['payment_status'] === 'approved';
            $rejectionReason = null;
            $scheduleTitle = $registration->schedule?->title ?? '';

            if ($data['payment_status'] === 'rejected') {
                $rejectionReason = trim($data['payment_rejection_reason']);
            }

            if ($approved) {
                $notificationTitle = 'Pendaftaran donor telah dikonfirmasi';
                $notificationMessage = 'Pembayaran Anda telah diverifikasi. Pendaftaran donor '
                    .$scheduleTitle
                    .' resmi terdaftar.';
            } else {
                $notificationTitle = 'Status pembayaran diperbarui';
                $notificationMessage = 'Pembayaran pendaftaran '
                    .$scheduleTitle
                    .' ditolak. Alasan: '
                    .$rejectionReason
                    .' Silakan periksa bukti pembayaran dan kirim ulang.';
            }

            $registration->update([
                'payment_status' => $data['payment_status'],
                'payment_rejection_reason' => $rejectionReason,
            ]);

            DonorNotification::create([
                'user_id' => $registration->user_id,
                'title' => $notificationTitle,
                'message' => $notificationMessage,
            ]);
        });

        return back()->with(
            'success',
            'Status pembayaran berhasil diperbarui.'
        );
    }
}
