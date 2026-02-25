<?php

namespace App\Http\Controllers;

use App\Helper\ApiResponse;
use App\Http\Resources\Api\RegistrationResource;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegistrationController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,id',
            'team_name' => 'required|string|max:100|unique:App\Models\Team,team_name',
            'is_solo' => 'required|boolean',
            'payment_proof' => 'required|image|max:2048', // Maksimal 2MB
        ]);

        return DB::transaction(function () use ($request) {
            $event = Event::lockForUpdate()->findOrFail($request->event_id);

            if (now() > $event->registration_deadline) {
                return ApiResponse::error('Pendaftaran sudah ditutup.', 422);
            }

            $registeredCount = Registration::where('event_id', $event->id)
                ->where('status', '!=', 'rejected')
                ->count();
            if ($registeredCount >= $event->max_teams) {
                return ApiResponse::error('Kuota pendaftaran sudah penuh.', 422);
            }

            $isAlreadyRegistered = Registration::where('event_id', $event->id)
                ->whereHas('team.members', function ($query) {
                    $query->where('user_id', auth()->id());
                })->exists();

            if ($isAlreadyRegistered) {
                return ApiResponse::error('Anda sudah terdaftar di lomba ini.', 422);
            }

            $team = Team::create([
                'team_name' => $request->team_name,
                'leader_id' => auth()->id(),
                'is_solo' => $request->is_solo,
            ]);

            $team->members()->attach(auth()->id());

            $path = $request->file('payment_proof')->store('payments', 'public');

            $registration = Registration::create([
                'team_id' => $team->id,
                'event_id' => $event->id,
                'payment_proof' => $path,
                'status' => 'pending',
            ]);

            $registration->load(['event', 'team.members']);

            return ApiResponse::success(
                new RegistrationResource($registration),
                'Pendaftaran berhasil, menunggu verifikasi admin.',
                201
            );
        });
    }
}
