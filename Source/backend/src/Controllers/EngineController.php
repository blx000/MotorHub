<?php

declare(strict_types=1);

namespace MotorHub\Controllers;

use MotorHub\Models\EngineModel;
use MotorHub\Support\Response;
use MotorHub\Support\Token;

final class EngineController
{
    public function __construct(private readonly EngineModel $engines)
    {
    }

    public function index(): void
    {
        Token::requireUser();
        Response::json($this->engines->all());
    }

    public function create(): void
    {
        Token::requireRole(['ADMIN']);
        Response::json($this->engines->create(Response::body()), 201);
    }

    public function update(string $id): void
    {
        Token::requireRole(['ADMIN']);
        Response::json($this->engines->update($id, Response::body()));
    }

    public function delete(string $id): void
    {
        Token::requireRole(['ADMIN']);
        Response::json($this->engines->delete($id));
    }
}
