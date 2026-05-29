<?php

declare(strict_types=1);

namespace MotorHub\Controllers;

use MotorHub\Models\UserModel;
use MotorHub\Support\Response;
use MotorHub\Support\Token;

final class UserController
{
    public function __construct(private readonly UserModel $users)
    {
    }

    public function index(): void
    {
        Response::json($this->users->all());
    }

    public function show(string $id): void
    {
        Response::json($this->users->byId($id));
    }

    public function create(): void
    {
        Response::json($this->users->create(Response::body()), 201);
    }

    public function update(string $id): void
    {
        Token::requireRole(['ADMIN']);
        Response::json($this->users->update($id, Response::body()));
    }

    public function delete(string $id): void
    {
        Token::requireRole(['ADMIN']);
        Response::json($this->users->delete($id));
    }
}
