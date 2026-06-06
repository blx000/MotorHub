<?php

declare(strict_types=1);

namespace MotorHub\Controllers;

use MotorHub\Models\UserModel;
use MotorHub\Support\Response;

final class AuthController
{
    public function __construct(private readonly UserModel $users)
    {
    }

    public function login(): void
    {
        $body = Response::body();
        Response::json($this->users->login((string)($body['email'] ?? ''), (string)($body['password'] ?? '')));
    }
}
