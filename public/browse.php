<?php
session_start();
require_once '../app/config/database.php';
require_once '../app/models/Comic.php';
require_once '../app/models/Tag.php';

$database = new Database();
$db = $database->getConnection();

$comic = new Comic($db);
$tag = new Tag($db);

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$records_per_page = 12;
$from_record_num = ($records_per_page * $page) - $records_per_page;

$search = trim($_GET['search'] ?? '');
$tag_filter = $_GET['tag'] ?? '';

$comics = [];
$total_rows = 0;
$total_pages = 1;
$error = '';

try {
    $stmt = $comic->readAllWithFilters($from_record_num, $records_per_page, $search, $tag_filter);
    $comics = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    $total_rows = $comic->countAllWithFilters($search, $tag_filter);
    $total_pages = max(1, ceil($total_rows / $records_per_page));
} catch (Exception $e) {
    $error = "Ошибка загрузки комиксов: " . $e->getMessage();
    error_log("Browse page error: " . $e->getMessage());
}

$tags = [];
try {
    $tags = $tag->readAll();
} catch (Exception $e) {
    error_log("Tags loading error: " . $e->getMessage());
}

function formatTags($tag_names)
{
    if (empty($tag_names) || $tag_names === 'NULL') {
        return [];
    }

    $tags = explode(',', $tag_names);
    return array_filter(array_map('trim', $tags));
}

function getPageUrl($page, $search, $tag_filter)
{
    $params = [];
    if (!empty($search)) $params['search'] = $search;
    if (!empty($tag_filter)) $params['tag'] = $tag_filter;
    if ($page > 1) $params['page'] = $page;

    return 'browse.php' . (!empty($params) ? '?' . http_build_query($params) : '');
}
?>

