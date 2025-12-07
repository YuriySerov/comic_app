<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once '../app/config/database.php';
require_once '../app/models/Comic.php';

$database = new Database();
$db = $database->getConnection();
$comic = new Comic($db);

$comic_id = isset($_GET['id']) ? $_GET['id'] : die('ID комикса не указан');
$action = isset($_GET['action']) ? $_GET['action'] : 'publish';

$comic->id = $comic_id;
$comic_data = $comic->readOneForAuthor();

if (!$comic_data) {
    header("Location: my_comics.php");
    exit();
}

if ($comic_data['author_id'] != $_SESSION['user_id'] && $_SESSION['role'] != 'admin') {
    header("Location: my_comics.php");
    exit();
}

if ($action == 'publish') {
    $new_status = 'published';
    $message = "Комикс опубликован!";
} elseif ($action == 'unpublish') {
    $new_status = 'draft';
    $message = "Комикс перемещен в черновики";
} elseif ($action == 'delete') {
    if ($comic->delete($comic_id)) {
        $message = "Комикс удален!";
    } else {
        $message = "Ошибка удаления комикса";
    }
    header("Location: my_comics.php?message=" . urlencode($message));
    exit();
} else {
    $message = "Неизвестное действие";
}

if (isset($new_status)) {
    $comic->id = $comic_id;
    if ($comic->updateStatus($new_status)) {
        $message = $action == 'publish' ? "Комикс опубликован!" : "Комикс перемещен в черновики";
    } else {
        $message = "Ошибка изменения статуса";
    }
}

header("Location: my_comics.php?message=" . urlencode($message));
exit();
