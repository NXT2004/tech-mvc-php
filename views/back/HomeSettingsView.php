<?php
require_once __DIR__ . '/../../app/config.php';

$modules = $data['modules'] ?? [];
$products = $data['products'] ?? [];
$posts = $data['posts'] ?? [];
$status = $data['status'] ?? null;
$activeTab = $data['activeTab'] ?? 'home';
$productLayouts = $data['productLayouts'] ?? [];
$imageModes = $data['imageModes'] ?? [];
$postModes = $data['postModes'] ?? [];
$infoFiles = $data['infoFiles'] ?? [];
$infoPage = $data['infoPage'] ?? null;
$activeInfoFile = $data['activeInfoFile'] ?? null;
$infoStatus = $data['infoStatus'] ?? null;
$activeInfoForFront = $data['activeInfoForFront'] ?? null;
?>
<link rel="stylesheet" href="<?= APP_URL ?>/app/libraries/simplemde-markdown-editor/simplemde.min.css">

<div class="container">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h2 class="mb-1">Quản lý Trang</h2>
            <p class="text-muted mb-0">Quản lý Trang chủ và Trang thông tin. Kéo thả module để thay đổi thứ tự, có thể thêm nhiều block giống nhau.</p>
        </div>
    </div>

    <?php if ($status === 'saved'): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            Đã lưu cấu hình trang chủ.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <ul class="nav nav-tabs mb-3" id="homeSettingsTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= ($activeTab === 'home') ? 'active' : '' ?>" id="tab-home-btn"
                    data-bs-toggle="tab" data-bs-target="#tab-home" type="button" role="tab"
                    aria-controls="tab-home" aria-selected="<?= ($activeTab === 'home') ? 'true' : 'false' ?>"
                    data-tab="home">
                Trang chủ
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= ($activeTab === 'info') ? 'active' : '' ?>" id="tab-info-btn"
                    data-bs-toggle="tab" data-bs-target="#tab-info" type="button" role="tab"
                    aria-controls="tab-info" aria-selected="<?= ($activeTab === 'info') ? 'true' : 'false' ?>"
                    data-tab="info">
                Trang thông tin
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade <?= ($activeTab === 'home') ? 'show active' : '' ?>" id="tab-home" role="tabpanel" aria-labelledby="tab-home-btn">
            <form method="post" action="<?= APP_URL ?>/HomeSettings/save" enctype="multipart/form-data" id="modulesForm">
                <input type="hidden" name="modules_payload" id="modulesPayload">
                <input type="hidden" name="active_tab" id="activeTabInput" value="<?= htmlspecialchars($activeTab) ?>">

                <div class="row g-3">
                    <div class="col-lg-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="flex-grow-1">
                                        <h5 class="card-title mb-1">Thêm module</h5>
                                        <div class="text-muted small">Chọn loại block cần kéo vào trang chủ.</div>
                                    </div>
                                </div>
                                <div class="d-grid gap-2">
                                    <button class="btn btn-outline-primary" type="button" data-add="image">+ Ảnh</button>
                                    <button class="btn btn-outline-success" type="button" data-add="product_list">+ Danh sách sản phẩm</button>
                                    <button class="btn btn-outline-secondary" type="button" data-add="post_list">+ Danh sách bài viết</button>
                                </div>
                                <hr>
                                <div class="small text-muted">
                                    - Kéo thả để đổi thứ tự.<br>
                                    - Tối đa 10 sản phẩm/bài viết mọi module.<br>
                                    - Có thể thêm nhiều module cùng loại.
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-8">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h5 class="mb-0">Cấu trúc trang chủ</h5>
                                    <span class="badge bg-light text-dark" id="moduleCountBadge"></span>
                                </div>
                                <div class="small text-muted mb-2">Kéo thả để thay đổi thứ tự hiển thị.</div>
                                <div id="modulesList" class="list-group gap-2 border rounded p-2" aria-live="polite"></div>
                                <div class="text-muted text-center py-4 d-none" id="emptyPlaceholder">
                                    Chưa có module nào. Hãy chọn "Thêm module".
                                </div>
                            </div>
                            <div class="card-footer d-flex justify-content-end gap-2">
                                <button type="submit" class="btn btn-primary">Lưu cấu hình</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <div class="tab-pane fade <?= ($activeTab === 'info') ? 'show active' : '' ?>" id="tab-info" role="tabpanel" aria-labelledby="tab-info-btn">
            <?php if ($infoStatus === 'saved'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Đã lưu trang thông tin.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif ($infoStatus === 'deleted'): ?>
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    Đã xóa trang thông tin.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif ($infoStatus === 'error'): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    Không xử lý được file được chọn.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif ($infoStatus === 'activated'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Đã chọn file hiển thị cho trang thông tin.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <div class="row g-3">
                <div class="col-lg-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <h5 class="card-title mb-1">Danh sách file</h5>
                                    <div class="text-muted small">Lưu tại public/info</div>
                                </div>
                                <a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/HomeSettings/show?tab=info">Tạo file mới</a>
                            </div>
                            <?php if (!empty($infoFiles)): ?>
                                <div class="d-flex flex-column gap-2">
                                    <?php foreach ($infoFiles as $file): $isActive = ($activeInfoFile === $file['name']); ?>
                                        <div class="border rounded p-2 <?= $isActive ? 'border-primary' : 'border-light' ?>">
                                            <div class="small mb-2">
                                                <div class="fw-semibold"><?= htmlspecialchars($file['name']) ?></div>
                                                <?php if ($activeInfoForFront === $file['name']): ?>
                                                    <div class="mt-1">
                                                        <span class="badge bg-success">Đang hiển thị</span>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="text-muted">Cập nhật: <?= htmlspecialchars($file['updated_at'] ?? '') ?></div>
                                            </div>
                                            <div class="d-flex flex-wrap gap-2">
                                                <a class="btn btn-sm <?= $isActive ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= APP_URL ?>/HomeSettings/show?tab=info&info_file=<?= urlencode($file['name']) ?>">Tải</a>
                                                <form method="post" action="<?= APP_URL ?>/HomeSettings/setInfoActive" class="d-inline">
                                                    <input type="hidden" name="info_file" value="<?= htmlspecialchars($file['name']) ?>">
                                                    <button type="submit" class="btn btn-sm <?= ($activeInfoForFront === $file['name']) ? 'btn-success' : 'btn-outline-success' ?>">
                                                        <?= ($activeInfoForFront === $file['name']) ? 'Đang hiển thị' : 'Chọn hiển thị' ?>
                                                    </button>
                                                </form>
                                                <form method="post" action="<?= APP_URL ?>/HomeSettings/deleteInfo" onsubmit="return confirm('Xóa file này?');" class="d-inline">
                                                    <input type="hidden" name="info_file" value="<?= htmlspecialchars($file['name']) ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-light border">Chưa có file nào. Nhấn "Tạo file mới" để bắt đầu.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <form method="post" action="<?= APP_URL ?>/HomeSettings/saveInfo" id="infoForm">
                                <input type="hidden" name="info_current_file" id="infoCurrentFile" value="<?= htmlspecialchars($activeInfoFile ?? '') ?>">
                                <input type="hidden" name="info_save_mode" id="infoSaveMode" value="update">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                                    <div>
                                        <div class="text-muted small">File đang chỉnh</div>
                                        <?php if ($activeInfoFile): ?>
                                            <div class="fw-semibold"><?= htmlspecialchars($activeInfoFile) ?></div>
                                            <div class="text-muted small">Cập nhật <?= htmlspecialchars($infoPage['updated_at'] ?? '') ?></div>
                                        <?php else: ?>
                                            <div class="text-muted small fst-italic">Chưa chọn file - tạo mới.</div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="button" class="btn btn-outline-secondary" id="infoNewBtn">Tạo mới</button>
                                        <button type="button" class="btn btn-primary" id="infoSaveBtn">Lưu</button>
                                        <button type="button" class="btn btn-success" id="infoSaveAsNewBtn">Lưu thành file mới</button>
                                    </div>
                                </div>
                                <textarea name="info_content" id="infoContent" rows="16"><?= htmlspecialchars($infoPage['content'] ?? '') ?></textarea>
                                <div class="mt-3">
                                    <label class="form-label">Thêm ảnh vào markdown</label>
                                    <div class="input-group">
                                        <input type="file" class="form-control" id="infoImageInput" accept="image/*">
                                        <button class="btn btn-outline-primary" type="button" id="infoUploadBtn">Tải ảnh</button>
                                    </div>
                                    <div class="form-text">Ảnh lưu tại public/info/img với tên file markdown + số thứ tự. Ảnh cũng bị xóa nếu xóa file markdown.</div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="moduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="moduleModalTitle">Chỉnh sửa module</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="modalModuleKey">
                <div class="mb-3">
                    <label class="form-label">Tiêu đề / đoạn văn hiển thị</label>
                    <input type="text" class="form-control" id="moduleTitleInput" placeholder="Có thể để trống">
                </div>
                <div class="row g-3 modal-section" id="imageSection">
                    <div class="col-lg-6">
                        <div class="ratio ratio-1x1 border rounded overflow-hidden bg-light d-flex align-items-center justify-content-center">
                            <img src="<?= APP_URL ?>/public/img/default.png" alt="Preview" id="imagePreview" class="w-100 h-100" style="object-fit: cover;">
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="mb-3">
                            <label class="form-label">Chú thích (tùy chọn)</label>
                            <textarea class="form-control" rows="3" id="imageTextInput" placeholder="Thêm mô tả/caption nếu cần"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Chế độ ảnh</label>
                            <select class="form-select" id="imageModeSelect">
                                <?php foreach ($imageModes as $value => $label): ?>
                                    <option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="button" class="btn btn-outline-primary w-100" id="chooseImageBtn">Chọn / thay ảnh</button>
                        <div class="form-text">Ảnh mặc định: public/img/default.png</div>
                    </div>
                </div>

                <div class="modal-section d-none" id="productSection">
                    <div class="mb-3">
                        <label class="form-label">Sản phẩm (tối đa 10)</label>
                        <select class="form-select" id="productSelect" size="8" multiple>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= htmlspecialchars($product['id']) ?>">
                                    <?= htmlspecialchars($product['id']) ?> - <?= htmlspecialchars($product['tenSP']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Đã chọn: <span id="productSelectedCount">0</span>/10</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Chế độ hiển thị</label>
                        <select class="form-select" id="productLayoutSelect">
                            <?php foreach ($productLayouts as $value => $label): ?>
                                <option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="modal-section d-none" id="postSection">
                    <div class="mb-3">
                        <label class="form-label">Bài viết (tối đa 10)</label>
                        <select class="form-select" id="postSelect" size="8" multiple>
                            <?php foreach ($posts as $post): ?>
                                <option value="<?= htmlspecialchars($post['id']) ?>"><?= htmlspecialchars($post['tieuDe']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Đã chọn: <span id="postSelectedCount">0</span>/10</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kiểu danh sách bài viết</label>
                        <select class="form-select" id="postModeSelect">
                            <?php foreach ($postModes as $value => $label): ?>
                                <option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Chế độ "Bài viết mới" bỏ qua danh sách đã chọn và lấy bài mới nhất.</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary" id="saveModuleBtn">Lưu module</button>
            </div>
        </div>
    </div>
</div>

<style>
    #modulesList .module-item { border: 1px dashed #d0d7de; padding: 12px; border-radius: 12px; background: #fff; }
    #modulesList .module-item.dragging { opacity: 0.6; }
    #modulesList .drag-handle { cursor: grab; }
    .module-thumb { width: 70px; height: 70px; object-fit: cover; border-radius: 10px; border: 1px solid #eee; }
    .pill { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; background: #f0f4ff; color: #0d6efd; font-weight: 600; font-size: 13px; }
</style>

<script src="<?= APP_URL ?>/app/libraries/simplemde-markdown-editor/simplemde.min.js"></script>
<script>
(function() {
    const APP_URL = '<?= APP_URL ?>';
    const modulesList = document.getElementById('modulesList');
    const modulesPayload = document.getElementById('modulesPayload');
    const moduleCountBadge = document.getElementById('moduleCountBadge');
    const emptyPlaceholder = document.getElementById('emptyPlaceholder');
    const moduleModalTitle = document.getElementById('moduleModalTitle');
    const modalModuleKey = document.getElementById('modalModuleKey');
    const moduleTitleInput = document.getElementById('moduleTitleInput');
    const imageTextInput = document.getElementById('imageTextInput');
    const imageModeSelect = document.getElementById('imageModeSelect');
    const imagePreview = document.getElementById('imagePreview');
    const chooseImageBtn = document.getElementById('chooseImageBtn');
    const productSelect = document.getElementById('productSelect');
    const postSelect = document.getElementById('postSelect');
    const productSelectedCount = document.getElementById('productSelectedCount');
    const postSelectedCount = document.getElementById('postSelectedCount');
    const productLayoutSelect = document.getElementById('productLayoutSelect');
    const postModeSelect = document.getElementById('postModeSelect');
    const imageSection = document.getElementById('imageSection');
    const productSection = document.getElementById('productSection');
    const postSection = document.getElementById('postSection');
    const activeTabInput = document.getElementById('activeTabInput');
    const initialModules = <?= json_encode($modules, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    let modulesState = (initialModules || []).map(normalizeModule);
    const nodeMap = new Map();
    let dragKey = null;
    let currentKey = null;

    // Lazy bootstrap initializer: creates `moduleModal` when bootstrap is available; if not, injects bundle script.
    let moduleModal = null;
    let _bootstrapInitPromise = null;
    function initBootstrapOnce() {
        if (_bootstrapInitPromise) return _bootstrapInitPromise;
        _bootstrapInitPromise = new Promise((resolve) => {
            if (typeof window !== 'undefined' && window.bootstrap && typeof window.bootstrap.Modal === 'function') {
                try {
                    moduleModal = new bootstrap.Modal(document.getElementById('moduleModal'));
                } catch (e) {
                    // ignore
                }
                return resolve();
            }
            // inject bundle and initialize when loaded
            const script = document.createElement('script');
            script.src = '<?= APP_BASE ?>/public/js/bootstrap.bundle.min.js';
            script.onload = function() {
                try {
                    moduleModal = new bootstrap.Modal(document.getElementById('moduleModal'));
                } catch (e) {
                    // ignore
                }
                resolve();
            };
            script.onerror = function() { resolve(); };
            document.head.appendChild(script);
        });
        return _bootstrapInitPromise;
    }

    function normalizeModule(mod) {
        const type = mod.type || (mod.config && mod.config.type) || 'image';
        const base = {
            module_key: mod.module_key || makeKey(),
            type: type,
            title: mod.title || '',
            position: mod.position || 0,
            is_active: typeof mod.is_active === 'undefined' ? 1 : mod.is_active,
            config: mod.config || {}
        };

        if (type === 'product_list') {
            base.config = Object.assign({
                type: 'product_list',
                title: base.title || 'Danh sách sản phẩm',
                product_ids: [],
                mode: 'grid'
            }, base.config);
        } else if (type === 'post_list') {
            base.config = Object.assign({
                type: 'post_list',
                title: base.title || 'Danh sách bài viết',
                post_ids: [],
                mode: 'selected'
            }, base.config);
        } else {
            base.type = 'image';
            base.config = Object.assign({
                type: 'image',
                title: base.title || '',
                text: base.config.text || '',
                image_path: base.config.image_path || 'img/default.png',
                mode: base.config.mode || 'fill'
            }, base.config);
        }

        base.title = base.config.title || base.title || '';
        return base;
    }

    function makeKey() {
        return 'mod_' + Date.now().toString(36) + Math.random().toString(36).slice(2, 8);
    }

    function addModule(type) {
        const defaults = {
            image: {
                module_key: makeKey(),
                type: 'image',
                title: '',
                config: {type: 'image', title: '', text: '', image_path: 'img/default.png', mode: 'fill'},
                is_active: 1
            },
            product_list: {
                module_key: makeKey(),
                type: 'product_list',
                title: 'Danh sách sản phẩm',
                config: {type: 'product_list', title: 'Danh sách sản phẩm', product_ids: [], mode: 'grid'},
                is_active: 1
            },
            post_list: {
                module_key: makeKey(),
                type: 'post_list',
                title: 'Danh sách bài viết',
                config: {type: 'post_list', title: 'Danh sách bài viết', post_ids: [], mode: 'selected'},
                is_active: 1
            }
        };
        modulesState.push(normalizeModule(defaults[type] || defaults.image));
        renderModules();
    }

    function renderModules() {
        modulesList.innerHTML = '';
        moduleCountBadge.textContent = modulesState.length + ' module';
        if (modulesState.length === 0) {
            emptyPlaceholder.classList.remove('d-none');
            return;
        }
        emptyPlaceholder.classList.add('d-none');

        modulesState.forEach(mod => {
            let node = nodeMap.get(mod.module_key);
            if (!node) {
                node = buildModuleNode(mod);
                nodeMap.set(mod.module_key, node);
            }
            updateNode(node, mod);
            modulesList.appendChild(node);
        });
    }

    function buildModuleNode(mod) {
        const item = document.createElement('div');
        item.className = 'list-group-item module-item d-flex gap-3 align-items-start';
        item.dataset.key = mod.module_key;
        item.draggable = true;
        item.addEventListener('dragstart', handleDragStart);
        item.addEventListener('dragover', handleDragOver);
        item.addEventListener('drop', handleDrop);

        const fileInput = document.createElement('input');
        fileInput.type = 'file';
        fileInput.accept = 'image/*';
        fileInput.name = `module_files[${mod.module_key}]`;
        fileInput.className = 'd-none module-file';
        fileInput.dataset.key = mod.module_key;
        fileInput.addEventListener('change', () => updatePreview(mod.module_key));

        const handle = document.createElement('div');
        handle.className = 'drag-handle text-muted mt-1';
        handle.innerHTML = '&#8645;';

        const body = document.createElement('div');
        body.className = 'flex-grow-1';

        const actions = document.createElement('div');
        actions.className = 'd-flex align-items-start gap-2';

        const editBtn = document.createElement('button');
        editBtn.type = 'button';
        editBtn.className = 'btn btn-outline-secondary btn-sm';
        editBtn.dataset.action = 'edit';
        editBtn.textContent = 'Sửa';

        const deleteBtn = document.createElement('button');
        deleteBtn.type = 'button';
        deleteBtn.className = 'btn btn-outline-danger btn-sm';
        deleteBtn.dataset.action = 'delete';
        deleteBtn.textContent = 'Xóa';

        actions.append(editBtn, deleteBtn);
        item.append(handle, body, actions, fileInput);
        item.addEventListener('click', handleActionClick);
        return item;
    }

    function updateNode(node, mod) {
        node.dataset.key = mod.module_key;
        const body = node.querySelector('.flex-grow-1');
        body.innerHTML = '';

        const header = document.createElement('div');
        header.className = 'd-flex justify-content-between align-items-start gap-2';

        const titleWrap = document.createElement('div');
        const title = document.createElement('div');
        title.className = 'fw-semibold module-title';
        title.textContent = mod.title || labelForType(mod.type);
        const desc = document.createElement('div');
        desc.className = 'text-muted small module-desc';
        desc.textContent = descriptionForModule(mod);
        titleWrap.append(title, desc);

        const badge = document.createElement('span');
        badge.className = 'pill';
        badge.textContent = labelForType(mod.type);

        header.append(titleWrap, badge);

        const content = document.createElement('div');
        content.className = 'mt-2 d-flex gap-3 align-items-center';

        if (mod.type === 'image') {
            const img = document.createElement('img');
            img.className = 'module-thumb';
            img.alt = 'Preview';
            img.dataset.key = mod.module_key;
            img.src = getImagePreview(mod.module_key, mod);

            const meta = document.createElement('div');
            meta.className = 'small text-muted';
            meta.innerHTML = '<div>Chế độ: <strong>' + (mod.config.mode || 'fill') + '</strong></div>' +
                '<div>Ảnh: ' + (mod.config.image_path || 'img/default.png') + '</div>';

            content.append(img, meta);
        } else if (mod.type === 'product_list') {
            const count = (mod.config.product_ids || []).length;
            content.innerHTML = '<div class="text-muted">Sản phẩm đã chọn: <strong>' + count + '</strong> / 10</div>' +
                '<div class="text-muted">Hiển thị: <strong>' + (mod.config.mode || 'grid') + '</strong></div>';
        } else if (mod.type === 'post_list') {
            const count = (mod.config.post_ids || []).length;
            content.innerHTML = '<div class="text-muted">Bài viết đã chọn: <strong>' + count + '</strong> / 10</div>' +
                '<div class="text-muted">Chế độ: <strong>' + (mod.config.mode || 'selected') + '</strong></div>';
        }

        body.append(header, content);
    }

    function handleDragStart(e) {
        dragKey = e.currentTarget.dataset.key;
        e.currentTarget.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
    }

    function handleDragOver(e) {
        e.preventDefault();
        const target = e.currentTarget;
        const targetKey = target.dataset.key;
        if (!dragKey || dragKey === targetKey) return;
        const fromIndex = modulesState.findIndex(m => m.module_key === dragKey);
        const toIndex = modulesState.findIndex(m => m.module_key === targetKey);
        if (fromIndex === -1 || toIndex === -1) return;
        const [item] = modulesState.splice(fromIndex, 1);
        modulesState.splice(toIndex, 0, item);
        renderModules();
    }

    function handleDrop(e) {
        e.preventDefault();
        e.currentTarget.classList.remove('dragging');
        dragKey = null;
    }

    modulesList.addEventListener('dragend', () => {
        const dragging = modulesList.querySelector('.dragging');
        if (dragging) dragging.classList.remove('dragging');
        dragKey = null;
    });

    function handleActionClick(e) {
        const action = e.target.dataset.action;
        if (!action) return;
        const key = e.currentTarget.dataset.key;
        if (action === 'edit') openModal(key);
        if (action === 'delete') removeModule(key);
    }

    function openModal(key) {
        const mod = modulesState.find(m => m.module_key === key);
        if (!mod) return;
        currentKey = key;
        modalModuleKey.value = key;
        moduleModalTitle.textContent = 'Chỉnh sửa • ' + labelForType(mod.type);
        moduleTitleInput.value = mod.title || '';

        hideSections();
        if (mod.type === 'image') {
            imageSection.classList.remove('d-none');
            imageTextInput.value = mod.config.text || '';
            imageModeSelect.value = mod.config.mode || 'fill';
            imagePreview.src = getImagePreview(key, mod);
        } else if (mod.type === 'product_list') {
            productSection.classList.remove('d-none');
            setMultiSelect(productSelect, mod.config.product_ids || []);
            productLayoutSelect.value = mod.config.mode || 'grid';
            productSelectedCount.textContent = (mod.config.product_ids || []).length;
        } else if (mod.type === 'post_list') {
            postSection.classList.remove('d-none');
            setMultiSelect(postSelect, mod.config.post_ids || []);
            postModeSelect.value = mod.config.mode || 'selected';
            postSelectedCount.textContent = (mod.config.post_ids || []).length;
        }

        // Ensure bootstrap modal is initialized before showing
        initBootstrapOnce().then(() => {
            try { if (moduleModal && typeof moduleModal.show === 'function') moduleModal.show(); }
            catch (e) { /* ignore */ }
        });
    }

    function hideSections() {
        imageSection.classList.add('d-none');
        productSection.classList.add('d-none');
        postSection.classList.add('d-none');
    }

    function labelForType(type) {
        if (type === 'product_list') return 'Danh sách sản phẩm';
        if (type === 'post_list') return 'Danh sách bài viết';
        return 'Ảnh';
    }

    function descriptionForModule(mod) {
        if (mod.type === 'product_list') return mod.title || 'Danh sách sản phẩm';
        if (mod.type === 'post_list') return mod.title || 'Danh sách bài viết';
        return mod.title || 'Ảnh hero / banner';
    }

    function removeModule(key) {
        modulesState = modulesState.filter(m => m.module_key !== key);
        const node = nodeMap.get(key);
        if (node && node.parentNode) node.parentNode.removeChild(node);
        nodeMap.delete(key);
        renderModules();
    }

    function setMultiSelect(select, values) {
        const valSet = new Set(values || []);
        Array.from(select.options).forEach(opt => {
            opt.selected = valSet.has(opt.value);
        });
    }

    function getSelectedValues(select) {
        return Array.from(select.selectedOptions).map(opt => opt.value);
    }

    function limitSelection(select, max) {
        select.addEventListener('change', (e) => {
            const selected = getSelectedValues(select);
            if (selected.length > max) {
                const opt = select.options[select.selectedIndex];
                if (opt) opt.selected = false;
                alert('Chỉ được chọn tối đa ' + max + ' mục.');
            }
            if (select === productSelect) productSelectedCount.textContent = Math.min(selected.length, max);
            if (select === postSelect) postSelectedCount.textContent = Math.min(selected.length, max);
        });
    }

    limitSelection(productSelect, 10);
    limitSelection(postSelect, 10);

    document.querySelectorAll('button[data-add]').forEach(btn => {
        btn.addEventListener('click', () => addModule(btn.dataset.add));
    });

    document.getElementById('saveModuleBtn').addEventListener('click', () => {
        const key = modalModuleKey.value;
        const modIndex = modulesState.findIndex(m => m.module_key === key);
        if (modIndex === -1) return;
        const mod = modulesState[modIndex];
        mod.title = moduleTitleInput.value.trim();
        mod.config = mod.config || {};
        mod.config.title = mod.title;

        if (mod.type === 'image') {
            mod.config.text = imageTextInput.value.trim();
            mod.config.mode = imageModeSelect.value || 'fill';
        } else if (mod.type === 'product_list') {
            mod.config.product_ids = getSelectedValues(productSelect).slice(0, 10);
            productSelectedCount.textContent = mod.config.product_ids.length;
            mod.config.mode = productLayoutSelect.value || 'grid';
        } else if (mod.type === 'post_list') {
            mod.config.post_ids = getSelectedValues(postSelect).slice(0, 10);
            postSelectedCount.textContent = mod.config.post_ids.length;
            mod.config.mode = postModeSelect.value || 'selected';
        }

        modulesState[modIndex] = mod;
        updateNode(nodeMap.get(key), mod);
        // Hide modal (ensure bootstrap loaded)
        initBootstrapOnce().then(() => {
            try { if (moduleModal && typeof moduleModal.hide === 'function') moduleModal.hide(); }
            catch (e) { /* ignore */ }
        });
    });

    chooseImageBtn.addEventListener('click', () => {
        if (!currentKey) return;
        const input = modulesList.querySelector('input.module-file[data-key="' + currentKey + '"]');
        if (input) input.click();
    });

    function getImagePreview(key, mod) {
        const input = modulesList.querySelector('input.module-file[data-key="' + key + '"]');
        if (input && input.files && input.files[0]) {
            return URL.createObjectURL(input.files[0]);
        }
        const path = mod.config && mod.config.image_path ? mod.config.image_path : 'img/default.png';
        return APP_URL + '/public/' + path;
    }

    function updatePreview(key) {
        const mod = modulesState.find(m => m.module_key === key);
        if (!mod) return;
        const img = modulesList.querySelector('img.module-thumb[data-key="' + key + '"]');
        const newSrc = getImagePreview(key, mod);
        if (img) img.src = newSrc;
        if (currentKey === key) imagePreview.src = newSrc;
    }

    document.getElementById('modulesForm').addEventListener('submit', () => {
        modulesPayload.value = JSON.stringify(serializeModules());
    });

    function serializeModules() {
        return modulesState.map(mod => {
            const clone = Object.assign({}, mod);
            delete clone.tempImage;
            return clone;
        });
    }

    document.querySelectorAll('#homeSettingsTabs button[data-bs-toggle="tab"]').forEach(btn => {
        btn.addEventListener('shown.bs.tab', (event) => {
            const tab = event.target.dataset.tab || 'home';
            activeTabInput.value = tab;
        });
    });

    renderModules();
})();
</script>

<script>
(function() {
    const infoTextarea = document.getElementById('infoContent');
    if (!infoTextarea || typeof SimpleMDE === 'undefined') return;
    const infoForm = document.getElementById('infoForm');
    const infoSaveBtn = document.getElementById('infoSaveBtn');
    const infoSaveAsNewBtn = document.getElementById('infoSaveAsNewBtn');
    const infoNewBtn = document.getElementById('infoNewBtn');
    const infoSaveMode = document.getElementById('infoSaveMode');
    const infoCurrentFileInput = document.getElementById('infoCurrentFile');
    const infoUploadBtn = document.getElementById('infoUploadBtn');
    const infoImageInput = document.getElementById('infoImageInput');

    const infoEditor = new SimpleMDE({
        element: infoTextarea,
        spellChecker: false,
        status: false,
        autosave: false,
        placeholder: 'Nhập nội dung markdown cho trang thông tin...'
    });

    function submitInfo(mode) {
        if (!infoForm) return;
        infoSaveMode.value = mode;
        infoTextarea.value = infoEditor.value();
        infoForm.submit();
    }

    if (infoSaveBtn) infoSaveBtn.addEventListener('click', () => submitInfo('update'));
    if (infoSaveAsNewBtn) infoSaveAsNewBtn.addEventListener('click', () => submitInfo('new'));
    if (infoNewBtn) infoNewBtn.addEventListener('click', () => {
        infoEditor.value('');
        infoCurrentFileInput.value = '';
        infoSaveMode.value = 'update';
    });

    if (infoUploadBtn && infoImageInput) {
        const uploadSelected = () => {
            if (!infoCurrentFileInput.value) {
                alert('Hãy lưu file trước khi tải ảnh.');
                return;
            }
            if (!infoImageInput.files || !infoImageInput.files[0]) {
                infoImageInput.click();
                return;
            }
            const fd = new FormData();
            fd.append('info_image', infoImageInput.files[0]);
            fd.append('info_file', infoCurrentFileInput.value);
            fetch('<?= APP_URL ?>/HomeSettings/uploadInfoImage', {
                method: 'POST',
                body: fd
            })
                .then(res => res.json())
                .then(data => {
                    if (data && data.status === 'ok' && data.url) {
                        const snippet = '![](' + data.url + ')';
                        infoEditor.codemirror.replaceSelection(snippet + '\n');
                    } else {
                        alert((data && data.message) ? data.message : 'Không tải được ảnh.');
                    }
                })
                .catch(() => alert('Không tải được ảnh.'))
                .finally(() => {
                    infoImageInput.value = '';
                });
        };

        infoUploadBtn.addEventListener('click', uploadSelected);
        infoImageInput.addEventListener('change', () => {
            // Người dùng cần bấm "Tải ảnh" để upload, không auto chèn khi chọn file.
        });
    }
})();
</script>

</body>
</html>

