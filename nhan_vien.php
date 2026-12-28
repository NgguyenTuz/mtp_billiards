<?php
require_once 'config/db.php';
yeuCauQuanLy();

$thongBao = '';
if (isset($_POST['them_nv'])) {
    $tenDn = trim($_POST['ten_dang_nhap']);
    $hoTen = trim($_POST['ho_ten']);
    $vaiTro = $_POST['vai_tro'] === 'quan_ly' ? 'quan_ly' : 'thu_ngan';
    $matKhauHash = password_hash($_POST['mat_khau'], PASSWORD_DEFAULT);

    try {
        $pdo->prepare("INSERT INTO nguoi_dung (ten_dang_nhap, mat_khau, ho_ten, vai_tro) VALUES (?, ?, ?, ?)")
            ->execute([$tenDn, $matKhauHash, $hoTen, $vaiTro]);
        $thongBao = "Đã tạo tài khoản '$tenDn' thành công!";
    } catch (PDOException $e) {
        $thongBao = "Lỗi: Tên đăng nhập đã tồn tại!";
    }
}

if (isset($_GET['doi_trang_thai'])) {
    $id = (int)$_GET['doi_trang_thai'];
    if ($id !== (int)$_SESSION['nguoi_dung']['id']) {
        $pdo->prepare("UPDATE nguoi_dung SET trang_thai = IF(trang_thai=1, 0, 1) WHERE id = ?")->execute([$id]);
    }
    header("Location: nhan_vien.php");
    exit;
}

$dsNv = $pdo->query("SELECT * FROM nguoi_dung ORDER BY vai_tro, id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Nhân viên - MTP Billiards</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'includes/navbar.php'; ?>

<div class="container py-4">
    <h4 class="fw-bold mb-3"><i class="bi bi-people-fill text-primary"></i> QUẢN LÝ TÀI KHOẢN QUẢN LÝ & THU NGÂN</h4>
    <?php if ($thongBao): ?><div class="alert alert-info py-2"><?= htmlspecialchars($thongBao) ?></div><?php endif; ?>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card shadow-sm p-3">
                <h6 class="fw-bold mb-3">Tạo tài khoản mới</h6>
                <form method="POST">
                    <div class="mb-2"><label class="small fw-semibold">Họ và tên</label><input type="text" name="ho_ten" class="form-control" required></div>
                    <div class="mb-2"><label class="small fw-semibold">Tên đăng nhập</label><input type="text" name="ten_dang_nhap" class="form-control" required></div>
                    <div class="mb-2"><label class="small fw-semibold">Mật khẩu</label><input type="password" name="mat_khau" class="form-control" required></div>
                    <div class="mb-3">
                        <label class="small fw-semibold">Vai trò</label>
                        <select name="vai_tro" class="form-select">
                            <option value="thu_ngan">Thu ngân</option>
                            <option value="quan_ly">Quản lý</option>
                        </select>
                    </div>
                    <button name="them_nv" class="btn btn-primary w-100 fw-bold">+ TẠO TÀI KHOẢN</button>
                </form>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card shadow-sm p-3">
                <h6 class="fw-bold mb-3">Danh sách nhân sự</h6>
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark"><tr><th>Họ tên</th><th>Tài khoản</th><th>Vai trò</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                    <tbody>
                    <?php foreach ($dsNv as $nv): ?>
                        <tr>
                            <td class="fw-semibold"><?= htmlspecialchars($nv['ho_ten']) ?></td>
                            <td><code><?= htmlspecialchars($nv['ten_dang_nhap']) ?></code></td>
                            <td><?= $nv['vai_tro'] === 'quan_ly' ? '<span class="badge bg-warning text-dark">Quản lý</span>' : '<span class="badge bg-info text-dark">Thu ngân</span>' ?></td>
                            <td><?= $nv['trang_thai'] ? '<span class="badge bg-success">Hoạt động</span>' : '<span class="badge bg-secondary">Đã khóa</span>' ?></td>
                            <td>
                                <?php if ((int)$nv['id'] !== (int)$_SESSION['nguoi_dung']['id']): ?>
                                    <a href="?doi_trang_thai=<?= $nv['id'] ?>" class="btn btn-sm btn-outline-secondary"><?= $nv['trang_thai'] ? 'Khóa' : 'Mở khóa' ?></a>
                                <?php else: ?>
                                    <small class="text-muted">Đang đăng nhập</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
