<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Services\RoomService;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function __construct(private RoomService $roomService)
    {
    }

    /**
     * Read: list every room with its assigned tenants.
     */
    public function index()
    {
        $rooms = $this->roomService->all();

        return view('admin.rooms.index', compact('rooms'));
    }

    /**
     * Create: store a new room. Status is derived from capacity, not typed in.
     */
    public function store(Request $request)
    {
        $data = $this->roomService->validated($request->all());
        $room = $this->roomService->create($data);

        return redirect()
            ->route('admin.rooms.index')
            ->with('success', "Room {$room->room_number} added successfully.");
    }

    /**
     * Update: persist edits to an existing room, matched by its route-bound ID.
     */
    public function update(Request $request, Room $room)
    {
        $data = $this->roomService->validated($request->all(), $room->id, $room->tenants()->count());
        $this->roomService->update($room, $data);

        return redirect()
            ->route('admin.rooms.index')
            ->with('success', "Room {$room->room_number} updated successfully.");
    }

    /**
     * Delete: remove a room, refusing while tenants are still assigned to it.
     */
    public function destroy(Room $room)
    {
        if (!$this->roomService->destroy($room)) {
            return redirect()
                ->route('admin.rooms.index')
                ->with('error', "Room {$room->room_number} still has tenants assigned. Unassign them first.");
        }

        return redirect()
            ->route('admin.rooms.index')
            ->with('success', "Room {$room->room_number} deleted successfully.");
    }
}