<!DOCTYPE html>
<html lang="ru" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Все комиксы - ComicHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
        }

        .comic-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
            border-radius: 16px;
            overflow: hidden;
            background: linear-gradient(145deg, #ffffff, #f8fafc);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        .comic-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        .comic-card img {
            transition: transform 0.3s ease;
        }

        .comic-card:hover img {
            transform: scale(1.05);
        }

        .filter-sidebar {
            position: sticky;
            top: 100px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 16px;
            overflow: hidden;
        }

        .filter-sidebar .card-header {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .filter-sidebar .card-body {
            background: rgba(255, 255, 255, 0.05);
        }

        .tag-badge {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            font-size: 0.75rem;
            padding: 0.35rem 0.7rem;
            border-radius: 20px;
            transition: all 0.3s ease;
        }

        .tag-badge:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.4);
        }

        .search-box {
            position: relative;
        }

        .search-box .form-control {
            padding-left: 2.5rem;
            border-radius: 12px;
            border: 2px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .search-box .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            z-index: 10;
        }

        .pagination .page-link {
            border-radius: 12px;
            margin: 0 4px;
            border: 2px solid #e2e8f0;
            color: #475569;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .pagination .page-link:hover {
            background: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        .pagination .page-item.active .page-link {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-color: var(--primary-color);
            color: white;
        }

        .stats-badge {
            background: linear-gradient(135deg, #f0f9ff, #e0f2fe);
            color: #0369a1;
            padding: 0.5rem 1rem;
            border-radius: 12px;
            font-weight: 600;
            border: 2px solid #bae6fd;
        }

        .empty-state {
            padding: 4rem 2rem;
            text-align: center;
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
            border-radius: 20px;
            border: 2px dashed #cbd5e1;
        }

        .empty-state i {
            font-size: 4rem;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1rem;
        }

        .comic-cover {
            height: 280px;
            object-fit: cover;
            object-position: center;
        }

        @media (max-width: 768px) {
            .filter-sidebar {
                position: static;
                margin-bottom: 2rem;
            }

            .comic-card {
                margin-bottom: 1.5rem;
            }
        }

        .loading-spinner {
            display: none;
        }

        .searching .loading-spinner {
            display: block;
        }

        .searching .search-text {
            display: none;
        }
    </style>
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-3 mb-4">
                <div class="card filter-sidebar text-white shadow-lg">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-sliders-h me-2"></i>Фильтры и поиск</h5>
                    </div>
                    <div class="card-body">
                        <form method="get" action="browse.php" id="filterForm">
                            <div class="mb-4">
                                <label for="search" class="form-label fw-semibold mb-3">
                                    <i class="fas fa-search me-2"></i>Поиск комиксов
                                </label>
                                <div class="search-box">
                                    <i class="fas fa-search search-icon"></i>
                                    <input type="text" class="form-control" id="search" name="search"
                                        value="<?php echo htmlspecialchars($search); ?>"
                                        placeholder="Введите название или описание..."
                                        onkeyup="debounceSearch()">
                                </div>
                            </div>

                            <?php if (!empty($tags)): ?>
                                <div class="mb-4">
                                    <label class="form-label fw-semibold mb-3">
                                        <i class="fas fa-tags me-2"></i>Фильтр по тегам
                                    </label>
                                    <select class="form-select" name="tag" id="tagFilter" onchange="submitForm()">
                                        <option value="">Все теги</option>
                                        <?php foreach ($tags as $tag_item): ?>
                                            <option value="<?php echo $tag_item['id']; ?>"
                                                <?php echo $tag_filter == $tag_item['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($tag_item['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php endif; ?>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-light btn-lg fw-semibold">
                                    <i class="fas fa-check me-2"></i>
                                    <span class="search-text">Применить фильтры</span>
                                    <div class="spinner-border spinner-border-sm loading-spinner" role="status">
                                        <span class="visually-hidden">Загрузка...</span>
                                    </div>
                                </button>

                                <?php if ($search || $tag_filter): ?>
                                    <a href="browse.php" class="btn btn-outline-light btn-sm">
                                        <i class="fas fa-times me-1"></i>Сбросить фильтры
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-9">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4">
                    <div class="mb-3 mb-md-0">
                        <h1 class="display-6 fw-bold text-gradient">
                            <i class="fas fa-compass me-3"></i>Каталог комиксов
                        </h1>
                        <p class="text-muted mb-0">Откройте для себя удивительный мир комиксов</p>
                    </div>
                    <div class="stats-badge">
                        <i class="fas fa-book me-2"></i>
                        <span id="comicsCount"><?php echo $total_rows; ?></span> комиксов
                    </div>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (empty($comics)): ?>
                    <div class="empty-state">
                        <i class="fas fa-search"></i>
                        <h3 class="text-muted mb-3">
                            <?php if ($search || $tag_filter): ?>
                                По вашему запросу ничего не найдено
                            <?php else: ?>
                                Пока нет опубликованных комиксов
                            <?php endif; ?>
                        </h3>
                        <p class="text-muted mb-4">
                            <?php if ($search || $tag_filter): ?>
                                Попробуйте изменить параметры поиска или сбросить фильтры
                            <?php else: ?>
                                Будьте первым, кто создаст комикс на нашей платформе!
                            <?php endif; ?>
                        </p>
                        <?php if ($search || $tag_filter): ?>
                            <a href="browse.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-redo me-2"></i>Показать все комиксы
                            </a>
                        <?php elseif (isset($_SESSION['user_id'])): ?>
                            <a href="create_comic.php" class="btn btn-success btn-lg">
                                <i class="fas fa-plus me-2"></i>Создать первый комикс
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="row g-4" id="comicsGrid">
                        <?php foreach ($comics as $comic_item): ?>
                            <?php
                            $comic_tags = formatTags($comic_item['tag_names'] ?? '');
                            $description = htmlspecialchars($comic_item['description'] ?? '');
                            $short_description = strlen($description) > 120 ? substr($description, 0, 120) . '...' : $description;
                            ?>

                            <div class="col-xl-4 col-lg-6 col-md-6">
                                <div class="card comic-card h-100">
                                    <div class="position-relative overflow-hidden">
                                        <img src="uploads/comics/covers/<?php echo $comic_item['cover_image']; ?>"
                                            class="card-img-top comic-cover"
                                            alt="<?php echo htmlspecialchars($comic_item['title']); ?>"
                                            loading="lazy"
                                            onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzAwIiBoZWlnaHQ9IjI4MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjhmOWZhIi8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCwgc2Fucy1zZXJpZiIgZm9udC1zaXplPSIxNCIgZmlsbD0iIzk5OSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPsOXIOizg+e+juWbvuWDjzwvdGV4dD48L3N2Zz4='">
                                        <div class="position-absolute top-0 end-0 m-3">
                                            <span class="badge bg-success bg-opacity-90">
                                                <i class="fas fa-book-open me-1"></i>Читать
                                            </span>
                                        </div>
                                    </div>

                                    <div class="card-body d-flex flex-column p-4">
                                        <h5 class="card-title fw-bold text-dark mb-2">
                                            <?php echo htmlspecialchars($comic_item['title']); ?>
                                        </h5>

                                        <p class="card-text text-muted small mb-3">
                                            <i class="fas fa-user me-1"></i>
                                            Автор: <?php echo htmlspecialchars($comic_item['author_name']); ?>
                                        </p>

                                        <p class="card-text text-secondary mb-3 flex-grow-1">
                                            <?php echo $short_description; ?>
                                        </p>

                                        <?php if (!empty($comic_tags)): ?>
                                            <div class="mb-3">
                                                <div class="d-flex flex-wrap gap-1">
                                                    <?php foreach (array_slice($comic_tags, 0, 4) as $tag_name): ?>
                                                        <span class="tag-badge text-white"><?php echo htmlspecialchars($tag_name); ?></span>
                                                    <?php endforeach; ?>
                                                    <?php if (count($comic_tags) > 4): ?>
                                                        <span class="badge bg-light text-dark border">+<?php echo count($comic_tags) - 4; ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>

                                        <div class="d-flex justify-content-between align-items-center mt-auto pt-3 border-top">
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i>
                                                <?php echo date('d.m.Y', strtotime($comic_item['created_at'])); ?>
                                            </small>
                                            <a href="comic.php?id=<?php echo $comic_item['id']; ?>"
                                                class="btn btn-primary btn-sm fw-semibold">
                                                <i class="fas fa-play me-1"></i>Читать
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Навигация по страницам" class="mt-5">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="<?php echo getPageUrl($page - 1, $search, $tag_filter); ?>">
                                        <i class="fas fa-chevron-left me-2"></i>Назад
                                    </a>
                                </li>

                                <?php
                                $start_page = max(1, $page - 2);
                                $end_page = min($total_pages, $page + 2);

                                if ($start_page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?php echo getPageUrl(1, $search, $tag_filter); ?>">1</a>
                                    </li>
                                    <?php if ($start_page > 2): ?>
                                        <li class="page-item disabled">
                                            <span class="page-link">...</span>
                                        </li>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="<?php echo getPageUrl($i, $search, $tag_filter); ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($end_page < $total_pages): ?>
                                    <?php if ($end_page < $total_pages - 1): ?>
                                        <li class="page-item disabled">
                                            <span class="page-link">...</span>
                                        </li>
                                    <?php endif; ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?php echo getPageUrl($total_pages, $search, $tag_filter); ?>">
                                            <?php echo $total_pages; ?>
                                        </a>
                                    </li>
                                <?php endif; ?>

                                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="<?php echo getPageUrl($page + 1, $search, $tag_filter); ?>">
                                        Вперед<i class="fas fa-chevron-right ms-2"></i>
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let searchTimeout;

        function debounceSearch() {
            clearTimeout(searchTimeout);
            document.getElementById('filterForm').classList.add('searching');

            searchTimeout = setTimeout(() => {
                document.getElementById('filterForm').submit();
            }, 800);
        }

        function submitForm() {
            document.getElementById('filterForm').classList.add('searching');
            document.getElementById('filterForm').submit();
        }

        document.addEventListener('DOMContentLoaded', function() {
            const paginationLinks = document.querySelectorAll('.pagination a');
            paginationLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    document.getElementById('filterForm').classList.add('searching');
                    window.location.href = this.href;
                });
            });

            setTimeout(() => {
                document.getElementById('filterForm').classList.remove('searching');
            }, 1000);
        });

        function updateComicsCount(count) {
            const countElement = document.getElementById('comicsCount');
            if (countElement) {
                countElement.textContent = count;
            }
        }
    </script>
</body>
<footer class="bg-dark text-white py-4">
    <div class="container text-center">
        <p>&copy; 2025 ComicHub. Все права защищены.</p>
    </div>
</footer>

</html>