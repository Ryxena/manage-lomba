<?php

namespace App\Http\Controllers\Admin;

use App\Helper\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\EventResource;
use App\Models\Event;
use Illuminate\Http\Request;

class AdminEventController extends Controller
{
    public function index()
    {
        $events = Event::withCount(['registrations' => function ($query) {
            $query->where('status', 'verified');
        }])->orderBy('created_at', 'desc')->get();

        return ApiResponse::success(EventResource::collection($events), 'Data lomba (Admin)');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'nullable|string',
            'max_teams' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'registration_start' => 'required|date',
            'registration_deadline' => 'required|date|after:registration_start',
            'event_date' => 'required|date|after:registration_deadline',
        ]);

        $event = Event::create($validated);

        return ApiResponse::success(new EventResource($event), 'Lomba berhasil dibuat', 201);
    }

    public function destroy($id)
    {
        $event = Event::findOrFail($id);

        if ($event->registrations()->where('status', 'verified')->exists()) {
            return ApiResponse::error('Tidak dapat menghapus lomba yang sudah memiliki peserta terverifikasi', 422);
        }

        $event->delete();

        return ApiResponse::success(null, 'Lomba berhasil dihapus');
    }
}
