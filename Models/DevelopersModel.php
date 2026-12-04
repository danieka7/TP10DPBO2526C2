<?php

// model developer
class DevelopersModel {
    
    public function __construct(private PDO $db) {}

    public function getAll(): array {
        $stmt = $this->db->query('SELECT id, name, country FROM developers');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array {
        $stmt = $this->db->prepare('SELECT id, name, country FROM developers WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    // menambah data developer baru
    public function create(string $name, string $country): bool {
        $stmt = $this->db->prepare('INSERT INTO developers (name, country) VALUES (:name, :country)');
        return $stmt->execute([
            ':name' => $name,
            ':country' => $country
        ]);
    }

    // mengubah data developer berdasarkan id
    public function update(int $id, string $name, string $country): bool {
        $stmt = $this->db->prepare('UPDATE developers SET name = :name, country = :country WHERE id = :id');
        return $stmt->execute([
            ':id' => $id,
            ':name' => $name,
            ':country' => $country,
        ]);
    }

    // menghapus data developer berdasarkan id
    public function delete(int $id): bool {
        $stmt = $this->db->prepare('DELETE FROM developers WHERE id = :id');
        return $stmt->execute([
            ':id' => $id
        ]);
    }
}
?>