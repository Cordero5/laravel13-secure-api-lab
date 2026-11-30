<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Services\CheckInService;
use App\Services\RoomService;
use Illuminate\Http\Request;

class CheckInController extends Controller
{
    public function __construct(
        private CheckInService $checkInService,
        private RoomService $roomService,
    ) {
    }

    public function index()
    {
        $checkIns = $this->checkInService->all();
        $tenants = $this->checkInService->tenantsForForm();
        $rooms = $this->roomService->roomsForAssignment();

        return view('admin.checkins.index', compact('checkIns', 'tenants', 'rooms'));
    }

    /**
     * Check in: record the stay and assign the chosen room to the tenant,
     * which is what makes the room count as occupied.
     */
    public function store(Request $request)
    {
        $data = $this->checkInService->validatedAdminStore($request->all());
        $entry = $this->checkInService->create($data);

        return redirect()
            ->route('admin.checkins.index')
            ->with('success', "{$entry->tenant->name} checked in and assigned to Room {$entry->room->room_number}.");
    }

    /**
     * Edit an existing check-in record and follow the room change through to
     * the tenant assignment.
     */
    public function update(Request $request, CheckIn $checkIn)
    {
        $data = $this->checkInService->validatedAdminUpdate($request->all(), $checkIn);
        $this->checkInService->update($checkIn, $data);

        return redirect()
            ->route('admin.checkins.index')
            ->with('success', 'Check-in record updated successfully.');
    }

    /**
     * Stamp the check-out time, close the record and free the room.
     */
    public function checkout(Request $request, CheckIn $checkIn)
    {
        $data = $this->checkInService->validatedCheckout($request->all(), $checkIn);
        $this->checkInService->checkout($checkIn, $data['check_out_date']);

        return redirect()
            ->route('admin.checkins.index')
            ->with('success', 'Tenant checked out and the room is now free.');
    }

    public function destroy(CheckIn $checkIn)
    {
        $this->checkInService->destroy($checkIn);

        return redirect()
            ->route('admin.checkins.index')
            ->with('success', 'Check-in record deleted successfully.');
    }
}
