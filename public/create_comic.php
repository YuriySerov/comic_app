<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once '../app/config/database.php';
require_once '../app/models/Comic.php';
require_once '../app/models/Tag.php';

$database = new Database();
$db = $database->getConnection();

$comic = new Comic($db);
$tag = new Tag($db);

$error = '';
$success = '';

$tags = [];
try {
    $tags = $tag->readAll();
} catch (Exception $e) {
}

if ($_POST) {
    try {
        if (empty($_POST['title']) || empty($_FILES['cover_image']['name'])) {
            throw new Exception("Название и обложка обязательны");
        }

        $comic->title = $_POST['title'];
        $comic->description = $_POST['description'] ?? '';
        $comic->author_id = $_SESSION['user_id'];

        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == 0) {
            $cover_file = $_FILES['cover_image'];

            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            $file_extension = strtolower(pathinfo($cover_file['name'], PATHINFO_EXTENSION));

            if (!in_array($file_extension, $allowed_extensions)) {
                throw new Exception("Разрешены только изображения JPG, JPEG, PNG, GIF");
            }

            if ($cover_file['size'] > 5 * 1024 * 1024) {
                throw new Exception("Размер файла не должен превышать 5MB");
            }

            $cover_new_name = uniqid() . '.' . $file_extension;
            $cover_path = 'uploads/comics/covers/' . $cover_new_name;

            if (!is_dir('uploads/comics/covers')) {
                mkdir('uploads/comics/covers', 0777, true);
            }

            if (move_uploaded_file($cover_file['tmp_name'], $cover_path)) {
                $comic->cover_image = $cover_new_name;
            } else {
                throw new Exception("Ошибка загрузки обложки");
            }
        } else {
            $error_code = $_FILES['cover_image']['error'] ?? 'Unknown';
            throw new Exception("Ошибка загрузки файла: " . $error_code);
        }

        $comic_id = $comic->create();

        if ($comic_id) {
            if (isset($_POST['tags']) && is_array($_POST['tags']) && !empty($tags)) {
                foreach ($_POST['tags'] as $tag_id) {
                    $comic->addTag($comic_id, $tag_id);
                }
            }

            $success = "Комикс успешно создан! ID: " . $comic_id;
        } else {
            throw new Exception("Ошибка создания комикса");
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создать комикс - ComicHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .upload-preview {
            max-width: 200px;
            max-height: 300px;
            display: none;
        }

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
                        <h4 class="mb-0"><i class="fas fa-plus me-2"></i>Создать новый комикс</h4>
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
                            <div class="text-center">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Загрузка...</span>
                                </div>
                                <p class="mt-2">Переход к редактированию комикса...</p>
                            </div>
                        <?php endif; ?>

                        <?php if (!$success): ?>
                            <form method="post" enctype="multipart/form-data" id="comicForm">
                                <div class="mb-3">
                                    <label for="title" class="form-label">
                                        <i class="fas fa-heading me-1"></i>Название комикса *
                                    </label>
                                    <input type="text" class="form-control" id="title" name="title"
                                        value="<?php echo $_POST['title'] ?? ''; ?>"
                                        placeholder="Введите название комикса" required>
                                </div>

                                <div class="mb-3">
                                    <label for="description" class="form-label">
                                        <i class="fas fa-align-left me-1"></i>Описание
                                    </label>
                                    <textarea class="form-control" id="description" name="description"
                                        rows="4" placeholder="Опишите ваш комикс..."><?php echo $_POST['description'] ?? ''; ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="cover_image" class="form-label">
                                        <i class="fas fa-image me-1"></i>Обложка комикса *
                                    </label>
                                    <input type="file" class="form-control" id="cover_image" name="cover_image"
                                        accept="image/*" required onchange="previewImage(this)">
                                    <div class="form-text">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Разрешены: JPG, JPEG, PNG, GIF. Максимум 5MB
                                    </div>
                                    <img id="imagePreview" class="upload-preview mt-2 rounded border shadow">
                                </div>

                                <?php if (!empty($tags)): ?>
                                    <div class="mb-3">
                                        <label for="tags" class="form-label">
                                            <i class="fas fa-tags me-1"></i>Теги
                                        </label>
                                        <select class="form-select" id="tags" name="tags[]" multiple size="5">
                                            <?php foreach ($tags as $tag_item): ?>
                                                <option value="<?php echo $tag_item['id']; ?>"
                                                    <?php echo (isset($_POST['tags']) && in_array($tag_item['id'], $_POST['tags'])) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($tag_item['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-text">
                                            Удерживайте Ctrl для выбора нескольких тегов
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <i class="fas fa-tags me-1"></i>Теги
                                        </label>
                                        <div class="alert alert-warning">
                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                            Теги временно недоступны
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="index.php" class="btn btn-secondary me-md-2">
                                        <i class="fas fa-arrow-left me-1"></i>Отмена
                                    </a>
                                    <button type="submit" class="btn btn-success btn-lg">
                                        <i class="fas fa-plus me-1"></i>Создать комикс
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
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const file = input.files[0];

            if (file) {
                const reader = new FileReader();

                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }

                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
        }

        document.getElementById('comicForm')?.addEventListener('submit', function(e) {
            const title = document.getElementById('title').value.trim();
            const cover = document.getElementById('cover_image').files[0];

            if (!title) {
                e.preventDefault();
                alert('Введите название комикса');
                document.getElementById('title').focus();
                return;
            }

            if (!cover) {
                e.preventDefault();
                alert('Выберите обложку комикса');
                document.getElementById('cover_image').focus();
                return;
            }

            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Создание...';
        });

        <?php if ($success): ?>
            setTimeout(function() {
                window.location.href = 'edit_comic.php?id=<?php echo $comic_id; ?>';
            }, 3000);
        <?php endif; ?>
    </script>
</body>

</html>