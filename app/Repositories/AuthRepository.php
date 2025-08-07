<?php

namespace App\Repositories;

use App\Interfaces\AuthRepositoryInterface;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\UnauthorizedException;

class AuthRepository implements AuthRepositoryInterface
{
    public function login(array $credentials)
    {
        if (! Auth::attempt($credentials)) {
            throw new UnauthorizedException('Invalid credentials');
        }

        $user = Auth::user();
        $token = $user->createToken('access')->plainTextToken;

        return [
            'token' => [
                'access_token' => $token,
                'token_type' => 'Bearer',
            ],
            'client_id' => $user->client_id,
        ];
    }

    public function register(array $data)
    {
        $data['password'] = bcrypt($data['password']);

        $user = User::create($data);

        $token = $user->createToken('access')->plainTextToken;

        return [
            'token' => [
                'access_token' => $token,
                'token_type' => 'Bearer',
            ],
            'user' => $user,
        ];
    }

    public function me()
    {
        return Auth::user();
    }

    public function logout()
    {
        Auth::user()->tokens()->delete();
    }
}
