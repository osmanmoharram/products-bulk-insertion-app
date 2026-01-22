<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Validation\ValidationException;

class AuthenticatedUserController extends Controller
{
    /**
     * @param LoginRequest $request
     * 
     * @return JsonResponse
     */
    public function store(LoginRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = User::where('email', $request->string('email'))->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $request->authenticate($user);

        $token = $user->currentAccessToken();
        if (!$token || $token->expires_at->isPast()) {
            $token = $user->createToken('auth_token');
        }

        return response()->json([
            'user' => $user,
            'token' => $token->plainTextToken,
        ]);
    }

    /**
     * @param Request $request
     * 
     * @return JsonResponse
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out']);
    }
}
