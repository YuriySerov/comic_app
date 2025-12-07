<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit();
}

require_once '../app/config/database.php';
require_once '../app/models/Chapter.php';
require_once '../app/models/ComicPage.php';

$database = new Database();
$db = $database->getConnection();

$chapter = new Chapter($db);
$comic_page = new ComicPage($db);

$chapter_id = isset($_GET['chapter_id']) ? $_GET['chapter_id'] : die('ID главы не указан');
$chapter->id = $chapter_id;
$chapter_data = $chapter->readOne();

if ($chapter_data['author_id'] != $_SESSION['user_id'] && $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';

if (isset($_POST['add_page'])) {
    $comic_page->chapter_id = $chapter_id;
    $comic_page->page_number = $comic_page->getNextPageNumber($chapter_id);

    if (isset($_FILES['page_image']) && $_FILES['page_image']['error'] == 0) {
        $image_file = $_FILES['page_image'];
        $image_extension = pathinfo($image_file['name'], PATHINFO_EXTENSION);
        $image_new_name = uniqid() . '.' . $image_extension;
        $image_path = 'uploads/comics/pages/' . $image_new_name;

        if (move_uploaded_file($image_file['tmp_name'], $image_path)) {
            $comic_page->image_url = $image_new_name;
            $comic_page->content = '';
            $comic_page->elements = '[]';

            if ($comic_page->create()) {
                $success = "Страница успешно добавлена!";
            } else {
                $error = "Ошибка добавления страницы";
            }
        } else {
            $error = "Ошибка загрузки изображения";
        }
    } else {
        $error = "Изображение страницы обязательно";
    }
}

$pages = $comic_page->readByChapter($chapter_id);
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактирование главы - ComicHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-10 mx-auto">

                <div class="card mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3><?php echo htmlspecialchars($chapter_data['comic_title']); ?></h3>
                                <h4>Глава <?php echo $chapter_data['chapter_number']; ?>: <?php echo htmlspecialchars($chapter_data['title']); ?></h4>
                                <p class="text-muted"><?php echo count($pages); ?> страниц</p>
                            </div>
                            <div class="btn-group">
                                <a href="edit_comic.php?id=<?php echo $chapter_data['comic_id']; ?>"
                                    class="btn btn-outline-secondary">Назад к комиксу</a>
                                <a href="read.php?chapter_id=<?php echo $chapter_id; ?>"
                                    class="btn btn-primary">Просмотр главы</a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Страницы главы</h5>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPageModal">
                            + Добавить страницу
                        </button>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>

                        <?php if (empty($pages)): ?>
                            <p class="text-muted">В этой главе пока нет страниц. Добавьте первую страницу!</p>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($pages as $page): ?>
                                    <div class="col-md-4 mb-3">
                                        <div class="card">
                                            <img src="uploads/comics/pages/<?php echo $page['image_url']; ?>"
                                                class="card-img-top"
                                                alt="Страница <?php echo $page['page_number']; ?>"
                                                style="height: 200px; object-fit: cover;">
                                            <div class="card-body text-center">
                                                <h6>Страница <?php echo $page['page_number']; ?></h6>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="edit_page.php?page_id=<?php echo $page['id']; ?>"
                                                        class="btn btn-outline-primary">Редактировать</a>
                                                    <a href="uploads/comics/pages/<?php echo $page['image_url']; ?>"
                                                        target="_blank" class="btn btn-outline-secondary">Просмотр</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addPageModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Добавить страницу</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="page_image" class="form-label">Изображение страницы</label>
                            <input type="file" class="form-control" id="page_image" name="page_image"
                                accept="image/*" required>
                            <div class="form-text">Рекомендуемый формат: JPEG, PNG. Максимальный размер: 5MB</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" name="add_page" class="btn btn-primary">Добавить страницу</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>