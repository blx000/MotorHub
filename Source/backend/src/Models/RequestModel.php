<?php

declare(strict_types=1);

namespace MotorHub\Models;

use MotorHub\Support\Response;

final class RequestModel
{
    public function __construct(
        private readonly JsonStorage $storage,
        private readonly EngineModel $engines,
    ) {
    }

    public function all(array $user): array
    {
        $records = $this->storage->requests();
        if (($user['role'] ?? '') !== 'ADMIN') {
            $records = array_filter($records, static fn (array $request): bool => ($request['userId'] ?? '') === ($user['sub'] ?? ''));
        }

        return array_values($records);
    }

    public function create(array $data, array $user): array
    {
        $filters = [
            'fuelType' => (string)($data['fuelType'] ?? 'any'),
            'minPowerHp' => (int)($data['minPowerHp'] ?? 0),
            'maxBudget' => (int)($data['maxBudget'] ?? 0),
            'purpose' => (string)($data['purpose'] ?? 'any'),
            'maxVolumeLiters' => $data['maxVolumeLiters'] ?? null,
        ];

        if ($filters['maxBudget'] <= 0) {
            Response::error('Бюджет должен быть больше нуля');
        }

        $matched = array_map(static fn (array $engine): string => $engine['id'], $this->engines->select($filters));
        if (isset($data['matchedEngineIds']) && is_array($data['matchedEngineIds']) && count($data['matchedEngineIds']) > 0) {
            $matched = array_values(array_map('strval', array_slice($data['matchedEngineIds'], 0, 3)));
        }

        $request = [
            'id' => 'request-' . bin2hex(random_bytes(6)),
            'userId' => (string)$user['sub'],
            'fuelType' => $filters['fuelType'],
            'minPowerHp' => $filters['minPowerHp'],
            'maxBudget' => $filters['maxBudget'],
            'purpose' => $filters['purpose'],
            'maxVolumeLiters' => $filters['maxVolumeLiters'],
            'matchedEngineIds' => $matched,
            'createdAt' => gmdate('c'),
        ];

        $records = $this->storage->requests();
        $records[] = $request;
        $this->storage->writeRequests($records);
        $this->audit($request['id'], (string)$user['sub']);
        return $request;
    }

    public function delete(string $id, array $user): array
    {
        $records = $this->storage->requests();
        foreach ($records as $index => $record) {
            if (($record['id'] ?? '') !== $id) {
                continue;
            }
            if (($user['role'] ?? '') !== 'ADMIN' && ($record['userId'] ?? '') !== ($user['sub'] ?? '')) {
                Response::error('Можно удалять только свои запросы', 403);
            }

            array_splice($records, $index, 1);
            $this->storage->writeRequests($records);
            return ['deleted' => true, 'id' => $id];
        }

        Response::error('Запрос не найден: ' . $id, 404);
    }

    public function summary(): array
    {
        return [
            'users' => count($this->storage->users()),
            'engines' => count($this->storage->engines()),
            'requests' => count($this->storage->requests()),
            'auditEvents' => count($this->storage->auditLog()),
        ];
    }

    private function audit(string $requestId, string $userId): void
    {
        $records = $this->storage->auditLog();
        $records[] = [
            'id' => 'audit-' . bin2hex(random_bytes(6)),
            'event' => 'CREATE_SELECTION_REQUEST',
            'requestId' => $requestId,
            'userId' => $userId,
            'createdAt' => gmdate('c'),
        ];
        $this->storage->writeAuditLog($records);
    }
}
