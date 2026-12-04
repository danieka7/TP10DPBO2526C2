<?php

// router utama: index.php?entity=<entitas>&action=<aksi>&id=<id>
require_once __DIR__ . '/config/database.php';

require_once __DIR__ . '/Models/DevelopersModel.php';
require_once __DIR__ . '/Models/GamesModel.php';
require_once __DIR__ . '/Models/PlayersModel.php';
require_once __DIR__ . '/Models/PurchasesModel.php';

require_once __DIR__ . '/ViewModels/DevelopersViewModel.php';
require_once __DIR__ . '/ViewModels/GamesViewModel.php';
require_once __DIR__ . '/ViewModels/PlayersViewModel.php';
require_once __DIR__ . '/ViewModels/PurchasesViewModel.php';

$developersModel = new DevelopersModel($pdo);
$gamesModel = new GamesModel($pdo);
$playersModel = new PlayersModel($pdo);
$purchasesModel = new PurchasesModel($pdo);

// key array = nilai parameter entity di URL, juga prefix nama file view
$viewModels = [
    'developers' => new DevelopersViewModel($developersModel),
    'games' => new GamesViewModel($gamesModel, $developersModel),
    'players' => new PlayersViewModel($playersModel),
    'purchases' => new PurchasesViewModel($purchasesModel, $playersModel, $gamesModel),
];

$entity = $_GET['entity'] ?? 'developers';
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

if (!isset($viewModels[$entity])) {
    http_response_code(404);
    exit('Halaman tidak ditemukan.');
}

$viewModel = $viewModels[$entity];
$listView = __DIR__ . "/Views/{$entity}_list.html";
$formView = __DIR__ . "/Views/{$entity}_form.html";
$listUrl = "index.php?entity={$entity}";

switch ($action) {
    case 'create':
        echo $viewModel->renderForm($formView);
        break;

    case 'edit':
        echo $viewModel->renderForm($formView, $id);
        break;

    case 'store':
    case 'update':
        // simpan hanya lewat POST dari form; update wajib punya id
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($action === 'update' && $id === null)) {
            header("Location: {$listUrl}");
            exit;
        }

        $targetId = $action === 'update' ? $id : null;
        $error = $viewModel->save($_POST, $targetId);

        if ($error === null) {
            header("Location: {$listUrl}");
            exit;
        }
        // validasi gagal: tampilkan form lagi dengan input sebelumnya dan pesan error
        echo $viewModel->renderForm($formView, $targetId, $_POST, $error);
        break;

    case 'delete':
        $error = $id !== null ? $viewModel->delete($id) : null;

        if ($error === null) {
            header("Location: {$listUrl}");
            exit;
        }
        echo $viewModel->renderList($listView, $error);
        break;

    default:
        echo $viewModel->renderList($listView);
}
?>
