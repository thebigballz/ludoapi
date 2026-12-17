<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\KycRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('wallet');

        return response()->json([
            'user' => new UserResource($user),
        ]);
    }

    public function kyc(KycRequest $request): JsonResponse
    {
        $user = $request->user();

        $user->update([
            'kyc_status' => 'verified',
            'name'       => $request->input('full_name', $user->name),
        ]);

        return response()->json([
            'message' => 'KYC verification submitted and verified successfully.',
            'user'    => new UserResource($user->fresh()->load('wallet')),
        ]);
    }
}
