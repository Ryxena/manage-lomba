<?php

namespace App\Http\Controllers\Admin;

use App\Helper\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Registration;
use Illuminate\Http\Request;

class AdminRegistrationController extends Controller
{
    public function index(Request $request)
    {
        $query = Registration::with(['team.members:id,name,email', 'event:id,title']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $registrations = $query->orderBy('created_at', 'desc')->get();

        return ApiResponse::success($registrations, 'Daftar registrasi peserta');
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:verified,rejected',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $registration = Registration::lockForUpdate()->findOrFail($id);

            // Cegah admin memverifikasi jika kuota lomba tersebut tiba-tiba sudah penuh
            if ($request->status === 'verified') {
                $verifiedCount = Registration::where('event_id', $registration->event_id)
                    ->where('status', 'verified')
                    ->count();

                if ($verifiedCount >= $registration->event->max_teams) {
                    return ApiResponse::error('Gagal verifikasi. Kuota lomba sudah penuh.', 422);
                }
            }

            $registration->update(['status' => $request->status]);

            return ApiResponse::success($registration, "Status pendaftaran diubah menjadi {$request->status}");
        });
    }
}
