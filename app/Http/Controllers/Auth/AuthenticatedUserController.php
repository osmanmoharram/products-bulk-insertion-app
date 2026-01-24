<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Enums\ActivityEvent;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Validation\ValidationException;

class AuthenticatedUserController extends Controller
{
    /**
     * @param LoginRequest $request
     * 
     * @return JsonResponse
     * 
     * @throws ValidationException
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

        $token = $user->validToken(); 

        activity()
            ->on($user)
            ->event(ActivityEvent::LOGIN->value)
            ->createdAt(now())
            ->log(__('messages.log.user_logged_in', ['time' => now()->toDateTimeString()]));

        return response()->json([
            'user' => $user,
            'token' => $token->plainTextToken,
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        activity()
            ->on($request->user())
            ->event(ActivityEvent::LOGOUT->value)
            ->createdAt(now())
            ->log(__('messages.log.user_logged_out', ['time' => now()->toDateTimeString()]));

        return response()->json(['message' => __('messages.logout')]);
    }
}
