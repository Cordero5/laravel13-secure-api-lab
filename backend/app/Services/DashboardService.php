<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\CheckIn;
use App\Models\HouseRule;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Support\Collection;

class DashboardService
{
    /**
     * Everything the admin dashboard view renders, keyed exactly as the view
     * expects (Eloquent collections for the three recent* lists).
     */
    public function stats(): array
    {
        $rooms = $this->roomSnapshot();
        $tenantStats = $this->tenantStats();
        $paymentTotals = $this->paymentTotals();

        return [
            'roomsCount'          => $rooms->count(),
            'occupiedRooms'       => $rooms->filter->is_full->count(),
            'availableRooms'      => $rooms->count() - $rooms->filter->is_full->count(),
            'totalBeds'           => (int) $rooms->sum('capacity'),
            'occupiedBeds'        => (int) $rooms->sum(fn ($room) => min($room->tenants_count, $room->capacity)),
            'tenantsCount'        => $tenantStats['tenantsCount'],
            'housedTenants'       => $tenantStats['housedTenants'],
            'collectedTotal'      => $paymentTotals['collectedTotal'],
            'pendingTotal'        => $paymentTotals['pendingTotal'],
            'collectedThisYear'   => $paymentTotals['collectedThisYear'],
            'rulesCount'          => HouseRule::where('is_active', true)->count(),
            'activeCheckIns'      => CheckIn::where('status', CheckIn::STATUS_ACTIVE)->count(),
            'recentPayments'      => Payment::with('tenant')->latest('payment_date')->limit(5)->get(),
            'recentAnnouncements' => Announcement::latest('published_at')->limit(5)->get(),
            'roomsNearCapacity'   => $rooms
                ->filter(fn ($room) => $room->capacity > 1 && !$room->is_full && $room->tenants_count > 0)
                ->sortByDesc('tenants_count')
                ->take(5),
        ];
    }

    /**
     * The compact house snapshot for the API overview endpoint.
     */
    public function overview(): array
    {
        $rooms = $this->roomSnapshot();

        return [
            'rooms'          => $rooms->count(),
            'occupied_rooms' => $rooms->filter->is_full->count(),
            'tenants'        => Tenant::count(),
            'collected'      => (float) Payment::where('status', 'paid')->sum('amount'),
            'outstanding'    => (float) Payment::whereIn('status', ['pending', 'overdue'])->sum('amount'),
        ];
    }

    private function roomSnapshot(): Collection
    {
        return Room::withCount('tenants')->get();
    }

    private function tenantStats(): array
    {
        return [
            'tenantsCount'  => Tenant::count(),
            'housedTenants' => Tenant::whereNotNull('room_id')->count(),
        ];
    }

    private function paymentTotals(): array
    {
        return [
            'collectedTotal'    => (float) Payment::where('status', 'paid')->sum('amount'),
            'pendingTotal'      => (float) Payment::whereIn('status', ['pending', 'overdue'])->sum('amount'),
            'collectedThisYear' => (float) Payment::where('status', 'paid')
                ->whereYear('payment_date', now()->year)
                ->sum('amount'),
        ];
    }
}
