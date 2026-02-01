<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller {
    /**
     * Handle user login.
     */
    public function login(LoginRequest $request) {
        //
    }

    /**
     * Get the authenticated user.
     */
    public function user(Request $request): UserResource {
        $user = $request->user();
        return new UserResource($user);
    }

    /**
     * Handle user logout.
     */
    public function logout(Request $request): JsonResponse {
        //

        return response()->json(['message' => 'Logged out successfully']);
    }
}
