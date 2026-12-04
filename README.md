# Tugas Praktikum 10 - Desain Pemrograman Berorientasi Objek

## Janji
Saya **Dani Eka Saputra** dengan NIM **2501158** mengerjakan Tugas Praktikum 10 pada Mata Kuliah Desain Pemrograman Berorientasi Objek untuk keberkahan-Nya maka saya tidak melakukan kecurangan seperti yang telah dispesifikasikan. Aamiin


Aplikasi web PHP untuk mengelola data **toko game**: developer, game, player, dan riwayat pembelian. Aplikasi dibangun dengan pola **Model–View–ViewModel (MVVM)**. Keempat entitas memiliki fitur CRUD lengkap: tambah, lihat daftar, ubah (form terisi data lama), dan hapus.

## Desain Program

### Struktur Folder

```
TP10DPBO2526C2/
├── project/
│   ├── index.php                      # titik masuk: router entity & action
│   ├── config/
│   │   └── database.php               # koneksi PDO ke database game_store
│   ├── database/
│   │   └── game_store.sql             # skema + data dummy
│   ├── Models/
│   │   ├── DevelopersModel.php        # query tabel developers
│   │   ├── GamesModel.php             # query tabel games (JOIN developers)
│   │   ├── PlayersModel.php           # query tabel players
│   │   └── PurchasesModel.php         # query tabel purchases (JOIN players & games)
│   ├── ViewModels/
│   │   ├── DevelopersViewModel.php
│   │   ├── GamesViewModel.php
│   │   ├── PlayersViewModel.php
│   │   └── PurchasesViewModel.php
│   └── Views/
│       ├── developers_list.html / developers_form.html
│       ├── games_list.html / games_form.html
│       ├── players_list.html / players_form.html
│       ├── purchases_list.html / purchases_form.html
│       └── style.css                  # tema gelap untuk semua halaman
├── dokumentasi
└── README.md
```

### Database

Database `game_store` berisi empat tabel yang saling berelasi.

| Tabel | Kolom |
|---|---|
| `developers` | `id` (PK, auto increment), `name`, `country` |
| `games` | `id` (PK, auto increment), `title`, `developer_id` (FK → `developers`), `genre`, `price` (rupiah) |
| `players` | `id` (PK, auto increment), `username` (unik), `email` (unik) |
| `purchases` | `id` (PK, auto increment), `player_id` (FK → `players`), `game_id` (FK → `games`), `purchase_date` |

Aturan relasi:

| Relasi | Aturan hapus | Akibatnya |
|---|---|---|
| `games.developer_id` → `developers.id` | `ON DELETE RESTRICT` | Developer tidak bisa dihapus selama masih punya game. Aplikasi menampilkan pesan error. |
| `purchases.player_id` → `players.id` | `ON DELETE CASCADE` | Menghapus player ikut menghapus riwayat pembeliannya. |
| `purchases.game_id` → `games.id` | `ON DELETE CASCADE` | Menghapus game ikut menghapus riwayat pembelian game tersebut. |

### Peran Tiap Lapisan

| Lapisan | Kelas | Tanggung jawab |
|---|---|---|
| **Model** | `DevelopersModel`, `GamesModel`, `PlayersModel`, `PurchasesModel` | Akses database dengan prepared statement PDO: `getAll()`, `getById()`, `create()`, `update()`, `delete()`. `GamesModel` dan `PurchasesModel` memakai `JOIN` supaya nama developer, username player, dan judul game ikut terambil. |
| **ViewModel** | `DevelopersViewModel`, `GamesViewModel`, `PlayersViewModel`, `PurchasesViewModel` | Mengambil data dari Model lalu menyiapkannya untuk View: merakit baris tabel, format harga rupiah dan tanggal, merakit `<option>` dropdown, dan escape HTML. ViewModel juga memvalidasi input form, meneruskan aksi simpan/hapus ke Model, dan menerjemahkan error database menjadi pesan yang bisa dibaca pengguna. |
| **View** | File HTML di `Views/` | Template HTML murni berisi placeholder `{{...}}` yang diisi ViewModel. View tidak berisi logika PHP sama sekali. |

### Method Publik ViewModel

Keempat ViewModel memiliki method publik yang sama, sehingga router bisa memanggilnya dengan cara yang seragam:

