<?php

namespace App\Services;

use App\Models\Room;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class RoomService
{
    public function all(): Collection
    {
        return Room::with('tenants')->orderBy('room_number')->get();
    }

    public function catalogue(): Collection
    {
        return Room::withCount('tenants')
            ->orderBy('room_number')
            ->get()
            ->map(fn (Room $room) => $this->present($room));
    }

    public function show(Room $room): Collection
    {
        $room->load('tenants.user:id,name,email');

        return $this->present($room)->put('tenants', $room->tenants->map(fn ($tenant) => [
            'id'    => $tenant->id,
            'name'  => $tenant->name,
            'email' => $tenant->email,
        ]));
    }

    public function allPresented(): Collection
    {
        return Room::orderBy('room_number')
            ->get()
            ->map(fn (Room $room) => $this->present($room));
    }

    public function roomsForAssignment(): Collection
    {
        return Room::with('tenants')->orderBy('room_number')->get();
    }

    public function create(array $data): Room
    {
        $room = new Room($data);
        $room->status = $room->is_full ? 'occupied' : 'available';
        $room->save();

        return $room;
    }

    public function update(Room $room, array $data): Room
    {
        $room->fill($data);
        $room->syncOccupancyStatus();
        $room->save();

        return $room;
    }

    /**
     * Delete a room, refusing while tenants are still assigned to it.
     * Returns false when the room cannot be removed.
     */
    public function destroy(Room $room): bool
    {
        if ($room->tenants()->exists()) {
            return false;
        }

        $room->delete();

        return true;
    }

    public function present(Room $room): Collection
    {
        return collect($room->only(['id', 'room_number', 'room_type', 'price', 'capacity', 'status']))
            ->put('occupancy', $room->occupancy)
            ->put('available_slots', $room->available_slots)
            ->put('is_full', $room->is_full);
    }

    /**
     * The compact shape the shared house view prints. Uses the loaded
     * tenants_count (withCount) when present so the view runs one query, and
     * clamps values the same way the original mapping did.
     */
    public function presentCompact(Room $room): array
    {
        $capacity = max((int) $room->capacity, 1);
        $occupancy = isset($room->tenants_count)
            ? (int) $room->tenants_count
            : (int) $room->occupancy;

        return [
            'room_number'     => $room->room_number,
            'room_type'       => $room->room_type,
            'price'           => $room->price,
            'capacity'        => $capacity,
            'occupancy'       => $occupancy,
            'available_slots' => max($capacity - $occupancy, 0),
            'is_full'         => $occupancy >= $capacity,
        ];
    }

    public static function rules(?int $roomId = null, ?int $currentOccupancy = null): array
    {
        $rules = [
            'room_number' => ['required', 'string', 'max:20', Rule::unique('rooms', 'room_number')->ignore($roomId)],
            'room_type'   => ['required', 'string', 'max:50'],
            'price'       => ['required', 'numeric', 'min:0'],
            'capacity'    => ['required', 'integer', 'min:1', 'max:255'],
        ];

        if ($currentOccupancy !== null && $currentOccupancy > 0) {
            $rules['capacity'][] = 'gte:' . $currentOccupancy;
        }

        return $rules;
    }

    public static function messages(?int $currentOccupancy = null): array
    {
        return [
            'room_number.unique' => 'That room number already exists.',
            'capacity.gte'       => "This room already has {$currentOccupancy} tenant(s), so capacity cannot go below that.",
            'capacity.min'       => 'A room must have a capacity of at least 1.',
        ];
    }

    public function validated(array $input, ?int $roomId = null, ?int $currentOccupancy = null): array
    {
        return Validator::make(
            $input,
            self::rules($roomId, $currentOccupancy),
            self::messages($currentOccupancy)
        )->validate();
    }
}
