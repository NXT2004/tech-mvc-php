<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/components/pagination.php';

$posts = $data["postData"] ?? [];
$total = $data['total'] ?? count($posts);
$page = $data['page_num'] ?? 1;
$perPage = $data['per_page'] ?? 15;
$filters = $data['filters'] ?? [];
$keyword = $filters['keyword'] ?? '';
$sort = $filters['sort'] ?? 'date_desc';
$from = $filters['from'] ?? '';
$to = $filters['to'] ?? '';
?>
<link rel="stylesheet" href="<?= APP_URL ?>/app/libraries/simplemde-markdown-editor/simplemde.min.css">
<script src="<?= APP_URL ?>/app/libraries/simplemde-markdown-editor/simplemde.min.js"></script>

<div class="container">
    <h2 class="mb-4">Quản lý Bài viết</h2>

    <div class="mb-3 d-flex gap-2">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#themBVModal">+ Thêm bài viết</button>
    </div>

    <form class="row g-2 mb-3" method="get" action="<?= APP_URL ?>/Post/show">
        <div class="col-md-3">
            <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" class="form-control" placeholder="Tìm theo tiêu đề">
        </div>
        <div class="col-md-2">
            <input type="date" name="from" value="<?= htmlspecialchars($from) ?>" class="form-control" placeholder="Từ ngày">
        </div>
        <div class="col-md-2">
            <input type="date" name="to" value="<?= htmlspecialchars($to) ?>" class="form-control" placeholder="Đến ngày">
        </div>
        <div class="col-md-3">
            <select name="sort" class="form-select">
                <option value="date_desc" <?= $sort === 'date_desc' ? 'selected' : ' ' ?>>Ngày mới nhất</option>
                <option value="date_asc" <?= $sort === 'date_asc' ? 'selected' : ' ' ?>>Ngày cũ nhất</option>
                <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : ' ' ?>>Tiêu đề A-Z</option>
                <option value="name_desc" <?= $sort === 'name_desc' ? 'selected' : ' ' ?>>Tiêu đề Z-A</option>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-outline-primary w-100" type="submit">Lọc</button>
        </div>
        <input type="hidden" name="per_page" value="<?= htmlspecialchars($perPage) ?>">
    </form>

    <?= renderAdminPagination($page, $total, $perPage, APP_URL . '/Post/show', ['q' => $keyword, 'sort' => $sort, 'per_page' => $perPage, 'from' => $from, 'to' => $to]) ?>

    <div class="modal fade" id="themBVModal" tabindex="-1" aria-labelledby="themBVLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="themBVLabel">Thêm bài viết mới</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="post" action="<?= APP_URL ?>/Post/insert" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-4 text-center">
                                <label class="form-label d-block">Hình ảnh</label>
                                <div class="border p-2 rounded bg-light">
                                    <img id="previewThemBV" src="<?= APP_URL ?>/public/img/default.png" alt="Preview" style="max-width:100%; max-height:300px; object-fit:contain;">
                                </div>
                                <input type="file" name="hinhAnhFile" class="form-control mt-2" accept="image/*" required onchange="previewImage(this, 'previewThemBV')">
                            </div>
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label">Tiêu đề</label>
                                    <input type="text" name="tieuDe" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Nội dung (SimpleMDE)</label>
                                    <textarea name="noiDung" class="form-control js-simplemde" rows="6" placeholder="Tiêu đề, danh sách, in đậm..." required></textarea>
                                    <div class="form-text">Nội dung sẽ được render markdown ở trang người dùng.</div>
                                </div>
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="isPublishedNew" name="isPublished" value="1">
                                    <label class="form-check-label" for="isPublishedNew">Đã xuất bản</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-success">Thêm</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-secondary text-white">Danh sách bài viết</div>
        <div class="card-body p-0">
            <table class="table table-striped table-bordered m-0">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Tiêu đề</th>
                        <th>Hình ảnh</th>
                        <th>Ngày đăng</th>
                        <th>Hiển thị</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($posts)): ?>
                    <?php foreach ($posts as $post): ?>
                        <tr>
                            <td class="align-middle"><?= htmlspecialchars($post["id"]) ?></td>
                            <td class="align-middle"><?= htmlspecialchars($post["tieuDe"]) ?></td>
                            <td class="align-middle">
                                <?php if (!empty($post["hinhAnh"])): ?>
                                    <img src="<?= APP_URL ?>/public/<?= htmlspecialchars($post["hinhAnh"]) ?>" alt="Thumb" style="max-width:80px;max-height:80px;">
                                <?php endif; ?>
                            </td>
                            <td class="align-middle"><?= htmlspecialchars($post['ngayDang'] ?? '') ?></td>
                            <td class="align-middle">
                                <?php if (!empty($post['isPublished']) && $post['isPublished']): ?>
                                    <span class="badge bg-success">Hiển thị</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Ẩn</span>
                                <?php endif; ?>
                            </td>
                            <td class="align-middle">
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#suaBVModal<?= $post["id"] ?>">Sửa</button>
                                    <a href="<?= APP_URL ?>/Post/delete/<?= htmlspecialchars($post["id"]) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Bạn có chắc muốn xóa?')">Xóa</a>
                                </div>
                            </td>
                        </tr>

                        <div class="modal fade" id="suaBVModal<?= $post["id"] ?>" tabindex="-1" aria-labelledby="suaBVLabel<?= $post["id"] ?>" aria-hidden="true">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header bg-warning text-dark">
                                        <h5 class="modal-title" id="suaBVLabel<?= $post["id"] ?>">Sửa bài viết</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="post" action="<?= APP_URL ?>/Post/update" enctype="multipart/form-data">
                                        <div class="modal-body">
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($post["id"]) ?>">
                                            <div class="row">
                                                <div class="col-md-4 text-center">
                                                    <label class="form-label d-block">Hình ảnh</label>
                                                    <div class="border p-2 rounded bg-light">
                                                        <img id="previewBV<?= $post["id"] ?>" src="<?= APP_URL ?>/public/<?= htmlspecialchars($post["hinhAnh"]) ?>" alt="Preview" style="max-width:100%; max-height:300px; object-fit:contain;">
                                                    </div>
                                                    <input type="file" name="hinhAnhFile" class="form-control mt-2" accept="image/*" onchange="previewImage(this, 'previewBV<?= $post["id"] ?>')">
                                                    <input type="hidden" name="hinhAnh" value="<?= htmlspecialchars($post["hinhAnh"]) ?>">
                                                </div>
                                                <div class="col-md-8">
                                                    <div class="mb-3">
                                                        <label class="form-label">Tiêu đề</label>
                                                        <input type="text" name="tieuDe" class="form-control" value="<?= htmlspecialchars($post["tieuDe"]) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Nội dung (SimpleMDE)</label>
                                                        <textarea name="noiDung" class="form-control js-simplemde" rows="6" placeholder="Tiêu đề, danh sách, in đậm..." required><?= htmlspecialchars($post["noiDung"]) ?></textarea>
                                                        <div class="form-text">Nội dung sẽ được render markdown ở trang người dùng.</div>
                                                    </div>
                                                    <input type="hidden" name="ngayDang" value="<?= htmlspecialchars($post['ngayDang'] ?? '') ?>">
                                                    <div class="mb-3 form-check">
                                                        <input type="checkbox" class="form-check-input" id="isPublished<?= $post["id"] ?>" name="isPublished" value="1" <?= !empty($post['isPublished']) && $post['isPublished'] ? 'checked' : '' ?> >
                                                        <label class="form-check-label" for="isPublished<?= $post["id"] ?>">Đã xuất bản</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                                            <button type="submit" class="btn btn-success">Cập nhật</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center">Chưa có bài viết nào</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?= renderAdminPagination($page, $total, $perPage, APP_URL . '/Post/show', ['q' => $keyword, 'sort' => $sort, 'per_page' => $perPage, 'from' => $from, 'to' => $to]) ?>
