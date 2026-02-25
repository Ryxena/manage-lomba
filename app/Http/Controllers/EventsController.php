<?php

namespace App\Http\Controllers;

use App\Helper\ApiResponse;
use App\Http\Resources\Api\EventResource;
use App\Models\Event;

class EventsController extends Controller
{
    public function index()
    {
        $events = Event::where('registration_deadline', '>', now())
            ->orderBy('event_date', 'asc')
            ->get();

        return ApiResponse::success(
            EventResource::collection($events),
            'Daftar lomba berhasil diambil'
        );
    }

    public function show($id)
    {
        $event = Event::findOrFail($id);

        return ApiResponse::success(new EventResource($event));
    }
}
