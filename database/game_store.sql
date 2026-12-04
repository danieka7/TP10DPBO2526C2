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