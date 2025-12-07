<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit();
}

require_once '../app/config/database.php';
require_once '../app/models/Chapter.php';
require_once '../app/models/Comic.php';

$database = new Database();
$db = $database->getConnection();

$chapter = new Chapter($db);
$comic = new Comic($db);

$comic_id = isset($_GET['comic_id']) ? $_GET['comic_id'] : die('ID комикса не указан');

$comic->id = $comic_id;
$comic_data = $comic->readOneForAuthor();

error_log("DEBUG: comic_id = " . $comic_id);
error_log("DEBUG: user_id = " . $_SESSION['user_id']);
error_log("DEBUG: comic_data = " . print_r($comic_data, true));

if (!$comic_data) {
    error_log("DEBUG: Comic not found, redirecting to my_comics.php");
    header("Location: my_comics.php");
    exit();
}

if ($comic_data['author_id'] != $_SESSION['user_id'] && $_SESSION['role'] != 'admin') {
    error_log("DEBUG: User is not author, redirecting to my_comics.php");
    header("Location: my_comics.php");
    exit();
}

$error = '';
$success = '';

if ($_POST) {
    error_log("DEBUG: Form submitted");

    try {
        $chapter->comic_id = $comic_id;
        $chapter->title = $_POST['title'];
        $chapter->chapter_number = $chapter->getNextChapterNumber($comic_id);

        if (empty($chapter->title)) {
            throw new Exception("Название главы обязательно");
        }

        if ($chapter->create()) {
            $chapter_id = $chapter->getLastInsertId();
            $success = "Глава успешно создана! ID: " . $chapter_id;

            echo "<script>
                setTimeout(function() {
                    window.location.href = 'edit_chapter.php?chapter_id=' + $chapter_id;
                }, 2000);
            </script>";
        } else {
            throw new Exception("Ошибка создания главы");
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
        error_log("DEBUG: Error: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создать главу - ComicHub</title>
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
    </style>
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="card shadow comic-card">
                    <div class="card-header bg-success text-white">
                        <h4 class="mb-0"><i class="fas fa-plus me-2"></i>Создать новую главу</h4>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <h6><i class="fas fa-book me-2"></i>Комикс: <?php echo htmlspecialchars($comic_data['title']); ?></h6>
                            <p class="mb-0"><i class="fas fa-hashtag me-2"></i>Следующий номер главы: <strong><?php echo $chapter->getNextChapterNumber($comic_id); ?></strong></p>
                            <p class="mb-0"><i class="fas fa-info-circle me-2"></i>ID комикса: <?php echo $comic_id; ?></p>
                            <p class="mb-0"><i class="fas fa-user me-2"></i>ID автора в комиксе: <?php echo $comic_data['author_id']; ?></p>
                            <p class="mb-0"><i class="fas fa-user me-2"></i>Ваш ID: <?php echo $_SESSION['user_id']; ?></p>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                            </div>
                            <div class="text-center">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Загрузка...</span>
                                </div>
                                <p class="mt-2">Перенаправление к редактированию главы...</p>
                            </div>
                        <?php else: ?>
                            <form method="post" id="chapterForm">
                                <div class="mb-3">
                                    <label for="title" class="form-label">
                                        <i class="fas fa-heading me-1"></i>Название главы *
                                    </label>
                                    <input type="text" class="form-control" id="title" name="title"
                                        value="<?php echo $_POST['title'] ?? ''; ?>"
                                        placeholder="Например: Начало приключений" required>
                                    <div class="form-text">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Номер главы будет присвоен автоматически
                                    </div>
                                </div>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="edit_comic.php?id=<?php echo $comic_id; ?>" class="btn btn-secondary me-md-2">
                                        <i class="fas fa-arrow-left me-1"></i>Назад к комиксу
                                    </a>
                                    <button type="submit" class="btn btn-success btn-lg">
                                        <i class="fas fa-plus me-1"></i>Создать главу
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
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
            const form = document.getElementById('chapterForm');
            const titleInput = document.getElementById('title');
            const submitBtn = document.querySelector('button[type="submit"]');

            if (form) {
                form.addEventListener('submit', function(e) {
                    const title = titleInput.value.trim();

                    if (!title) {
                        e.preventDefault();
                        alert('Введите название главы');
                        titleInput.focus();
                        return;
                    }

                    if (title.length < 2) {
                        e.preventDefault();
                        alert('Название главы должно содержать минимум 2 символа');
                        titleInput.focus();
                        return;
                    }

                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Создание...';
                    }
                });

                titleInput.focus();
            }
        });
    </script>
</body>

</html>