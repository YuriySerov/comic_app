<?php
session_start();
require_once '../app/config/database.php';
require_once '../app/models/Chapter.php';
require_once '../app/models/ComicPage.php';
require_once '../app/models/Comic.php';
require_once '../app/models/Bookmark.php';

$database = new Database();
$db = $database->getConnection();

$chapter = new Chapter($db);
$comic_page = new ComicPage($db);
$comic = new Comic($db);
$bookmark = new Bookmark($db);

$chapter_id = isset($_GET['chapter_id']) ? $_GET['chapter_id'] : die('ID главы не указан');
$chapter->id = $chapter_id;
$chapter_data = $chapter->readOne();

if (!$chapter_data) {
    header("Location: index.php");
    exit();
}

$pages = $comic_page->readByChapter($chapter_id);
if (empty($pages)) {
    header("Location: comic.php?id=" . $chapter_data['comic_id']);
    exit();
}

$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($current_page < 1) $current_page = 1;
if ($current_page > count($pages)) $current_page = count($pages);

$current_page_data = $pages[$current_page - 1];

$adjacent_pages = $comic_page->getAdjacentPages($chapter_id, $current_page);

$all_chapters_stmt = $chapter->readByComic($chapter_data['comic_id']);
$all_chapters = $all_chapters_stmt->fetchAll(PDO::FETCH_ASSOC);

if (isset($_SESSION['user_id']) && isset($_POST['toggle_bookmark'])) {
    $bookmark->user_id = $_SESSION['user_id'];
    $bookmark->comic_id = $chapter_data['comic_id'];
    $bookmark->chapter_id = $chapter_id;
    $bookmark->page_number = $current_page;

    if ($bookmark->checkBookmark()) {
        $bookmark->removeBookmark();
    } else {
        $bookmark->addBookmark();
    }
}

$has_bookmark = false;
if (isset($_SESSION['user_id'])) {
    $bookmark->user_id = $_SESSION['user_id'];
    $bookmark->comic_id = $chapter_data['comic_id'];
    $has_bookmark = $bookmark->checkBookmark();
}
?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Чтение: <?php echo htmlspecialchars($chapter_data['comic_title']); ?> - Глава <?php echo $chapter_data['chapter_number']; ?> - ComicHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/reader.css">
    <style>
        .page-content {
            max-width: 800px;
            margin: 20px auto;
            padding: 0 20px;
        }

        .additional-text {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
            border-left: 4px solid #007bff;
        }

        .additional-text h5 {
            color: #007bff;
            margin-bottom: 15px;
            font-size: 1.2rem;
        }

        .additional-text p {
            line-height: 1.6;
            margin-bottom: 0;
            color: #e9ecef;
        }

        .text-toggle {
            background: rgba(0, 123, 255, 0.2);
            border: 1px solid #007bff;
            color: #007bff;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .text-toggle:hover {
            background: rgba(0, 123, 255, 0.3);
        }

        .text-collapsed {
            max-height: 100px;
            overflow: hidden;
            position: relative;
        }

        .text-collapsed::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 40px;
            background: linear-gradient(transparent, rgba(255, 255, 255, 0.1));
        }
    </style>
</head>

