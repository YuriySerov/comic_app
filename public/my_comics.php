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

$message = isset($_GET['message']) ? $_GET['message'] : '';

$user_comics = [];
try {
    $user_comics = $comic->getComicsByAuthor($_SESSION['user_id']);
} catch (Exception $e) {
    $error = "Ошибка загрузки комиксов: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мои комиксы - ComicHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .comic-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .comic-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .status-badge {
            font-size: 0.8em;
        }

        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }
    </style>
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1><i class="fas fa-book-open me-2"></i>Мои комиксы</h1>
                    <a href="create_comic.php" class="btn btn-success">
                        <i class="fas fa-plus me-1"></i>Создать комикс
                    </a>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        <i class="fas fa-info-circle me-2"></i><?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($user_comics)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-book fa-4x text-muted mb-3"></i>
                        <h3 class="text-muted">У вас пока нет комиксов</h3>
                        <p class="text-muted">Создайте свой первый комикс!</p>
                        <a href="create_comic.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-plus me-1"></i>Создать первый комикс
                        </a>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($user_comics as $comic_item): ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card h-100 comic-card">
                                    <?php if (!empty($comic_item['cover_image'])): ?>
                                        <img src="uploads/comics/covers/<?php echo $comic_item['cover_image']; ?>"
                                            class="card-img-top"
                                            alt="<?php echo htmlspecialchars($comic_item['title']); ?>"
                                            style="height: 250px; object-fit: cover;"
                                            onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjI1MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjhmOWZhIi8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCwgc2Fucy1zZXJpZiIgZm9udC1zaXplPSIxNCIgZmlsbD0iIzk5OSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPsOXIOizg+e+juWbvuWDjzwvdGV4dD48L3N2Zz4='">
                                    <?php else: ?>
                                        <div class="card-img-top d-flex align-items-center justify-content-center bg-light"
                                            style="height: 250px;">
                                            <i class="fas fa-image fa-3x text-muted"></i>
                                        </div>
                                    <?php endif; ?>

                                    <div class="card-body d-flex flex-column">
                                        <h5 class="card-title">
                                            <i class="fas fa-book me-1 text-primary"></i>
                                            <?php echo htmlspecialchars($comic_item['title']); ?>
                                        </h5>
                                        <p class="card-text flex-grow-1">
                                            <?php
                                            if (!empty($comic_item['description'])) {
                                                echo nl2br(htmlspecialchars(substr($comic_item['description'], 0, 100)));
                                                if (strlen($comic_item['description']) > 100) echo '...';
                                            } else {
                                                echo '<span class="text-muted"><i class="fas fa-align-left me-1"></i>Описание отсутствует</span>';
                                            }
                                            ?>
                                        </p>

                                        <div class="mt-auto">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="badge status-badge bg-<?php
                                                                                    echo $comic_item['status'] == 'published' ? 'success' : ($comic_item['status'] == 'draft' ? 'warning' : 'secondary');
                                                                                    ?>">
                                                    <i class="fas fa-<?php echo $comic_item['status'] == 'published' ? 'globe' : ($comic_item['status'] == 'draft' ? 'edit' : 'archive'); ?> me-1"></i>
                                                    <?php
                                                    echo $comic_item['status'] == 'published' ? 'Опубликован' : ($comic_item['status'] == 'draft' ? 'Черновик' : 'Архив');
                                                    ?>
                                                </span>
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    <?php echo date('d.m.Y', strtotime($comic_item['created_at'])); ?>
                                                </small>
                                            </div>

                                            <div class="btn-group w-100 mb-2">
                                                <a href="comic.php?id=<?php echo $comic_item['id']; ?>"
                                                    class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-eye me-1"></i>Просмотр
                                                </a>
                                                <a href="edit_comic.php?id=<?php echo $comic_item['id']; ?>"
                                                    class="btn btn-outline-secondary btn-sm">
                                                    <i class="fas fa-edit me-1"></i>Редактировать
                                                </a>
                                            </div>

                                            <div class="btn-group w-100">
                                                <?php if ($comic_item['status'] == 'draft'): ?>
                                                    <a href="publish_comic.php?id=<?php echo $comic_item['id']; ?>&action=publish"
                                                        class="btn btn-success btn-sm"
                                                        onclick="return confirm('Опубликовать комикс? Он станет доступен всем пользователям.')">
                                                        <i class="fas fa-globe me-1"></i>Опубликовать
                                                    </a>
                                                <?php elseif ($comic_item['status'] == 'published'): ?>
                                                    <a href="publish_comic.php?id=<?php echo $comic_item['id']; ?>&action=unpublish"
                                                        class="btn btn-warning btn-sm"
                                                        onclick="return confirm('Переместить в черновики? Комикс станет недоступен для просмотра.')">
                                                        <i class="fas fa-edit me-1"></i>В черновики
                                                    </a>
                                                <?php endif; ?>

                                                <button type="button"
                                                    class="btn btn-danger btn-sm"
                                                    onclick="confirmDelete(<?php echo $comic_item['id']; ?>, '<?php echo htmlspecialchars($comic_item['title']); ?>')">
                                                    <i class="fas fa-trash me-1"></i>Удалить
                                                </button>
                                            </div>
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

    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container text-center">
            <p>&copy; 2025 ComicHub. Все права защищены.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmDelete(comicId, comicTitle) {
            if (confirm('Вы уверены, что хотите удалить комикс "' + comicTitle + '"? Это действие нельзя отменить.')) {
                window.location.href = 'publish_comic.php?id=' + comicId + '&action=delete';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
    </script>
</body>

</html>