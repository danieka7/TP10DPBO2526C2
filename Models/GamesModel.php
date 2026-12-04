<?php

// model game
class GamesModel{
    public function __construct(private PDO $db) {}

    // mengambil semua data game
    public function getAll(): array {
        $query = 'SELECT g.id, g.title, g.developer_id, d.name AS developer_name, g.genre, g.price
                  FROM games g
                  JOIN developers d ON g.developer_id = d.id';
        $stmt = $this->db->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // mengambil satu data berdasarkan id
    public function getById(int $id): ?array {
        $stmt = $this->db->prepare('SELECT id, title, developer_id, genre, price FROM games WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    // menambah data baru
    public function create(string $title, int $developer_id, string $genre, int $price): bool {
        $stmt = $this->db->prepare('INSERT INTO games (title, developer_id, genre, price) VALUES (:title, :developer_id, :genre, :price)');
        return $stmt->execute([
            ':title' => $title,
            ':developer_id' => $developer_id,
            ':genre' => $genre,
            ':price' => $price
        ]);
    }

    // update data
    public function update(int $id, string $title, int $developer_id, string $genre, int $price): bool {
        $stmt = $this->db->prepare('UPDATE games SET title = :title, developer_id = :developer_id, genre = :genre, price = :price WHERE id = :id');
        return $stmt->execute([
            ':id' => $id,
            ':title' => $title,
            ':developer_id' => $developer_id,
            ':genre' => $genre,
            ':price' => $price
        ]);
    }

    // delete
    public function delete(int $id): bool {
        $stmt = $this->db->prepare('DELETE FROM games WHERE id = :id');
        return $stmt->execute([
            ':id' => $id
        ]);
    }
}
?>