<body class="reader-mode">
    <nav class="navbar navbar-dark bg-dark reader-navbar">
        <div class="container-fluid">
            <div class="d-flex align-items-center">
                <a href="comic.php?id=<?php echo $chapter_data['comic_id']; ?>" class="btn btn-sm btn-outline-light me-2">
                    ← Назад к комиксу
                </a>
                <span class="navbar-text">
                    <strong><?php echo htmlspecialchars($chapter_data['comic_title']); ?></strong> -
                    Глава <?php echo $chapter_data['chapter_number']; ?>: <?php echo htmlspecialchars($chapter_data['title']); ?>
                </span>
            </div>

            <div class="d-flex align-items-center">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <form method="post" class="me-3">
                        <input type="hidden" name="toggle_bookmark" value="1">
                        <button type="submit" class="btn btn-sm <?php echo $has_bookmark ? 'btn-warning' : 'btn-outline-warning'; ?>">
                            <?php echo $has_bookmark ? '★ Убрать закладку' : '☆ Добавить закладку'; ?>
                        </button>
                    </form>
                <?php endif; ?>

                <span class="navbar-text me-3">
                    Страница <?php echo $current_page; ?> из <?php echo count($pages); ?>
                </span>

                <div class="dropdown me-2">
                    <button class="btn btn-sm btn-outline-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        Глава <?php echo $chapter_data['chapter_number']; ?>
                    </button>
                    <ul class="dropdown-menu">
                        <?php foreach ($all_chapters as $chap): ?>
                            <li>
                                <a class="dropdown-item <?php echo $chap['id'] == $chapter_id ? 'active' : ''; ?>"
                                    href="read.php?chapter_id=<?php echo $chap['id']; ?>">
                                    Глава <?php echo $chap['chapter_number']; ?>: <?php echo htmlspecialchars($chap['title']); ?>
                                    <?php if ($chap['id'] == $chapter_id): ?>
                                        <small>(текущая)</small>
                                    <?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="reader-container">
        <div class="page-navigation">
            <?php if ($adjacent_pages['prev']): ?>
                <a href="read.php?chapter_id=<?php echo $chapter_id; ?>&page=<?php echo $adjacent_pages['prev']['page_number']; ?>"
                    class="nav-button prev-button" title="Предыдущая страница">
                    ←
                </a>
            <?php endif; ?>

            <?php if ($adjacent_pages['next']): ?>
                <a href="read.php?chapter_id=<?php echo $chapter_id; ?>&page=<?php echo $adjacent_pages['next']['page_number']; ?>"
                    class="nav-button next-button" title="Следующая страница">
                    →
                </a>
            <?php endif; ?>
        </div>

        <div class="page-container">
            <div class="comic-page">
                <img src="uploads/comics/pages/<?php echo $current_page_data['image_url']; ?>"
                    alt="Страница <?php echo $current_page; ?>"
                    class="page-image"
                    data-page="<?php echo $current_page; ?>">

                <?php if (!empty($current_page_data['elements'])): ?>
                    <?php $elements = json_decode($current_page_data['elements'], true); ?>
                    <?php if (is_array($elements)): ?>
                        <?php foreach ($elements as $element): ?>
                            <?php if ($element['type'] === 'text'): ?>
                                <div class="speech-bubble-reader speech-bubble-<?php echo $element['style']; ?>"
                                    style="left: <?php echo $element['x']; ?>%; 
                            top: <?php echo $element['y']; ?>%; 
                            width: <?php echo $element['width']; ?>%; 
                            height: <?php echo $element['height']; ?>%;">
                                    <?php echo htmlspecialchars($element['text']); ?>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($current_page_data['content'])): ?>
            <div class="page-content">
                <div class="additional-text" id="additionalText">
                    <h5><i class="fas fa-align-left me-2"></i>Дополнительный текст</h5>
                    <div id="textContent" class="text-collapsed">
                        <?php echo nl2br(htmlspecialchars($current_page_data['content'])); ?>
                    </div>
                    <?php if (strlen($current_page_data['content']) > 200): ?>
                        <button class="btn text-toggle mt-3" onclick="toggleText()">
                            <i class="fas fa-chevron-down me-1"></i>Развернуть текст
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="reader-controls">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-md-4">
                        <?php if ($adjacent_pages['prev']): ?>
                            <a href="read.php?chapter_id=<?php echo $chapter_id; ?>&page=<?php echo $adjacent_pages['prev']['page_number']; ?>"
                                class="btn btn-outline-primary">
                                ← Предыдущая страница
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-4 text-center">
                        <div class="page-indicator">
                            <span class="current-page"><?php echo $current_page; ?></span>
                            <span class="page-separator">/</span>
                            <span class="total-pages"><?php echo count($pages); ?></span>
                        </div>

                        <div class="quick-nav mt-2">
                            <select class="form-select form-select-sm d-inline-block w-auto"
                                onchange="window.location.href='read.php?chapter_id=<?php echo $chapter_id; ?>&page=' + this.value">
                                <?php for ($i = 1; $i <= count($pages); $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo $i == $current_page ? 'selected' : ''; ?>>
                                        Страница <?php echo $i; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-4 text-end">
                        <?php if ($adjacent_pages['next']): ?>
                            <a href="read.php?chapter_id=<?php echo $chapter_id; ?>&page=<?php echo $adjacent_pages['next']['page_number']; ?>"
                                class="btn btn-primary">
                                Следующая страница →
                            </a>
                        <?php else: ?>
                            <?php
                            $next_chapter = null;
                            foreach ($all_chapters as $index => $chap) {
                                if ($chap['id'] == $chapter_id && isset($all_chapters[$index + 1])) {
                                    $next_chapter = $all_chapters[$index + 1];
                                    break;
                                }
                            }
                            ?>
                            <?php if ($next_chapter): ?>
                                <a href="read.php?chapter_id=<?php echo $next_chapter['id']; ?>"
                                    class="btn btn-success">
                                    Следующая глава →
                                </a>
                            <?php else: ?>
                                <a href="comic.php?id=<?php echo $chapter_data['comic_id']; ?>"
                                    class="btn btn-secondary">
                                    Конец главы
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="reader-help">
        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#helpModal">
            ⌨️ Горячие клавиши
        </button>
    </div>

    <div class="modal fade" id="helpModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Управление чтением</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Навигация:</h6>
                            <ul class="list-unstyled">
                                <li>← → или A D - Переключение страниц</li>
                                <li>Space - Следующая страница</li>
                                <li>Esc - Выход из режима чтения</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6>Действия:</h6>
                            <ul class="list-unstyled">
                                <li>B - Добавить/убрать закладку</li>
                                <li>F - Полноэкранный режим</li>
                                <li>H - Показать/скрыть эту справку</li>
                                <li>T - Показать/скрыть дополнительный текст</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        class ComicReader {
            constructor() {
                this.currentPage = <?php echo $current_page; ?>;
                this.totalPages = <?php echo count($pages); ?>;
                this.chapterId = <?php echo $chapter_id; ?>;
                this.isTextVisible = true;
                this.init();
            }

            init() {
                this.setupKeyboardNavigation();
                this.setupTouchNavigation();
                this.setupFullscreen();
            }

            setupKeyboardNavigation() {
                document.addEventListener('keydown', (e) => {
                    switch (e.key) {
                        case 'ArrowLeft':
                        case 'a':
                        case 'A':
                            this.navigateToPage(this.currentPage - 1);
                            break;
                        case 'ArrowRight':
                        case 'd':
                        case 'D':
                        case ' ':
                            e.preventDefault();
                            this.navigateToPage(this.currentPage + 1);
                            break;
                        case 'Escape':
                            window.location.href = 'comic.php?id=<?php echo $chapter_data['comic_id']; ?>';
                            break;
                        case 'f':
                        case 'F':
                            this.toggleFullscreen();
                            break;
                        case 'h':
                        case 'H':
                            const helpModal = new bootstrap.Modal(document.getElementById('helpModal'));
                            helpModal.show();
                            break;
                        case 't':
                        case 'T':
                            this.toggleText();
                            break;
                    }
                });
            }

            setupTouchNavigation() {
                let touchStartX = 0;
                const pageImage = document.querySelector('.page-image');

                pageImage.addEventListener('touchstart', (e) => {
                    touchStartX = e.changedTouches[0].screenX;
                });

                pageImage.addEventListener('touchend', (e) => {
                    const touchEndX = e.changedTouches[0].screenX;
                    const diffX = touchStartX - touchEndX;

                    if (Math.abs(diffX) > 50) {
                        if (diffX > 0) {
                            this.navigateToPage(this.currentPage + 1);
                        } else {
                            this.navigateToPage(this.currentPage - 1);
                        }
                    }
                });
            }

            setupFullscreen() {
                document.addEventListener('fullscreenchange', () => {
                    document.body.classList.toggle('fullscreen-mode', document.fullscreenElement);
                });
            }

            navigateToPage(page) {
                if (page >= 1 && page <= this.totalPages && page !== this.currentPage) {
                    window.location.href = `read.php?chapter_id=${this.chapterId}&page=${page}`;
                }
            }

            toggleFullscreen() {
                if (!document.fullscreenElement) {
                    document.documentElement.requestFullscreen().catch(err => {
                        console.log(`Ошибка полноэкранного режима: ${err.message}`);
                    });
                } else {
                    document.exitFullscreen();
                }
            }

            toggleText() {
                const textElement = document.getElementById('additionalText');
                const textContent = document.getElementById('textContent');
                const toggleBtn = document.querySelector('.text-toggle');

                if (textElement && textContent) {
                    textContent.classList.toggle('text-collapsed');

                    if (toggleBtn) {
                        if (textContent.classList.contains('text-collapsed')) {
                            toggleBtn.innerHTML = '<i class="fas fa-chevron-down me-1"></i>Развернуть текст';
                        } else {
                            toggleBtn.innerHTML = '<i class="fas fa-chevron-up me-1"></i>Свернуть текст';
                        }
                    }

                    this.isTextVisible = !textContent.classList.contains('text-collapsed');
                }
            }
        }

        function toggleText() {
            if (window.comicReader) {
                window.comicReader.toggleText();
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            window.comicReader = new ComicReader();
        });

        function adjustImageSize() {
            const image = document.querySelector('.page-image');
            const container = document.querySelector('.page-container');

            if (image && container) {
                const containerWidth = container.clientWidth;
                const containerHeight = container.clientHeight - 100;

                image.style.maxWidth = '100%';
                image.style.maxHeight = '100%';
                image.style.width = 'auto';
                image.style.height = 'auto';
            }
        }

        window.addEventListener('load', adjustImageSize);
        window.addEventListener('resize', adjustImageSize);
    </script>
</body>

</html>