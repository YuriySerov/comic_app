<?php
$has_bookmark = false;
$bookmark_position = null;
$current_page = basename($_SERVER['PHP_SELF']);
$unread_notifications_count = 0;

if (isset($_SESSION['user_id'])) {
    $database_path = __DIR__ . '/../../app/config/database.php';
    $bookmark_path = __DIR__ . '/../../app/models/Bookmark.php';
    $like_path = __DIR__ . '/../../app/models/Like.php';

    if (file_exists($database_path) && file_exists($bookmark_path) && file_exists($like_path)) {
        require_once $database_path;
        require_once $bookmark_path;
        require_once $like_path;

        try {
            $database = new Database();
            $db = $database->getConnection();

            $bookmark = new Bookmark($db);
            $bookmark->user_id = $_SESSION['user_id'];

            $like = new Like($db);
            $like->user_id = $_SESSION['user_id'];

            if (isset($_GET['id'])) {
                $bookmark->comic_id = $_GET['id'];
                $has_bookmark = $bookmark->checkBookmark();
                $bookmark_position = $bookmark->getBookmarkPosition($_SESSION['user_id'], $_GET['id']);
            }

            $user_likes = $like->getUserLikes($_SESSION['user_id']);
            $unread_notifications_count = count($user_likes);
        } catch (Exception $e) {
            error_log("Header error: " . $e->getMessage());
        }
    }
}
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-book me-1"></i> ComicHub
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>"
                        href="index.php">
                        <i class="fas fa-home me-1"></i> Главная
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'browse.php' ? 'active' : ''; ?>"
                        href="browse.php">
                        <i class="fas fa-compass me-1"></i> Все комиксы
                    </a>
                </li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'create_comic.php' ? 'active' : ''; ?>"
                            href="create_comic.php">
                            <i class="fas fa-plus me-1"></i> Создать комикс
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'my_comics.php' ? 'active' : ''; ?>"
                            href="my_comics.php">
                            <i class="fas fa-book-open me-1"></i> Мои комиксы
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'admin.php' ? 'active' : ''; ?>"
                            href="admin.php">
                            <i class="fas fa-cog me-1"></i> Админ-панель
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($bookmark_position && !empty($bookmark_position['chapter_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link text-warning"
                                href="read.php?chapter_id=<?php echo $bookmark_position['chapter_id']; ?>&page=<?php echo $bookmark_position['page_number'] ?? 1; ?>"
                                title="Продолжить чтение">
                                <i class="fas fa-bookmark me-1"></i> Продолжить
                            </a>
                        </li>
                    <?php endif; ?>

                    <li class="nav-item dropdown">
                        <a class="nav-link position-relative" href="#" id="notificationsDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-bell"></i>
                            <?php if ($unread_notifications_count > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge">
                                    <?php echo $unread_notifications_count > 99 ? '99+' : $unread_notifications_count; ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <h6 class="dropdown-header">Уведомления</h6>
                            </li>
                            <?php if ($unread_notifications_count > 0): ?>
                                <li>
                                    <a class="dropdown-item" href="profile.php?tab=likes">
                                        <i class="fas fa-heart text-danger me-2"></i>
                                        <span>Ваши лайки</span>
                                        <span class="badge bg-danger float-end"><?php echo $unread_notifications_count; ?></span>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="profile.php?tab=bookmarks">
                                        <i class="fas fa-bookmark text-warning me-2"></i>
                                        <span>Закладки</span>
                                    </a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item text-center small" href="profile.php">Все уведомления</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item text-muted" href="#"><i class="fas fa-info-circle me-2"></i>Нет новых уведомлений</a></li>
                            <?php endif; ?>
                        </ul>
                    </li>

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <?php if (!empty($_SESSION['avatar'])): ?>
                                <?php
                                $avatar_path = 'uploads/avatars/' . $_SESSION['avatar'];
                                if (file_exists($avatar_path)):
                                ?>
                                    <img src="<?php echo $avatar_path; ?>"
                                        class="user-avatar me-2"
                                        alt="<?php echo htmlspecialchars($_SESSION['username']); ?>"
                                        style="width: 32px; height: 32px; object-fit: cover; border-radius: 50%;">
                                <?php else: ?>
                                    <div class="user-avatar-placeholder me-2 d-inline-flex align-items-center justify-content-center bg-secondary rounded-circle text-white"
                                        style="width: 32px; height: 32px; font-size: 14px;">
                                        <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="user-avatar-placeholder me-2 d-inline-flex align-items-center justify-content-center bg-secondary rounded-circle text-white"
                                    style="width: 32px; height: 32px; font-size: 14px;">
                                    <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                                </div>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($_SESSION['username']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" href="profile.php">
                                    <i class="fas fa-user me-2"></i> Профиль
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="my_comics.php">
                                    <i class="fas fa-book-open me-2"></i> Мои комиксы
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="profile.php?tab=likes">
                                    <i class="fas fa-heart me-2"></i> Понравилось
                                    <?php if ($unread_notifications_count > 0): ?>
                                        <span class="badge bg-danger float-end"><?php echo $unread_notifications_count; ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="profile.php?tab=bookmarks">
                                    <i class="fas fa-bookmark me-2"></i> Закладки
                                </a>
                            </li>
                            <?php if ($_SESSION['role'] == 'admin'): ?>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <a class="dropdown-item" href="admin.php">
                                        <i class="fas fa-cog me-2"></i> Админ-панель
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li>
                                <a class="dropdown-item" href="logout.php">
                                    <i class="fas fa-sign-out-alt me-2"></i> Выйти
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'login.php' ? 'active' : ''; ?>"
                            href="login.php">
                            <i class="fas fa-sign-in-alt me-1"></i> Войти
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'register.php' ? 'active' : ''; ?>"
                            href="register.php">
                            <i class="fas fa-user-plus me-1"></i> Регистрация
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<style>
    .user-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        object-fit: cover;
    }

    .user-avatar-placeholder {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        font-weight: bold;
    }

    .navbar-nav .nav-link {
        transition: color 0.3s ease;
    }

    .navbar-nav .nav-link:hover {
        color: rgba(255, 255, 255, 0.8) !important;
    }

    .dropdown-menu {
        border: none;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        min-width: 250px;
    }

    .dropdown-item {
        transition: background-color 0.3s ease;
        padding: 0.5rem 1rem;
    }

    .dropdown-item:hover {
        background-color: #f8f9fa;
    }

    .notification-badge {
        font-size: 0.7em;
        padding: 0.25em 0.5em;
    }

    .dropdown-header {
        font-size: 0.875rem;
        font-weight: 600;
        color: #6c757d;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        updateNotificationBadges();
    });

    function updateNotificationBadges() {
        const badges = document.querySelectorAll('.badge');
        badges.forEach(badge => {
            const count = parseInt(badge.textContent) || 0;
            if (count > 0) {
                badge.style.display = 'inline-block';
            } else {
                badge.style.display = 'none';
            }
        });
    }
</script>