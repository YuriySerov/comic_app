<?php
session_start();
require_once '../app/config/database.php';
require_once '../app/models/Comic.php';
require_once '../app/models/Chapter.php';
require_once '../app/models/Like.php';
require_once '../app/models/Bookmark.php';
require_once '../app/models/Comment.php';

$database = new Database();
$db = $database->getConnection();

$comic = new Comic($db);
$chapter = new Chapter($db);
$like = new Like($db);
$bookmark = new Bookmark($db);
$comment = new Comment($db);

$comic_id = isset($_GET['id']) ? $_GET['id'] : die('ID комикса не указан');
$comic->id = $comic_id;
$comic_data = $comic->readOne();

if (!$comic_data) {
    header("Location: index.php");
    exit();
}

$like_count = $like->getLikeCount($comic_id);
$comments_data = $comment->readByComic($comic_id);
$comment_tree = $comment->buildCommentTree($comments_data);

$user_liked = false;
$user_bookmarked = false;
if (isset($_SESSION['user_id'])) {
    $like->user_id = $_SESSION['user_id'];
    $like->comic_id = $comic_id;
    $user_liked = $like->checkLike();

    $bookmark->user_id = $_SESSION['user_id'];
    $bookmark->comic_id = $comic_id;
    $user_bookmarked = $bookmark->checkBookmark();
}

if (isset($_POST['action']) && $_POST['action'] == 'toggle_like' && isset($_SESSION['user_id'])) {
    if ($user_liked) {
        $like->removeLike();
    } else {
        $like->addLike();
    }
    header("Location: comic.php?id=" . $comic_id);
    exit();
}

if (isset($_POST['action']) && $_POST['action'] == 'toggle_bookmark' && isset($_SESSION['user_id'])) {
    if ($user_bookmarked) {
        $bookmark->removeBookmark();
    } else {
        $bookmark->addBookmark();
    }
    header("Location: comic.php?id=" . $comic_id);
    exit();
}

