<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthService
{
    public function validated(string $action, array $input): array
    {
        if ($action === 'register') {
            return Validator::make($input, [
                'name'        => ['required', 'string', 'max:100'],
                'email'       => ['required', 'email', 'max:120', 'unique:users,email'],
                'phone'       => ['nullable', 'string', 'max:30'],
                'password'    => ['required', 'string', 'min:6'],
                'fcm_token'   => ['nullable', 'string', 'max:255'],
            ])->validate();
        }

        return Validator::make($input, [
            'email'      => ['required', 'email'],
            'password'   => ['required', 'string'],
            'fcm_token'  => ['nullable', 'string', 'max:255'],
        ])->validate();
    }

    /**
     * Register a tenant login account and create the matching tenant record, so
     * the mobile app and the admin dashboard share one identity. If the admin
     * already recorded this person, claim that row instead of duplicating it.
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name'      => $data['name'],
                'email'     => $data['email'],
                'password'  => Hash::make($data['password']),
                'role'      => 'tenant',
                'fcm_token' => $data['fcm_token'] ?? null,
            ]);

            $tenant = Tenant::whereNull('user_id')
                ->where(fn ($q) => $q->where('email', $data['email']))
                ->first();

            if ($tenant) {
                $tenant->update([
                    'user_id' => $user->id,
                    'name'    => $tenant->name ?: $data['name'],
                    'phone'   => $tenant->phone ?: ($data['phone'] ?? null),
                ]);
            } else {
                Tenant::create([
                    'user_id' => $user->id,
                    'name'    => $data['name'],
                    'email'   => $data['email'],
                    'phone'   => $data['phone'] ?? null,
                ]);
            }

            return $user;
        });
    }

    /**
     * Verify credentials and prepare the user for token issue. Returns null on
     * failure so the controller can throw the same validation exception; on
     * success it refreshes the device token and repairs a missing profile.
     */
    public function login(array $data): ?User
    {
        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return null;
        }

        if (!empty($data['fcm_token'])) {
            $user->forceFill(['fcm_token' => $data['fcm_token']])->save();
        }

        // Repair tenant accounts created before their matching profile existed.
        if ($user->role === 'tenant' && !$user->tenant) {
            $user->tenant()->create([
                'name'  => $user->name,
                'email' => $user->email,
            ]);
        }

        return $user;
    }

    /**
     * Revoke the token used for the current request (logout).
     */
    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
    }
}
