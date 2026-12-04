<?php

class GamesViewModel {
    // DevelopersModel dipakai untuk mengisi dropdown developer di form
    public function __construct(private GamesModel $model, private DevelopersModel $developers) {}

    // menampilkan halaman daftar game dalam bentuk tabel
    public function renderList(string $viewPath, string $error = ''): string {
        $rowsHtml = '';

        foreach ($this->model->getAll() as $item) {
            $id = (int) $item['id'];
            $title = $this->escape((string) $item['title']);
            $developer = $this->escape((string) $item['developer_name']);
            $genre = $this->escape((string) $item['genre']);
            $price = 'Rp ' . number_format((int) $item['price'], 0, ',', '.');

            $rowsHtml .= "<tr>
                <td>{$title}</td>
                <td>{$developer}</td>
                <td>{$genre}</td>
                <td>{$price}</td>
                <td>
                    <a class=\"action-link action-edit\" href=\"index.php?entity=games&action=edit&id={$id}\">Edit</a>
                    <a class=\"action-link action-delete\" href=\"index.php?entity=games&action=delete&id={$id}\" onclick=\"return confirm('Yakin ingin menghapus game ini? Data pembelian game ini ikut terhapus.');\">Hapus</a>
                </td>
            </tr>";
        }

        return $this->renderView($viewPath, [
            '{{page_title}}' => 'Daftar Game',
            '{{error}}' => $this->errorHtml($error),
            '{{game_rows}}' => $rowsHtml ?: '<tr><td colspan="5" class="empty">Belum ada game. <a href="index.php?entity=games&action=create">Tambah game pertama</a> (butuh minimal satu developer).</td></tr>',
        ]);
    }

    // menampilkan form tambah/edit; $input mengisi ulang form setelah validasi gagal
    public function renderForm(string $viewPath, ?int $id = null, array $input = [], string $error = ''): string {
        $game = $id !== null ? $this->model->getById($id) : null;
        // mode edit hanya jika data dengan id tersebut ditemukan
        $isEdit = $game !== null;
        $data = $input ?: ($game ?? []);

        return $this->renderView($viewPath, [
            '{{page_title}}' => $isEdit ? 'Edit Game' : 'Tambah Game',
            '{{form_action}}' => $isEdit
                ? "index.php?entity=games&action=update&id={$id}"
                : 'index.php?entity=games&action=store',
            '{{error}}' => $this->errorHtml($error),
            '{{title}}' => $this->escape((string) ($data['title'] ?? '')),
            '{{genre}}' => $this->escape((string) ($data['genre'] ?? '')),
            '{{price}}' => $this->escape((string) ($data['price'] ?? '')),
            '{{developer_options}}' => $this->options($this->developers->getAll(), 'name', (int) ($data['developer_id'] ?? 0)),
        ]);
    }

    // memvalidasi lalu menyimpan input form; mengembalikan pesan error, atau null jika berhasil
    public function save(array $input, ?int $id = null): ?string {
        $title = trim((string) ($input['title'] ?? ''));
        $genre = trim((string) ($input['genre'] ?? ''));
        $developerId = (int) ($input['developer_id'] ?? 0);
        $price = filter_var($input['price'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        if ($title === '' || $genre === '' || $developerId <= 0) {
            return 'Judul, developer, dan genre wajib diisi.';
        }
        if ($price === false) {
            return 'Harga harus berupa angka bulat >= 0.';
        }

        try {
            $id !== null
                ? $this->model->update($id, $title, $developerId, $genre, $price)
                : $this->model->create($title, $developerId, $genre, $price);
        } catch (PDOException $e) {
            return 'Gagal menyimpan data game.';
        }
        return null;
    }

    // menghapus game; data purchases terkait ikut terhapus (ON DELETE CASCADE)
    public function delete(int $id): ?string {
        try {
            $this->model->delete($id);
        } catch (PDOException $e) {
            return 'Gagal menghapus game.';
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
