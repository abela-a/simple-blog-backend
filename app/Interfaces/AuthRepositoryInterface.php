<?php

namespace App\Interfaces;

interface AuthRepositoryInterface
{
    public function login(array $credentials);

    public function register(array $data);

    public function me();

    public function logout();
}
