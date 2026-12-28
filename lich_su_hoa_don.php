<?php
require_once 'config/db.php';
yeuCauDangNhap();

$tuNgay = $_GET['tu_ngay'] ?? date('Y-m-01');
$denNgay = $_GET['den_ngay'] ?? date('Y-m-d');

$stmt = $pdo->prepare("SELECT hd.*, b.ten_ban, b.khu_vuc, nd.ho_ten AS thu_ngan, c.ten_combo
                       FROM hoa_don hd
                       JOIN ban_bida b ON hd.ban_id = b.id
                       JOIN nguoi_dung nd ON hd.nguoi_dung_id = nd.id
                       LEFT JOIN goi_combo c ON hd.combo_id = c.id
                       WHERE hd.trang_thai = 'da_thanh_toan' AND DATE(hd.gio_ket_thuc) BETWEEN ? AND ?
                       ORDER BY hd.gio_ket_thuc DESC");
$stmt->execute([$tuNgay, $denNgay]);
$dsHoaDon = $stmt->fetchAll();

$tongDoanhThu = array_sum(array_column($dsHoaDon, 'tong_tien'));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Lịch sử hóa đơn - MTP Billiards</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'includes/navbar.php'; ?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="fw-bold mb-0"><i class="bi bi-receipt-cutoff text-primary"></i> LỊCH SỬ HÓA ĐƠN ĐÃ THANH TOÁN</h4>
        <form class="d-flex gap-2 align-items-center">
            <input type="date" name="tu_ngay" class="form-control form-control-sm" value="<?= htmlspecialchars($tuNgay) ?>">
            <span>đến</span>
            <input type="date" name="den_ngay" class="form-control form-control-sm" value="<?= htmlspecialchars($denNgay) ?>">
            <button class="btn btn-primary btn-sm text-nowrap">Lọc</button>
        </form>
    </div>

    <div class="alert alert-success d-flex justify-content-between align-items-center py-2">
        <span>Tổng số hóa đơn: <strong><?= count($dsHoaDon) ?></strong></span>
        <span>Tổng doanh thu kỳ lọc: <strong class="fs-5"><?= dinhDangTien($tongDoanhThu) ?></strong></span>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Mã HĐ</th>
                        <th>Bàn / Khu</th>
                        <th>Gói chơi</th>
                        <th>Thời gian</th>
                        <th>Thu ngân</th>
                        <th class="text-end">Tiền bàn</th>
                        <th class="text-end">Đồ ăn/nước</th>
                        <th class="text-end">Tổng tiền</th>
                        <th class="text-center">In lại</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$dsHoaDon): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">Chưa có hóa đơn nào trong khoảng thời gian này.</td></tr>
                <?php endif; ?>
                <?php foreach ($dsHoaDon as $hd): ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($hd['ma_hoa_don']) ?></td>
                        <td><?= htmlspecialchars($hd['ten_ban']) ?> <span class="badge bg-secondary">Khu <?= $hd['khu_vuc'] ?></span></td>
                        <td><small><?= htmlspecialchars($hd['ten_combo'] ?? 'Giờ thường') ?></small></td>
                        <td><small><?= date('d/m H:i', strtotime($hd['gio_bat_dau'])) ?> → <?= date('H:i', strtotime($hd['gio_ket_thuc'])) ?></small></td>
                        <td><small><?= htmlspecialchars($hd['thu_ngan']) ?></small></td>
                        <td class="text-end"><?= dinhDangTien($hd['tien_ban']) ?></td>
                        <td class="text-end"><?= dinhDangTien($hd['tien_do_an']) ?></td>
                        <td class="text-end fw-bold text-success"><?= dinhDangTien($hd['tong_tien']) ?></td>
                        <td class="text-center">
                            <a href="hoa_don.php?id=<?= $hd['id'] ?>" target="_blank" class="btn btn-outline-primary btn-sm"><i class="bi bi-printer"></i></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
