<?php
// expects $product_id to be set
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($product_id)) $product_id = isset($data['product']['id']) ? $data['product']['id'] : null;
?>
<link rel="stylesheet" href="<?= APP_URL ?>/app/libraries/simplemde-markdown-editor/simplemde.min.css">
<script src="<?= APP_URL ?>/app/libraries/simplemde-markdown-editor/simplemde.min.js"></script>
<div id="product-ratings" class="container mt-4">
    <h4>Đánh giá sản phẩm</h4>
    <?php if (isset($_SESSION['rating_error'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['rating_error']); unset($_SESSION['rating_error']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['rating_success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['rating_success']); unset($_SESSION['rating_success']); ?></div>
    <?php endif; ?>

    <form action="<?= APP_URL ?>/Rating/submit" method="post" enctype="multipart/form-data" id="ratingForm">
        <input type="hidden" name="product_id" value="<?= htmlspecialchars($product_id) ?>">
        <?php if (isset($csrf_token)): ?>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
        <?php endif; ?>
        <div class="mb-2">
            <label class="form-label">Số sao</label>
            <div id="starContainer" class="mb-1">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <button type="button" class="btn btn-outline-secondary btn-sm star-btn" data-value="<?= $i ?>">★</button>
                <?php endfor; ?>
            </div>
            <input type="hidden" name="rating" id="ratingValue" value="0">
            <div class="invalid-feedback d-none" id="ratingError">Vui lòng chọn số sao.</div>
        </div>
        <div class="mb-2">
            <label class="form-label">Tiêu đề (tùy chọn)</label>
            <input class="form-control" name="title" maxlength="255">
        </div>
        <div class="mb-2">
            <label class="form-label">Bình luận (SimpleMDE)</label>
            <textarea class="form-control js-simplemde" data-no-media="1" name="comment" rows="4" maxlength="2000" placeholder="Bạn có thể dùng **đậm**, danh sách..."></textarea>
            <div class="form-text">Nội dung markdown sẽ được hiển thị khi xem đánh giá.</div>
        </div>
        <div class="mb-2">
            <label class="form-label">Hình ảnh (tối đa 5 ảnh, mỗi ảnh ≤2MB)</label>
            <input class="form-control" type="file" name="images[]" multiple accept="image/*" id="ratingImages">
            <div class="invalid-feedback d-none" id="imagesError">Tệp ảnh không hợp lệ hoặc quá lớn.</div>
        </div>
        <button type="submit" class="btn btn-primary">Gửi đánh giá</button>
    </form>
</div>

<script>
(function(){
    const starBtns = document.querySelectorAll('#starContainer .star-btn');
    const ratingValue = document.getElementById('ratingValue');
    const ratingError = document.getElementById('ratingError');
    const imagesInput = document.getElementById('ratingImages');
    const imagesError = document.getElementById('imagesError');
    function initSimpleMDEEditors() {
        if (typeof SimpleMDE === 'undefined') return;
        document.querySelectorAll('.js-simplemde').forEach((el) => {
            if (el.dataset.mdBound) return;
            el.dataset.mdBound = '1';
            const noMedia = el.dataset.noMedia === '1';
            const toolbar = noMedia ? [
                'bold', 'italic', 'heading', '|',
                'unordered-list', 'ordered-list', '|',
                'quote', 'code', 'table', 'horizontal-rule', '|',
                'preview', 'side-by-side', 'fullscreen', 'guide'
            ] : undefined;
            new SimpleMDE({
                element: el,
                spellChecker: false,
                status: false,
                toolbar
            });
        });
    }
    initSimpleMDEEditors();

    starBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const val = parseInt(btn.getAttribute('data-value'));
            ratingValue.value = val;
            starBtns.forEach(b => {
                const v = parseInt(b.getAttribute('data-value'));
                b.textContent = v <= val ? '★' : '☆';
            });
            ratingError.classList.add('d-none');
        });
    });

    document.getElementById('ratingForm').addEventListener('submit', function(e){
        let valid = true;
        if (parseInt(ratingValue.value) < 1) {
            ratingError.classList.remove('d-none');
            valid = false;
        }
        if (imagesInput.files.length > 5) {
            imagesError.textContent = 'Chỉ được tải tối đa 5 ảnh.';
            imagesError.classList.remove('d-none');
            valid = false;
        } else {
            let tooLarge = false;
            for (let i=0;i<imagesInput.files.length;i++) {
                if (imagesInput.files[i].size > 2 * 1024 * 1024) { tooLarge = true; break; }
            }
            if (tooLarge) {
                imagesError.textContent = 'Mỗi ảnh phải ≤ 2MB.';
                imagesError.classList.remove('d-none');
                valid = false;
            } else {
                imagesError.classList.add('d-none');
            }
        }
        if (!valid) e.preventDefault();
    });
})();
</script>