</div>

<script>
    const mdEditors = [];
    function initSimpleMDEEditors() {
        if (typeof SimpleMDE === 'undefined') return;
        document.querySelectorAll('.js-simplemde').forEach((el) => {
            if (el.dataset.mdBound) return;
            el.dataset.mdBound = '1';
            el.required = false; // avoid native required on hidden textarea
            const editor = new SimpleMDE({
                element: el,
                spellChecker: false,
                status: false,
                forceSync: true, // keep original textarea in sync for submit
            });
            el.dataset.mdEditorIndex = mdEditors.length;
            mdEditors.push(editor);
        });
    }

    function getEditorForTextarea(textarea) {
        const idx = textarea.dataset.mdEditorIndex;
        return typeof idx !== 'undefined' ? mdEditors[idx] : null;
    }

    function previewImage(input, targetId) {
        if (input.files && input.files[0]) {
            let reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById(targetId).src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        initSimpleMDEEditors();

        // Custom validation for hidden markdown textareas
        document.querySelectorAll('form').forEach((form) => {
            const mdFields = form.querySelectorAll('.js-simplemde');
            if (!mdFields.length) return;

            form.addEventListener('submit', (e) => {
                for (const field of mdFields) {
                    const editor = getEditorForTextarea(field);
                    const content = editor ? editor.value().trim() : field.value.trim();
                    if (!content) {
                        e.preventDefault();
                        if (editor) editor.codemirror.focus();
                        alert('Vui lòng nhập nội dung bài viết.');
                        break;
                    }
                }
            });
        });
    });
</script>
