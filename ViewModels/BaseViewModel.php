<?php

// helper bersama untuk semua viewmodel
abstract class BaseViewModel {

    // mencegah XSS saat data dari database ditampilkan di HTML
    protected function escape(string $value): string {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    // membaca file template lalu mengganti placeholder {{...}} dengan nilainya
    protected function renderView(string $viewPath, array $replacements): string {
        $template = file_get_contents($viewPath);
        if ($template === false) {
            throw new RuntimeException("View tidak ditemukan: {$viewPath}");
        }
        return strtr($template, $replacements);
    }

    // membuat elemen <option> untuk dropdown; $selected menandai pilihan yang aktif
    protected function options(array $rows, string $labelKey, int $selected): string {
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

    // pesan error untuk ditampilkan di view, kosong jika tidak ada error
    protected function errorHtml(string $error): string {
        return $error !== '' ? '<p class="error" role="alert">' . $this->escape($error) . '</p>' : '';
    }
}
?>
