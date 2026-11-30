<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\TenantService;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    public function __construct(private TenantService $tenantService)
    {
    }

    /**
     * The signed-in tenant's own profile, with their assigned room.
     */
    public function me(Request $request)
    {
        $tenant = $this->tenantService->me($request->user());

        if (!$tenant) {
            return response()->json(['message' => 'No tenant profile linked to this account.'], 404);
        }

        return response()->json($tenant, 200);
    }

    /**
     * Every registered tenant, so residents can see who else is in the house.
     * Anyone hitting this route still needs a valid bearer token.
     */
    public function index(Request $request)
    {
        return response()->json($this->tenantService->all(), 200);
    }

    public function show(Request $request, Tenant $tenant)
    {
        return response()->json($this->tenantService->show($tenant), 200);
    }

    /**
     * A tenant may update their own contact details. Room reassignment stays
     * on the admin dashboard because it is capacity-gated there.
     */
    public function update(Request $request, Tenant $tenant)
    {
        if ($request->user()->id !== $tenant->user_id && $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Not allowed to edit this record.'], 403);
        }

        $data = $this->tenantService->validatedProfileUpdate($request->all());
        $this->tenantService->update($tenant, $data);

        return response()->json([
            'message' => 'Profile updated successfully',
            'tenant'  => $tenant->load('room'),
        ], 200);
    }

    /**
     * Admin only: register a tenant over the API. If a users row already owns
     * this email, the new tenant record is linked to that account instead of
     * leaving an orphan nobody can sign in with.
     */
    public function store(Request $request)
    {
        $data = $this->tenantService->validated($request->all());
        $result = $this->tenantService->createForApi($data);

        if ($result['conflict']) {
            return response()->json(['message' => $result['conflict']], 409);
        }

        return response()->json([
            'message' => "Tenant {$result['tenant']->name} registered successfully.",
            'tenant'  => $result['tenant']->load('room'),
        ], 201);
    }

    /**
     * Admin only: remove the tenant and linked tenant account. The foreign
     * keys on payments and check-ins are ON DELETE SET NULL, preserving history.
     */
    public function destroy(Tenant $tenant)
    {
        $name = $tenant->name;
        $this->tenantService->destroy($tenant);

        return response()->json([
            'message' => "Tenant {$name} deleted successfully.",
        ], 200);
    }
}
