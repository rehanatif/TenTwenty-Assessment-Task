<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\MessageResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    protected $user;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    // Register new user (default role = user)
    public function register(RegisterRequest $req)
    {
        $form_collect = $req->validated();

        try {

            $user = $this->user->createUser($form_collect);

            $token = $user->createToken('api-token')->accessToken;

            return (new UserResource($user))
                ->additional(['token' => $token, 'success' => true])
                ->response()
                ->setStatusCode(201);
        } catch (\Exception $e) {
            return MessageResource::makeMessage('Unable to register user', [
                'success' => false,
                'error' => $e->getMessage(),
            ])->response()->setStatusCode(500);
        }
    }

    // Login user -> passport token
    public function login(LoginRequest $req)
    {
        $form_collect = $req->validated(); //

        try {

            $user = $this->user->getUserByEmail($form_collect['email']);

            if (! $user || ! Hash::check($form_collect['password'], $user->password)) {
                return MessageResource::makeMessage('Invalid credentials', [
                    'success' => false,
                ])->response()->setStatusCode(401);
            }

            $token = $user->createToken('api-token')->accessToken;

            return (new UserResource($user))
                ->additional(['token' => $token, 'success' => true])
                ->response();
        } catch (\Exception $e) {
            return MessageResource::makeMessage('Invalid credentials', [
                'success' => false,
                'error' => $e->getMessage(),
            ])->response()->setStatusCode(500);
        }
    }
}
