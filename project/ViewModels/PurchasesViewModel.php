<?php

class PurchasesViewModel {
    // PlayersModel dan GamesModel dipakai untuk mengisi dropdown di form
    public function __construct(
        private PurchasesModel $model,
        private PlayersModel $players,
        private GamesModel $games
    ) {}

    // menampilkan halaman daftar pembelian dalam bentuk tabel
    public function renderList(string $viewPath, string $error = ''): string {
        $rowsHtml = '';

        foreach ($this->model->getAll() as $item) {
            $id = (int) $item['id'];
            $username = $this->escape((string) $item['username']);
            $title = $this->escape((string) $item['title']);
            $date = $this->escape(date('d-m-Y H:i', strtotime((string) $item['purchase_date'])));

            $rowsHtml .= "<tr>
                <td>{$username}</td>
                <td>{$title}</td>
                <td>{$date}</td>
                <td>
                    <a class=\"action-link action-edit\" href=\"index.php?entity=purchases&action=edit&id={$id}\">Edit</a>
                    <a class=\"action-link action-delete\" href=\"index.php?entity=purchases&action=delete&id={$id}\" onclick=\"return confirm('Yakin ingin menghapus data pembelian ini?');\">Hapus</a>
                </td>
            </tr>";
        }

        return $this->renderView($viewPath, [
            '{{page_title}}' => 'Daftar Pembelian',
            '{{error}}' => $this->errorHtml($error),
            '{{purchase_rows}}' => $rowsHtml ?: '<tr><td colspan="4" class="empty">Belum ada pembelian. <a href="index.php?entity=purchases&action=create">Catat pembelian pertama</a> (butuh minimal satu player dan satu game).</td></tr>',
        ]);
    }

    // menampilkan form tambah/edit; $input mengisi ulang form setelah validasi gagal
    public function renderForm(string $viewPath, ?int $id = null, array $input = [], string $error = ''): string {
        $purchase = $id !== null ? $this->model->getById($id) : null;
        // mode edit hanya jika data dengan id tersebut ditemukan
        $isEdit = $purchase !== null;
        $data = $input ?: ($purchase ?? []);

        // input datetime-local butuh format 'Y-m-d\TH:i', sedangkan database menyimpan 'Y-m-d H:i:s'
        $date = isset($data['purchase_date'])
            ? substr(str_replace(' ', 'T', (string) $data['purchase_date']), 0, 16)
            : date('Y-m-d\TH:i');

        return $this->renderView($viewPath, [
            '{{page_title}}' => $isEdit ? 'Edit Pembelian' : 'Tambah Pembelian',
            '{{form_action}}' => $isEdit
                ? "index.php?entity=purchases&action=update&id={$id}"
                : 'index.php?entity=purchases&action=store',
            '{{error}}' => $this->errorHtml($error),
            '{{player_options}}' => $this->options($this->players->getAll(), 'username', (int) ($data['player_id'] ?? 0)),
            '{{game_options}}' => $this->options($this->games->getAll(), 'title', (int) ($data['game_id'] ?? 0)),
            '{{purchase_date}}' => $this->escape($date),
        ]);
    }

    // memvalidasi lalu menyimpan input form; mengembalikan pesan error, atau null jika berhasil
    public function save(array $input, ?int $id = null): ?string {
        $playerId = (int) ($input['player_id'] ?? 0);
        $gameId = (int) ($input['game_id'] ?? 0);
        $date = DateTime::createFromFormat('Y-m-d\TH:i', (string) ($input['purchase_date'] ?? ''));

        if ($playerId <= 0 || $gameId <= 0) {
            return 'Player dan game wajib dipilih.';
        }
        if ($date === false) {
            return 'Tanggal pembelian tidak valid.';
        }
        $purchaseDate = $date->format('Y-m-d H:i:s');

        try {
            $id !== null
                ? $this->model->update($id, $playerId, $gameId, $purchaseDate)
                : $this->model->create($playerId, $gameId, $purchaseDate);
        } catch (PDOException $e) {
            return 'Gagal menyimpan data pembelian.';
        }
        return null;
    }

    // menghapus data pembelian berdasarkan id
    public function delete(int $id): ?string {
        try {
            $this->model->delete($id);
        } catch (PDOException $e) {
            return 'Gagal menghapus data pembelian.';
        }
        return null;
    }
    // mencegah XSS saat data dari database ditampilkan di HTML
    private function escape(string $value): string {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    // membaca file template lalu mengganti placeholder {{...}} dengan nilainya
    private function renderView(string $viewPath, array $replacements): string {
        $template = file_get_contents($viewPath);
        if ($template === false) {
            throw new RuntimeException("View tidak ditemukan: {$viewPath}");
        }
        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    // pesan error untuk ditampilkan di view, kosong jika tidak ada error
    private function errorHtml(string $error): string {
        return $error !== '' ? '<p class="error" role="alert">' . $this->escape($error) . '</p>' : '';
    }

    // membuat elemen <option> untuk dropdown; $selected menandai pilihan yang aktif
    private function options(array $rows, string $labelKey, int $selected): string {
        // dropdown kosong diberi petunjuk supaya user tahu harus menambah data induknya dulu
        $html = $rows
            ? '<option value="">-- Pilih --</option>'
            : '<option value="">Belum ada data, tambahkan dulu di menunya</option>';
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $isSelected = $id === $selected ? ' selected' : '';
            $html .= "<option value=\"{$id}\"{$isSelected}>" . $this->escape((string) $row[$labelKey]) . '</option>';
        }
        return $html;
    }
}
?>
