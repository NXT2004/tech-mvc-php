<?php
if (!isset($data)) {
    $data = [];
}
require_once __DIR__ . '/../../app/config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$categories = $data['categories'] ?? [];
$csrfToken = $data['csrf_token'] ?? null;
$success = isset($_SESSION['feedback_success']) ? $_SESSION['feedback_success'] : null;
$error = isset($_SESSION['feedback_error']) ? $_SESSION['feedback_error'] : null;
unset($_SESSION['feedback_success'], $_SESSION['feedback_error']);
$user = isset($_SESSION['user']) ? $_SESSION['user'] : null;
?>
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h3 class="card-title mb-3">Phản hồi của bạn</h3>
                    <p class="text-muted mb-4">
                        Chia sẻ góp ý về trải nghiệm, lỗi hoặc tính năng bạn muốn cải thiện. Không cần đăng nhập để gửi.
                    </p>

                    <?php if ($success): ?>
                        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form action="<?= APP_URL ?>/Feedback/submit" method="post">
                        <?php if ($csrfToken): ?>
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <?php endif; ?>
                        <div class="mb-3">
                            <label class="form-label">Danh mục</label>
                            <select class="form-select" name="category_id">
                                <option value="">Chọn danh mục phù hợp</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat['id']) ?>"><?= htmlspecialchars($cat['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tiêu đề <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" maxlength="255" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nội dung <span class="text-danger">*</span></label>
                            <textarea name="message" class="form-control" rows="6" maxlength="4000" required placeholder="Mô tả rõ vấn đề hoặc đề xuất của bạn"></textarea>
                            <div class="form-text">Không chia sẻ thông tin nhạy cảm. Nội dung sẽ được duyệt thủ công.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Người gửi</label>
                            <?php if ($user): ?>
                                <div class="form-control bg-light"><?= htmlspecialchars($user['username'] ?? ('User #' . ($user['id'] ?? ''))) ?> (đã đăng nhập)</div>
                            <?php else: ?>
                                <div class="form-control bg-light text-muted">Khách (không cần tài khoản)</div>
                            <?php endif; ?>
                        </div>
                        <button type="submit" class="btn btn-primary">Gửi phản hồi</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <h5 class="card-title">Danh mục phổ biến</h5>
                    <?php if (!empty($categories)): ?>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($categories as $cat): ?>
                                <span class="badge bg-secondary"><?= htmlspecialchars($cat['title']) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-muted small">Danh mục sẽ được cập nhật khi quản trị viên bật.</div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Mẹo gửi phản hồi tốt</h5>
                    <ul class="small mb-0 ps-3">
                        <li>Nêu bước tái hiện vấn đề hoặc mong muốn cụ thể.</li>
                        <li>Đính kèm mã đơn / sản phẩm (nếu có) trong nội dung.</li>
                        <li>Kiểm tra lại chính tả và thông tin liên hệ trước khi gửi.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php render_footer($data['settings'] ?? []); ?>