| Method | Keterangan |
|---|---|
| `renderList($viewPath, $error = '')` | Menampilkan halaman daftar, dengan pesan error opsional. |
| `renderForm($viewPath, $id = null, $input = [], $error = '')` | Menampilkan form tambah, atau form ubah jika `$id` ditemukan. `$input` dipakai untuk mengisi ulang form setelah validasi gagal. |
| `save($input, $id = null)` | Memvalidasi input lalu memanggil `create()` atau `update()` di Model. Mengembalikan `null` jika berhasil, atau pesan error jika gagal. |
| `delete($id)` | Memanggil `delete()` di Model. Mengembalikan `null` jika berhasil, atau pesan error jika gagal. |

Model disuntikkan lewat constructor. `GamesViewModel` juga menerima `DevelopersModel` untuk dropdown developer, dan `PurchasesViewModel` menerima `PlayersModel` serta `GamesModel` untuk dropdown player dan game.

### Method Bantu (Private)

Setiap ViewModel juga memiliki method `private` untuk keperluan internalnya sendiri. Karena `private`, method ini hanya bisa dipanggil dari dalam kelas itu, bukan dari `index.php`.

| Method | Ada di | Fungsi |
|---|---|---|
| `escape($value)` | Semua ViewModel | `htmlspecialchars` untuk mencegah XSS saat data database ditampilkan. |
| `renderView($viewPath, $replacements)` | Semua ViewModel | Membaca file template lalu mengganti placeholder `{{...}}` dengan `strtr`. |
| `errorHtml($error)` | Semua ViewModel | Membungkus pesan error menjadi `<p class="error" role="alert">`. |
| `options($rows, $labelKey, $selected)` | `GamesViewModel`, `PurchasesViewModel` | Merakit `<option>` dropdown dengan nilai lama sudah terpilih. Jika data kosong, muncul teks petunjuk. |

### Validasi Input

| Entitas | Aturan |
|---|---|
| Developer | Nama dan negara wajib diisi. |
| Game | Judul, developer, dan genre wajib diisi. Harga harus angka bulat ≥ 0. |
| Player | Username dan email wajib diisi. Email harus berformat valid. Username/email yang sudah dipakai ditolak (kolom `UNIQUE`). |
| Pembelian | Player dan game wajib dipilih. Tanggal harus valid (format `datetime-local` dikonversi ke `Y-m-d H:i:s`). |

Validasi dilakukan dua kali: di browser lewat atribut `required`, `maxlength`, `min`, `type="email"`, dan di ViewModel sebelum data dikirim ke Model.

## Alur Program

### Routing di `index.php`

Semua request masuk lewat `index.php`, yang menentukan apa yang dijalankan dari tiga parameter GET:

| Parameter | Nilai | Keterangan |
|---|---|---|
| `?entity=` | `developers` (default), `games`, `players`, `purchases` | Memilih ViewModel dan file view (`{entity}_list.html`, `{entity}_form.html`). Nilai lain menghasilkan 404. |
| `&action=` | `list` (default), `create`, `edit`, `store`, `update`, `delete` | Memilih aksi yang dijalankan. |
| `&id=` | angka | Id data untuk `edit`, `update`, dan `delete`. |

### 1. Menampilkan Daftar (Read)

1. Browser membuka `index.php?entity=games`.
2. `index.php` memanggil `renderList()` di `GamesViewModel`.
3. ViewModel memanggil `getAll()` di Model. Model menjalankan `SELECT … JOIN developers` dan mengembalikan array data.
4. ViewModel melakukan loop untuk merakit baris tabel: escape teks, format harga menjadi `Rp 150.000`, dan menambahkan link Edit/Hapus. Jika data kosong, ViewModel membuat baris petunjuk berisi link tambah data.
5. ViewModel mengisi placeholder `{{page_title}}`, `{{error}}`, dan `{{game_rows}}` di `games_list.html`.
6. HTML yang sudah jadi ditampilkan dengan `echo`.

### 2. Membuka Form Tambah / Ubah

1. Pengguna menekan **+ Tambah** (`action=create`) atau **Edit** (`action=edit&id=3`).
2. `index.php` memanggil `renderForm()`, tanpa id untuk tambah dan dengan id untuk ubah.
3. Untuk **ubah**, ViewModel mengambil data lewat `getById($id)` dan mengisi field form dengan data lama. Dropdown dirakit dengan nilai lama sudah terpilih.
4. `{{form_action}}` diisi `action=store` untuk tambah, atau `action=update&id=…` untuk ubah.

### 3. Menyimpan Data (Create / Update)

