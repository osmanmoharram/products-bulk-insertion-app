<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Laravel\Fortify\Fortify;
use Illuminate\Routing\Controller;
use App\Actions\Auth\CreateNewUser;
use Illuminate\Auth\Events\Registered;
use App\Http\Requests\Auth\RegisterRequest;
use Laravel\Fortify\Contracts\RegisterResponse;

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
            ->withProperties(['user_id' => $user->id])
            ->log('New user was created at ' . now()->toDateTimeString());

        return response()->json([
            'user' => $user,
            'token' => $user->createToken('auth-token')->plainTextToken
        ]);
    }
}
