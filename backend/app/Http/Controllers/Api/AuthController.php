<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService)
    {
    }

    /**
     * Register a tenant login account and create the matching tenant record,
     * so the mobile app and the admin dashboard share one identity.
     */
    public function register(Request $request)
    {
        $data = $this->authService->validated('register', $request->all());
        $user = $this->authService->register($data);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message'      => 'Registration successful',
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'user'         => $user->load('tenant.room'),
        ], 201);
    }

    /**
     * Issue an API token, refreshing the stored device token when supplied.
     */
    public function login(Request $request)
    {
        $data = $this->authService->validated('login', $request->all());
        $user = $this->authService->login($data);

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        return response()->json([
            'message'      => 'Login successful',
            'access_token' => $user->createToken('auth_token')->plainTextToken,
            'token_type'   => 'Bearer',
            'user'         => $user->load('tenant.room'),
        ]);
    }

    /**
     * Revoke the token used for the current request (logout).
     */
    public function logout(Request $request)
    {
        $this->authService->logout($request->user());

        return response()->json(['message' => 'Logged out successfully']);
    }
}
