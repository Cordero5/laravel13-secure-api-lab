<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\RoomService;
use App\Services\TenantService;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    public function __construct(
        private TenantService $tenantService,
        private RoomService $roomService,
    ) {
    }

    /**
     * Read: list tenants with their joined room, plus rooms selectable for assignment.
     */
    public function index()
    {
        $tenants = $this->tenantService->all();
        $rooms = $this->roomService->roomsForAssignment();

        return view('admin.tenants.index', compact('tenants', 'rooms'));
    }

    /**
     * Create: register a tenant and link them to a room by room ID.
     */
    public function store(Request $request)
    {
        $data = $this->tenantService->validated($request->all());
        $tenant = $this->tenantService->create($data);

        return redirect()
            ->route('admin.tenants.index')
            ->with('success', "Tenant {$tenant->name} registered successfully.");
    }

    /**
     * Update: edit a tenant and re-point their room assignment by ID.
     */
    public function update(Request $request, Tenant $tenant)
    {
        $data = $this->tenantService->validated($request->all(), $tenant);
        $this->tenantService->update($tenant, $data);

        return redirect()
            ->route('admin.tenants.index')
            ->with('success', "Tenant {$tenant->name} updated successfully.");
    }

    /**
     * Delete: remove a tenant record.
     */
    public function destroy(Tenant $tenant)
    {
        $name = $tenant->name;
        $this->tenantService->destroy($tenant);

        return redirect()
            ->route('admin.tenants.index')
            ->with('success', "Tenant {$name} deleted successfully.");
    }
}
