<?php
/**
 * Payment Type CRUD Service
 */

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

class PaymentTypeManager
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll(string $search = ''): array
    {
        $query = 'SELECT * FROM payment_types WHERE 1=1';
        $params = [];

        if ($search !== '') {
            if (function_exists('sanitize_query_string')) {
                $search = sanitize_query_string($search, 100);
            }
        }
        if ($search !== '') {
            $escaped = function_exists('escape_like_pattern') ? escape_like_pattern($search) : $search;
            $query .= ' AND name LIKE :search';
            $params[':search'] = '%' . $escaped . '%';
        }

        $query .= ' ORDER BY name ASC';

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM payment_types WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * @return array{success: bool, error?: string, id?: int}
     */
    public function create(array $data): array
    {
        $name = trim((string)($data['name'] ?? ''));
        $feePercent = $this->parseFeePercent($data['fee_percent'] ?? null);

        if ($name === '') {
            return ['success' => false, 'error' => 'Payment type name is required.'];
        }
        if (strlen($name) > 100) {
            return ['success' => false, 'error' => 'Name must be 100 characters or fewer.'];
        }
        if ($feePercent === null) {
            return ['success' => false, 'error' => 'A valid fee percentage is required (0–100).'];
        }

        if ($this->nameExists($name)) {
            return ['success' => false, 'error' => 'A payment type with this name already exists.'];
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO payment_types (name, fee_percent) VALUES (:name, :fee_percent)'
            );
            $stmt->execute([
                ':name'        => $name,
                ':fee_percent' => $feePercent,
            ]);

            return ['success' => true, 'id' => (int)$this->db->lastInsertId()];
        } catch (PDOException $e) {
            error_log('Error creating payment type: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Database error while saving payment type. Please try again.'];
        }
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function update(int $id, array $data): array
    {
        if (!$this->getById($id)) {
            return ['success' => false, 'error' => 'Payment type not found.'];
        }

        $name = trim((string)($data['name'] ?? ''));
        $feePercent = $this->parseFeePercent($data['fee_percent'] ?? null);

        if ($name === '') {
            return ['success' => false, 'error' => 'Payment type name is required.'];
        }
        if (strlen($name) > 100) {
            return ['success' => false, 'error' => 'Name must be 100 characters or fewer.'];
        }
        if ($feePercent === null) {
            return ['success' => false, 'error' => 'A valid fee percentage is required (0–100).'];
        }

        if ($this->nameExists($name, $id)) {
            return ['success' => false, 'error' => 'Another payment type already uses this name.'];
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE payment_types SET name = :name, fee_percent = :fee_percent, updated_at = NOW() WHERE id = :id'
            );
            $stmt->execute([
                ':name'        => $name,
                ':fee_percent' => $feePercent,
                ':id'          => $id,
            ]);

            return ['success' => true];
        } catch (PDOException $e) {
            error_log('Error updating payment type: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Database error while updating payment type. Please try again.'];
        }
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM payment_types WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    private function nameExists(string $name, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare(
                'SELECT id FROM payment_types WHERE name = :name AND id != :id LIMIT 1'
            );
            $stmt->execute([':name' => $name, ':id' => $excludeId]);
        } else {
            $stmt = $this->db->prepare('SELECT id FROM payment_types WHERE name = :name LIMIT 1');
            $stmt->execute([':name' => $name]);
        }

        return (bool)$stmt->fetch();
    }

    /**
     * @return float|null Normalized fee percent, or null if invalid
     */
    private function parseFeePercent(mixed $raw): ?float
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (!is_numeric($raw)) {
            return null;
        }

        $value = (float)$raw;
        if ($value < 0 || $value > 100) {
            return null;
        }

        return round($value, 2);
    }
}