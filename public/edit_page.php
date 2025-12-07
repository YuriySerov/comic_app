<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit();
}

require_once '../app/config/database.php';
require_once '../app/models/ComicPage.php';

$database = new Database();
$db = $database->getConnection();

$comic_page = new ComicPage($db);

$page_id = isset($_GET['page_id']) ? $_GET['page_id'] : die('ID страницы не указан');
$comic_page->id = $page_id;
$page_data = $comic_page->readOne();

if ($page_data['author_id'] != $_SESSION['user_id'] && $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';

if (isset($_POST['update_elements'])) {
    $comic_page->id = $page_id;
    $comic_page->elements = isset($_POST['elements']) ? $_POST['elements'] : '[]';

    if ($comic_page->updateElements()) {
        $success = "Элементы страницы успешно обновлены!";
        $page_data['elements'] = $comic_page->elements;
    } else {
        $error = "Ошибка обновления элементов";
    }
}

if (isset($_POST['update_content'])) {
    $comic_page->id = $page_id;
    $comic_page->content = isset($_POST['content']) ? $_POST['content'] : '';

    if ($comic_page->update()) {
        $success = "Контент страницы успешно обновлен!";
        $page_data['content'] = $comic_page->content;
    } else {
        $error = "Ошибка обновления контента";
    }
}

$elements_json = isset($page_data['elements']) && $page_data['elements'] !== null && $page_data['elements'] !== '' ? $page_data['elements'] : '[]';
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактирование страницы - ComicHub</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        body {
            background: #f6f7fb;
        }

        .comic-image-container {
            position: relative;
            display: inline-block;
            background: #fff;
            border-radius: 8px;
            padding: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }

        .speech-bubble {
            position: absolute;
            background: #fff;
            border: 2px solid #000;
            border-radius: 22px;
            cursor: move;
            resize: both;
            transform: translate(-50%, -50%);
            box-sizing: border-box;
            padding: 10px 14px;

            overflow: visible !important;
        }

        .speech-bubble .bubble-content {
            max-height: 100%;
            max-width: 100%;
            overflow: auto;
        }


        .speech-bubble::before {
            content: "";
            position: absolute;
            bottom: -18px;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 0;
            border-left: 14px solid transparent;
            border-right: 14px solid transparent;
            border-top: 18px solid black;
            z-index: 0;
        }

        .speech-bubble::after {
            content: "";
            position: absolute;
            bottom: -16px;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 0;
            border-left: 12px solid transparent;
            border-right: 12px solid transparent;
            border-top: 16px solid #fff;
            z-index: 1;
        }



        .speech-bubble-speech {
            background: #fff;
            border-color: #000;
        }

        .speech-bubble-thought {
            background: #f0f0f0;
            border-color: #666;
            border-style: dashed;
        }

        .speech-bubble-caption {
            background: rgba(255, 255, 255, 0.95);
            border: none;
            border-radius: 8px;
            font-style: italic;
        }

        .editor-toolbar {
            background: #e9ecef;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 18px;
        }

        .elements-list {
            max-height: 320px;
            overflow-y: auto;
        }

        .element-item {
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 8px;
            margin-bottom: 8px;
            background: #fff;
        }

        .element-item:hover {
            background: #f8f9fa;
        }

        .drawing-mode {
            cursor: crosshair !important;
        }

        .drawing-mode .comic-image-container {
            border: 2px dashed #0d6efd;
        }

        #comicImage {
            max-height: 70vh;
            display: block;
        }

        @media (max-width: 767px) {
            .speech-bubble {
                font-size: 12px;
                min-width: 50px;
                min-height: 34px;
            }
        }
    </style>
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12 mb-3">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h4><?php echo htmlspecialchars($page_data['comic_title']); ?></h4>
                                <h5>Глава: <?php echo htmlspecialchars($page_data['chapter_title']); ?> - Страница <?php echo htmlspecialchars($page_data['page_number']); ?></h5>
                            </div>
                            <div class="btn-group">
                                <a href="edit_chapter.php?chapter_id=<?php echo urlencode($page_data['chapter_id']); ?>" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-1"></i>Назад к главе
                                </a>
                                <a href="read.php?chapter_id=<?php echo urlencode($page_data['chapter_id']); ?>&page=<?php echo urlencode($page_data['page_number']); ?>" class="btn btn-primary">
                                    <i class="fas fa-eye me-1"></i>Просмотр
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Редактор страницы</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                            </div>
                        <?php endif; ?>

                        <div class="comic-editor-area mb-4">
                            <div class="comic-image-container position-relative" id="imageContainer">
                                <img src="uploads/comics/pages/<?php echo htmlspecialchars($page_data['image_url']); ?>"
                                    id="comicImage"
                                    class="img-fluid rounded border"
                                    alt="Страница комикса">

                                <div id="speechBubblesArea" class="position-absolute top-0 start-0 w-100 h-100" style="pointer-events: none;"></div>
                            </div>
                        </div>

                        <div class="editor-toolbar d-flex flex-wrap align-items-center mb-3">
                            <div class="btn-group me-2 mb-2">
                                <button type="button" class="btn btn-outline-primary" id="addTextBubble">
                                    <i class="fas fa-comment me-1"></i>Добавить текстовый пузырь
                                </button>
                                <button type="button" class="btn btn-outline-secondary" id="clearAllBubbles">
                                    <i class="fas fa-trash me-1"></i>Удалить все пузыри
                                </button>
                            </div>

                            <div class="form-check form-check-inline me-3 mb-2">
                                <input class="form-check-input" type="checkbox" id="enableDrawing">
                                <label class="form-check-label" for="enableDrawing">Режим рисования</label>
                            </div>

                            <small class="text-muted ms-auto">Двойной клик по пузырю — редактировать</small>
                        </div>

                        <form method="post" id="elementsForm">
                            <input type="hidden" name="update_elements" value="1">
                            <input type="hidden" name="elements" id="elementsData" value='<?php echo htmlspecialchars($elements_json, ENT_QUOTES); ?>'>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save me-1"></i>Сохранить элементы
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Элементы страницы</h5>
                    </div>
                    <div class="card-body">
                        <div id="elementsList" class="elements-list mb-3">
                        </div>

                        <form method="post">
                            <input type="hidden" name="update_content" value="1">
                            <div class="mb-3">
                                <label for="content" class="form-label">
                                    <i class="fas fa-align-left me-1"></i>Дополнительный текст страницы
                                </label>
                                <textarea class="form-control" id="content" name="content" rows="6"
                                    placeholder="Введите дополнительный текст для страницы..."><?php echo htmlspecialchars($page_data['content']); ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i>Сохранить текст
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="bubbleModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Редактирование текстового пузыря</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="bubbleText" class="form-label">Текст пузыря</label>
                        <textarea class="form-control" id="bubbleText" rows="4" placeholder="Введите текст..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="bubbleStyle" class="form-label">Стиль пузыря</label>
                        <select class="form-select" id="bubbleStyle">
                            <option value="speech">Речевой пузырь</option>
                            <option value="thought">Пузырь мысли</option>
                            <option value="caption">Подпись</option>
                        </select>
                    </div>
                    <div class="form-text">Изменение размера можно делать перетаскиванием углов пузыря.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Отмена
                    </button>
                    <button type="button" class="btn btn-danger" id="deleteBubble">
                        <i class="fas fa-trash me-1"></i>Удалить
                    </button>
                    <button type="button" class="btn btn-primary" id="saveBubble">
                        <i class="fas fa-save me-1"></i>Сохранить
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        class ComicEditor {
            constructor() {
                const raw = document.getElementById('elementsData').value || '[]';
                try {
                    this.elements = JSON.parse(raw);
                    if (!Array.isArray(this.elements)) this.elements = [];
                } catch (e) {
                    console.error('Invalid elements JSON, fall back to []', e);
                    this.elements = [];
                }

                this.currentBubble = null;
                this.isDrawing = false;
                this.dragState = null;

                this.image = document.getElementById('comicImage');
                this.area = document.getElementById('speechBubblesArea');
                this.container = document.getElementById('imageContainer');
                this.elementsList = document.getElementById('elementsList');

                this.modalEl = document.getElementById('bubbleModal');
                this.modal = new bootstrap.Modal(this.modalEl);
                this.bubbleText = document.getElementById('bubbleText');
                this.bubbleStyle = document.getElementById('bubbleStyle');

                this.onPointerMove = this.onPointerMove.bind(this);
                this.onPointerUp = this.onPointerUp.bind(this);

                this.init();
            }

            init() {
                this.renderBubbles();
                this.setupUI();
                this.updateDrawingMode();
                console.log('ComicEditor initialized with', this.elements.length, 'elements');
            }

            setupUI() {
                document.getElementById('addTextBubble').addEventListener('click', () => {
                    this.isDrawing = true;
                    document.getElementById('enableDrawing').checked = true;
                    this.updateDrawingMode();
                    alert('Режим рисования включен. Кликните по изображению, чтобы добавить пузырь.');
                });

                document.getElementById('enableDrawing').addEventListener('change', (e) => {
                    this.isDrawing = e.target.checked;
                    this.updateDrawingMode();
                });

                document.getElementById('clearAllBubbles').addEventListener('click', () => {
                    if (!this.elements.length) return;
                    if (confirm('Удалить все текстовые пузыри?')) {
                        this.elements = [];
                        this.renderBubbles();
                    }
                });

                this.image.addEventListener('click', (e) => {
                    if (!this.isDrawing) return;
                    const rect = this.image.getBoundingClientRect();
                    const x = ((e.clientX - rect.left) / rect.width) * 100;
                    const y = ((e.clientY - rect.top) / rect.height) * 100;
                    this.addBubbleAt(x, y);
                });

                document.getElementById('saveBubble').addEventListener('click', () => this.saveBubble());
                document.getElementById('deleteBubble').addEventListener('click', () => this.deleteBubble());

                this.modalEl.addEventListener('hidden.bs.modal', () => {
                    this.currentBubble = null;
                });
            }

            updateDrawingMode() {
                if (this.isDrawing) {
                    this.container.classList.add('drawing-mode');
                    this.area.style.pointerEvents = 'none';
                    this.image.style.cursor = 'crosshair';
                } else {
                    this.container.classList.remove('drawing-mode');
                    this.area.style.pointerEvents = 'auto';
                    this.image.style.cursor = 'default';
                }
            }

            addBubbleAt(x, y) {
                const newBubble = {
                    id: Date.now() + Math.floor(Math.random() * 1000),
                    type: 'text',
                    x: Math.max(0, Math.min(100, x)),
                    y: Math.max(0, Math.min(100, y)),
                    width: 20,
                    height: 12,
                    text: 'Новый текст',
                    style: 'speech'
                };

                this.elements.push(newBubble);
                this.renderBubbles();

                setTimeout(() => this.openModalFor(newBubble.id), 80);
            }

            renderBubbles() {
                this.area.innerHTML = '';
                this.elementsList.innerHTML = '';

                this.elements.forEach((el, idx) => {
                    this.createBubbleElement(el, idx);
                    this.createListItem(el, idx);
                });

                document.getElementById('elementsData').value = JSON.stringify(this.elements);
            }

            createBubbleElement(data) {
                const bubble = document.createElement('div');
                bubble.className = `speech-bubble speech-bubble-${data.style}`;
                bubble.style.left = data.x + '%';
                bubble.style.top = data.y + '%';
                bubble.style.width = data.width + '%';
                bubble.style.height = data.height + '%';
                bubble.textContent = data.text;
                bubble.dataset.id = data.id;

                bubble.style.pointerEvents = 'auto';

                bubble.addEventListener('dblclick', (ev) => {
                    ev.stopPropagation();
                    this.openModalFor(data.id);
                });

                bubble.addEventListener('pointerdown', (ev) => {
                    if (this.isDrawing) return;
                    ev.preventDefault();
                    bubble.setPointerCapture(ev.pointerId);

                    const rect = bubble.getBoundingClientRect();
                    const containerRect = this.container.getBoundingClientRect();

                    const offsetX = ev.clientX - rect.left;
                    const offsetY = ev.clientY - rect.top;

                    this.dragState = {
                        id: data.id,
                        offsetX,
                        offsetY,
                        pointerId: ev.pointerId,
                        containerRect
                    };

                    window.addEventListener('pointermove', this.onPointerMove);
                    window.addEventListener('pointerup', this.onPointerUp);
                });

                const ro = new ResizeObserver(() => {
                    const contRect = this.container.getBoundingClientRect();
                    const bRect = bubble.getBoundingClientRect();
                    data.width = (bRect.width / contRect.width) * 100;
                    data.height = (bRect.height / contRect.height) * 100;
                    document.getElementById('elementsData').value = JSON.stringify(this.elements);
                });
                ro.observe(bubble);

                this.area.appendChild(bubble);
            }

            onPointerMove(e) {
                if (!this.dragState) return;
                const ds = this.dragState;
                const cont = this.container.getBoundingClientRect();
                let left = ((e.clientX - cont.left - ds.offsetX) / cont.width) * 100;
                let top = ((e.clientY - cont.top - ds.offsetY) / cont.height) * 100;

                left = Math.max(0, Math.min(100, left));
                top = Math.max(0, Math.min(100, top));

                const el = this.elements.find(x => x.id == ds.id);
                if (el) {
                    el.x = left;
                    el.y = top;
                    const dom = this.area.querySelector(`[data-id="${el.id}"]`);
                    if (dom) {
                        dom.style.left = el.x + '%';
                        dom.style.top = el.y + '%';
                    }
                    document.getElementById('elementsData').value = JSON.stringify(this.elements);
                }
            }

            onPointerUp(e) {
                if (!this.dragState) return;
                window.removeEventListener('pointermove', this.onPointerMove);
                window.removeEventListener('pointerup', this.onPointerUp);
                this.dragState = null;
            }

            createListItem(data, idx) {
                const item = document.createElement('div');
                item.className = 'element-item d-flex justify-content-between align-items-start';
                item.innerHTML = `
            <div style="max-width:65%">
                <strong>Пузырь ${idx + 1}</strong>
                <div class="text-muted small text-truncate">${(data.text || '').slice(0, 60)}</div>
            </div>
            <div class="btn-group btn-group-sm">
                <button class="btn btn-outline-primary edit-btn" title="Редактировать"><i class="fas fa-edit"></i></button>
                <button class="btn btn-outline-danger del-btn" title="Удалить"><i class="fas fa-trash"></i></button>
            </div>
        `;

                item.querySelector('.edit-btn').addEventListener('click', () => this.openModalFor(data.id));
                item.querySelector('.del-btn').addEventListener('click', () => {
                    if (!confirm('Удалить этот пузырь?')) return;
                    this.elements = this.elements.filter(x => x.id !== data.id);
                    this.renderBubbles();
                });

                this.elementsList.appendChild(item);
            }

            openModalFor(id) {
                const el = this.elements.find(x => x.id == id);
                if (!el) return;
                this.currentBubble = el;
                this.bubbleText.value = el.text;
                this.bubbleStyle.value = el.style;
                this.modal.show();
            }

            saveBubble() {
                if (!this.currentBubble) return;
                this.currentBubble.text = this.bubbleText.value;
                this.currentBubble.style = this.bubbleStyle.value;

                this.renderBubbles();
                this.modal.hide();
                this.currentBubble = null;
            }

            deleteBubble() {
                if (!this.currentBubble) return;
                if (!confirm('Подтвердите удаление пузыря')) return;

                this.elements = this.elements.filter(x => x.id !== this.currentBubble.id);
                this.renderBubbles();
                this.modal.hide();
                this.currentBubble = null;
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            window.comicEditor = new ComicEditor();
            console.log('ComicEditor ready');
        });
    </script>
</body>

</html>