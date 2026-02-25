<?php

namespace App\Http\Controllers;

use App\Helper\ApiResponse;
use App\Models\Registration;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TeamMemberController extends Controller
{
    public function store(Request $request, $team_id)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        return DB::transaction(function () use ($request, $team_id) {
            $team = Team::lockForUpdate()->findOrFail($team_id);

            if ($team->leader_id !== auth()->id()) {
                return ApiResponse::error('Hanya ketua tim yang dapat menambah anggota', 403);
            }

            $registration = $team->registrations()->first();

            if (!$registration) {
                return ApiResponse::error('Tim ini belum terdaftar di event manapun.', 422);
            }

            if ($registration->status === 'verified') {
                return ApiResponse::error('Tim sudah diverifikasi oleh Admin. Tidak dapat menambah anggota.', 422);
            }

            $event = $registration->event;
            $invitee = User::where('email', $request->email)->first();

            if ($invitee->id === auth()->id()) {
                return ApiResponse::error('Anda otomatis menjadi anggota sebagai ketua tim.', 422);
            }

            if ($team->members()->where('user_id', $invitee->id)->exists()) {
                return ApiResponse::error('User ini sudah berada di dalam tim Anda.', 422);
            }

            $currentMemberCount = $team->members()->count();
            if ($currentMemberCount >= $event->max_members) {
                return ApiResponse::error("Kapasitas penuh. Lomba ini maksimal {$event->max_members} anggota per tim.", 422);
            }

            $isAlreadyInAnotherTeam = Registration::where('event_id', $event->id)
                ->where('status', '!=', 'rejected')
                ->whereHas('team.members', function ($query) use ($invitee) {
                    $query->where('user_id', $invitee->id);
                })->exists();

            if ($isAlreadyInAnotherTeam) {
                return ApiResponse::error('User ini sudah terdaftar di tim lain untuk lomba yang sama.', 422);
            }

            $team->members()->attach($invitee->id);

            if ($team->is_solo) {
                $team->update(['is_solo' => false]);
            }

            return ApiResponse::success(null, "{$invitee->name} berhasil ditambahkan ke tim", 201);
        });
    }

    public function destroy($team_id, $user_id)
    {
        return DB::transaction(function () use ($team_id, $user_id) {
            $team = Team::lockForUpdate()->findOrFail($team_id);
            $authId = auth()->id();

            if ($authId !== $team->leader_id && $authId != $user_id) {
                return ApiResponse::error('Anda tidak memiliki izin untuk tindakan ini', 403);
            }

            if ($user_id == $team->leader_id) {
                return ApiResponse::error('Ketua tim tidak bisa keluar. Hapus tim jika ingin membatalkan.', 422);
            }

            $isLocked = $team->registrations()->where('status', 'verified')->exists();
            if ($isLocked) {
                return ApiResponse::error('Tidak bisa mengeluarkan anggota. Tim sudah diverifikasi oleh Admin.', 422);
            }

            $team->members()->detach($user_id);

            if ($team->members()->count() === 1) {
                $team->update(['is_solo' => true]);
            }

            return ApiResponse::success(null, 'Anggota berhasil dikeluarkan dari tim');
        });
    }
}
