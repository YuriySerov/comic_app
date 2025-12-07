<?php
session_start();
require_once '../app/config/database.php';
require_once '../app/models/Comic.php';
require_once '../app/models/Chapter.php';

$database = new Database();
$db = $database->getConnection();

$comic = new Comic($db);
$chapter = new Chapter($db);

$comic_id = isset($_GET['id']) ? $_GET['id'] : die('ID комикса не указан');
$comic->id = $comic_id;

if (isset($_SESSION['user_id']) && ($_SESSION['role'] == 'user' || $_SESSION['role'] == 'admin')) {
    $comic_data = $comic->readOneForAuthor();
} else {
    $comic_data = $comic->readOne();
}

if (!$comic_data) {
    header("Location: index.php");
    exit();
}

$chapters = [];
try {
    $chapters_stmt = $chapter->readByComic($comic_id);
    $chapters = $chapters_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Ошибка загрузки глав: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($comic_data['title']); ?> - ComicHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <img src="uploads/comics/covers/<?php echo $comic_data['cover_image']; ?>"
                        class="card-img-top"
                        alt="<?php echo htmlspecialchars($comic_data['title']); ?>"
                        style="max-height: 400px; object-fit: cover;"
                        onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjI1MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjhmOWZhIi8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCwgc2Fucy1zZXJpZiIgZm9udC1zaXplPSIxNCIgZmlsbD0iIzk5OSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPsOXIOizg+e+juWbvuWDjzwvdGV4dD48L3N2Zz4='">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($comic_data['title']); ?></h5>
                        <p class="card-text text-muted">
                            Автор: <?php echo htmlspecialchars($comic_data['author_name']); ?>
                        </p>
                        <?php if (isset($_SESSION['user_id']) && ($_SESSION['role'] == 'user' || $_SESSION['role'] == 'admin')): ?>
                            <span class="badge bg-<?php echo $comic_data['status'] == 'published' ? 'success' : 'warning'; ?>">
                                <?php echo $comic_data['status'] == 'published' ? 'Опубликован' : 'Черновик'; ?>
                            </span>
                        <?php endif; ?>
                        <p class="card-text mt-2">
                            <?php echo nl2br(htmlspecialchars($comic_data['description'])); ?>
                        </p>
                        <div class="d-flex gap-2">
                            <?php if (!empty($chapters)): ?>
                                <a href="read.php?chapter_id=<?php echo $chapters[0]['id']; ?>"
                                    class="btn btn-primary">Начать чтение</a>
                            <?php endif; ?>
                            <a href="my_comics.php" class="btn btn-outline-secondary">Назад</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Главы</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($chapters)): ?>
                            <p class="text-muted">Главы пока не добавлены</p>
                        <?php else: ?>
                            <div class="list-group">
                                <?php foreach ($chapters as $chap): ?>
                                    <a href="read.php?chapter_id=<?php echo $chap['id']; ?>"
                                        class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong>Глава <?php echo $chap['chapter_number']; ?>:</strong>
                                            <?php echo htmlspecialchars($chap['title']); ?>
                                        </div>
                                        <span class="badge bg-primary rounded-pill">
                                            <?php echo $chap['page_count'] ?? 0; ?> стр.
                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>