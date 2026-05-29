<?php

declare(strict_types=1);

namespace MotorHub\Controllers;

use MotorHub\Models\RequestModel;
use MotorHub\Support\Response;
use MotorHub\Support\Token;

final class RequestController
{
    public function __construct(private readonly RequestModel $requests)
    {
    }

    public function index(): void
    {
        $user = Token::requireUser();
        Response::json($this->requests->all($user));
    }

    public function create(): void
    {
        $user = Token::requireUser();
        Response::json($this->requests->create(Response::body(), $user), 201);
    }

    public function delete(string $id): void
    {
        $user = Token::requireUser();
        Response::json($this->requests->delete($id, $user));
    }

    public function summary(): void
    {
        Token::requireRole(['ADMIN']);
        Response::json($this->requests->summary());
    }
}