1. Form dikirim dengan `POST` ke `index.php?entity=…&action=store` atau `action=update&id=…`.
2. `index.php` menolak request selain POST, juga `update` tanpa id, dengan redirect ke halaman daftar.
3. `index.php` memanggil `save($_POST, $id)` di ViewModel.
4. ViewModel melakukan `trim()`, validasi, lalu memanggil `create()` / `update()` di Model, yang menjalankan `INSERT` / `UPDATE` dengan prepared statement.
5. Jika berhasil, `index.php` melakukan redirect ke halaman daftar (pola *Post/Redirect/Get*) supaya refresh tidak mengirim ulang form.
6. Jika gagal, form ditampilkan lagi dengan input sebelumnya dan pesan error, misalnya "Username atau email sudah dipakai player lain."

### 4. Menghapus Data (Delete)

1. Link **Hapus** di tiap baris mengarah ke `action=delete&id=…`, dengan konfirmasi `confirm()` di browser.
2. `index.php` memanggil `delete($id)` di ViewModel, lalu ViewModel memanggil `delete()` di Model (`DELETE … WHERE id = :id`).
3. Jika berhasil, `index.php` melakukan redirect ke halaman daftar.
4. Jika database menolak (developer yang masih punya game), ViewModel menangkap `PDOException` dan halaman daftar ditampilkan dengan pesan "Developer tidak bisa dihapus karena masih memiliki game."

## Database
```sql
CREATE DATABASE IF NOT EXISTS game_store;
USE game_store;

CREATE TABLE developers (
    id INT(11) NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    country VARCHAR(100) NOT NULL,
    PRIMARY KEY (id)
);

CREATE TABLE games(
    id INT(11) NOT NULL AUTO_INCREMENT,
    title VARCHAR(100) NOT NULL,
    developer_id INT(11) NOT NULL,
    genre VARCHAR(100) NOT NULL,
    price INT(11) NOT NULL,
    PRIMARY KEY (id),
    -- developer tidak bisa dihapus selama masih punya game
    FOREIGN KEY (developer_id) REFERENCES developers(id) ON DELETE RESTRICT
);

CREATE TABLE players(
    id INT(11) NOT NULL AUTO_INCREMENT,
    username VARCHAR(100) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    PRIMARY KEY (id)
);

CREATE TABLE purchases(
    id INT(11) NOT NULL AUTO_INCREMENT,
    player_id INT(11) NOT NULL,
    game_id INT(11) NOT NULL,
    purchase_date DATETIME NOT NULL,
    PRIMARY KEY (id),
    -- transaksi ikut terhapus bila player/game induknya dihapus
    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
    FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE
);

-- data dummy
-- urutan insert mengikuti foreign key: developers -> games, players -> purchases

INSERT INTO developers (id, name, country) VALUES
(1, 'Toge Productions', 'Indonesia'),
(2, 'CD Projekt Red', 'Polandia'),
(3, 'FromSoftware', 'Jepang'),
(4, 'Supergiant Games', 'Amerika Serikat'),
(5, 'Mojiken Studio', 'Indonesia'),
-- developer tanpa game: bisa dipakai untuk menguji hapus yang berhasil
(6, 'Studio Baru', 'Malaysia');

INSERT INTO games (id, title, developer_id, genre, price) VALUES
(1, 'Coffee Talk', 1, 'Visual Novel', 89000),
(2, 'A Space for the Unbound', 1, 'Adventure', 140000),
(3, 'The Witcher 3: Wild Hunt', 2, 'RPG', 300000),
(4, 'Cyberpunk 2077', 2, 'RPG', 699000),
(5, 'Elden Ring', 3, 'Action RPG', 599000),
(6, 'Sekiro: Shadows Die Twice', 3, 'Action', 599000),
(7, 'Hades', 4, 'Roguelike', 215000),
(8, 'She and the Light Bearer', 5, 'Adventure', 75000);

INSERT INTO players (id, username, email) VALUES
(1, 'andi_gamer', 'andi@example.com'),
(2, 'budi99', 'budi@example.com'),
(3, 'citra_play', 'citra@example.com'),
(4, 'dewi.rpg', 'dewi@example.com'),
(5, 'eko_speedrun', 'eko@example.com');

INSERT INTO purchases (player_id, game_id, purchase_date) VALUES
(1, 1, '2026-10-01 09:15:00'),
(1, 5, '2026-10-03 20:40:00'),
(2, 3, '2026-10-05 14:05:00'),
(2, 7, '2026-10-12 19:30:00'),
(3, 2, '2026-10-18 10:00:00'),
(3, 1, '2026-10-20 16:45:00'),
(4, 4, '2026-11-02 21:10:00'),
(4, 6, '2026-11-09 13:25:00'),
(5, 7, '2026-11-15 08:50:00'),
(5, 8, '2026-11-28 17:35:00');
```

## Dokumentasi
https://github.com/user-attachments/assets/8cfccb2c-a4bc-4752-a41d-c962f69b21b1


