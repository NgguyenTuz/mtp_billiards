<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Ho_Chi_Minh');

$db_host = 'localhost';
$db_name = 'mtp_billiards';
$db_user = 'root';
$db_pass = ''; // Mặc định XAMPP mật khẩu rỗng

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("<div style='font-family:sans-serif;padding:30px;color:#b91c1c;background:#fef2f2;border:1px solid #fecaca;margin:20px;border-radius:8px;'>
        <h3>Không thể kết nối Cơ sở dữ liệu MySQL!</h3>
        <p>Vui lòng kiểm tra XAMPP đã bật <strong>MySQL</strong> và bạn đã import file <code>database/mtp_billiards.sql</code> vào phpMyAdmin chưa.</p>
        <small>Chi tiết lỗi: " . htmlspecialchars($e->getMessage()) . "</small>
    </div>");
}

function yeuCauDangNhap() {
    if (!isset($_SESSION['nguoi_dung'])) {
        header("Location: login.php");
        exit;
    }
}

function yeuCauQuanLy() {
    yeuCauDangNhap();
    if ($_SESSION['nguoi_dung']['vai_tro'] !== 'quan_ly') {
        die("<div style='font-family:sans-serif;text-align:center;margin-top:60px;'>
            <h3 style='color:#dc2626;'>Bạn không có quyền truy cập chức năng của Quản lý!</h3>
            <p>Tài khoản Thu ngân chỉ được phép thao tác Sơ đồ bàn, Order và In hóa đơn.</p>
            <a href='index.php' style='padding:10px 20px;background:#198754;color:#fff;text-decoration:none;border-radius:6px;'>Quay lại Sơ đồ bàn</a>
        </div>");
    }
}

function dinhDangTien($soTien) {
    return number_format((int)$soTien, 0, ',', '.') . 'đ';
}

function tenLoaiBan($loai) {
    $map = ['lo' => 'Bàn Lỗ', 'lip' => 'Bàn Líp', '3_bang' => 'Bàn 3 Băng'];
    return $map[$loai] ?? $loai;
}

/**
 * Tính tiền giờ bàn (hỗ trợ giờ thường & Combo + tự động tính phụ trội nếu quá giờ Combo)
 */
function tinhTienBan($gioBatDau, $giaGio, $combo = null, $gioKetThuc = null) {
    $batDau = strtotime($gioBatDau);
    $ketThuc = $gioKetThuc ? strtotime($gioKetThuc) : time();
    $soPhut = max(1, (int)ceil(($ketThuc - $batDau) / 60));

    if ($combo) {
        $giaCombo = (int)$combo['gia_combo'];
        $phutCombo = (int)$combo['thoi_luong_phut'];
        if ($soPhut <= $phutCombo) {
            return [
                'tien_ban' => $giaCombo,
                'so_phut' => $soPhut,
                'phut_qua_gio' => 0,
                'tien_qua_gio' => 0
            ];
        } else {
            $phutQuaGio = $soPhut - $phutCombo;
            $tienQuaGio = (int)round(($phutQuaGio / 60) * $giaGio, -3);
            return [
                'tien_ban' => $giaCombo + $tienQuaGio,
                'so_phut' => $soPhut,
                'phut_qua_gio' => $phutQuaGio,
                'tien_qua_gio' => $tienQuaGio
            ];
        }
    } else {
        $tienGio = (int)round(($soPhut / 60) * $giaGio, -3);
        // Phí tối thiểu 10.000đ nếu khách vừa mở bàn xong thanh toán luôn
        return [
            'tien_ban' => max(10000, $tienGio),
            'so_phut' => $soPhut,
            'phut_qua_gio' => 0,
            'tien_qua_gio' => 0
        ];
    }
}
?>
