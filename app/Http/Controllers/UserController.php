<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Not part of the brief's required endpoints -- a small helper so the whole
 * purchase -> achievement -> badge -> payout flow can actually be exercised
 * end to end (you need a user with bank details before a badge cashback can
 * go anywhere).
 */
class UserController extends Controller
{
    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = User::create([
            ...$request->validated(),
            // These records aren't authenticated accounts in this assessment,
            // so we set an unusable random password rather than requiring one.
            'password' => Hash::make(Str::random(40)),
        ]);

        return response()->json($user, 201);
    }
}
