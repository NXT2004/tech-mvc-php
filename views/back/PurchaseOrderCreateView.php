<?php
require_once __DIR__ . '/../../app/config.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$suppliers = $data['suppliers'] ?? [];
$productTypes = $data['productTypes'] ?? [];
$productsBySupplier = $data['productsBySupplier'] ?? [];
$error = $_SESSION['po_error'] ?? null;
unset($_SESSION['po_error']);
?>

<div class="container">
    <div class="mb-3">
        <a href="<?= APP_URL ?>/Order/adminList#tab-po" class="btn btn-secondary btn-sm">← Quay lại</a>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <h3 class="mb-3">Tạo đơn hàng nhập</h3>

    <form id="po-create-form" method="post" action="<?= APP_URL ?>/PurchaseOrder/create">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><strong>Bước 1:</strong> Chọn nhà cung cấp</span>
                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddSupplier">+ Nhà cung cấp mới</button>
            </div>
            <div class="card-body" id="step-supplier">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Chọn nhà cung cấp</label>
                        <select name="supplier_id" id="supplierSelect" class="form-select" required>
                            <option value="">-- Chọn nhà cung cấp --</option>
                            <?php foreach ($suppliers as $s): ?>
                                <option value="<?= htmlspecialchars($s['id']) ?>"><?= htmlspecialchars($s['id']) ?> - <?= htmlspecialchars($s['tenNCC']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Chỉ sản phẩm thuộc nhà cung cấp này mới được chọn.</div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Ngày nhận dự kiến</label>
                        <input type="date" name="expected_date" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Ghi chú</label>
                        <input type="text" name="note" class="form-control" placeholder="Tuỳ chọn">
                    </div>
                </div>
                <div class="d-flex justify-content-end mt-3">
                    <button type="button" id="btn-step1-continue" class="btn btn-primary" onclick="window._continueClick && window._continueClick()">Tiếp tục</button>
                </div>
            </div>
        </div>

        <div class="card d-none" id="step-products">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><strong>Bước 2:</strong> Chọn/Thêm sản phẩm cho <span id="supplierLabel" class="fw-semibold"></span></span>
                <button type="button" id="btn-add-row" class="btn btn-outline-secondary btn-sm" disabled>+ Thêm sản phẩm</button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-light">
                        <tr>
                            <th style="width: 45%;">Sản phẩm</th>
                            <th style="width: 15%;">Số lượng</th>
                            <th style="width: 20%;">Giá nhập</th>
                            <th style="width: 20%;">Thao tác</th>
                        </tr>
                        </thead>
                        <tbody id="poItemsBody"></tbody>
                    </table>
                </div>
                <p class="small text-muted px-3 py-2 mb-0">
                    Giá nhập của sản phẩm mới lấy theo giá nhập từng dòng, ngày tạo sản phẩm sẽ là ngày hiện tại.
                </p>
            </div>
            <div class="card-footer d-flex justify-content-between">
                <button type="button" id="btn-back-step1" class="btn btn-outline-secondary">Quay lại bước 1</button>
                <button type="submit" class="btn btn-primary">Hoàn tất đơn nhập</button>
            </div>
        </div>

        <div id="newSupplierFields" class="d-none"></div>
        <div id="newProductsContainer" class="d-none"></div>
    </form>
</div>

<!-- Modal: Add supplier -->
<div class="modal fade" id="modalAddSupplier" tabindex="-1" aria-labelledby="modalAddSupplierLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalAddSupplierLabel">Thêm nhà cung cấp</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="supplierModalForm">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">ID</label>
                            <input type="text" class="form-control" name="id" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Tên nhà cung cấp</label>
                            <input type="text" class="form-control" name="tenNCC" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Điện thoại</label>
                            <input type="text" class="form-control" name="dienThoai">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Địa chỉ</label>
                            <input type="text" class="form-control" name="diaChi">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Website</label>
                            <input type="text" class="form-control" name="website">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Mô tả</label>
                            <input type="text" class="form-control" name="moTa">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary">Lưu nhà cung cấp</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Add product -->
<div class="modal fade" id="modalAddProduct" tabindex="-1" aria-labelledby="modalAddProductLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalAddProductLabel">Thêm sản phẩm cho nhà cung cấp</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="productModalForm">
                <div class="modal-body">
                    <p class="text-muted small mb-3">
                        Giá nhập của sản phẩm sẽ được lấy từ dòng đơn hàng. Ngày tạo luôn là ngày hiện tại.
                    </p>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">ID sản phẩm</label>
                            <input type="text" class="form-control" name="id" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Tên sản phẩm</label>
                            <input type="text" class="form-control" name="tenSP" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Loại sản phẩm</label>
                            <select name="idLoaiSP" class="form-select" required>
                                <option value="">-- Chọn loại --</option>
                                <?php foreach ($productTypes as $type): ?>
                                    <option value="<?= htmlspecialchars($type['id']) ?>"><?= htmlspecialchars($type['tenLoaiSP']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Giá bán</label>
                            <input type="number" min="0" step="0.01" name="giaXuat" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Khuyến mại (%)</label>
                            <input type="number" min="0" name="khuyenMai" class="form-control" value="0">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Mô tả</label>
                            <textarea name="moTaSP" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary">Lưu sản phẩm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const productsBySupplier = <?= json_encode($productsBySupplier, JSON_UNESCAPED_UNICODE) ?> || {};
    const supplierSelect = document.getElementById('supplierSelect');
    const addRowBtn = document.getElementById('btn-add-row');
    const poItemsBody = document.getElementById('poItemsBody');
    const newSupplierFields = document.getElementById('newSupplierFields');
    const newProductsContainer = document.getElementById('newProductsContainer');
    // Safe modal helpers: use Bootstrap modal if available, otherwise fall back to simple DOM show/hide
    function createModalController(modalId) {
        let impl = null;
        function hasBootstrap() {
            return typeof window !== 'undefined' && window['bootstrap'] && typeof window['bootstrap'].Modal === 'function';
        }
        function ensureImpl() {
            if (impl) return impl;
            const el = document.getElementById(modalId);
            if (!el) return null;
            if (hasBootstrap()) {
                impl = new window['bootstrap'].Modal(el);
            } else {
                impl = {
                    show() {
                        // Basic fallback: add classes and backdrop
                        el.classList.add('show');
                        el.style.display = 'block';
                        el.setAttribute('aria-hidden', 'false');
                        document.body.classList.add('modal-open');
                        if (!document.querySelector('.modal-backdrop')) {
                            const bd = document.createElement('div'); bd.className = 'modal-backdrop fade show'; document.body.appendChild(bd);
                        }
                    },
                    hide() {
                        el.classList.remove('show');
                        el.style.display = 'none';
                        el.setAttribute('aria-hidden', 'true');
                        document.body.classList.remove('modal-open');
                        const bd = document.querySelector('.modal-backdrop'); if (bd) bd.remove();
                    }
                };
            }
            return impl;
        }
        return {
            show() { const i = ensureImpl(); if (i && typeof i.show === 'function') i.show(); },
            hide() { const i = ensureImpl(); if (i && typeof i.hide === 'function') i.hide(); }
        };
    }
    const supplierModal = createModalController('modalAddSupplier');
    const productModal = createModalController('modalAddProduct');
    // If Bootstrap's JS isn't loaded, data-bs-toggle won't work; intercept clicks on modal toggles
    document.addEventListener('click', function (ev) {
        const el = ev.target.closest && ev.target.closest('[data-bs-toggle="modal"]');
        if (!el) return;
        const target = el.getAttribute('data-bs-target') || el.getAttribute('data-target');
        if (!target) return;
        if (typeof window['bootstrap'] === 'undefined') {
            // Prevent default anchor behavior
            ev.preventDefault();
            if (target === '#modalAddSupplier') return supplierModal.show();
            if (target === '#modalAddProduct') return productModal.show();
            // fallback: try to find modal controller by id
            const id = target.replace('#','');
            const ctrl = createModalController(id);
            if (ctrl && typeof ctrl.show === 'function') return ctrl.show();
        }
    }, true);

    const supplierLabel = document.getElementById('supplierLabel');
    const stepProducts = document.getElementById('step-products');
    let targetRowForProduct = null;
    let rowCounter = 0;

    function optionHtml(label, value, selectedValue) {
        const selected = value === selectedValue ? 'selected' : '';
        return `<option value="${value}" ${selected}>${label}</option>`;
    }

    function renderProductOptions(selectEl) {
        const supplierId = supplierSelect.value;
        const previous = selectEl.value;
        selectEl.innerHTML = '<option value="">-- Chọn sản phẩm --</option>';
        if (!supplierId) {
            selectEl.disabled = true;
            return;
        }
        const list = productsBySupplier[supplierId] || [];
        list.forEach(p => {
            selectEl.insertAdjacentHTML('beforeend', optionHtml(`${p.id} - ${p.tenSP}`, p.id, previous));
        });
        selectEl.disabled = false;
    }

    function addItemRow() {
        if (!supplierSelect.value) return;
        rowCounter += 1;
        const tr = document.createElement('tr');
        tr.dataset.rowId = rowCounter;
        tr.innerHTML = `
            <td>
                <select name="product_id[]" class="form-select product-select" required></select>
                <button type="button" class="btn btn-link btn-sm p-0 add-product-link" data-row="${rowCounter}">+ Sản phẩm mới</button>
            </td>
            <td><input type="number" name="quantity[]" class="form-control" min="1" value="1" required></td>
            <td><input type="number" step="0.01" name="cost_price[]" class="form-control" min="0" value="0" required></td>
            <td>
                <button type="button" class="btn btn-outline-danger btn-sm remove-row">Xóa</button>
            </td>
        `;
        poItemsBody.appendChild(tr);
        const selectEl = tr.querySelector('.product-select');
        renderProductOptions(selectEl);
    }

    function refreshAllProductSelects() {
        poItemsBody.querySelectorAll('.product-select').forEach(renderProductOptions);
    }

    function showStepProducts() {
        try {
            console.log('showStepProducts invoked');
            const sid = (supplierSelect.value || '').toString().trim();
            if (!sid) {
                alert('Vui lòng chọn nhà cung cấp trước.');
                return;
            }
            // determine label safely
            let label = '';
            if (supplierSelect.selectedIndex >= 0 && supplierSelect.options[supplierSelect.selectedIndex]) {
                label = supplierSelect.options[supplierSelect.selectedIndex].text;
            } else {
                const opt = supplierSelect.querySelector(`option[value="${sid}"]`);
                label = opt ? opt.textContent : sid;
            }
            supplierLabel.textContent = label;
            stepProducts.classList.remove('d-none');
            addRowBtn.disabled = false;
            if (!poItemsBody.children.length) {
                addItemRow();
            } else {
                refreshAllProductSelects();
            }
            document.getElementById('step-supplier').parentElement.classList.add('border-secondary');
        } catch (err) {
            console.error('Error in showStepProducts', err);
            alert('Lỗi nội bộ. Kiểm tra console để biết thêm chi tiết.');
        }
    }

    document.getElementById('btn-step1-continue').addEventListener('click', showStepProducts);
    document.getElementById('btn-back-step1').addEventListener('click', () => {
        stepProducts.classList.add('d-none');
        addRowBtn.disabled = true;
    });

    supplierSelect.addEventListener('change', () => {
        addRowBtn.disabled = true;
        poItemsBody.innerHTML = '';
        newProductsContainer.innerHTML = '';
        const hiddenNewSupplierId = newSupplierFields.querySelector('input[name="new_supplier[id]"]');
        if (hiddenNewSupplierId && hiddenNewSupplierId.value !== supplierSelect.value) {
            newSupplierFields.innerHTML = '';
        }
    });

    addRowBtn.addEventListener('click', addItemRow);

    poItemsBody.addEventListener('click', (e) => {
        if (e.target.classList.contains('remove-row')) {
            const row = e.target.closest('tr');
            if (row) row.remove();
            return;
        }
        if (e.target.classList.contains('add-product-link')) {
            if (!supplierSelect.value) {
                alert('Vui lòng chọn nhà cung cấp trước.');
                return;
            }
            targetRowForProduct = e.target.getAttribute('data-row');
            document.getElementById('productModalForm').reset();
            productModal.show();
        }
    });

    document.getElementById('supplierModalForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const formData = new FormData(this);
        const required = ['id', 'tenNCC'];
        for (const key of required) {
            if (!formData.get(key)) {
                alert('Vui lòng nhập đầy đủ thông tin nhà cung cấp.');
                return;
            }
        }
        newSupplierFields.innerHTML = '';
        ['id','tenNCC','email','dienThoai','diaChi','website','moTa'].forEach(key => {
            const val = formData.get(key) || '';
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = `new_supplier[${key}]`;
            input.value = val;
            newSupplierFields.appendChild(input);
        });

        productsBySupplier[formData.get('id')] = productsBySupplier[formData.get('id')] || [];

        let opt = supplierSelect.querySelector(`option[value="${formData.get('id')}"]`);
        if (!opt) {
            opt = document.createElement('option');
            supplierSelect.appendChild(opt);
        }
        opt.value = formData.get('id');
        opt.textContent = `${formData.get('id')} - ${formData.get('tenNCC')}`;
        supplierSelect.value = formData.get('id');
        supplierModal.hide();
        showStepProducts();
    });

    function storeNewProductHidden(data) {
        const existing = newProductsContainer.querySelector(`[data-product-id="${data.id}"]`);
        if (existing) existing.remove();
        const wrapper = document.createElement('div');
        wrapper.dataset.productId = data.id;
        wrapper.classList.add('d-none');
        ['id','tenSP','idLoaiSP','giaXuat','khuyenMai','moTaSP'].forEach(key => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = `new_products[${key}][]`;
            input.value = data[key] ?? '';
            wrapper.appendChild(input);
        });
        newProductsContainer.appendChild(wrapper);
    }

    document.getElementById('productModalForm').addEventListener('submit', function (e) {
        e.preventDefault();
        if (!supplierSelect.value) {
            alert('Vui lòng chọn nhà cung cấp trước.');
            return;
        }
        const formData = new FormData(this);
        const product = {
            id: formData.get('id') ? formData.get('id').trim() : '',
            tenSP: formData.get('tenSP') ? formData.get('tenSP').trim() : '',
            idLoaiSP: formData.get('idLoaiSP'),
            giaXuat: formData.get('giaXuat') || 0,
            khuyenMai: formData.get('khuyenMai') || 0,
            moTaSP: formData.get('moTaSP') || ''
        };
        if (!product.id || !product.tenSP || !product.idLoaiSP) {
            alert('Vui lòng nhập đầy đủ thông tin sản phẩm.');
            return;
        }

        const supplierId = supplierSelect.value;
        productsBySupplier[supplierId] = productsBySupplier[supplierId] || [];
        const idx = productsBySupplier[supplierId].findIndex(p => p.id === product.id);
        const baseInfo = { id: product.id, tenSP: product.tenSP, idLoaiSP: product.idLoaiSP };
        if (idx >= 0) productsBySupplier[supplierId][idx] = baseInfo;
        else productsBySupplier[supplierId].push(baseInfo);

        storeNewProductHidden(product);
        refreshAllProductSelects();

        if (targetRowForProduct) {
            const row = poItemsBody.querySelector(`tr[data-row="${targetRowForProduct}"]`);
            if (row) {
                const selectEl = row.querySelector('.product-select');
                if (selectEl) selectEl.value = product.id;
            }
        }
        targetRowForProduct = null;
        productModal.hide();
    });

    // initialize default state
    addRowBtn.disabled = true;

    // expose for inline fallback handlers
    try { window.showStepProducts = showStepProducts; } catch (e) { /* ignore */ }

    // safe wrapper used by inline onclick to avoid hard failure if some other scripts error
    window._continueClick = function () {
        try {
            console.log('_continueClick fired');
            if (typeof showStepProducts === 'function') return showStepProducts();
            if (window.showStepProducts && typeof window.showStepProducts === 'function') return window.showStepProducts();
            console.warn('showStepProducts not available');
        } catch (err) {
            console.error('Error in continue click handler', err);
        }
    };

    const _btnStepContinue = document.getElementById('btn-step1-continue');
    if (_btnStepContinue) {
        try { _btnStepContinue.removeEventListener('click', window._continueClick); } catch (e) {}
        _btnStepContinue.addEventListener('click', window._continueClick);
    }
</script>
