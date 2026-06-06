<?php

declare(strict_types=1);

namespace MotorHub\Models;

use MotorHub\Support\Response;
use MotorHub\Support\Token;

final class UserModel
{
    public function __construct(private readonly JsonStorage $storage)
    {
    }

    public function all(): array
    {
        return array_map(fn (array $user): array => $this->publicUser($user), $this->storage->users());
    }

    public function byId(string $id): array
    {
        return $this->publicUser($this->storage->findById($this->storage->users(), $id, 'User'));
    }

    public function create(array $data): array
    {
        $name = trim((string)($data['name'] ?? ''));
        $email = strtolower(trim((string)($data['email'] ?? '')));
        $password = (string)($data['password'] ?? '');
        $roleName = (string)($data['role'] ?? 'USER');
        $age = isset($data['age']) && $data['age'] !== '' ? (int)$data['age'] : null;

        if (strlen($name) < 2) {
            Response::error('Имя должно содержать не менее 2 символов');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::error('Email должен быть корректным');
        }
        if (strlen($password) < 6) {
            Response::error('Пароль должен содержать не менее 6 символов');
        }
        if ($age !== null && $age < 14) {
            Response::error('Возраст должен быть не меньше 14');
        }

        $users = $this->storage->users();
        foreach ($users as $user) {
            if (strtolower((string)$user['email']) === $email) {
                Response::error('Пользователь с таким email уже существует', 409);
            }
        }

        $role = $this->roleByName($roleName);
        $now = gmdate('c');
        $user = [
            'id' => 'user-' . bin2hex(random_bytes(6)),
            'name' => $name,
            'email' => $email,
            'age' => $age,
            'passwordHash' => hash('sha256', $password),
            'roleId' => $role['id'],
            'createdAt' => $now,
            'updatedAt' => $now,
        ];

        $users[] = $user;
        $this->storage->writeUsers($users);
        return $this->publicUser($user);
    }

    public function update(string $id, array $data): array
    {
        $users = $this->storage->users();
        foreach ($users as $index => $user) {
            if (($user['id'] ?? '') !== $id) {
                continue;
            }

            $name = trim((string)($data['name'] ?? $user['name']));
            $email = strtolower(trim((string)($data['email'] ?? $user['email'])));
            $age = array_key_exists('age', $data) && $data['age'] !== '' ? (int)$data['age'] : ($user['age'] ?? null);
            $roleName = (string)($data['role'] ?? $this->publicUser($user)['role']);

            if (strlen($name) < 2) {
                Response::error('Имя должно содержать не менее 2 символов');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                Response::error('Email должен быть корректным');
            }
            if ($age !== null && $age < 14) {
                Response::error('Возраст должен быть не меньше 14');
            }
            foreach ($users as $other) {
                if (($other['id'] ?? '') !== $id && strtolower((string)$other['email']) === $email) {
                    Response::error('Пользователь с таким email уже существует', 409);
                }
            }

            $role = $this->roleByName($roleName);
            $updated = array_merge($user, [
                'name' => $name,
                'email' => $email,
                'age' => $age,
                'roleId' => $role['id'],
                'updatedAt' => gmdate('c'),
            ]);
            if (isset($data['password']) && (string)$data['password'] !== '') {
                if (strlen((string)$data['password']) < 6) {
                    Response::error('Пароль должен содержать не менее 6 символов');
                }
                $updated['passwordHash'] = hash('sha256', (string)$data['password']);
            }

            $users[$index] = $updated;
            $this->storage->writeUsers($users);
            return $this->publicUser($updated);
        }

        Response::error('Пользователь не найден: ' . $id, 404);
    }

    public function delete(string $id): array
    {
        if ($id === 'user-admin') {
            Response::error('Демо-администратора нельзя удалить', 409);
        }

        $users = $this->storage->users();
        foreach ($users as $index => $user) {
            if (($user['id'] ?? '') === $id) {
                array_splice($users, $index, 1);
                $this->storage->writeUsers($users);
                return ['deleted' => true, 'id' => $id];
            }
        }

        Response::error('Пользователь не найден: ' . $id, 404);
    }

    public function login(string $email, string $password): array
    {
        foreach ($this->storage->users() as $user) {
            if (strtolower((string)$user['email']) === strtolower($email)
                && ($user['passwordHash'] ?? '') === hash('sha256', $password)) {
                $public = $this->publicUser($user);
                return [
                    'token' => Token::create([
                        'sub' => $public['id'],
                        'email' => $public['email'],
                        'role' => $public['role'],
                        'name' => $public['name'],
                    ]),
                    'user' => $public,
                ];
            }
        }

        Response::error('Неверный email или пароль', 401);
    }

    public function publicUser(array $user): array
    {
        $role = $this->storage->findById($this->storage->roles(), (string)$user['roleId'], 'Role');
        unset($user['passwordHash']);
        $user['role'] = $role['name'];
        return $user;
    }

    private function roleByName(string $roleName): array
    {
        foreach ($this->storage->roles() as $role) {
            if (($role['name'] ?? '') === $roleName) {
                return $role;
            }
        }

        Response::error('Указанная роль не существует: ' . $roleName, 409);
    }
}
