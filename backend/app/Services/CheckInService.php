<?php

namespace App\Services;

use App\Models\CheckIn;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CheckInService
{
    public function all(): Collection
    {
        return CheckIn::with(['tenant', 'room'])->latest('check_in_date')->get();
    }

    public function tenantsForForm(): Collection
    {
        return Tenant::with('room')->orderBy('name')->get();
    }

    /**
     * Check in: record the stay and assign the chosen room to the tenant,
     * which is what makes the room count as occupied.
     */
    public function create(array $data): CheckIn
    {
        $entry = CheckIn::create($data + ['status' => CheckIn::STATUS_ACTIVE]);

        $entry->tenant->update(['room_id' => $entry->room_id]);

        return $entry;
    }

    /**
     * Edit an existing check-in record and follow the room change through to
     * the tenant assignment.
     */
    public function update(CheckIn $checkIn, array $data): CheckIn
    {
        $checkIn->update($data);

        if ($checkIn->status === CheckIn::STATUS_ACTIVE) {
            $checkIn->tenant->update(['room_id' => $checkIn->room_id]);
        }

        return $checkIn;
    }

    /**
     * Stamp the check-out time, close the record and free the room.
     */
    public function checkout(CheckIn $checkIn, string $checkOutDate): CheckIn
    {
        $checkIn->update([
            'check_out_date' => $checkOutDate,
            'status'         => CheckIn::STATUS_CHECKED_OUT,
        ]);

        $this->releaseRoom($checkIn);

        return $checkIn;
    }

    public function destroy(CheckIn $checkIn): void
    {
        $this->releaseRoom($checkIn);

        $checkIn->delete();
    }

    /**
     * The API surface deletes the record without touching the room assignment,
     * preserving its existing behavior.
     */
    public function destroyForApi(CheckIn $checkIn): void
    {
        $checkIn->delete();
    }

    public function forTenant(Tenant $tenant): Collection
    {
        return CheckIn::with('room:id,room_number,room_type')
            ->where('tenant_id', $tenant->id)
            ->latest('check_in_date')
            ->get();
    }

    public function createForApi(array $data): CheckIn
    {
        return CheckIn::create($data);
    }

    public function updateForApi(CheckIn $checkIn, array $data): CheckIn
    {
        $checkIn->update($data);

        return $checkIn;
    }

    public function show(CheckIn $checkIn): CheckIn
    {
        return $checkIn->load(['tenant:id,name', 'room:id,room_number,room_type']);
    }

    /**
     * Drop the tenant's room assignment once they have no open check-in left,
     * so a closed stay stops holding the room.
     */
    private function releaseRoom(CheckIn $checkIn): void
    {
        $tenant = $checkIn->tenant;

        if (!$tenant || $tenant->room_id !== $checkIn->room_id) {
            return;
        }

        if ($tenant->checkIns()->where('status', CheckIn::STATUS_ACTIVE)->whereKeyNot($checkIn->getKey())->exists()) {
            return;
        }

        $tenant->update(['room_id' => null]);
    }

    public function validatedAdminStore(array $input): array
    {
        return $this->validatedAdmin($input);
    }

    public function validatedAdminUpdate(array $input, CheckIn $editing): array
    {
        return $this->validatedAdmin($input, $editing);
    }

    /**
     * Validate the admin check-in form and enforce that the room still has a
     * free slot and that the tenant has no other open stay.
     */
    private function validatedAdmin(array $input, ?CheckIn $editing = null): array
    {
        $validator = Validator::make(
            $input,
            [
                'tenant_id'     => ['required', 'integer', 'exists:tenants,id'],
                'room_id'       => ['required', 'integer', 'exists:rooms,id'],
                'check_in_date' => ['required', 'date'],
            ],
            [
                'tenant_id.required' => 'Please choose the tenant.',
                'room_id.required'   => 'Please choose the room.',
            ]
        );

        $validator->after(function ($validator) use ($input, $editing) {
            $room = Room::find((int) ($input['room_id'] ?? 0));
            $tenantId = (int) ($input['tenant_id'] ?? 0);

            if (!$room) {
                return;
            }

            if (!$room->hasFreeSlot($tenantId)) {
                $validator->errors()->add(
                    'room_id',
                    "Room {$room->room_number} is full (capacity {$room->capacity}). Free a slot or choose another room."
                );
            }

            // One open stay per tenant, otherwise two records fight over the
            // room assignment and the release logic cannot tell which wins.
            $alreadyCheckedIn = Tenant::find($tenantId)
                ?->checkIns()
                ->where('status', CheckIn::STATUS_ACTIVE)
                ->when($editing, fn ($q) => $q->whereKeyNot($editing->getKey()))
                ->exists();

            if ($alreadyCheckedIn) {
                $validator->errors()->add(
                    'tenant_id',
                    'This tenant is already checked in. Check them out first or edit the existing record.'
                );
            }
        });

        return $validator->validate();
    }

    public function validatedCheckout(array $input, CheckIn $checkIn): array
    {
        return Validator::make($input, [
            'check_out_date' => ['required', 'date', 'after_or_equal:' . ($checkIn->check_in_date?->format('Y-m-d\TH:i') ?? 'now')],
        ])->validate();
    }

    public function validatedApiStore(array $input): array
    {
        return Validator::make($input, [
            'tenant_id'      => ['required', 'exists:tenants,id'],
            'room_id'        => ['required', 'exists:rooms,id'],
            'check_in_date'  => ['required', 'date'],
            'check_out_date' => ['nullable', 'date', 'after_or_equal:check_in_date'],
            'status'         => ['required', Rule::in(CheckIn::STATUSES)],
        ])->validate();
    }

    public function validatedApiUpdate(array $input): array
    {
        return Validator::make($input, [
            'tenant_id'      => ['sometimes', 'exists:tenants,id'],
            'room_id'        => ['sometimes', 'exists:rooms,id'],
            'check_in_date'  => ['sometimes', 'date'],
            'check_out_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:check_in_date'],
            'status'         => ['sometimes', Rule::in(CheckIn::STATUSES)],
        ])->validate();
    }
}
