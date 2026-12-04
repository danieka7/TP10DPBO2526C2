<?php

class DevelopersViewModel {
    public function __construct(private DevelopersModel $model) {}

    // menampilkan halaman daftar developer dalam bentuk tabel
    public function renderList(string $viewPath, string $error = ''): string {
        $rowsHtml = '';

        foreach ($this->model->getAll() as $item) {
            $id = (int) $item['id'];
            $name = $this->escape((string) $item['name']);
            $country = $this->escape((string) $item['country']);

            $rowsHtml .= "<tr>
                <td>{$name}</td>
                <td>{$country}</td>
                <td>
                    <a class=\"action-link action-edit\" href=\"index.php?entity=developers&action=edit&id={$id}\">Edit</a>
                    <a class=\"action-link action-delete\" href=\"index.php?entity=developers&action=delete&id={$id}\" onclick=\"return confirm('Yakin ingin menghapus developer ini?');\">Hapus</a>
                </td>
            </tr>";
        }

        return $this->renderView($viewPath, [
            '{{page_title}}' => 'Daftar Developer',
            '{{error}}' => $this->errorHtml($error),
            '{{developer_rows}}' => $rowsHtml ?: '<tr><td colspan="3" class="empty">Belum ada developer. <a href="index.php?entity=developers&action=create">Tambah developer pertama</a>.</td></tr>',
        ]);
    }

    // menampilkan form tambah/edit; $input mengisi ulang form setelah validasi gagal
    public function renderForm(string $viewPath, ?int $id = null, array $input = [], string $error = ''): string {
        $developer = $id !== null ? $this->model->getById($id) : null;
        // mode edit hanya jika data dengan id tersebut ditemukan
        $isEdit = $developer !== null;
        $data = $input ?: ($developer ?? []);

        return $this->renderView($viewPath, [
            '{{page_title}}' => $isEdit ? 'Edit Developer' : 'Tambah Developer',
            '{{form_action}}' => $isEdit
                ? "index.php?entity=developers&action=update&id={$id}"
                : 'index.php?entity=developers&action=store',
            '{{error}}' => $this->errorHtml($error),
            '{{name}}' => $this->escape((string) ($data['name'] ?? '')),
            '{{country}}' => $this->escape((string) ($data['country'] ?? '')),
        ]);
    }

    // memvalidasi lalu menyimpan input form; mengembalikan pesan error, atau null jika berhasil
    public function save(array $input, ?int $id = null): ?string {
        $name = trim((string) ($input['name'] ?? ''));
        $country = trim((string) ($input['country'] ?? ''));

        if ($name === '' || $country === '') {
            return 'Nama dan negara wajib diisi.';
        }

        try {
            $id !== null
                ? $this->model->update($id, $name, $country)
                : $this->model->create($name, $country);
        } catch (PDOException $e) {
            return 'Gagal menyimpan data developer.';
        }
        return null;
    }

    // menghapus developer; database menolak jika developer masih punya game (ON DELETE RESTRICT)
    public function delete(int $id): ?string {
        try {
            $this->model->delete($id);
        } catch (PDOException $e) {
            return $e->getCode() == '23000'
                ? 'Developer tidak bisa dihapus karena masih memiliki game.'
                : 'Gagal menghapus developer.';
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