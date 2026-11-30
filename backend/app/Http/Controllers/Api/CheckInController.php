<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Services\CheckInService;
use Illuminate\Http\Request;

class CheckInController extends Controller
{
    public function __construct(private CheckInService $checkInService)
    {
    }

    public function index(Request $request)
    {
        $tenant = $request->user()->tenant;

        if (!$tenant) {
            return response()->json(['data' => []], 200);
        }

        return response()->json($this->checkInService->forTenant($tenant), 200);
    }

    public function store(Request $request)
    {
        $data = $this->checkInService->validatedApiStore($request->all());
        $checkIn = $this->checkInService->createForApi($data);

        return response()->json([
            'message'  => 'Check-in record created successfully',
            'check_in' => $checkIn->load(['tenant:id,name', 'room:id,room_number']),
        ], 201);
    }

    public function show(Request $request, CheckIn $checkIn)
    {
        if ($request->user()->role !== 'admin' && $request->user()->tenant?->id !== $checkIn->tenant_id) {
            return response()->json(['message' => 'Not allowed to view this record.'], 403);
        }

        return response()->json($this->checkInService->show($checkIn), 200);
    }

    public function update(Request $request, CheckIn $checkIn)
    {
        $data = $this->checkInService->validatedApiUpdate($request->all());
        $this->checkInService->updateForApi($checkIn, $data);

        return response()->json([
            'message'  => 'Check-in record updated successfully',
            'check_in' => $checkIn,
        ], 200);
    }

    public function destroy(CheckIn $checkIn)
    {
        $this->checkInService->destroyForApi($checkIn);

        return response()->json(['message' => 'Check-in record deleted successfully'], 200);
    }
}
