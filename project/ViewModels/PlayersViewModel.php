<?php

class PlayersViewModel {
    public function __construct(private PlayersModel $model) {}

    // menampilkan halaman daftar player dalam bentuk tabel
    public function renderList(string $viewPath, string $error = ''): string {
        $rowsHtml = '';

        foreach ($this->model->getAll() as $item) {
            $id = (int) $item['id'];
            $username = $this->escape((string) $item['username']);
            $email = $this->escape((string) $item['email']);

            $rowsHtml .= "<tr>
                <td>{$username}</td>
                <td>{$email}</td>
                <td>
                    <a class=\"action-link action-edit\" href=\"index.php?entity=players&action=edit&id={$id}\">Edit</a>
                    <a class=\"action-link action-delete\" href=\"index.php?entity=players&action=delete&id={$id}\" onclick=\"return confirm('Yakin ingin menghapus player ini? Data pembelian player ini ikut terhapus.');\">Hapus</a>
                </td>
            </tr>";
        }

        return $this->renderView($viewPath, [
            '{{page_title}}' => 'Daftar Player',
            '{{error}}' => $this->errorHtml($error),
            '{{player_rows}}' => $rowsHtml ?: '<tr><td colspan="3" class="empty">Belum ada player. <a href="index.php?entity=players&action=create">Tambah player pertama</a>.</td></tr>',
        ]);
    }

    // menampilkan form tambah/edit; $input mengisi ulang form setelah validasi gagal
    public function renderForm(string $viewPath, ?int $id = null, array $input = [], string $error = ''): string {
        $player = $id !== null ? $this->model->getById($id) : null;
        // mode edit hanya jika data dengan id tersebut ditemukan
        $isEdit = $player !== null;
        $data = $input ?: ($player ?? []);

        return $this->renderView($viewPath, [
            '{{page_title}}' => $isEdit ? 'Edit Player' : 'Tambah Player',
            '{{form_action}}' => $isEdit
                ? "index.php?entity=players&action=update&id={$id}"
                : 'index.php?entity=players&action=store',
            '{{error}}' => $this->errorHtml($error),
            '{{username}}' => $this->escape((string) ($data['username'] ?? '')),
            '{{email}}' => $this->escape((string) ($data['email'] ?? '')),
        ]);
    }

    // memvalidasi lalu menyimpan input form; mengembalikan pesan error, atau null jika berhasil
    public function save(array $input, ?int $id = null): ?string {
        $username = trim((string) ($input['username'] ?? ''));
        $email = trim((string) ($input['email'] ?? ''));

        if ($username === '' || $email === '') {
            return 'Username dan email wajib diisi.';
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return 'Format email tidak valid.';
        }

        try {
            $id !== null
                ? $this->model->update($id, $username, $email)
                : $this->model->create($username, $email);
        } catch (PDOException $e) {
            // 23000 di sini berarti melanggar UNIQUE pada username/email
            return $e->getCode() == '23000'
                ? 'Username atau email sudah dipakai player lain.'
                : 'Gagal menyimpan data player.';
        }
        return null;
    }

    // menghapus player; data purchases terkait ikut terhapus (ON DELETE CASCADE)
    public function delete(int $id): ?string {
        try {
            $this->model->delete($id);
        } catch (PDOException $e) {
            return 'Gagal menghapus player.';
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
}
?>
