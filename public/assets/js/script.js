class ComicHub {
    constructor() {
        this.init();
    }

    init() {
        document.addEventListener('DOMContentLoaded', () => {
            this.initTooltips();
            this.initSmoothScroll();
            this.initAutoSave();
            this.initConfirmations();
            this.initLiveSearch();
            this.initNotificationSystem();
            this.updateNotificationBadges();

            console.log('ComicHub scripts loaded successfully!');
        });
    }

    initTooltips() {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(tooltipTriggerEl => {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }

    initSmoothScroll() {
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', (e) => {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    }

    initAutoSave() {
        const autoSaveForms = document.querySelectorAll('form[data-autosave]');
        autoSaveForms.forEach(form => {
            const formId = form.id || 'form-' + Math.random().toString(36).substr(2, 9);

            form.addEventListener('input', () => {
                const formData = new FormData(form);
                const data = {};
                formData.forEach((value, key) => {
                    data[key] = value;
                });
                localStorage.setItem('autosave-' + formId, JSON.stringify(data));
            });

            const savedData = localStorage.getItem('autosave-' + formId);
            if (savedData) {
                const data = JSON.parse(savedData);
                Object.keys(data).forEach(key => {
                    const input = form.querySelector(`[name="${key}"]`);
                    if (input) {
                        input.value = data[key];
                    }
                });
            }

            form.addEventListener('submit', () => {
                localStorage.removeItem('autosave-' + formId);
            });
        });
    }

    initConfirmations() {
        document.querySelectorAll('form[data-confirm]').forEach(form => {
            form.addEventListener('submit', (e) => {
                const message = form.getAttribute('data-confirm') || 'Вы уверены?';
                if (!confirm(message)) {
                    e.preventDefault();
                }
            });
        });
    }

    initLiveSearch() {
        const searchInputs = document.querySelectorAll('input[data-live-search]');
        searchInputs.forEach(input => {
            let timeout;
            input.addEventListener('input', () => {
                clearTimeout(timeout);
                timeout = setTimeout(() => {
                    const searchUrl = input.getAttribute('data-search-url');
                    const searchTerm = input.value;

                    if (searchTerm.length >= 2 || searchTerm.length === 0) {
                        this.loadContent(`${searchUrl}?q=${encodeURIComponent(searchTerm)}`, 'search-results');
                    }
                }, 500);
            });
        });
    }

    initNotificationSystem() {
        this.injectNotificationStyles();

        this.handleActionForms();
    }

    injectNotificationStyles() {
        const styles = `
            .comichub-notification {
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 1060;
                min-width: 300px;
                max-width: 500px;
                animation: comichubNotificationSlideIn 0.3s ease;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                border: none;
                border-radius: 8px;
            }
            
            .comichub-notification.fade-out {
                animation: comichubNotificationSlideOut 0.3s ease forwards;
            }
            
            @keyframes comichubNotificationSlideIn {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
            
            @keyframes comichubNotificationSlideOut {
                from {
                    transform: translateX(0);
                    opacity: 1;
                }
                to {
                    transform: translateX(100%);
                    opacity: 0;
                }
            }
            
            .notification-badge {
                position: absolute;
                top: -5px;
                right: -5px;
                font-size: 0.7em;
                padding: 0.25em 0.5em;
            }
        `;

        const styleSheet = document.createElement('style');
        styleSheet.textContent = styles;
        document.head.appendChild(styleSheet);
    }

    showNotification(message, type = 'info', duration = 4000) {
        this.removeAllNotifications();

        const notification = document.createElement('div');
        notification.className = `alert alert-${type} alert-dismissible fade show comichub-notification`;
        notification.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="fas ${this.getNotificationIcon(type)} me-2"></i>
                <div class="flex-grow-1">${message}</div>
                <button type="button" class="btn-close btn-close-white" onclick="comicHub.closeNotification(this)"></button>
            </div>
        `;

        document.body.appendChild(notification);

        setTimeout(() => {
            this.closeNotificationElement(notification);
        }, duration);

        return notification;
    }

    getNotificationIcon(type) {
        const icons = {
            success: 'fa-check-circle',
            danger: 'fa-exclamation-triangle',
            warning: 'fa-exclamation-circle',
            info: 'fa-info-circle'
        };
        return icons[type] || 'fa-info-circle';
    }

    closeNotification(closeButton) {
        const notification = closeButton.closest('.comichub-notification');
        this.closeNotificationElement(notification);
    }

    closeNotificationElement(notification) {
        if (notification && notification.parentNode) {
            notification.classList.add('fade-out');
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 300);
        }
    }

    removeAllNotifications() {
        document.querySelectorAll('.comichub-notification').forEach(notification => {
            notification.remove();
        });
    }

    handleActionForms() {
        document.addEventListener('submit', (e) => {
            const form = e.target;
            const action = form.querySelector('input[name="action"]')?.value;

            if (action && (action === 'toggle_like' || action === 'toggle_bookmark')) {
                e.preventDefault();
                this.handleQuickAction(form, action);
            }
        });
    }

    handleQuickAction(form, action) {
        const button = form.querySelector('button[type="submit"]');
        const originalText = button.innerHTML;

        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Загрузка...';

        const formData = new FormData(form);

        fetch(form.action || window.location.href, {
            method: 'POST',
            body: formData
        })
            .then(response => response.text())
            .then(() => {
                let message = '';

                if (action === 'toggle_like') {
                    const isLiked = button.classList.contains('btn-danger');
                    message = isLiked ? '❤️ Лайк удален' : '❤️ Лайк добавлен!';

                    if (isLiked) {
                        button.classList.remove('btn-danger');
                        button.classList.add('btn-outline-danger');
                        button.innerHTML = '<i class="fas fa-heart"></i> Лайк';
                    } else {
                        button.classList.remove('btn-outline-danger');
                        button.classList.add('btn-danger');
                        button.innerHTML = '<i class="fas fa-heart"></i> Убрать лайк';
                    }

                    this.updateLikeCount();

                } else if (action === 'toggle_bookmark') {
                    const isBookmarked = button.classList.contains('btn-warning');
                    message = isBookmarked ? '🔖 Убрано из закладок' : '🔖 Добавлено в закладки!';

                    if (isBookmarked) {
                        button.classList.remove('btn-warning');
                        button.classList.add('btn-outline-warning');
                        button.innerHTML = '<i class="fas fa-bookmark"></i> В закладки';
                    } else {
                        button.classList.remove('btn-outline-warning');
                        button.classList.add('btn-warning');
                        button.innerHTML = '<i class="fas fa-bookmark"></i> Убрать закладку';
                    }
                }

                this.showNotification(message, 'success', 2000);

                setTimeout(() => {
                    this.updateNotificationBadges();
                }, 500);

            })
            .catch(error => {
                console.error('Error:', error);
                this.showNotification('Ошибка соединения', 'danger');
                button.innerHTML = originalText;
            })
            .finally(() => {
                button.disabled = false;
            });
    }

    updateLikeCount() {
        const likeCounters = document.querySelectorAll('.like-count');
        likeCounters.forEach(counter => {
            const currentCount = parseInt(counter.textContent) || 0;
        });
    }

    updateNotificationBadges() {
        this.getUserLikesCount().then(likesCount => {
            this.updateAllNotificationBadges(likesCount);
        }).catch(() => {
            this.updateAllNotificationBadges(0);
        });
    }

    async getUserLikesCount() {
        try {
            const response = await fetch('api/user-stats.php');
            const data = await response.json();
            return data.likes_count || 0;
        } catch (error) {
            console.error('Error fetching user stats:', error);
            return 0;
        }
    }

    updateAllNotificationBadges(count) {
        const navBadges = document.querySelectorAll('#notificationsDropdown .badge, .notification-badge');
        navBadges.forEach(badge => {
            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : count;
                badge.style.display = 'inline-block';
            } else {
                badge.style.display = 'none';
            }
        });

        const profileBadges = document.querySelectorAll('.dropdown-item .badge');
        profileBadges.forEach(badge => {
            if (badge.textContent.includes('Понравилось')) {
                if (count > 0) {
                    badge.textContent = count;
                    badge.style.display = 'inline-block';
                } else {
                    badge.style.display = 'none';
                }
            }
        });

        const notificationItems = document.querySelectorAll('.dropdown-item');
        notificationItems.forEach(item => {
            if (item.textContent.includes('Нет новых уведомлений')) {
                item.textContent = count > 0 ?
                    `У вас ${count} новых уведомлений` :
                    'Нет новых уведомлений';
            }
        });
    }

    loadContent(url, containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;

        container.innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"></div></div>';

        fetch(url)
            .then(response => response.text())
            .then(html => {
                container.innerHTML = html;
            })
            .catch(error => {
                container.innerHTML = '<div class="alert alert-danger">Ошибка загрузки</div>';
                console.error('Error loading content:', error);
            });
    }

    static formatNumber(num) {
        if (num >= 1000000) {
            return (num / 1000000).toFixed(1) + 'M';
        }
        if (num >= 1000) {
            return (num / 1000).toFixed(1) + 'K';
        }
        return num.toString();
    }

    static formatDate(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diff = now - date;

        const minute = 60 * 1000;
        const hour = minute * 60;
        const day = hour * 24;

        if (diff < minute) {
            return 'только что';
        } else if (diff < hour) {
            const minutes = Math.floor(diff / minute);
            return `${minutes} мин. назад`;
        } else if (diff < day) {
            const hours = Math.floor(diff / hour);
            return `${hours} ч. назад`;
        } else {
            return date.toLocaleDateString('ru-RU');
        }
    }

    static copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => {
            comicHub.showNotification('Скопировано в буфер обмена', 'success');
        }).catch(() => {
            const textArea = document.createElement('textarea');
            textArea.value = text;
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand('copy');
            document.body.removeChild(textArea);
            comicHub.showNotification('Скопировано в буфер обмена', 'success');
        });
    }
}

const comicHub = new ComicHub();

window.showNotification = (message, type = 'info') => comicHub.showNotification(message, type);
window.ComicHub = ComicHub;