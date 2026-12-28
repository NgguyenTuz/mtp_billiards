<?php
require_once 'config/db.php';

if (isset($_SESSION['nguoi_dung'])) {
    header("Location: index.php");
    exit;
}

$loi = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenDangNhap = trim($_POST['ten_dang_nhap'] ?? '');
    $matKhau = $_POST['mat_khau'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM nguoi_dung WHERE ten_dang_nhap = ? AND trang_thai = 1 LIMIT 1");
    $stmt->execute([$tenDangNhap]);
    $user = $stmt->fetch();

    if ($user) {
        $hopLe = false;
        if (password_verify($matKhau, $user['mat_khau'])) {
            $hopLe = true;
        } elseif (hash_equals($user['mat_khau'], hash('sha256', $matKhau))) {
            // Tự động nâng cấp sang bcrypt (password_hash) ngay lần đăng nhập đầu tiên
            $hopLe = true;
            $hashMoi = password_hash($matKhau, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE nguoi_dung SET mat_khau = ? WHERE id = ?")->execute([$hashMoi, $user['id']]);
        }

        if ($hopLe) {
            $_SESSION['nguoi_dung'] = [
                'id' => $user['id'],
                'ten_dang_nhap' => $user['ten_dang_nhap'],
                'ho_ten' => $user['ho_ten'],
                'vai_tro' => $user['vai_tro']
            ];
            header("Location: index.php");
            exit;
        }
    }
    $loi = "Sai tên đăng nhập, mật khẩu hoặc tài khoản đã bị khóa!";
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - MTP Billiards</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: radial-gradient(circle at top, #14532d 0%, #0f172a 70%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            border-radius: 18px;
            border: 1px solid rgba(255,255,255,0.12);
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
        }
    </style>
</head>
<body class="p-3">
<div class="card login-card p-4 bg-white">
    <div class="text-center mb-4">
        <div class="fs-1 mb-1">🎱</div>
        <h3 class="fw-bold text-success mb-0">MTP BILLIARDS</h3>
        <p class="text-muted small mb-0">Hệ thống Quản lý & Thu ngân Quán Bida</p>
    </div>

    <?php if ($loi): ?>
        <div class="alert alert-danger py-2 small text-center"><?= htmlspecialchars($loi) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label fw-semibold">Tên đăng nhập</label>
            <input type="text" name="ten_dang_nhap" class="form-control form-control-lg" placeholder="Nhập tài khoản..." required autofocus>
        </div>
        <div class="mb-4">
            <label class="form-label fw-semibold">Mật khẩu</label>
            <input type="password" name="mat_khau" class="form-control form-control-lg" placeholder="Nhập mật khẩu..." required>
        </div>
        <button type="submit" class="btn btn-success btn-lg w-100 fw-bold">ĐĂNG NHẬP HỆ THỐNG</button>
    </form>

</div>
</body>
</html>
