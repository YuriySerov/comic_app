<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

require_once '../app/config/database.php';
require_once '../app/models/User.php';
require_once '../app/models/Comic.php';
require_once '../app/models/Comment.php';

$database = new Database();
$db = $database->getConnection();

$user = new User($db);
$comic = new Comic($db);
$comment = new Comment($db);

$total_users = $user->getTotalCount();
$total_comics = $comic->getTotalCount();
$total_comments = $comment->getTotalCount();
$recent_users = $user->getRecentUsers(5);
$recent_comics = $comic->getRecentComics(5);

$users = $user->getAllUsers();
$comics = $comic->getAllComics();
$all_comments = $comment->getAllComments();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $action = $_POST['action'];

        switch ($action) {
            case 'update_user_role':
                if (isset($_POST['user_id'], $_POST['role'])) {
                    $user->id = $_POST['user_id'];
                    $user->updateRole($_POST['role']);
                }
                break;

            case 'update_user_info':
                if (isset($_POST['user_id'], $_POST['username'], $_POST['email'])) {
                    $user->id = $_POST['user_id'];
                    $user->username = $_POST['username'];
                    $user->email = $_POST['email'];
                    $user->updateUserInfo();
                }
                break;

            case 'delete_user':
                if (isset($_POST['user_id'])) {
                    $user->deleteUser($_POST['user_id']);
                }
                break;

            case 'update_comic_status':
                if (isset($_POST['comic_id'], $_POST['status'])) {
                    $comic->id = $_POST['comic_id'];
                    $comic->updateStatus($_POST['status']);
                }
                break;

            case 'delete_comic':
                if (isset($_POST['comic_id'])) {
                    $comic->id = $_POST['comic_id'];
                    $comic->delete();
                }
                break;

            case 'update_comment':
                if (isset($_POST['comment_id'], $_POST['content'])) {
                    $comment->id = $_POST['comment_id'];
                    $comment->content = $_POST['content'];
                    $comment->updateComment();
                }
                break;

            case 'delete_comment':
                if (isset($_POST['comment_id'])) {
                    $comment->id = $_POST['comment_id'];
                    $comment->deleteComment();
                }
                break;
        }

        header("Location: admin.php");
        exit();
    } catch (Exception $e) {
        error_log("Admin action error: " . $e->getMessage());
        header("Location: admin.php?error=" . urlencode($e->getMessage()));
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель - ComicHub</title>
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

        .nav-pills .nav-link.active {
            background-color: #0d6efd;
        }

        .stats-card {
            border: none;
            border-radius: 15px;
            transition: all 0.3s ease;
        }

        .stats-card:hover {
            transform: scale(1.02);
        }

        .comment-content {
            max-height: 100px;
            overflow: hidden;
            position: relative;
        }

        .comment-content.expanded {
            max-height: none;
        }

        .read-more {
            position: absolute;
            bottom: 0;
            right: 0;
            background: linear-gradient(90deg, transparent, white 50%);
            padding-left: 20px;
            cursor: pointer;
            color: #0d6efd;
        }

        .user-form input {
            margin-bottom: 5px;
        }
    </style>
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-md-2">
                <div class="card shadow">
                    <div class="card-body">
                        <h6 class="card-title"><i class="fas fa-cog me-2"></i>Админ-панель</h6>
                        <ul class="nav nav-pills flex-column">
                            <li class="nav-item">
                                <a class="nav-link active" href="#dashboard" data-bs-toggle="tab">
                                    <i class="fas fa-tachometer-alt me-2"></i>Дашборд
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#users" data-bs-toggle="tab">
                                    <i class="fas fa-users me-2"></i>Пользователи
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#comics" data-bs-toggle="tab">
                                    <i class="fas fa-book me-2"></i>Комиксы
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#comments" data-bs-toggle="tab">
                                    <i class="fas fa-comments me-2"></i>Комментарии
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-md-10">
                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo htmlspecialchars($_GET['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo htmlspecialchars($_GET['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="dashboard">
                        <h2 class="mb-4"><i class="fas fa-tachometer-alt me-2"></i>Дашборд</h2>

                        <div class="row mb-4">
                            <div class="col-md-4">
                                <div class="card text-white bg-primary shadow stats-card">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <h4><?php echo $total_users; ?></h4>
                                                <p><i class="fas fa-users me-1"></i>Пользователей</p>
                                            </div>
                                            <div class="align-self-center">
                                                <i class="fas fa-users fa-2x"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card text-white bg-success shadow stats-card">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <h4><?php echo $total_comics; ?></h4>
                                                <p><i class="fas fa-book me-1"></i>Комиксов</p>
                                            </div>
                                            <div class="align-self-center">
                                                <i class="fas fa-book fa-2x"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card text-white bg-warning shadow stats-card">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <h4><?php echo $total_comments; ?></h4>
                                                <p><i class="fas fa-comments me-1"></i>Комментариев</p>
                                            </div>
                                            <div class="align-self-center">
                                                <i class="fas fa-comments fa-2x"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="card shadow">
                                    <div class="card-header bg-primary text-white">
                                        <h6 class="mb-0"><i class="fas fa-users me-2"></i>Последние пользователи</h6>
                                    </div>
                                    <div class="card-body">
                                        <?php if (empty($recent_users)): ?>
                                            <p class="text-muted">Нет пользователей</p>
                                        <?php else: ?>
                                            <?php foreach ($recent_users as $recent_user): ?>
                                                <div class="d-flex align-items-center mb-3">
                                                    <div class="flex-shrink-0">
                                                        <?php if (!empty($recent_user['avatar'])): ?>
                                                            <img src="uploads/avatars/<?php echo $recent_user['avatar']; ?>"
                                                                class="rounded-circle" width="40" height="40" style="object-fit: cover;">
                                                        <?php else: ?>
                                                            <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center text-white"
                                                                style="width: 40px; height: 40px;">
                                                                <?php echo strtoupper(substr($recent_user['username'], 0, 1)); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="flex-grow-1 ms-3">
                                                        <h6 class="mb-0"><?php echo htmlspecialchars($recent_user['username']); ?></h6>
                                                        <small class="text-muted">
                                                            <i class="fas fa-user me-1"></i>
                                                            <?php echo $recent_user['role'] == 'admin' ? 'Администратор' : 'Автор'; ?>
                                                        </small>
                                                    </div>
                                                    <div class="text-end">
                                                        <small class="text-muted">
                                                            <i class="fas fa-calendar me-1"></i><?php echo date('d.m.Y', strtotime($recent_user['created_at'])); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="card shadow">
                                    <div class="card-header bg-success text-white">
                                        <h6 class="mb-0"><i class="fas fa-book me-2"></i>Последние комиксы</h6>
                                    </div>
                                    <div class="card-body">
                                        <?php if (empty($recent_comics)): ?>
                                            <p class="text-muted">Нет комиксов</p>
                                        <?php else: ?>
                                            <?php foreach ($recent_comics as $recent_comic): ?>
                                                <div class="d-flex align-items-center mb-3">
                                                    <div class="flex-shrink-0">
                                                        <img src="uploads/comics/covers/<?php echo $recent_comic['cover_image']; ?>"
                                                            class="rounded" width="40" height="40" style="object-fit: cover;"
                                                            onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PHJlY3Qgd2lkdGg9IjEwMCUiIGhlaWdodD0iMTAwJSIgZmlsbD0iI2Y4ZjlmYSIvPjx0ZXh0IHg9IjUwJSIgeT0iNTAlIiBmb250LWZhbWlseT0iQXJpYWwsIHNhbnMtc2VyaWYiIGZvbnQtc2l6ZT0iOCIgZmlsbD0iIzk5OSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPsOXPC90ZXh0Pjwvc3ZnPg=='">
                                                    </div>
                                                    <div class="flex-grow-1 ms-3">
                                                        <h6 class="mb-0"><?php echo htmlspecialchars($recent_comic['title']); ?></h6>
                                                        <small class="text-muted">
                                                            <i class="fas fa-<?php echo $recent_comic['status'] == 'published' ? 'globe' : 'edit'; ?> me-1"></i>
                                                            <?php echo $recent_comic['status'] == 'published' ? 'Опубликован' : 'Черновик'; ?>
                                                        </small>
                                                    </div>
                                                    <div class="text-end">
                                                        <small class="text-muted">
                                                            <i class="fas fa-calendar me-1"></i><?php echo date('d.m.Y', strtotime($recent_comic['created_at'])); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="users">
                        <h2 class="mb-4"><i class="fas fa-users me-2"></i>Управление пользователями</h2>

                        <div class="card shadow">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Данные пользователя</th>
                                                <th>Роль</th>
                                                <th>Дата регистрации</th>
                                                <th>Действия</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($users)): ?>
                                                <tr>
                                                    <td colspan="6" class="text-center text-muted">Нет пользователей</td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($users as $user_item): ?>
                                                    <tr>
                                                        <td><?php echo $user_item['id']; ?></td>
                                                        <td>
                                                            <form method="post" class="user-form">
                                                                <input type="hidden" name="user_id" value="<?php echo $user_item['id']; ?>">
                                                                <input type="hidden" name="action" value="update_user_info">
                                                                <div class="mb-2">
                                                                    <input type="text" class="form-control form-control-sm" name="username"
                                                                        value="<?php echo htmlspecialchars($user_item['username']); ?>" required>
                                                                </div>
                                                                <div class="mb-2">
                                                                    <input type="email" class="form-control form-control-sm" name="email"
                                                                        value="<?php echo htmlspecialchars($user_item['email']); ?>" required>
                                                                </div>
                                                                <button type="submit" class="btn btn-success btn-sm w-100">
                                                                    <i class="fas fa-save me-1"></i>Сохранить
                                                                </button>
                                                            </form>
                                                        </td>
                                                        <td>
                                                            <form method="post" class="d-inline">
                                                                <input type="hidden" name="user_id" value="<?php echo $user_item['id']; ?>">
                                                                <input type="hidden" name="action" value="update_user_role">
                                                                <select name="role" class="form-select form-select-sm" onchange="this.form.submit()">
                                                                    <option value="user" <?php echo $user_item['role'] == 'user' ? 'selected' : ''; ?>>Автор</option>
                                                                    <option value="admin" <?php echo $user_item['role'] == 'admin' ? 'selected' : ''; ?>>Админ</option>
                                                                </select>
                                                            </form>
                                                        </td>
                                                        <td>
                                                            <i class="fas fa-calendar me-1 text-muted"></i>
                                                            <?php echo date('d.m.Y H:i', strtotime($user_item['created_at'])); ?>
                                                        </td>
                                                        <td>
                                                            <form method="post" class="d-inline">
                                                                <input type="hidden" name="user_id" value="<?php echo $user_item['id']; ?>">
                                                                <input type="hidden" name="action" value="delete_user">
                                                                <button type="submit" class="btn btn-danger btn-sm"
                                                                    onclick="return confirm('Удалить пользователя <?php echo htmlspecialchars($user_item['username']); ?>?')">
                                                                    <i class="fas fa-trash me-1"></i>Удалить
                                                                </button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="comics">
                        <h2 class="mb-4"><i class="fas fa-book me-2"></i>Управление комиксами</h2>

                        <div class="card shadow">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Обложка</th>
                                                <th>Название</th>
                                                <th>Автор</th>
                                                <th>Статус</th>
                                                <th>Дата создания</th>
                                                <th>Действия</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($comics)): ?>
                                                <tr>
                                                    <td colspan="7" class="text-center text-muted">Нет комиксов</td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($comics as $comic_item): ?>
                                                    <tr>
                                                        <td><?php echo $comic_item['id']; ?></td>
                                                        <td>
                                                            <img src="uploads/comics/covers/<?php echo $comic_item['cover_image']; ?>"
                                                                width="50" height="50" style="object-fit: cover;" class="rounded"
                                                                onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNTAiIGhlaWdodD0iNTAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PHJlY3Qgd2lkdGg9IjEwMCUiIGhlaWdodD0iMTAwJSIgZmlsbD0iI2Y4ZjlmYSIvPjx0ZXh0IHg9IjUwJSIgeT0iNTAlIiBmb250LWZhbWlseT0iQXJpYWwsIHNhbnMtc2VyaWYiIGZvbnQtc2l6ZT0iOCIgZmlsbD0iIzk5OSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPsOXPC90ZXh0Pjwvc3ZnPg=='">
                                                        </td>
                                                        <td><?php echo htmlspecialchars($comic_item['title']); ?></td>
                                                        <td><?php echo htmlspecialchars($comic_item['author_name']); ?></td>
                                                        <td>
                                                            <form method="post" class="d-inline">
                                                                <input type="hidden" name="comic_id" value="<?php echo $comic_item['id']; ?>">
                                                                <input type="hidden" name="action" value="update_comic_status">
                                                                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                                    <option value="draft" <?php echo $comic_item['status'] == 'draft' ? 'selected' : ''; ?>>Черновик</option>
                                                                    <option value="published" <?php echo $comic_item['status'] == 'published' ? 'selected' : ''; ?>>Опубликован</option>
                                                                </select>
                                                            </form>
                                                        </td>
                                                        <td>
                                                            <i class="fas fa-calendar me-1 text-muted"></i>
                                                            <?php echo date('d.m.Y H:i', strtotime($comic_item['created_at'])); ?>
                                                        </td>
                                                        <td>
                                                            <div class="btn-group">
                                                                <a href="comic.php?id=<?php echo $comic_item['id']; ?>"
                                                                    class="btn btn-primary btn-sm">
                                                                    <i class="fas fa-eye me-1"></i>Просмотр
                                                                </a>
                                                                <form method="post" class="d-inline">
                                                                    <input type="hidden" name="comic_id" value="<?php echo $comic_item['id']; ?>">
                                                                    <input type="hidden" name="action" value="delete_comic">
                                                                    <button type="submit" class="btn btn-danger btn-sm"
                                                                        onclick="return confirm('Удалить комикс &quot;<?php echo htmlspecialchars($comic_item['title']); ?>&quot;?')">
                                                                        <i class="fas fa-trash me-1"></i>Удалить
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="comments">
                        <h2 class="mb-4"><i class="fas fa-comments me-2"></i>Управление комментариями</h2>

                        <div class="card shadow">
                            <div class="card-body">
                                <?php if (empty($all_comments)): ?>
                                    <p class="text-muted text-center">Нет комментариев</p>
                                <?php else: ?>
                                    <div class="row">
                                        <?php foreach ($all_comments as $comment_item): ?>
                                            <div class="col-md-6 mb-3">
                                                <div class="card">
                                                    <div class="card-body">
                                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                                            <div>
                                                                <h6 class="mb-1">
                                                                    <i class="fas fa-user me-1"></i>
                                                                    <?php echo htmlspecialchars($comment_item['username']); ?>
                                                                </h6>
                                                                <small class="text-muted">
                                                                    Комикс: <?php echo htmlspecialchars($comment_item['comic_title']); ?>
                                                                </small>
                                                            </div>
                                                            <small class="text-muted">
                                                                <?php echo date('d.m.Y H:i', strtotime($comment_item['created_at'])); ?>
                                                            </small>
                                                        </div>

                                                        <div class="comment-content mb-3" id="comment-<?php echo $comment_item['id']; ?>">
                                                            <?php echo nl2br(htmlspecialchars($comment_item['content'])); ?>
                                                            <?php if (strlen($comment_item['content']) > 150): ?>
                                                                <span class="read-more" onclick="toggleComment(<?php echo $comment_item['id']; ?>)">
                                                                    ...читать далее
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>

                                                        <div class="d-flex gap-2">
                                                            <button class="btn btn-sm btn-outline-primary"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#editCommentModal"
                                                                data-comment-id="<?php echo $comment_item['id']; ?>"
                                                                data-comment-content="<?php echo htmlspecialchars($comment_item['content']); ?>">
                                                                <i class="fas fa-edit me-1"></i>Редактировать
                                                            </button>

                                                            <form method="post" class="d-inline">
                                                                <input type="hidden" name="comment_id" value="<?php echo $comment_item['id']; ?>">
                                                                <input type="hidden" name="action" value="delete_comment">
                                                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                                                    onclick="return confirm('Удалить комментарий?')">
                                                                    <i class="fas fa-trash me-1"></i>Удалить
                                                                </button>
                                                            </form>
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

    <div class="modal fade" id="editCommentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Редактирование комментария</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post">
                    <div class="modal-body">
                        <input type="hidden" name="comment_id" id="editCommentId">
                        <input type="hidden" name="action" value="update_comment">
                        <div class="mb-3">
                            <label for="editCommentContent" class="form-label">Текст комментария</label>
                            <textarea class="form-control" id="editCommentContent" name="content" rows="5" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleComment(commentId) {
            const commentElement = document.getElementById('comment-' + commentId);
            const readMoreSpan = commentElement.querySelector('.read-more');

            if (commentElement.classList.contains('expanded')) {
                commentElement.classList.remove('expanded');
                readMoreSpan.textContent = '...читать далее';
            } else {
                commentElement.classList.add('expanded');
                readMoreSpan.textContent = ' свернуть';
            }
        }

        const editCommentModal = document.getElementById('editCommentModal');
        if (editCommentModal) {
            editCommentModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const commentId = button.getAttribute('data-comment-id');
                const commentContent = button.getAttribute('data-comment-content');

                document.getElementById('editCommentId').value = commentId;
                document.getElementById('editCommentContent').value = commentContent;
            });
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