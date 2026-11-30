<?php

namespace App\Services;

use App\Models\HouseRule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;

class HouseRuleService
{
    public function all(): Collection
    {
        return HouseRule::orderByDesc('is_active')->orderBy('title')->get();
    }

    public function active(): Collection
    {
        return HouseRule::where('is_active', true)->orderBy('title')->get();
    }

    public function create(array $data): HouseRule
    {
        return HouseRule::create($data);
    }

    public function update(HouseRule $rule, array $data): HouseRule
    {
        $rule->update($data);

        return $rule;
    }

    public function destroy(HouseRule $rule): void
    {
        $rule->delete();
    }

    /**
     * Admin form validation. An unchecked checkbox is absent from the request,
     * so the is_active flag is resolved explicitly (same as $request->boolean()).
     */
    public function validatedAdmin(array $input): array
    {
        $data = Validator::make($input, [
            'title'       => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
        ])->validate();

        $data['is_active'] = filter_var($input['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);

        return $data;
    }

    public function validatedApi(array $input, bool $update = false): array
    {
        $rules = [
            'title'       => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'is_active'   => ['nullable', 'boolean'],
        ];

        if ($update) {
            $rules = [
                'title'       => ['sometimes', 'string', 'max:150'],
                'description' => ['sometimes', 'string', 'max:5000'],
                'is_active'   => ['sometimes', 'boolean'],
            ];
        }

        return Validator::make($input, $rules)->validate();
    }
}
