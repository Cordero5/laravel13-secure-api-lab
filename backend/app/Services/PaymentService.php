<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Tenant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PaymentService
{
    public function all(): Collection
    {
        return Payment::with('tenant')->latest('payment_date')->get();
    }

    public function tenantsForForm(): Collection
    {
        return Tenant::orderBy('name')->get();
    }

    public function forTenant(Tenant $tenant): Collection
    {
        return Payment::with('tenant:id,name')
            ->where('tenant_id', $tenant->id)
            ->latest('payment_date')
            ->get();
    }

    public function show(Payment $payment): Payment
    {
        return $payment->load('tenant:id,name');
    }

    public function create(array $data): Payment
    {
        return Payment::create($data);
    }

    public function update(Payment $payment, array $data): Payment
    {
        $payment->update($data);

        return $payment;
    }

    public function destroy(Payment $payment): void
    {
        $payment->delete();
    }

    /**
     * Shared rule set for both surfaces. The $apiUpdate flag flips the rules to
     * "sometimes" for the API update endpoint; store and admin update keep the
     * full required set.
     */
    public function validated(array $input, bool $apiUpdate = false): array
    {
        $rules = [
            'tenant_id'        => ['required', 'integer', 'exists:tenants,id'],
            'amount'           => ['required', 'numeric', 'min:0.01'],
            'payment_date'     => ['required', 'date'],
            'status'           => ['required', Rule::in(Payment::STATUSES)],
            'reference_number' => ['nullable', 'string', 'max:40'],
        ];

        if ($apiUpdate) {
            $rules = [
                'tenant_id'        => ['sometimes', 'exists:tenants,id'],
                'amount'           => ['sometimes', 'numeric', 'min:0.01'],
                'payment_date'     => ['sometimes', 'date'],
                'status'           => ['sometimes', Rule::in(Payment::STATUSES)],
                'reference_number' => ['sometimes', 'nullable', 'string', 'max:40'],
            ];
        }

        return Validator::make($input, $rules, $apiUpdate ? [] : [
            'tenant_id.required' => 'Please choose which tenant this payment belongs to.',
        ])->validate();
    }
}
