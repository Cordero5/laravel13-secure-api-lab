<?php

namespace App\Http\Controllers\Admin;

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
        $rules = $this->houseRuleService->all();

        return view('admin.rules.index', compact('rules'));
    }

    public function store(Request $request)
    {
        $data = $this->houseRuleService->validatedAdmin($request->all());
        $this->houseRuleService->create($data);

        return redirect()
            ->route('admin.rules.index')
            ->with('success', 'House rule added successfully.');
    }

    public function update(Request $request, HouseRule $houseRule)
    {
        $data = $this->houseRuleService->validatedAdmin($request->all());
        $this->houseRuleService->update($houseRule, $data);

        return redirect()
            ->route('admin.rules.index')
            ->with('success', 'House rule updated successfully.');
    }

    public function destroy(HouseRule $houseRule)
    {
        $this->houseRuleService->destroy($houseRule);

        return redirect()
            ->route('admin.rules.index')
            ->with('success', 'House rule deleted successfully.');
    }
}
