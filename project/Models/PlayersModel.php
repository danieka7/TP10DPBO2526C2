<?php

// model player
class PlayersModel {
    public function __construct(private PDO $db) {}

    // mengambil semua data player
    public function getAll(): array {
        $stmt = $this->db->query('SELECT id, username, email FROM players');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // mengambil satu data player berdasarkan id
    public function getById(int $id): ?array {
        $stmt = $this->db->prepare('SELECT id, username, email FROM players WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    // menambah data player baru (username & email harus unik)
    public function create(string $username, string $email): bool {
        $stmt = $this->db->prepare('INSERT INTO players (username, email) VALUES (:username, :email)');
        return $stmt->execute([
            ':username' => $username,
            ':email' => $email
        ]);
    }

    // mengubah data player berdasarkan id
    public function update(int $id, string $username, string $email): bool {
        $stmt = $this->db->prepare('UPDATE players SET username = :username, email = :email WHERE id = :id');
        return $stmt->execute([
            ':id' => $id,
            ':username' => $username,
            ':email' => $email
        ]);
    }

    // menghapus data player berdasarkan id (purchases miliknya ikut terhapus)
    public function delete(int $id): bool {
        $stmt = $this->db->prepare('DELETE FROM players WHERE id = :id');
        return $stmt->execute([
            ':id' => $id
        ]);
    }
}
?>
