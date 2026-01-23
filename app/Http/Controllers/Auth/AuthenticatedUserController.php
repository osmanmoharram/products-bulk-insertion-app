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

        $token = $user->currentAccessToken();
        if (! $token || $token->expires_at->isPast()) {
            $token = $user->createToken('auth_token');
        }

        activity()
            ->withProperties(['user_id' => $user->id])
            ->log(__('messages.user_logged_in', ['time' => now()->toDateTimeString()]));

        return response()->json([
            'user' => $user,
            'token' => $token->plainTextToken,
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        activity()
            ->withProperties(['user_id' => $request->user()->id])
            ->log(__('messages.user_logged_out', ['time' => now()->toDateTimeString()]));

        return response()->json(['message' => 'Logged out']);
    }
}