if (isset($_POST['action']) && $_POST['action'] == 'add_comment' && isset($_SESSION['user_id'])) {
    $comment->user_id = $_SESSION['user_id'];
    $comment->comic_id = $comic_id;
    $comment->content = $_POST['content'];
    $comment->parent_id = $_POST['parent_id'] ?? null;
    $comment->depth = $_POST['depth'] ?? 0;

    if ($comment->create()) {
        header("Location: comic.php?id=" . $comic_id);
        exit();
    }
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .action-buttons .btn {
            margin-right: 10px;
            margin-bottom: 10px;
        }

        .comment {
            border-left: 3px solid #007bff;
            padding-left: 15px;
            margin-bottom: 15px;
        }

        .comment-reply {
            margin-left: 30px;
            border-left-color: #6c757d;
        }

        .comment-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .stats-bar {
            background: #e9ecef;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
    </style>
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
                        <p class="card-text">
                            <?php echo nl2br(htmlspecialchars($comic_data['description'])); ?>
                        </p>

                        <div class="action-buttons">
                            <?php if (!empty($chapters)): ?>
                                <a href="read.php?chapter_id=<?php echo $chapters[0]['id']; ?>"
                                    class="btn btn-primary">
                                    <i class="fas fa-play"></i> Начать чтение
                                </a>
                            <?php endif; ?>

                            <?php if (isset($_SESSION['user_id'])): ?>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="action" value="toggle_like">
                                    <button type="submit" class="btn <?php echo $user_liked ? 'btn-danger' : 'btn-outline-danger'; ?>">
                                        <i class="fas fa-heart"></i>
                                        <?php echo $user_liked ? 'Убрать лайк' : 'Лайк'; ?>
                                        (<?php echo $like_count; ?>)
                                    </button>
                                </form>

                                <form method="post" class="d-inline">
                                    <input type="hidden" name="action" value="toggle_bookmark">
                                    <button type="submit" class="btn <?php echo $user_bookmarked ? 'btn-warning' : 'btn-outline-warning'; ?>">
                                        <i class="fas fa-bookmark"></i>
                                        <?php echo $user_bookmarked ? 'Убрать закладку' : 'В закладки'; ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-outline-secondary">Войдите чтобы лайкать</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>

            <div class="col-md-8">
                <div class="stats-bar">
                    <div class="row text-center">
                        <div class="col-4">
                            <h5><?php echo count($chapters); ?></h5>
                            <small class="text-muted">Глав</small>
                        </div>
                        <div class="col-4">
                            <h5><?php echo $like_count; ?></h5>
                            <small class="text-muted">Лайков</small>
                        </div>
                        <div class="col-4">
                            <h5><?php echo count($comments_data); ?></h5>
                            <small class="text-muted">Комментариев</small>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list"></i> Главы</h5>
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

                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-comments"></i> Комментарии (<?php echo count($comments_data); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <div class="comment-form">
                                <form method="post">
                                    <input type="hidden" name="action" value="add_comment">
                                    <div class="mb-3">
                                        <label for="content" class="form-label">Добавить комментарий</label>
                                        <textarea class="form-control" id="content" name="content" rows="3"
                                            placeholder="Напишите ваш комментарий..." required></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Отправить</button>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <a href="login.php" class="alert-link">Войдите</a>, чтобы оставлять комментарии
                            </div>
                        <?php endif; ?>

                        <div class="comments-list">
                            <?php if (empty($comment_tree)): ?>
                                <p class="text-muted">Пока нет комментариев. Будьте первым!</p>
                            <?php else: ?>
                                <?php function renderComments($comments, $depth = 0)
                                { ?>
                                    <?php foreach ($comments as $comment): ?>
                                        <div class="comment <?php echo $depth > 0 ? 'comment-reply' : ''; ?>"
                                            style="margin-left: <?php echo $depth * 30; ?>px;">
                                            <div class="d-flex align-items-center mb-2">
                                                <?php if ($comment['avatar']): ?>
                                                    <img src="uploads/avatars/<?php echo $comment['avatar']; ?>"
                                                        class="rounded-circle me-2" width="32" height="32"
                                                        style="object-fit: cover;">
                                                <?php else: ?>
                                                    <div class="rounded-circle bg-secondary d-flex align-items-center justify-content-center text-white me-2"
                                                        style="width: 32px; height: 32px; font-size: 14px;">
                                                        <?php echo strtoupper(substr($comment['username'], 0, 1)); ?>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($comment['username']); ?></strong>
                                                    <small class="text-muted ms-2">
                                                        <?php echo date('d.m.Y H:i', strtotime($comment['created_at'])); ?>
                                                    </small>
                                                </div>
                                            </div>
                                            <p class="mb-2"><?php echo nl2br(htmlspecialchars($comment['content'])); ?></p>

                                            <?php if (isset($_SESSION['user_id'])): ?>
                                                <button class="btn btn-sm btn-outline-secondary reply-btn"
                                                    data-comment-id="<?php echo $comment['id']; ?>"
                                                    data-username="<?php echo htmlspecialchars($comment['username']); ?>">
                                                    <i class="fas fa-reply"></i> Ответить
                                                </button>
                                            <?php endif; ?>

                                            <div class="reply-form mt-2" id="reply-form-<?php echo $comment['id']; ?>" style="display: none;">
                                                <form method="post">
                                                    <input type="hidden" name="action" value="add_comment">
                                                    <input type="hidden" name="parent_id" value="<?php echo $comment['id']; ?>">
                                                    <input type="hidden" name="depth" value="<?php echo $depth + 1; ?>">
                                                    <div class="mb-2">
                                                        <textarea class="form-control form-control-sm" name="content"
                                                            rows="2" placeholder="Ответить <?php echo htmlspecialchars($comment['username']); ?>..." required></textarea>
                                                    </div>
                                                    <div class="d-flex gap-2">
                                                        <button type="submit" class="btn btn-primary btn-sm">Отправить</button>
                                                        <button type="button" class="btn btn-secondary btn-sm cancel-reply">Отмена</button>
                                                    </div>
                                                </form>
                                            </div>

                                            <?php if (!empty($comment['children'])): ?>
                                                <?php renderComments($comment['children'], $depth + 1); ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php } ?>

                                <?php renderComments($comment_tree); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelectorAll('.reply-btn').forEach(button => {
            button.addEventListener('click', function() {
                const commentId = this.dataset.commentId;
                const replyForm = document.getElementById('reply-form-' + commentId);
                replyForm.style.display = replyForm.style.display === 'none' ? 'block' : 'none';
            });
        });

        document.querySelectorAll('.cancel-reply').forEach(button => {
            button.addEventListener('click', function() {
                this.closest('.reply-form').style.display = 'none';
            });
        });
    </script>

</body>

</html>