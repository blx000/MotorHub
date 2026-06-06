<?php

declare(strict_types=1);

namespace MotorHub;

use MotorHub\Controllers\AuthController;
use MotorHub\Controllers\EngineController;
use MotorHub\Controllers\RequestController;
use MotorHub\Controllers\UserController;
use MotorHub\Support\Response;

final class Router
{
    public function __construct(
        private readonly AuthController $auth,
        private readonly UserController $users,
        private readonly EngineController $engines,
        private readonly RequestController $requests,
    ) {
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = trim((string)parse_url($uri, PHP_URL_PATH), '/');
        $parts = $path === '' ? [] : explode('/', $path);

        try {
            if ($method === 'POST' && $path === 'auth/login') {
                $this->auth->login();
                return;
            }

            if ($method === 'GET' && $path === 'users') {
                $this->users->index();
                return;
            }
            if ($method === 'POST' && $path === 'users') {
                $this->users->create();
                return;
            }
            if ($method === 'GET' && count($parts) === 2 && $parts[0] === 'users') {
                $this->users->show($parts[1]);
                return;
            }
            if ($method === 'PATCH' && count($parts) === 2 && $parts[0] === 'users') {
                $this->users->update($parts[1]);
                return;
            }
            if ($method === 'DELETE' && count($parts) === 2 && $parts[0] === 'users') {
                $this->users->delete($parts[1]);
                return;
            }

            if ($method === 'GET' && $path === 'engines') {
                $this->engines->index();
                return;
            }
            if ($method === 'POST' && $path === 'engines') {
                $this->engines->create();
                return;
            }
            if ($method === 'PATCH' && count($parts) === 2 && $parts[0] === 'engines') {
                $this->engines->update($parts[1]);
                return;
            }
            if ($method === 'DELETE' && count($parts) === 2 && $parts[0] === 'engines') {
                $this->engines->delete($parts[1]);
                return;
            }

            if ($method === 'GET' && $path === 'requests') {
                $this->requests->index();
                return;
            }
            if ($method === 'POST' && $path === 'requests') {
                $this->requests->create();
                return;
            }
            if ($method === 'DELETE' && count($parts) === 2 && $parts[0] === 'requests') {
                $this->requests->delete($parts[1]);
                return;
            }
            if ($method === 'GET' && $path === 'stats/summary') {
                $this->requests->summary();
                return;
            }
        } catch (\Throwable $exception) {
            Response::error($exception->getMessage(), 500);
        }

        Response::error('Маршрут не найден', 404);
    }
}
