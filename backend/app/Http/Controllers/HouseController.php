<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Services\RoomService;

class HouseController extends Controller
{
    public function __construct(private RoomService $roomService)
    {
    }

    public function rooms()
    {
        $rooms = Room::withCount('tenants')
            ->orderBy('room_number')
            ->get()
            ->map(fn (Room $room) => $this->roomService->presentCompact($room));

        return view('house.rooms', compact('rooms'));
    }
}
