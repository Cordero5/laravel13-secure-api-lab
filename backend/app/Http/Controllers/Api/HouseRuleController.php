<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HouseRule;
use App\Services\HouseRuleService;
use Illuminate\Http\Request;

class HouseRuleController extends Controller
{
    public function __construct(private HouseRuleService $houseRuleService)
    {
    }

    public function index()
    {
        return response()->json($this->houseRuleService->active(), 200);
    }

    public function store(Request $request)
    {
        $data = $this->houseRuleService->validatedApi($request->all());
        $rule = $this->houseRuleService->create($data);

        return response()->json([
            'message'    => 'House rule created successfully',
            'house_rule' => $rule,
        ], 201);
    }

    public function show(HouseRule $houseRule)
    {
        return response()->json($houseRule, 200);
    }

    public function update(Request $request, HouseRule $houseRule)
    {
        $data = $this->houseRuleService->validatedApi($request->all(), true);
        $this->houseRuleService->update($houseRule, $data);

        return response()->json([
            'message'    => 'House rule updated successfully',
            'house_rule' => $houseRule,
        ], 200);
    }

    public function destroy(HouseRule $houseRule)
    {
        $this->houseRuleService->destroy($houseRule);

        return response()->json(['message' => 'House rule deleted successfully'], 200);
    }
}
