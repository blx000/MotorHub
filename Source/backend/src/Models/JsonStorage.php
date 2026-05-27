<?php

declare(strict_types=1);

namespace MotorHub\Models;

use MotorHub\Support\Response;

final class JsonStorage
{
    public function __construct(private readonly string $dataDir)
    {
    }

    public function roles(): array
    {
        return $this->read('roles');
    }

    public function users(): array
    {
        return $this->read('users');
    }

    public function engines(): array
    {
        return $this->read('engines');
    }

    public function requests(): array
    {
        return $this->read('selectionRequests');
    }

    public function auditLog(): array
    {
        return $this->read('auditLog');
    }

    public function writeUsers(array $records): void
    {
        $this->write('users', $records);
    }

    public function writeEngines(array $records): void
    {
        $this->write('engines', $records);
    }

    public function writeRequests(array $records): void
    {
        $this->write('selectionRequests', $records);
    }

    public function writeAuditLog(array $records): void
    {
        $this->write('auditLog', $records);
    }

    public function findById(array $records, string $id, string $entity): array
    {
        foreach ($records as $record) {
            if (($record['id'] ?? '') === $id) {
                return $record;
            }
        }

        Response::error('Запись не найдена: ' . $entity . ' ' . $id, 404);
    }

    private function read(string $name): array
    {
        $path = $this->path($name);
        if (!is_file($path)) {
            return [];
        }

        $records = json_decode(file_get_contents($path) ?: '[]', true);
        return is_array($records) ? $records : [];
    }

    private function write(string $name, array $records): void
    {
        $path = $this->path($name);
        $tmp = $path . '.tmp';
        file_put_contents($tmp, json_encode($records, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL);
        rename($tmp, $path);
    }

    private function path(string $name): string
    {
        return $this->dataDir . DIRECTORY_SEPARATOR . $name . '.json';
    }
}
