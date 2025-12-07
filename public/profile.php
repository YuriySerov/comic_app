<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once '../app/config/database.php';
require_once '../app/models/User.php';
require_once '../app/models/Comic.php';
require_once '../app/models/Like.php';
require_once '../app/models/Bookmark.php';

$database = new Database();
$db = $database->getConnection();

$user = new User($db);
$comic = new Comic($db);
$like = new Like($db);
$bookmark = new Bookmark($db);

$user->id = $_SESSION['user_id'];
$user_data = $user->readOne();

$error = '';
$success = '';

if ($_POST && isset($_POST['update_profile'])) {
    $user->id = $_SESSION['user_id'];
    $user->username = $_POST['username'];

    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        $avatar_file = $_FILES['avatar'];
        $avatar_extension = pathinfo($avatar_file['name'], PATHINFO_EXTENSION);
        $avatar_new_name = uniqid() . '.' . $avatar_extension;
        $avatar_path = 'uploads/avatars/' . $avatar_new_name;

        if (move_uploaded_file($avatar_file['tmp_name'], $avatar_path)) {
            $user->avatar = $avatar_new_name;
            $_SESSION['avatar'] = $avatar_new_name;
        }
    }

    if ($user->updateProfile()) {
        $_SESSION['username'] = $user->username;
        $success = "Профиль успешно обновлен!";
        $user_data = $user->readOne();
    } else {
        $error = "Ошибка обновления профиля";
    }
}

$user_comics = $comic->getComicsByAuthor($_SESSION['user_id']);

$user_likes = $like->getUserLikes($_SESSION['user_id']);

