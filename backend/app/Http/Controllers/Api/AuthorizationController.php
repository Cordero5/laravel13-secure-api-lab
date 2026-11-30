<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Services\RoomService;
use Illuminate\Http\Request;

/**
 * Endpoints that exist to demonstrate role-based authorization. Each one
 * returns a short identifying message plus a small slice of real data, so a
 * Postman screenshot shows both the HTTP status and who was allowed in.
 *
 * The tenant app does not use these demonstration routes for its normal
 * screens. Its /admin/dashboard deep link calls the admin overview to verify
 * the same server-side role guard before showing an access result.
 */
class AuthorizationController extends Controller
{
    public function __construct(
        private DashboardService $dashboardService,
        private RoomService $roomService,
    ) {
    }

    /**
     * Admin-only view of the whole house.
     */
    public function overview(Request $request)
    {
        return response()->json([
            'message' => 'Welcome, Administrator',
            'access'  => 'admin',
            'granted_to' => $request->user()->email,
            'house' => $this->dashboardService->overview(),
        ]);
    }

    /**
     * Tenant-only view of the caller's own record.
     */
    public function summary(Request $request)
    {
        $tenant = $request->user()->tenant;

        return response()->json([
            'message' => 'Welcome, Tenant',
            'access'  => 'tenant',
            'granted_to' => $request->user()->email,
            'tenant' => $tenant ? [
                'name'  => $tenant->name,
                'room'  => $tenant->room?->room_number,
                'payments' => $tenant->payments()->count(),
            ] : null,
        ]);
    }

    /**
     * Shared resource: readable by both roles, the direct equivalent of the
     * laboratory's /students route guarded with role:admin,student.
     */
    public function rooms(Request $request)
    {
        return response()->json([
            'message' => 'Room list is open to staff and boarders',
            'access'  => $request->user()->role,
            'rooms' => $this->roomService->allPresented(),
        ]);
    }
}
