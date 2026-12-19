<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ApiLoginRequest;
use App\Http\Requests\Api\V1\ApiRegisterRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class AuthController extends Controller
{
    public function login(ApiLoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        /** @var User|null $user */
        $user = User::query()
            ->with('roles')
            ->where('email', strtolower($validated['email']))
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['E-posta adresi veya şifre hatalı.'],
            ]);
        }

        $deviceName = $validated['device_name'] ?? 'api-client';
        $token = $user->createToken($deviceName);

        return response()->json([
            'success' => true,
            'data' => [
                'token_type' => 'Bearer',
                'token' => $token->plainTextToken,
                'user' => (new UserResource($user))->resolve(),
            ],
        ]);
    }

    public function register(ApiRegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
        ]);

        Role::findOrCreate('customer', 'web');
        $user->assignRole('customer');
        $user->load('roles');

        $token = $user->createToken($validated['device_name'] ?? 'mobile-app');

        return response()->json([
            'success' => true,
            'data' => [
                'token_type' => 'Bearer',
                'token' => $token->plainTextToken,
                'user' => (new UserResource($user))->resolve(),
            ],
        ], 201);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => (new UserResource($user))->resolve(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Oturum tokenı iptal edildi.',
        ]);
    }
}
