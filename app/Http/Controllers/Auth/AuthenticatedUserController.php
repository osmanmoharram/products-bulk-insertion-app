<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AuthenticatedUserController extends Controller
{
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

        // Check if user has existing valid token
        $existingToken = $user->tokens()->where('name', 'auth_token')->first();

        if ($existingToken) {
            // If token has no expiration or is not expired, use it
            if (! $existingToken->expires_at || $existingToken->expires_at->isFuture()) {
                // For existing tokens, we need to reconstruct the plainTextToken
                $token = $existingToken;
                $plainTextToken = $existingToken->id.'|'.$existingToken->token;
            } else {
                // Delete expired token and create new one
                $existingToken->delete();
                $newToken = $user->createToken('auth_token');
                $token = $newToken;
                $plainTextToken = $newToken->plainTextToken;
            }
        } else {
            // Create new token if none exists
            $newToken = $user->createToken('auth_token');
            $token = $newToken;
            $plainTextToken = $newToken->plainTextToken;
        }

        activity()
            ->performedOn($user)
            ->withProperties(['user_id' => $user->id])
            ->log(__('messages.user_logged_in', ['time' => now()->toDateTimeString()]));

        return response()->json([
            'user' => $user,
            'token' => $plainTextToken,
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        activity()
            ->performedOn($request->user())
            ->withProperties(['user_id' => $request->user()->id])
            ->log(__('messages.user_logged_out', ['time' => now()->toDateTimeString()]));

        return response()->json(['message' => 'Logged out']);
    }
}
