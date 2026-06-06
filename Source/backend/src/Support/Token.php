<?php

declare(strict_types=1);

namespace MotorHub\Support;

final class Token
{
    private const SECRET = 'motorhub-coursework-secret';

    public static function create(array $payload): string
    {
        $payload['iat'] = time();
        $body = self::base64(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $body . '.' . hash_hmac('sha256', $body, self::SECRET);
    }

    public static function requireUser(): array
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (!str_starts_with($header, 'Bearer ')) {
            Response::error('Требуется авторизация', 401);
        }

        [$body, $signature] = array_pad(explode('.', substr($header, 7), 2), 2, '');
        if (!hash_equals(hash_hmac('sha256', $body, self::SECRET), $signature)) {
            Response::error('Некорректный токен', 401);
        }

        $payload = json_decode(base64_decode(strtr($body, '-_', '+/')) ?: '{}', true);
        if (!is_array($payload) || empty($payload['sub'])) {
            Response::error('Некорректный токен', 401);
        }

        return $payload;
    }

    public static function requireRole(array $roles): array
    {
        $user = self::requireUser();
        if (!in_array($user['role'] ?? '', $roles, true)) {
            Response::error('Недостаточно прав', 403);
        }

        return $user;
    }

    private static function base64(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
