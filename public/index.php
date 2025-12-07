<?php
session_start();
ob_start();

require_once '../app/config/database.php';
require_once '../app/models/Comic.php';
require_once '../app/models/User.php';

$database = new Database();
$db = $database->getConnection();

$comic = new Comic($db);
$user = new User($db);

$page = isset($_GET['page']) ? $_GET['page'] : 1;
$records_per_page = 12;
$from_record_num = ($records_per_page * $page) - $records_per_page;

try {
    $stmt = $comic->readAll($from_record_num, $records_per_page);
    $comics = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    $total_rows = $comic->countAll();
    $total_pages = ceil($total_rows / $records_per_page);
} catch (Exception $e) {
    $comics = [];
    $total_rows = 0;
    $total_pages = 1;
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ComicHub - Платформа для комиксов</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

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

        .default-cover {
            height: 200px;
            background: linear-gradient(45deg, #f8f9fa, #e9ecef);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            font-size: 14px;
        }
    </style>
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <section class="hero-section bg-primary text-white py-5">
        <div class="container text-center">
            <h1 class="display-4 fw-bold">Создавайте и читайте комиксы</h1>
            <p class="lead">Платформа для авторов и любителей комиксов</p>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="register.php" class="btn btn-light btn-lg mt-3">Присоединиться</a>
            <?php else: ?>
                <a href="create_comic.php" class="btn btn-light btn-lg mt-3">Создать комикс</a>
            <?php endif; ?>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-5">Последние комиксы</h2>

            <?php if (empty($comics)): ?>
                <div class="text-center">
                    <p class="text-muted">Пока нет опубликованных комиксов</p>
                    <?php if (!isset($_SESSION['user_id'])): ?>
                        <p class="text-muted">Зарегистрируйтесь и создайте первый комикс!</p>
                    <?php else: ?>
                        <a href="create_comic.php" class="btn btn-primary">Создать первый комикс</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($comics as $comic_item): ?>
                        <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                            <div class="card h-100 comic-card">
                                <?php if (!empty($comic_item['cover_image'])): ?>
                                    <img src="uploads/comics/covers/<?php echo $comic_item['cover_image']; ?>"
                                        class="card-img-top"
                                        alt="<?php echo htmlspecialchars($comic_item['title']); ?>"
                                        style="height: 200px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="default-cover">
                                        Нет обложки
                                    </div>
                                <?php endif; ?>
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($comic_item['title']); ?></h5>
                                    <p class="card-text text-muted small">
                                        Автор: <?php echo htmlspecialchars($comic_item['author_name'] ?? 'Неизвестен'); ?>
                                    </p>
                                    <a href="comic.php?id=<?php echo $comic_item['id']; ?>" class="btn btn-primary btn-sm">Читать</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="index.php?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <footer class="bg-dark text-white py-4">
        <div class="container text-center">
            <p>&copy; 2025 ComicHub. Все права защищены.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
<?php ob_end_flush(); ?>