$user_bookmarks = $bookmark->getUserBookmarks($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль - ComicHub</title>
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

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        .nav-pills .nav-link.active {
            background-color: #0d6efd;
        }

        .stats-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: #0d6efd;
        }
    </style>
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-4">
                <div class="card shadow">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <?php if ($user_data['avatar']): ?>
                                <img src="uploads/avatars/<?php echo $user_data['avatar']; ?>"
                                    class="rounded-circle border" width="150" height="150" style="object-fit: cover;">
                            <?php else: ?>
                                <div class="rounded-circle bg-secondary d-inline-flex align-items-center justify-content-center text-white border"
                                    style="width: 150px; height: 150px; font-size: 48px;">
                                    <?php echo strtoupper(substr($user_data['username'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <h4><?php echo htmlspecialchars($user_data['username']); ?></h4>
                        <p class="text-muted">
                            <i class="fas fa-user me-1"></i>
                            <?php echo ucfirst($user_data['role']); ?>
                        </p>

                        <div class="row text-center mt-3">
                            <div class="col-4">
                                <div class="stats-number"><?php echo count($user_comics); ?></div>
                                <small class="text-muted">
                                    <i class="fas fa-book me-1"></i>Комиксы
                                </small>
                            </div>
                            <div class="col-4">
                                <div class="stats-number"><?php echo count($user_likes); ?></div>
                                <small class="text-muted">
                                    <i class="fas fa-heart me-1"></i>Лайки
                                </small>
                            </div>
                            <div class="col-4">
                                <div class="stats-number"><?php echo count($user_bookmarks); ?></div>
                                <small class="text-muted">
                                    <i class="fas fa-bookmark me-1"></i>Закладки
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-3 shadow">
                    <div class="card-body">
                        <ul class="nav nav-pills flex-column">
                            <li class="nav-item">
                                <a class="nav-link active" href="#profile" data-bs-toggle="tab">
                                    <i class="fas fa-user me-2"></i>Профиль
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#comics" data-bs-toggle="tab">
                                    <i class="fas fa-book me-2"></i>Мои комиксы
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#likes" data-bs-toggle="tab">
                                    <i class="fas fa-heart me-2"></i>Понравилось
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#bookmarks" data-bs-toggle="tab">
                                    <i class="fas fa-bookmark me-2"></i>Закладки
                                </a>
                            </li>
                            <?php if ($_SESSION['role'] == 'user'): ?>
                                <li class="nav-item">
                                    <a class="nav-link" href="create_comic.php">
                                        <i class="fas fa-plus me-2"></i>Создать комикс
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="profile">
                        <div class="card shadow">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Редактирование профиля</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($error): ?>
                                    <div class="alert alert-danger">
                                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if ($success): ?>
                                    <div class="alert alert-success">
                                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                                    </div>
                                <?php endif; ?>

                                <form method="post" enctype="multipart/form-data">
                                    <input type="hidden" name="update_profile" value="1">

                                    <div class="mb-3">
                                        <label for="username" class="form-label">
                                            <i class="fas fa-user me-1"></i>Имя пользователя
                                        </label>
                                        <input type="text" class="form-control" id="username" name="username"
                                            value="<?php echo htmlspecialchars($user_data['username']); ?>" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="email" class="form-label">
                                            <i class="fas fa-envelope me-1"></i>Email
                                        </label>
                                        <input type="email" class="form-control" id="email"
                                            value="<?php echo htmlspecialchars($user_data['email']); ?>" disabled>
                                        <small class="form-text text-muted">
                                            <i class="fas fa-info-circle me-1"></i>Email нельзя изменить
                                        </small>
                                    </div>

                                    <div class="mb-3">
                                        <label for="avatar" class="form-label">
                                            <i class="fas fa-camera me-1"></i>Аватар
                                        </label>
                                        <input type="file" class="form-control" id="avatar" name="avatar" accept="image/*">
                                        <small class="form-text text-muted">
                                            Рекомендуемый размер: 150x150px. Форматы: JPG, PNG, GIF
                                        </small>
                                    </div>

                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Сохранить изменения
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="comics">
                        <div class="card shadow">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-book me-2"></i>Мои комиксы</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($user_comics)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-book fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">У вас пока нет комиксов</p>
                                        <?php if ($_SESSION['role'] == 'user'): ?>
                                            <a href="create_comic.php" class="btn btn-primary">
                                                <i class="fas fa-plus me-1"></i>Создать первый комикс
                                            </a>
                                        <?php else: ?>
                                            <p class="text-muted">Станьте автором, чтобы создавать комиксы!</p>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="row">
                                        <?php foreach ($user_comics as $user_comic): ?>
                                            <div class="col-md-6 mb-3">
                                                <div class="card h-100 comic-card">
                                                    <img src="uploads/comics/covers/<?php echo $user_comic['cover_image']; ?>"
                                                        class="card-img-top" style="height: 200px; object-fit: cover;"
                                                        alt="<?php echo htmlspecialchars($user_comic['title']); ?>"
                                                        onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjhmOWZhIi8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCwgc2Fucy1zZXJpZiIgZm9udC1zaXplPSIxNCIgZmlsbD0iIzk5OSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPsOXIOizg+e+juWbvuWDjzwvdGV4dD48L3N2Zz4='">
                                                    <div class="card-body">
                                                        <h6 class="card-title">
                                                            <i class="fas fa-book me-1 text-primary"></i>
                                                            <?php echo htmlspecialchars($user_comic['title']); ?>
                                                        </h6>
                                                        <p class="card-text small text-muted">
                                                            <i class="fas fa-<?php echo $user_comic['status'] == 'published' ? 'globe' : 'edit'; ?> me-1"></i>
                                                            Статус: <?php echo $user_comic['status'] == 'published' ? 'Опубликован' : 'Черновик'; ?>
                                                        </p>
                                                        <div class="d-flex gap-2">
                                                            <a href="comic.php?id=<?php echo $user_comic['id']; ?>"
                                                                class="btn btn-sm btn-primary">
                                                                <i class="fas fa-eye me-1"></i>Просмотр
                                                            </a>
                                                            <a href="edit_comic.php?id=<?php echo $user_comic['id']; ?>"
                                                                class="btn btn-sm btn-outline-secondary">
                                                                <i class="fas fa-edit me-1"></i>Редактировать
                                                            </a>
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

                    <div class="tab-pane fade" id="likes">
                        <div class="card shadow">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-heart me-2"></i>Понравившиеся комиксы</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($user_likes)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-heart fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">Вы еще не лайкнули ни одного комикса</p>
                                    </div>
                                <?php else: ?>
                                    <div class="row">
                                        <?php foreach ($user_likes as $liked_comic): ?>
                                            <div class="col-md-6 mb-3">
                                                <div class="card h-100 comic-card">
                                                    <img src="uploads/comics/covers/<?php echo $liked_comic['cover_image']; ?>"
                                                        class="card-img-top" style="height: 200px; object-fit: cover;"
                                                        alt="<?php echo htmlspecialchars($liked_comic['title']); ?>"
                                                        onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjhmOWZhIi8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCwgc2Fucy1zZXJpZiIgZm9udC1zaXplPSIxNCIgZmlsbD0iIzk5OSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPsOXIOizg+e+juWbvuWDjzwvdGV4dD48L3N2Zz4='">
                                                    <div class="card-body">
                                                        <h6 class="card-title"><?php echo htmlspecialchars($liked_comic['title']); ?></h6>
                                                        <p class="card-text small"><?php echo htmlspecialchars(substr($liked_comic['description'], 0, 100)); ?>...</p>
                                                        <a href="comic.php?id=<?php echo $liked_comic['comic_id']; ?>"
                                                            class="btn btn-sm btn-primary">
                                                            <i class="fas fa-book-open me-1"></i>Читать
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="bookmarks">
                        <div class="card shadow">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-bookmark me-2"></i>Мои закладки</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($user_bookmarks)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-bookmark fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">У вас пока нет закладок</p>
                                    </div>
                                <?php else: ?>
                                    <div class="row">
                                        <?php foreach ($user_bookmarks as $bookmark_item): ?>
                                            <div class="col-md-6 mb-3">
                                                <div class="card h-100 comic-card">
                                                    <div class="row g-0 h-100">
                                                        <div class="col-md-4">
                                                            <img src="uploads/comics/covers/<?php echo $bookmark_item['cover_image']; ?>"
                                                                class="img-fluid rounded-start h-100 w-100"
                                                                style="object-fit: cover;"
                                                                alt="<?php echo htmlspecialchars($bookmark_item['comic_title']); ?>"
                                                                onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTUwIiBoZWlnaHQ9IjE1MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjhmOWZhIi8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCwgc2Fucy1zZXJpZiIgZm9udC1zaXplPSIxMiIgZmlsbD0iIzk5OSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPsOXIOizg+e+juWbvuWDjzwvdGV4dD48L3N2Zz4='">
                                                        </div>
                                                        <div class="col-md-8">
                                                            <div class="card-body d-flex flex-column h-100">
                                                                <h6 class="card-title"><?php echo htmlspecialchars($bookmark_item['comic_title']); ?></h6>
                                                                <p class="card-text small mb-1">
                                                                    <strong>
                                                                        <i class="fas fa-flag me-1"></i>
                                                                        Глава <?php echo $bookmark_item['chapter_number']; ?>:
                                                                    </strong><br>
                                                                    <?php echo htmlspecialchars($bookmark_item['chapter_title']); ?>
                                                                </p>
                                                                <p class="card-text small text-muted mb-2">
                                                                    <i class="fas fa-file me-1"></i>
                                                                    Страница: <?php echo $bookmark_item['page_number']; ?>
                                                                </p>
                                                                <div class="mt-auto">
                                                                    <a href="read.php?chapter_id=<?php echo $bookmark_item['chapter_id']; ?>&page=<?php echo $bookmark_item['page_number']; ?>"
                                                                        class="btn btn-primary btn-sm">
                                                                        <i class="fas fa-play me-1"></i>Продолжить чтение
                                                                    </a>
                                                                    <a href="comic.php?id=<?php echo $bookmark_item['comic_id']; ?>"
                                                                        class="btn btn-outline-secondary btn-sm">
                                                                        <i class="fas fa-book me-1"></i>К комиксу
                                                                    </a>
                                                                </div>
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
                </div>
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
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const tab = urlParams.get('tab');
            if (tab) {
                const triggerEl = document.querySelector(`[href="#${tab}"]`);
                if (triggerEl) {
                    new bootstrap.Tab(triggerEl).show();
                }
            }
        });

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