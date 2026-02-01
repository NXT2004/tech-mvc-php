<?php
// Trang thống kê mặc định cho admin
?>
<div class="row">
    <div class="col-md-3 mb-3">
        <div class="list-group" id="stats-tabs" role="tablist">
            <a class="list-group-item list-group-item-action active" id="tab-recent" data-bs-toggle="list" href="#pane-recent" role="tab">
                Doanh thu 14 ngày
            </a>
            <a class="list-group-item list-group-item-action" id="tab-revenue" data-bs-toggle="list" href="#pane-revenue" role="tab">
                Thống kê doanh thu
            </a>
            <a class="list-group-item list-group-item-action" id="tab-products" data-bs-toggle="list" href="#pane-products" role="tab">
                Thống kê sản phẩm
            </a>
        </div>
    </div>
    <div class="col-md-9">
        <div class="tab-content">
            <!-- Doanh thu 14 ngày -->
            <div class="tab-pane fade show active" id="pane-recent" role="tabpanel" aria-labelledby="tab-recent">
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Doanh thu 14 ngày gần nhất</span>
                        <small class="text-muted">Biểu đồ tăng trưởng theo ngày</small>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <span class="text-muted small" id="recent-range-label"></span>
                        </div>
                        <canvas id="chart-recent" height="200"></canvas>
                    </div>
                </div>
            </div>

            <!-- Thống kê doanh thu -->
            <div class="tab-pane fade" id="pane-revenue" role="tabpanel" aria-labelledby="tab-revenue">
                <div class="card mb-3">
                    <div class="card-header">Thống kê doanh thu</div>
                    <div class="card-body">
                        <form class="row g-3 mb-3" id="form-revenue">
                            <div class="col-md-4">
                                <label class="form-label">Kiểu thống kê</label>
                                <select class="form-select" name="mode" id="rev-mode">
                                    <option value="day">Theo ngày</option>
                                    <option value="month">Theo tháng</option>
                                    <option value="year">Theo năm</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Từ</label>
                                <input type="date" class="form-control" name="from" id="rev-from">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Đến</label>
                                <input type="date" class="form-control" name="to" id="rev-to">
                            </div>
                            <div class="col-12 text-end">
                                <button type="submit" class="btn btn-primary">Xem thống kê</button>
                            </div>
                        </form>
                        <canvas id="chart-revenue" height="220"></canvas>
                    </div>
                </div>
            </div>

            <!-- Thống kê sản phẩm -->
            <div class="tab-pane fade" id="pane-products" role="tabpanel" aria-labelledby="tab-products">
                <div class="card mb-3">
                    <div class="card-header">Thống kê sản phẩm</div>
                    <div class="card-body">
                        <h6 class="fw-bold">Bán chạy / Bán chậm</h6>
                        <form class="row g-3 mb-3" id="form-products">
                            <div class="col-md-3">
                                <label class="form-label">Từ</label>
                                <input type="date" class="form-control" name="from" id="prod-from">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Đến</label>
                                <input type="date" class="form-control" name="to" id="prod-to">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Ngưỡng số lượng</label>
                                <input type="number" class="form-control" name="minQty" id="prod-min" min="0" value="10">
                                <small class="text-muted">Định nghĩa bán chậm</small>
                            </div>
                            <div class="col-md-3 d-flex align-items-end gap-2">
                                <button class="btn btn-primary w-50" type="submit" data-type="best">Bán chạy</button>
                                <button class="btn btn-secondary w-50" type="submit" data-type="slow">Bán chậm</button>
                            </div>
                        </form>
                        <div class="table-responsive mb-4">
                            <table class="table table-bordered align-middle mb-0" id="table-products">
                                <thead class="table-light">
                                <tr>
                                    <th>ID SP</th>
                                    <th>Tên</th>
                                    <th>Số lượng</th>
                                    <th>Doanh thu</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr><td colspan="4" class="text-center text-muted">Chưa có dữ liệu</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function() {
    const fmt = (d) => d ? new Date(d).toISOString().slice(0,10) : '';
    const fmtDisplay = (d) => d ? d.toLocaleDateString('vi-VN') : '';
    const today = new Date();
    const offset = (n) => {
        const dt = new Date(today);
        dt.setDate(dt.getDate() + n);
        return fmt(dt);
    };

    // Init default dates
    document.getElementById('rev-to').value = fmt(today);
    document.getElementById('rev-from').value = offset(-30);
    document.getElementById('prod-to').value = fmt(today);
    document.getElementById('prod-from').value = offset(-365);

    const recentCtx = document.getElementById('chart-recent').getContext('2d');
    const revenueCtx = document.getElementById('chart-revenue').getContext('2d');
    let recentChart = null;
    let revenueChart = null;

    function renderLine(ctx, chartRef, label, data, extraOptions) {
        if (chartRef) chartRef.destroy();
        return new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.map(d => d.label),
                datasets: [{
                    label: label,
                    data: data.map(d => d.value),
                    borderColor: '#0d6efd',
                    backgroundColor: 'rgba(13,110,253,0.1)',
                    tension: 0.2,
                    fill: true
                }]
            },
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true },
                    x: {
                        ticks: { autoSkip: false, maxRotation: 0, minRotation: 0 }
                    }
                },
                ...extraOptions
            }
        });
    }

    function loadRecent() {
        const toDate = new Date();
        const fromDate = new Date(toDate);
        fromDate.setDate(toDate.getDate() - 13); // 14 ngày tính cả hôm nay
        const from = fmt(fromDate);
        const to = fmt(toDate);
        const labelEl = document.getElementById('recent-range-label');
        if (labelEl) labelEl.textContent = `Từ ${fmtDisplay(fromDate)} đến ${fmtDisplay(toDate)} (14 ngày gần nhất)`;
        fetch(`${APP_URL}/Stats/revenue14days?from=${from}&to=${to}`)
            .then(r => r.json())
            .then(res => {
                const chartData = (res.data || []).map(r => ({ label: r.day, value: parseFloat(r.revenue) }));
                recentChart = renderLine(recentCtx, recentChart, 'Doanh thu', chartData, {
                    scales: { x: { ticks: { autoSkip: false, maxRotation: 45, minRotation: 0 } } }
                });
            });
    }

    function loadRevenue(e) {
        if (e) e.preventDefault();
        const mode = document.getElementById('rev-mode').value;
        const from = document.getElementById('rev-from').value;
        const to = document.getElementById('rev-to').value;
        fetch(`${APP_URL}/Stats/revenueAggregate?mode=${mode}&from=${from}&to=${to}`)
            .then(r => r.json())
            .then(res => {
                const chartData = (res.data || []).map(r => ({ label: r.period, value: parseFloat(r.revenue) }));
                const rotation = mode === 'year' ? 0 : 45;
                revenueChart = renderLine(revenueCtx, revenueChart, 'Doanh thu', chartData, {
                    scales: { x: { ticks: { autoSkip: false, maxRotation: rotation, minRotation: 0 } } }
                });
            });
    }

    function loadProducts(e) {
        if (e) e.preventDefault();
        const from = document.getElementById('prod-from').value;
        const to = document.getElementById('prod-to').value;
        const minQty = document.getElementById('prod-min').value || 0;
        const type = e && e.submitter && e.submitter.dataset.type ? e.submitter.dataset.type : 'best';
        fetch(`${APP_URL}/Stats/productSales?from=${from}&to=${to}&minQty=${minQty}&type=${type}`)
            .then(r => r.json())
            .then(res => {
                const tbody = document.querySelector('#table-products tbody');
                const rows = (res.data || []).map(item => `
                    <tr>
                        <td>${item.idSP || ''}</td>
                        <td>${item.tenSP || ''}</td>
                        <td>${item.qty || 0}</td>
                        <td>${item.amount || 0}</td>
                    </tr>
                `);
                tbody.innerHTML = rows.length ? rows.join('') : '<tr><td colspan="4" class="text-center text-muted">Không có dữ liệu</td></tr>';
            });
    }

    document.getElementById('form-revenue').addEventListener('submit', loadRevenue);
    document.getElementById('form-products').addEventListener('submit', loadProducts);

    loadRecent();
    loadRevenue();
    // default load best-selling
    loadProducts({ preventDefault(){}, submitter: { dataset: { type: 'best' } } });
})();
</script>
