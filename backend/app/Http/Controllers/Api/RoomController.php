<?php

namespace App\Http\Controllers\Api;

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
     * Room catalogue with live occupancy, so the app can show free beds
     * without recomputing the capacity rule on the device.
     */
    public function index()
    {
        return response()->json($this->roomService->catalogue(), 200);
    }

    public function show(Room $room)
    {
        return response()->json($this->roomService->show($room), 200);
    }

    /**
     * Create a room. Reached only through the role:admin group in routes/api.php,
     * which is why no per-user check is repeated here. Status is derived from
     * capacity, exactly as on the dashboard, never typed in by the caller.
     */
    public function store(Request $request)
    {
        $data = $this->roomService->validated($request->all());
        $room = $this->roomService->create($data);

        return response()->json([
            'message' => "Room {$room->room_number} added successfully.",
            'room'    => $this->roomService->present($room),
        ], 201);
    }

    /**
     * Edit a room. Capacity may not be shrunk below the tenants already living
     * there, the same rule the dashboard enforces.
     */
    public function update(Request $request, Room $room)
    {
        $data = $this->roomService->validated($request->all(), $room->id, $room->tenants()->count());
        $this->roomService->update($room, $data);

        return response()->json([
            'message' => "Room {$room->room_number} updated successfully.",
            'room'    => $this->roomService->present($room),
        ], 200);
    }

    /**
     * Delete a room, refused while tenants are still assigned to it. Returns 409
     * so a client can tell "blocked by a rule" apart from "not allowed at all".
     */
    public function destroy(Room $room)
    {
        if (!$this->roomService->destroy($room)) {
            return response()->json([
                'message' => "Room {$room->room_number} still has tenants assigned. Unassign them first.",
            ], 409);
        }

        return response()->json(['message' => "Room {$room->room_number} deleted successfully."], 200);
    }
}
