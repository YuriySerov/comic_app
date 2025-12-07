<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once '../app/config/database.php';
require_once '../app/models/Comic.php';
require_once '../app/models/Chapter.php';
require_once '../app/models/Tag.php';

$database = new Database();
$db = $database->getConnection();

$comic = new Comic($db);
$chapter = new Chapter($db);
$tag = new Tag($db);

$comic_id = isset($_GET['id']) ? $_GET['id'] : die('ID комикса не указан');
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

$error = '';
$success = '';

if ($_POST && isset($_POST['update_comic'])) {
    try {
        $comic->id = $comic_id;
        $comic->title = $_POST['title'];
        $comic->description = $_POST['description'];

        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == 0) {
            $cover_file = $_FILES['cover_image'];
            $file_extension = strtolower(pathinfo($cover_file['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

            if (in_array($file_extension, $allowed_extensions)) {
                $cover_new_name = uniqid() . '.' . $file_extension;
                $cover_path = 'uploads/comics/covers/' . $cover_new_name;

                if (move_uploaded_file($cover_file['tmp_name'], $cover_path)) {
                    $comic->cover_image = $cover_new_name;
                }
            }
        }

        if ($comic->update()) {
            $success = "Информация о комиксе обновлена!";
            $comic_data = $comic->readOneForAuthor();
        } else {
            $error = "Ошибка обновления комикса";
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

if ($_POST && isset($_POST['update_tags'])) {
    try {
        $delete_query = "DELETE FROM comic_tags WHERE comic_id = ?";
        $delete_stmt = $db->prepare($delete_query);
        $delete_stmt->execute([$comic_id]);

        if (isset($_POST['tags']) && is_array($_POST['tags'])) {
            $insert_query = "INSERT INTO comic_tags (comic_id, tag_id) VALUES (?, ?)";
            $insert_stmt = $db->prepare($insert_query);

            foreach ($_POST['tags'] as $tag_id) {
                $insert_stmt->execute([$comic_id, $tag_id]);
            }
        }

        $success = "Теги комикса обновлены!";
    } catch (Exception $e) {
        $error = "Ошибка обновления тегов: " . $e->getMessage();
    }
}

$chapters = [];
try {
    $chapters_stmt = $chapter->readByComic($comic_id);
    $chapters = $chapters_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Ошибка загрузки глав: " . $e->getMessage();
}

$all_tags = [];
try {
    $all_tags = $tag->readAll();
} catch (Exception $e) {
    $error = "Ошибка загрузки тегов: " . $e->getMessage();
}

$current_tags = [];
try {
    $current_tags_query = "SELECT tag_id FROM comic_tags WHERE comic_id = ?";
    $current_tags_stmt = $db->prepare($current_tags_query);
    $current_tags_stmt->execute([$comic_id]);
    $current_tags = $current_tags_stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    $error = "Ошибка загрузки текущих тегов: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактирование комикса - ComicHub</title>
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

        .cover-preview {
            max-width: 100%;
            max-height: 300px;
            border-radius: 8px;
        }

        .tag-checkbox {
            margin-right: 8px;
        }

        .tags-container {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
        }

        .tag-item {
            margin-bottom: 8px;
            padding: 8px;
            border-radius: 6px;
            background-color: #f8f9fa;
        }

        .tag-item:hover {
            background-color: #e9ecef;
        }

        .tag-item.selected {
            background-color: #d1ecf1;
            border-left: 4px solid #0dcaf0;
        }
    </style>
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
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

                <div class="card shadow comic-card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="fas fa-edit me-2"></i>Редактирование комикса</h4>
                    </div>
                    <div class="card-body">
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="update_comic" value="1">

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-image me-1"></i>Текущая обложка
                                        </label>
                                        <?php if (!empty($comic_data['cover_image'])): ?>
                                            <img src="uploads/comics/covers/<?php echo $comic_data['cover_image']; ?>"
                                                class="cover-preview border shadow"
                                                alt="<?php echo htmlspecialchars($comic_data['title']); ?>">
                                        <?php else: ?>
                                            <div class="text-muted p-3 border rounded text-center">
                                                <i class="fas fa-image fa-2x mb-2 d-block"></i>
                                                Обложка не установлена
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mb-3">
                                        <label for="cover_image" class="form-label">
                                            <i class="fas fa-upload me-1"></i>Новая обложка
                                        </label>
                                        <input type="file" class="form-control" id="cover_image" name="cover_image" accept="image/*">
                                        <div class="form-text">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Оставьте пустым, чтобы не менять обложку
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label for="title" class="form-label">
                                            <i class="fas fa-heading me-1"></i>Название комикса
                                        </label>
                                        <input type="text" class="form-control" id="title" name="title"
                                            value="<?php echo htmlspecialchars($comic_data['title']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="description" class="form-label">
                                            <i class="fas fa-align-left me-1"></i>Описание
                                        </label>
                                        <textarea class="form-control" id="description" name="description" rows="6"
                                            placeholder="Опишите ваш комикс..."><?php echo htmlspecialchars($comic_data['description']); ?></textarea>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-1"></i>Сохранить изменения
                                        </button>
                                        <a href="my_comics.php" class="btn btn-secondary">
                                            <i class="fas fa-arrow-left me-1"></i>Назад к списку
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card shadow comic-card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-tags me-2"></i>Управление тегами</h5>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <input type="hidden" name="update_tags" value="1">

                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="fas fa-tags me-1"></i>Выберите теги для комикса
                                </label>
                                <div class="tags-container">
                                    <?php if (empty($all_tags)): ?>
                                        <p class="text-muted">Нет доступных тегов</p>
                                    <?php else: ?>
                                        <div class="row">
                                            <?php foreach ($all_tags as $tag_item): ?>
                                                <div class="col-md-6 col-lg-4">
                                                    <div class="tag-item <?php echo in_array($tag_item['id'], $current_tags) ? 'selected' : ''; ?>">
                                                        <div class="form-check">
                                                            <input class="form-check-input tag-checkbox"
                                                                type="checkbox"
                                                                name="tags[]"
                                                                value="<?php echo $tag_item['id']; ?>"
                                                                id="tag_<?php echo $tag_item['id']; ?>"
                                                                <?php echo in_array($tag_item['id'], $current_tags) ? 'checked' : ''; ?>>
                                                            <label class="form-check-label" for="tag_<?php echo $tag_item['id']; ?>">
                                                                <?php echo htmlspecialchars($tag_item['name']); ?>
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="form-text">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Выберите теги, которые лучше всего описывают ваш комикс
                                </div>
                            </div>

                            <button type="submit" class="btn btn-info">
                                <i class="fas fa-save me-1"></i>Сохранить теги
                            </button>
                        </form>

                        <?php if (!empty($current_tags)): ?>
                            <div class="mt-4">
                                <h6>Текущие теги:</h6>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php
                                    $current_tag_names = [];
                                    foreach ($all_tags as $tag_item) {
                                        if (in_array($tag_item['id'], $current_tags)) {
                                            $current_tag_names[] = $tag_item['name'];
                                        }
                                    }
                                    foreach ($current_tag_names as $tag_name): ?>
                                        <span class="badge bg-primary"><?php echo htmlspecialchars($tag_name); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card shadow comic-card">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Главы комикса</h5>
                        <a href="create_chapter.php?comic_id=<?php echo $comic_id; ?>" class="btn btn-light btn-sm">
                            <i class="fas fa-plus me-1"></i>Добавить главу
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($chapters)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
                                <p class="text-muted">У этого комикса пока нет глав.</p>
                                <a href="create_chapter.php?comic_id=<?php echo $comic_id; ?>" class="btn btn-primary">
                                    <i class="fas fa-plus me-1"></i>Добавить первую главу
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="list-group">
                                <?php foreach ($chapters as $chap): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1">
                                                <i class="fas fa-flag text-primary me-2"></i>
                                                Глава <?php echo $chap['chapter_number']; ?>: <?php echo htmlspecialchars($chap['title']); ?>
                                            </h6>
                                            <small class="text-muted">
                                                <i class="fas fa-file me-1"></i>
                                                <?php echo $chap['page_count'] ?? 0; ?> страниц •
                                                <i class="fas fa-calendar me-1"></i>
                                                Создано: <?php echo date('d.m.Y H:i', strtotime($chap['created_at'])); ?>
                                            </small>
                                        </div>
                                        <div class="btn-group">
                                            <a href="edit_chapter.php?chapter_id=<?php echo $chap['id']; ?>"
                                                class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-edit me-1"></i>Редактировать
                                            </a>
                                            <a href="read.php?chapter_id=<?php echo $chap['id']; ?>"
                                                class="btn btn-outline-success btn-sm">
                                                <i class="fas fa-eye me-1"></i>Просмотр
                                            </a>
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

    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container text-center">
            <p>&copy; 2025 ComicHub. Все права защищены.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('cover_image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    let preview = document.querySelector('.cover-preview');
                    if (!preview) {
                        preview = document.createElement('img');
                        preview.className = 'cover-preview border shadow mt-2';
                        document.querySelector('.mb-3 label[for="cover_image"]').after(preview);
                    }
                    preview.src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });

        document.querySelectorAll('.tag-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const tagItem = this.closest('.tag-item');
                if (this.checked) {
                    tagItem.classList.add('selected');
                } else {
                    tagItem.classList.remove('selected');
                }
            });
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