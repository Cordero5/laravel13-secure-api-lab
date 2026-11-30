<?php

namespace App\Services;

use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;

class TenantService
{
    public function all(): Collection
    {
        return Tenant::with('room')->orderBy('name')->get();
    }

    public function show(Tenant $tenant): Tenant
    {
        return $tenant->load(['room', 'payments', 'checkIns.room']);
    }

    public function me(User $user): ?Tenant
    {
        $tenant = $user->tenant;

        if (!$tenant) {
            return null;
        }

        $tenant->load(['room', 'payments', 'checkIns.room']);
        $tenant->room?->append(['occupancy', 'available_slots', 'is_full']);

        return $tenant;
    }

    public function create(array $data): Tenant
    {
        return Tenant::create($data);
    }

    public function update(Tenant $tenant, array $data): Tenant
    {
        $tenant->update($data);

        return $tenant;
    }

    /**
     * Remove the tenant and its linked login account. The transaction and the
     * payment/check-in history preservation stay in Tenant::deleteWithAccount().
     */
    public function destroy(Tenant $tenant): void
    {
        $tenant->deleteWithAccount();
    }

    /**
     * Admin-only API store: if a users row already owns this email, link the new
     * tenant record to it. Returns a conflict message when that account already
     * has a tenant, so the controller can answer 409.
     *
     * @return array{tenant: ?Tenant, conflict: ?string}
     */
    public function createForApi(array $data): array
    {
        $user = User::where('email', $data['email'])->first();

        if ($user && Tenant::where('user_id', $user->id)->exists()) {
            return [
                'tenant'   => null,
                'conflict' => 'That account already has a tenant record. Edit it instead of adding a duplicate.',
            ];
        }

        return [
            'tenant'   => Tenant::create($data + ['user_id' => $user?->id]),
            'conflict' => null,
        ];
    }

    public static function rules(): array
    {
        return [
            'name'    => ['required', 'string', 'max:100'],
            'email'   => ['required', 'email', 'max:120'],
            'phone'   => ['required', 'string', 'max:30'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
        ];
    }

    public static function messages(): array
    {
        return [
            'name.required'  => 'Full name is required.',
            'email.required' => 'Email address is required.',
            'phone.required' => 'Contact number is required.',
        ];
    }

    /**
     * Validate tenant input and enforce the room's capacity by ID. When editing,
     * the tenant's own existing slot is not counted twice.
     */
    public function validated(array $input, ?Tenant $editing = null): array
    {
        $validator = Validator::make($input, self::rules(), self::messages());

        $validator->after(function ($validator) use ($input, $editing) {
            $roomId = $input['room_id'] ?? null;

            if (!$roomId) {
                return;
            }

            $room = Room::find((int) $roomId);

            if (!$room) {
                return;
            }

            if (!$room->hasFreeSlot($editing?->id)) {
                $validator->errors()->add(
                    'room_id',
                    "Room {$room->room_number} is full (capacity {$room->capacity}). Free a slot or choose another room."
                );
            }
        });

        return $validator->validate();
    }

    /**
     * A tenant may update their own contact details only. Room reassignment is
     * capacity-gated and stays on the admin surface.
     */
    public function validatedProfileUpdate(array $input): array
    {
        return Validator::make($input, [
            'name'  => ['sometimes', 'string', 'max:100'],
            'email' => ['sometimes', 'email', 'max:120'],
            'phone' => ['sometimes', 'string', 'max:30'],
        ])->validate();
    }
}
