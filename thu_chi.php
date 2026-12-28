<?php
require_once 'config/db.php';
yeuCauQuanLy();

$nguoiDungId = (int)$_SESSION['nguoi_dung']['id'];

// Thêm phiếu Thu / Chi
if (isset($_POST['them_phieu'])) {
    $pdo->prepare("INSERT INTO phieu_thu_chi (nguoi_dung_id, loai_phieu, hang_muc, so_tien, mo_ta) VALUES (?, ?, ?, ?, ?)")
        ->execute([$nguoiDungId, $_POST['loai_phieu'], trim($_POST['hang_muc']), max(0, (int)$_POST['so_tien']), trim($_POST['mo_ta'])]);
    header("Location: thu_chi.php");
    exit;
}

// Xóa phiếu Thu / Chi
if (isset($_GET['xoa_id'])) {
    $pdo->prepare("DELETE FROM phieu_thu_chi WHERE id = ?")->execute([(int)$_GET['xoa_id']]);
    header("Location: thu_chi.php");
    exit;
}

$tuNgay = $_GET['tu_ngay'] ?? date('Y-m-01');
$denNgay = $_GET['den_ngay'] ?? date('Y-m-d');

// 1. Doanh thu bán hàng từ bảng hoa_don
$stmtDt = $pdo->prepare("SELECT COALESCE(SUM(tien_ban),0) AS dt_ban, COALESCE(SUM(tien_do_an),0) AS dt_do_an, COALESCE(SUM(tong_tien),0) AS dt_tong, COUNT(*) AS so_don
                         FROM hoa_don WHERE trang_thai = 'da_thanh_toan' AND DATE(gio_ket_thuc) BETWEEN ? AND ?");
$stmtDt->execute([$tuNgay, $denNgay]);
$dt = $stmtDt->fetch();

// 2. Giá vốn hàng bán (tính cả nước tặng combo để phản ánh đúng lợi nhuận)
$stmtVon = $pdo->prepare("SELECT COALESCE(SUM(ct.so_luong * ct.gia_nhap), 0)
                          FROM chi_tiet_hoa_don ct
                          JOIN hoa_don hd ON ct.hoa_don_id = hd.id
                          WHERE hd.trang_thai = 'da_thanh_toan' AND DATE(hd.gio_ket_thuc) BETWEEN ? AND ?");
$stmtVon->execute([$tuNgay, $denNgay]);
$giaVon = (int)$stmtVon->fetchColumn();

// 3. Chi phí vận hành (không gồm 'Nhập kho' để không trừ trùng với Giá vốn)
$stmtChiVh = $pdo->prepare("SELECT COALESCE(SUM(so_tien), 0) FROM phieu_thu_chi WHERE loai_phieu = 'chi' AND hang_muc != 'Nhập kho' AND DATE(ngay_giao_dich) BETWEEN ? AND ?");
$stmtChiVh->execute([$tuNgay, $denNgay]);
$chiVanHanh = (int)$stmtChiVh->fetchColumn();

// 4. Chi nhập kho & Thu khác
$stmtNhap = $pdo->prepare("SELECT COALESCE(SUM(so_tien), 0) FROM phieu_thu_chi WHERE loai_phieu = 'chi' AND hang_muc = 'Nhập kho' AND DATE(ngay_giao_dich) BETWEEN ? AND ?");
$stmtNhap->execute([$tuNgay, $denNgay]);
$chiNhapKho = (int)$stmtNhap->fetchColumn();

$stmtThuKhac = $pdo->prepare("SELECT COALESCE(SUM(so_tien), 0) FROM phieu_thu_chi WHERE loai_phieu = 'thu' AND DATE(ngay_giao_dich) BETWEEN ? AND ?");
$stmtThuKhac->execute([$tuNgay, $denNgay]);
$thuKhac = (int)$stmtThuKhac->fetchColumn();

// Lợi nhuận ròng & Dòng tiền thực tế
$loiNhuanRong = ($dt['dt_tong'] + $thuKhac) - $giaVon - $chiVanHanh;
$dongTienThucTe = ($dt['dt_tong'] + $thuKhac) - ($chiNhapKho + $chiVanHanh);

// Dữ liệu biểu đồ doanh thu theo ngày
$stmtChart = $pdo->prepare("SELECT DATE(gio_ket_thuc) AS ngay, SUM(tong_tien) AS tong 
                            FROM hoa_don WHERE trang_thai = 'da_thanh_toan' AND DATE(gio_ket_thuc) BETWEEN ? AND ? 
                            GROUP BY DATE(gio_ket_thuc) ORDER BY ngay ASC");
$stmtChart->execute([$tuNgay, $denNgay]);
$duLieuBieuDo = $stmtChart->fetchAll();

// Danh sách phiếu thu chi
$stmtDs = $pdo->prepare("SELECT p.*, nd.ho_ten FROM phieu_thu_chi p JOIN nguoi_dung nd ON p.nguoi_dung_id = nd.id WHERE DATE(p.ngay_giao_dich) BETWEEN ? AND ? ORDER BY p.ngay_giao_dich DESC");
$stmtDs->execute([$tuNgay, $denNgay]);
$dsPhieu = $stmtDs->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Báo cáo Thu Chi & Lời Lãi - MTP Billiards</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'includes/navbar.php'; ?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <h4 class="fw-bold mb-0"><i class="bi bi-graph-up-arrow text-success"></i> BÁO CÁO THU CHI & LỜI LÃI</h4>
        <form class="d-flex gap-2 align-items-center">
            <input type="date" name="tu_ngay" class="form-control form-control-sm" value="<?= htmlspecialchars($tuNgay) ?>">
            <span>đến</span>
            <input type="date" name="den_ngay" class="form-control form-control-sm" value="<?= htmlspecialchars($denNgay) ?>">
            <button class="btn btn-primary btn-sm text-nowrap">Xem báo cáo</button>
        </form>
    </div>

    <!-- 4 Thẻ chỉ số tài chính -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card p-3 border-0 border-start border-4 border-primary shadow-sm h-100">
                <small class="text-muted fw-semibold">DOANH THU BÁN HÀNG (<?= $dt['so_don'] ?> đơn)</small>
                <h4 class="fw-bold text-primary my-1"><?= dinhDangTien($dt['dt_tong']) ?></h4>
                <small class="text-muted">Tiền bàn: <?= dinhDangTien($dt['dt_ban']) ?><br>Đồ ăn/nước: <?= dinhDangTien($dt['dt_do_an']) ?></small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card p-3 border-0 border-start border-4 border-warning shadow-sm h-100">
                <small class="text-muted fw-semibold">GIÁ VỐN HÀNG BÁN (COGS)</small>
                <h4 class="fw-bold text-warning my-1"><?= dinhDangTien($giaVon) ?></h4>
                <small class="text-muted">Chi nhập kho kỳ này:<br><?= dinhDangTien($chiNhapKho) ?></small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card p-3 border-0 border-start border-4 border-danger shadow-sm h-100">
                <small class="text-muted fw-semibold">CHI PHÍ VẬN HÀNH</small>
                <h4 class="fw-bold text-danger my-1"><?= dinhDangTien($chiVanHanh) ?></h4>
                <small class="text-muted">Điện nước, mặt bằng, lương...<br>Thu khác: +<?= dinhDangTien($thuKhac) ?></small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card p-3 border-0 border-start border-4 border-success shadow-sm h-100">
                <small class="text-muted fw-semibold">LỢI NHUẬN RÒNG (LỜI / LÃI)</small>
                <h4 class="fw-bold <?= $loiNhuanRong >= 0 ? 'text-success' : 'text-danger' ?> my-1"><?= dinhDangTien($loiNhuanRong) ?></h4>
                <small class="text-muted">Dòng tiền thực tế:<br><strong><?= dinhDangTien($dongTienThucTe) ?></strong></small>
            </div>
        </div>
    </div>

    <!-- Biểu đồ doanh thu -->
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card shadow-sm p-3 h-100">
                <h6 class="fw-bold mb-3">Biểu đồ doanh thu theo ngày</h6>
                <canvas id="chartNgay" height="110"></canvas>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card shadow-sm p-3 h-100">
                <h6 class="fw-bold mb-3">Cơ cấu doanh thu</h6>
                <canvas id="chartCoCau" height="200"></canvas>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Form lập phiếu Thu / Chi -->
        <div class="col-md-4">
            <div class="card shadow-sm p-3">
                <h6 class="fw-bold mb-3">LẬP PHIẾU THU / CHI VẬN HÀNH</h6>
                <form method="POST">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Loại phiếu</label>
                        <select name="loai_phieu" class="form-select">
                            <option value="chi">Phiếu Chi (-)</option>
                            <option value="thu">Phiếu Thu khác (+)</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Hạng mục</label>
                        <input type="text" name="hang_muc" class="form-control" placeholder="VD: Tiền điện, Lương NV, Mặt bằng..." required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Số tiền (VNĐ)</label>
                        <input type="number" name="so_tien" class="form-control" min="1000" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Mô tả chi tiết</label>
                        <textarea name="mo_ta" class="form-control" rows="2" placeholder="Ghi chú thêm..."></textarea>
                    </div>
                    <button name="them_phieu" class="btn btn-dark w-100 fw-bold">LƯU PHIẾU SỔ QUỸ</button>
                </form>
            </div>
        </div>

        <!-- Bảng lịch sử phiếu thu chi -->
        <div class="col-md-8">
            <div class="card shadow-sm p-3">
                <h6 class="fw-bold mb-3">SỔ QUỸ PHIẾU THU - CHI</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Ngày</th><th>Loại</th><th>Hạng mục</th><th>Mô tả</th><th class="text-end">Số tiền</th><th></th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($dsPhieu as $p): ?>
                            <tr>
                                <td><small><?= date('d/m H:i', strtotime($p['ngay_giao_dich'])) ?></small></td>
                                <td><?= $p['loai_phieu'] === 'thu' ? '<span class="badge bg-success">Thu</span>' : '<span class="badge bg-danger">Chi</span>' ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($p['hang_muc']) ?></td>
                                <td><small><?= htmlspecialchars($p['mo_ta']) ?></small></td>
                                <td class="text-end fw-bold"><?= dinhDangTien($p['so_tien']) ?></td>
                                <td class="text-end">
                                    <a href="?xoa_id=<?= $p['id'] ?>" onclick="return confirm('Xóa phiếu này?')" class="btn btn-outline-danger btn-sm py-0 px-1">×</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const labelsNgay = <?= json_encode(array_column($duLieuBieuDo, 'ngay')) ?>;
const valuesNgay = <?= json_encode(array_map('intval', array_column($duLieuBieuDo, 'tong'))) ?>;

new Chart(document.getElementById('chartNgay'), {
    type: 'bar',
    data: {
        labels: labelsNgay.length ? labelsNgay : ['Chưa có dữ liệu'],
        datasets: [{
            label: 'Doanh thu (VNĐ)',
            data: valuesNgay.length ? valuesNgay : [0],
            backgroundColor: '#198754',
            borderRadius: 6
        }]
    },
    options: { plugins: { legend: { display: false } } }
});

new Chart(document.getElementById('chartCoCau'), {
    type: 'doughnut',
    data: {
        labels: ['Tiền giờ bàn', 'Đồ ăn & Nước uống'],
        datasets: [{
            data: [<?= (int)$dt['dt_ban'] ?>, <?= (int)$dt['dt_do_an'] ?>],
            backgroundColor: ['#0d6efd', '#ffc107']
        }]
    }
});
</script>
</body>
</html>
