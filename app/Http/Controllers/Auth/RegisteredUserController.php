<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Enums\ActivityEvent;
use Illuminate\Routing\Controller;
use Illuminate\Auth\Events\Registered;
use App\Http\Requests\Auth\RegisterRequest;

class RegisteredUserController extends Controller
{
    /**
     * Create a new registered user.
     *
     * @param  App\Http\Requests\Auth\RegisterRequest  $request
     */
    public function __invoke(RegisterRequest $request)
    {
        /** @var User */
        $user = User::create($request->validated());

        activity()
            ->on($user)
            ->event(ActivityEvent::REGISTER->value)
            ->createdAt(now())
            ->log(__('messages.log.user_registered', ['time' => now()->toDateTimeString()]));

        return response()->json([
            'user' => $user,
            'token' => $user->createToken('auth-token')->plainTextToken,
        ], 201);
    }
}
