<?php
require_once 'config/db.php';
yeuCauQuanLy();

$nguoiDungId = (int)$_SESSION['nguoi_dung']['id'];
$thongBao = '';
$loaiThongBao = 'success';

// 1. Thêm món mới vào bảng san_pham
if (isset($_POST['them_san_pham'])) {
    $stmt = $pdo->prepare("INSERT INTO san_pham (ten_san_pham, danh_muc, don_vi_tinh, gia_nhap, gia_ban, ton_kho) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        trim($_POST['ten_san_pham']),
        $_POST['danh_muc'],
        trim($_POST['don_vi_tinh']),
        max(0, (int)$_POST['gia_nhap']),
        max(0, (int)$_POST['gia_ban']),
        max(0, (int)$_POST['ton_kho'])
    ]);
    $thongBao = "Đã thêm món mới vào thực đơn thành công!";
}

// 2. Cập nhật giá bán / giá nhập
if (isset($_POST['cap_nhat_gia'])) {
    $pdo->prepare("UPDATE san_pham SET gia_nhap = ?, gia_ban = ? WHERE id = ?")
        ->execute([max(0, (int)$_POST['gia_nhap']), max(0, (int)$_POST['gia_ban']), (int)$_POST['san_pham_id']]);
    $thongBao = "Đã cập nhật giá sản phẩm!";
}

