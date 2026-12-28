<?php
require_once 'config/db.php';
yeuCauDangNhap();

$hoaDonId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT hd.*, b.ten_ban, b.khu_vuc, b.gia_gio, nd.ho_ten AS thu_ngan, c.ten_combo 
                       FROM hoa_don hd
                       JOIN ban_bida b ON hd.ban_id = b.id
                       JOIN nguoi_dung nd ON hd.nguoi_dung_id = nd.id
                       LEFT JOIN goi_combo c ON hd.combo_id = c.id
                       WHERE hd.id = ?");
$stmt->execute([$hoaDonId]);
$hd = $stmt->fetch();

if (!$hd) die("Không tìm thấy hóa đơn!");

$stmtCt = $pdo->prepare("SELECT ct.*, sp.ten_san_pham FROM chi_tiet_hoa_don ct JOIN san_pham sp ON ct.san_pham_id = sp.id WHERE ct.hoa_don_id = ?");
$stmtCt->execute([$hoaDonId]);
$dsMon = $stmtCt->fetchAll();

$soPhutChoi = $hd['gio_ket_thuc'] ? max(1, (int)ceil((strtotime($hd['gio_ket_thuc']) - strtotime($hd['gio_bat_dau'])) / 60)) : 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Hóa đơn <?= htmlspecialchars($hd['ma_hoa_don']) ?> - MTP Billiards</title>
    <style>
        body { font-family: 'Courier New', monospace; width: 310px; margin: 18px auto; color: #000; font-size: 13px; }
        .center { text-align: center; }
        .right { text-align: right; }
        hr { border: none; border-top: 1px dashed #000; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 3px 0; vertical-align: top; }
        .btn-bar { margin-top: 18px; text-align: center; }
        .btn-bar button { padding: 8px 16px; cursor: pointer; font-weight: bold; }
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="center">
        <h2 style="margin:0;letter-spacing:1px;">MTP BILLIARDS</h2>
        <div>CLB Billiards khu đô thị FPT</div>
        <div>Hotline: 0945240467</div>
        <h3 style="margin:10px 0 4px;">HÓA ĐƠN THANH TOÁN</h3>
        <div>Số HĐ: <strong><?= htmlspecialchars($hd['ma_hoa_don']) ?></strong></div>
    </div>
    <hr>
    <div>
        Bàn: <strong><?= htmlspecialchars($hd['ten_ban']) ?> (Khu <?= $hd['khu_vuc'] ?>)</strong><br>
        <?php if ($hd['ten_khach_hang']): ?>Khách: <?= htmlspecialchars($hd['ten_khach_hang']) ?><br><?php endif; ?>
        Thu ngân: <?= htmlspecialchars($hd['thu_ngan']) ?><br>
        Vào: <?= date('d/m/Y H:i', strtotime($hd['gio_bat_dau'])) ?><br>
        Ra: <?= $hd['gio_ket_thuc'] ? date('d/m/Y H:i', strtotime($hd['gio_ket_thuc'])) : '---' ?> (<?= $soPhutChoi ?> phút)<br>
        Gói: <?= htmlspecialchars($hd['ten_combo'] ?? ('Giờ thường ' . dinhDangTien($hd['gia_gio']) . '/h')) ?>
    </div>
    <hr>
    <table>
        <tr>
            <td><strong>Tiền giờ bàn</strong></td>
            <td class="right"><strong><?= dinhDangTien($hd['tien_ban']) ?></strong></td>
        </tr>
        <?php foreach ($dsMon as $m): ?>
        <tr>
            <td><?= htmlspecialchars($m['ten_san_pham']) ?> x<?= $m['so_luong'] ?> <?= $m['la_hang_tang'] ? '(Tặng)' : '' ?></td>
            <td class="right"><?= dinhDangTien($m['so_luong'] * $m['don_gia']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <hr>
    <table>
        <tr><td>Tiền đồ ăn/nước:</td><td class="right"><?= dinhDangTien($hd['tien_do_an']) ?></td></tr>
        <?php if ($hd['giam_gia'] > 0): ?>
        <tr><td>Giảm giá:</td><td class="right">-<?= dinhDangTien($hd['giam_gia']) ?></td></tr>
        <?php endif; ?>
        <tr style="font-size:16px;">
            <td><strong>TỔNG CỘNG:</strong></td>
            <td class="right"><strong><?= dinhDangTien($hd['tong_tien']) ?></strong></td>
        </tr>
        <tr>
            <td>Thanh toán:</td>
            <td class="right"><?= $hd['phuong_thuc_tt'] === 'chuyen_khoan' ? 'Chuyển khoản' : 'Tiền mặt' ?></td>
        </tr>
    </table>
    <hr>
    <div class="center">
        <div>Cảm ơn quý khách đã ghé MTP Billiards!</div>
        <small>Hẹn gặp lại quý khách lần sau</small>
    </div>

    <div class="btn-bar no-print">
        <button onclick="window.print()">🖨️ In hóa đơn</button>
        <button onclick="window.close()">Đóng</button>
    </div>
</body>
</html>
