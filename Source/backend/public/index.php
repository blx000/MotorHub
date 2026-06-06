<?php

declare(strict_types=1);

use MotorHub\Controllers\AuthController;
use MotorHub\Controllers\EngineController;
use MotorHub\Controllers\RequestController;
use MotorHub\Controllers\UserController;
use MotorHub\Models\EngineModel;
use MotorHub\Models\JsonStorage;
use MotorHub\Models\RequestModel;
use MotorHub\Models\UserModel;
use MotorHub\Router;

$origin = $_SERVER['HTTP_ORIGIN'] ?? 'http://localhost:5173';
if (in_array($origin, ['http://localhost:5173', 'http://127.0.0.1:5173'], true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
}
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'MotorHub\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

$storage = new JsonStorage(dirname(__DIR__) . '/data');
$users = new UserModel($storage);
$engines = new EngineModel($storage);
$requests = new RequestModel($storage, $engines);

$router = new Router(
    new AuthController($users),
    new UserController($users),
    new EngineController($engines),
    new RequestController($requests)
);

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