// 3. Nhập kho hoặc Xuất hủy kho
if (isset($_POST['phieu_kho'])) {
    $spId = (int)$_POST['san_pham_id'];
    $loaiPhieu = $_POST['loai_phieu'] === 'xuat_huy' ? 'xuat_huy' : 'nhap_kho';
    $soLuong = max(1, (int)$_POST['so_luong']);
    $donGiaNhap = max(0, (int)$_POST['don_gia_nhap']);
    $ghiChu = trim($_POST['ghi_chu'] ?? '');

    $sp = $pdo->query("SELECT * FROM san_pham WHERE id = $spId")->fetch();
    if ($sp) {
        $pdo->beginTransaction();
        if ($loaiPhieu === 'nhap_kho') {
            $pdo->prepare("UPDATE san_pham SET ton_kho = ton_kho + ?, gia_nhap = ? WHERE id = ?")->execute([$soLuong, $donGiaNhap, $spId]);
            // Tự động tạo phiếu chi nhập hàng trong phieu_thu_chi
            $tongChiNhap = $soLuong * $donGiaNhap;
            if ($tongChiNhap > 0) {
                $pdo->prepare("INSERT INTO phieu_thu_chi (nguoi_dung_id, loai_phieu, hang_muc, so_tien, mo_ta) VALUES (?, 'chi', 'Nhập kho', ?, ?)")
                    ->execute([$nguoiDungId, $tongChiNhap, "Nhập $soLuong {$sp['don_vi_tinh']} {$sp['ten_san_pham']} ($ghiChu)"]);
            }
        } else {
            $pdo->prepare("UPDATE san_pham SET ton_kho = GREATEST(0, ton_kho - ?) WHERE id = ?")->execute([$soLuong, $spId]);
        }
        $pdo->prepare("INSERT INTO lich_su_kho (san_pham_id, nguoi_dung_id, loai_phieu, so_luong, don_gia_nhap, ghi_chu) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$spId, $nguoiDungId, $loaiPhieu, $soLuong, $donGiaNhap, $ghiChu]);
        $pdo->commit();
        $thongBao = $loaiPhieu === 'nhap_kho' ? "Đã nhập kho +$soLuong {$sp['ten_san_pham']} và ghi sổ chi!" : "Đã xuất hủy -$soLuong {$sp['ten_san_pham']}!";
    }
}

$dsSanPham = $pdo->query("SELECT * FROM san_pham ORDER BY ton_kho ASC, ten_san_pham ASC")->fetchAll();
$dsLichSu = $pdo->query("SELECT ls.*, sp.ten_san_pham, nd.ho_ten 
                         FROM lich_su_kho ls 
                         JOIN san_pham sp ON ls.san_pham_id = sp.id 
                         JOIN nguoi_dung nd ON ls.nguoi_dung_id = nd.id 
                         ORDER BY ls.ngay_tao DESC LIMIT 20")->fetchAll();

$tenDanhMuc = ['nuoc_uong' => 'Nước uống', 'do_an' => 'Đồ ăn', 'khac' => 'Khác'];
$tenLoaiPhieu = [
    'nhap_kho' => '<span class="badge bg-success">Nhập kho (+)</span>',
    'xuat_ban' => '<span class="badge bg-primary">Xuất bán (-)</span>',
    'xuat_huy' => '<span class="badge bg-danger">Xuất hủy (-)</span>',
    'hoan_kho' => '<span class="badge bg-info text-dark">Hoàn kho (+)</span>'
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Kho & Thực đơn - MTP Billiards</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'includes/navbar.php'; ?>

<div class="container py-4">
    <h4 class="fw-bold mb-3"><i class="bi bi-box-seam-fill text-primary"></i> QUẢN LÝ KHO HÀNG & THỰC ĐƠN</h4>
    <?php if ($thongBao): ?><div class="alert alert-<?= $loaiThongBao ?> py-2"><?= htmlspecialchars($thongBao) ?></div><?php endif; ?>

    <div class="row g-4 mb-4">
        <!-- Form Nhập / Xuất hủy kho -->
        <div class="col-md-6">
            <div class="card shadow-sm p-3 h-100">
                <h6 class="fw-bold text-primary mb-3"><i class="bi bi-arrow-left-right"></i> LẬP PHIẾU NHẬP KHO / XUẤT HỦY</h6>
                <form method="POST">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Chọn sản phẩm</label>
                        <select name="san_pham_id" class="form-select" required>
                            <?php foreach ($dsSanPham as $sp): ?>
                                <option value="<?= $sp['id'] ?>"><?= htmlspecialchars($sp['ten_san_pham']) ?> (Tồn: <?= $sp['ton_kho'] ?> <?= $sp['don_vi_tinh'] ?> — Nhập: <?= dinhDangTien($sp['gia_nhap']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Loại phiếu</label>
                            <select name="loai_phieu" class="form-select">
                                <option value="nhap_kho">Nhập kho (+)</option>
                                <option value="xuat_huy">Xuất hủy (-)</option>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Số lượng</label>
                            <input type="number" name="so_luong" class="form-control" min="1" value="24" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Đơn giá nhập</label>
                            <input type="number" name="don_gia_nhap" class="form-control" min="0" value="8000" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <input type="text" name="ghi_chu" class="form-control" placeholder="Ghi chú (VD: Nhập đại lý nước ngọt / Vỡ chai...)">
                    </div>
                    <button name="phieu_kho" class="btn btn-primary w-100 fw-bold">LƯU PHIẾU KHO</button>
                </form>
            </div>
        </div>

        <!-- Form Thêm món mới -->
        <div class="col-md-6">
            <div class="card shadow-sm p-3 h-100">
                <h6 class="fw-bold text-success mb-3"><i class="bi bi-plus-circle-fill"></i> THÊM MÓN MỚI VÀO THỰC ĐƠN</h6>
                <form method="POST">
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tên món</label>
                            <input type="text" name="ten_san_pham" class="form-control" placeholder="VD: Bò húc, Xúc xích..." required>
                        </div>
                        <div class="col-3">
                            <label class="form-label small fw-semibold">Nhóm</label>
                            <select name="danh_muc" class="form-select">
                                <option value="nuoc_uong">Nước uống</option>
                                <option value="do_an">Đồ ăn</option>
                                <option value="khac">Khác</option>
                            </select>
                        </div>
                        <div class="col-3">
                            <label class="form-label small fw-semibold">ĐVT</label>
                            <input type="text" name="don_vi_tinh" class="form-control" value="Lon" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Giá nhập (đ)</label>
                            <input type="number" name="gia_nhap" class="form-control" min="0" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Giá bán (đ)</label>
                            <input type="number" name="gia_ban" class="form-control" min="0" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Tồn ban đầu</label>
                            <input type="number" name="ton_kho" class="form-control" min="0" value="0">
                        </div>
                    </div>
                    <button name="them_san_pham" class="btn btn-success w-100 fw-bold mt-2">+ THÊM MÓN MỚI</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Danh sách tồn kho -->
    <div class="card shadow-sm p-3 mb-4">
        <h6 class="fw-bold mb-3">DANH SÁCH SẢN PHẨM & TỒN KHO HIỆN TẠI</h6>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr><th>Tên món</th><th>Danh mục</th><th>Giá nhập</th><th>Giá bán</th><th>Tồn kho</th><th>Cảnh báo</th><th>Cập nhật giá</th></tr>
                </thead>
                <tbody>
                <?php foreach ($dsSanPham as $sp): ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($sp['ten_san_pham']) ?></td>
                        <td><?= $tenDanhMuc[$sp['danh_muc']] ?? $sp['danh_muc'] ?></td>
                        <td><?= dinhDangTien($sp['gia_nhap']) ?></td>
                        <td class="text-success fw-bold"><?= dinhDangTien($sp['gia_ban']) ?></td>
                        <td class="fw-bold"><?= $sp['ton_kho'] ?> <?= htmlspecialchars($sp['don_vi_tinh']) ?></td>
                        <td>
                            <?php if ($sp['ton_kho'] <= 15): ?>
                                <span class="badge bg-danger">Sắp hết hàng</span>
                            <?php else: ?>
                                <span class="badge bg-success">Ổn định</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" class="d-flex gap-1" style="max-width:240px;">
                                <input type="hidden" name="san_pham_id" value="<?= $sp['id'] ?>">
                                <input type="number" name="gia_nhap" value="<?= $sp['gia_nhap'] ?>" class="form-control form-control-sm" title="Giá nhập">
                                <input type="number" name="gia_ban" value="<?= $sp['gia_ban'] ?>" class="form-control form-control-sm" title="Giá bán">
                                <button name="cap_nhat_gia" class="btn btn-outline-primary btn-sm">Lưu</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Lịch sử xuất nhập kho -->
    <div class="card shadow-sm p-3">
        <h6 class="fw-bold mb-3">LỊCH SỬ NHẬP / XUẤT KHO GẦN ĐÂY</h6>
        <div class="table-responsive">
            <table class="table table-sm table-striped align-middle mb-0">
                <thead><tr><th>Thời gian</th><th>Sản phẩm</th><th>Loại phiếu</th><th>SL</th><th>Nhân viên</th><th>Ghi chú</th></tr></thead>
                <tbody>
                <?php foreach ($dsLichSu as $ls): ?>
                    <tr>
                        <td><small><?= date('d/m/Y H:i', strtotime($ls['ngay_tao'])) ?></small></td>
                        <td class="fw-semibold"><?= htmlspecialchars($ls['ten_san_pham']) ?></td>
                        <td><?= $tenLoaiPhieu[$ls['loai_phieu']] ?? $ls['loai_phieu'] ?></td>
                        <td class="fw-bold"><?= $ls['so_luong'] ?></td>
                        <td><small><?= htmlspecialchars($ls['ho_ten']) ?></small></td>
                        <td><small><?= htmlspecialchars($ls['ghi_chu']) ?></small></td>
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
