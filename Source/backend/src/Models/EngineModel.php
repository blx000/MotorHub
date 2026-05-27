<?php

declare(strict_types=1);

namespace MotorHub\Models;

use MotorHub\Support\Response;

final class EngineModel
{
    public function __construct(private readonly JsonStorage $storage)
    {
    }

    public function all(): array
    {
        return $this->storage->engines();
    }

    public function byId(string $id): array
    {
        return $this->storage->findById($this->storage->engines(), $id, 'Engine');
    }

    public function create(array $data): array
    {
        $engine = $this->validate($data);
        $engine['id'] = 'engine-' . bin2hex(random_bytes(6));
        $engine['createdAt'] = gmdate('c');
        $engine['updatedAt'] = $engine['createdAt'];

        $records = $this->storage->engines();
        $records[] = $engine;
        $this->storage->writeEngines($records);
        return $engine;
    }

    public function update(string $id, array $data): array
    {
        $records = $this->storage->engines();
        foreach ($records as $index => $record) {
            if (($record['id'] ?? '') !== $id) {
                continue;
            }

            $updated = $this->validate(array_merge($record, $data));
            $updated['id'] = $id;
            $updated['createdAt'] = $record['createdAt'] ?? gmdate('c');
            $updated['updatedAt'] = gmdate('c');
            $records[$index] = $updated;
            $this->storage->writeEngines($records);
            return $updated;
        }

        Response::error('Двигатель не найден: ' . $id, 404);
    }

    public function delete(string $id): array
    {
        $records = $this->storage->engines();
        foreach ($records as $index => $record) {
            if (($record['id'] ?? '') !== $id) {
                continue;
            }

            array_splice($records, $index, 1);
            $this->storage->writeEngines($records);
            return ['deleted' => true, 'id' => $id];
        }

        Response::error('Двигатель не найден: ' . $id, 404);
    }

    public function select(array $filters): array
    {
        $fuelType = $this->normalizeFilter((string)($filters['fuelType'] ?? 'any'), [
            'бензин' => 'gasoline',
            'дизель' => 'diesel',
            'электрический' => 'electric',
            'гибридный' => 'hybrid',
        ]);
        $purpose = $this->normalizeFilter((string)($filters['purpose'] ?? 'any'), [
            'легковой авто' => 'car',
            'грузовой транспорт' => 'truck',
            'спецтехника' => 'special',
            'генератор' => 'generator',
        ]);

        $records = array_filter($this->all(), function (array $engine) use ($filters): bool {
            return ($engine['status'] ?? '') !== 'unavailable'
                && (int)$engine['powerHp'] >= (int)($filters['minPowerHp'] ?? 0)
                && (int)$engine['price'] <= (int)($filters['maxBudget'] ?? PHP_INT_MAX)
                && (empty($filters['maxVolumeLiters']) || empty($engine['volumeLiters']) || (float)$engine['volumeLiters'] <= (float)$filters['maxVolumeLiters']);
        });
        $records = array_filter($records, static function (array $engine) use ($fuelType, $purpose): bool {
            return ($fuelType === 'any' || $engine['fuelType'] === $fuelType)
                && ($purpose === 'any' || $engine['purpose'] === $purpose);
        });

        usort($records, static function (array $a, array $b): int {
            $statusOrder = ['available' => 1, 'order' => 2, 'unavailable' => 3];
            return ($statusOrder[$a['status']] <=> $statusOrder[$b['status']]) ?: ($a['price'] <=> $b['price']);
        });
        return array_values($records);
    }

    private function validate(array $data): array
    {
        $model = trim((string)($data['model'] ?? ''));
        $manufacturer = trim((string)($data['manufacturer'] ?? ''));
        $fuelType = (string)($data['fuelType'] ?? '');
        $purpose = (string)($data['purpose'] ?? '');
        $status = (string)($data['status'] ?? 'available');
        $powerHp = (int)($data['powerHp'] ?? 0);
        $price = (int)($data['price'] ?? 0);
        $volume = isset($data['volumeLiters']) && $data['volumeLiters'] !== '' ? (float)$data['volumeLiters'] : null;

        if ($model === '' || $manufacturer === '') {
            Response::error('Заполните производителя и модель двигателя');
        }
        if (!in_array($fuelType, ['gasoline', 'diesel', 'electric', 'hybrid'], true)) {
            Response::error('Некорректный тип топлива');
        }
        if (!in_array($purpose, ['car', 'truck', 'special', 'generator'], true)) {
            Response::error('Некорректное назначение двигателя');
        }
        if (!in_array($status, ['available', 'order', 'unavailable'], true)) {
            Response::error('Некорректный статус двигателя');
        }
        if ($powerHp <= 0 || $price <= 0) {
            Response::error('Мощность и цена должны быть больше нуля');
        }

        return [
            'model' => $model,
            'manufacturer' => $manufacturer,
            'fuelType' => $fuelType,
            'powerHp' => $powerHp,
            'volumeLiters' => $volume,
            'purpose' => $purpose,
            'price' => $price,
            'status' => $status,
        ];
    }

    private function normalizeFilter(string $value, array $map): string
    {
        $value = strtolower(trim($value));
        return $map[$value] ?? $value;
    }
}
