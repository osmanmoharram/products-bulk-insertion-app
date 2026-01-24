<?php

namespace App\Http\Controllers\Auth;

use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Routing\Controller;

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

        event(new Registered($user));

        activity()
            ->performedOn($user)
            ->withProperties(['user_id' => $user->id])
            ->log(__('messages.user_registered', ['time' => now()->toDateTimeString()]));

        return response()->json([
            'user' => $user,
            'token' => $user->createToken('auth-token')->plainTextToken,
        ], 201);
    }
}
