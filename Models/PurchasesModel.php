<?php

// model purchase
class PurchasesModel {
    public function __construct(private PDO $db) {}

    // mengambil semua data purchase beserta username player dan judul game
    public function getAll(): array {
        $query = 'SELECT pu.id, pu.player_id, p.username, pu.game_id, g.title, pu.purchase_date
                  FROM purchases pu
                  JOIN players p ON pu.player_id = p.id
                  JOIN games g ON pu.game_id = g.id
                  ORDER BY pu.purchase_date DESC';
        $stmt = $this->db->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // mengambil satu data purchase berdasarkan id
    public function getById(int $id): ?array {
        $stmt = $this->db->prepare('SELECT id, player_id, game_id, purchase_date FROM purchases WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    // menambah data purchase baru, format purchase_date: 'Y-m-d H:i:s'
    public function create(int $player_id, int $game_id, string $purchase_date): bool {
        $stmt = $this->db->prepare('INSERT INTO purchases (player_id, game_id, purchase_date) VALUES (:player_id, :game_id, :purchase_date)');
        return $stmt->execute([
            ':player_id' => $player_id,
            ':game_id' => $game_id,
            ':purchase_date' => $purchase_date
        ]);
    }

    // mengubah data purchase berdasarkan id
    public function update(int $id, int $player_id, int $game_id, string $purchase_date): bool {
        $stmt = $this->db->prepare('UPDATE purchases SET player_id = :player_id, game_id = :game_id, purchase_date = :purchase_date WHERE id = :id');
        return $stmt->execute([
            ':id' => $id,
            ':player_id' => $player_id,
            ':game_id' => $game_id,
            ':purchase_date' => $purchase_date
        ]);
    }

    // menghapus data purchase berdasarkan id
    public function delete(int $id): bool {
        $stmt = $this->db->prepare('DELETE FROM purchases WHERE id = :id');
        return $stmt->execute([
            ':id' => $id
        ]);
    }
}
?>
