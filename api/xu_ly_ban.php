<?php
require_once '../config/db.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['nguoi_dung'])) {
    echo json_encode(['thanh_cong' => false, 'thong_bao' => 'Phiên đăng nhập đã hết hạn!']);
    exit;
}

$hanhDong = $_POST['hanh_dong'] ?? $_GET['hanh_dong'] ?? '';
$nguoiDungId = (int)$_SESSION['nguoi_dung']['id'];

try {
    // 1. LẤY CHI TIẾT BÀN HIỂN THỊ LÊN TAB ORDER GIỮA MÀN HÌNH
    if ($hanhDong === 'chi_tiet_ban') {
        $banId = (int)($_GET['ban_id'] ?? 0);
        $stmtBan = $pdo->prepare("SELECT * FROM ban_bida WHERE id = ?");
        $stmtBan->execute([$banId]);
        $ban = $stmtBan->fetch();
        if (!$ban) {
            echo json_encode(['thanh_cong' => false, 'thong_bao' => 'Không tìm thấy bàn!']);
            exit;
        }

        $stmtCombo = $pdo->prepare("SELECT * FROM goi_combo WHERE khu_vuc = ? AND dang_hoat_dong = 1 ORDER BY gia_combo ASC");
        $stmtCombo->execute([$ban['khu_vuc']]);
        $dsCombo = $stmtCombo->fetchAll();

        $stmtHd = $pdo->prepare("SELECT hd.*, c.ten_combo, c.thoi_luong_phut, c.gia_combo 
                                 FROM hoa_don hd 
                                 LEFT JOIN goi_combo c ON hd.combo_id = c.id
                                 WHERE hd.ban_id = ? AND hd.trang_thai = 'dang_choi' LIMIT 1");
        $stmtHd->execute([$banId]);
        $hoaDon = $stmtHd->fetch();

        $dsMon = [];
        $thongTinTienBan = ['tien_ban' => 0, 'so_phut' => 0, 'phut_qua_gio' => 0, 'tien_qua_gio' => 0];
        $soNuocTangDaDung = 0;

        if ($hoaDon) {
            $comboObj = $hoaDon['combo_id'] ? [
                'gia_combo' => $hoaDon['gia_combo'],
                'thoi_luong_phut' => $hoaDon['thoi_luong_phut']
            ] : null;
            $thongTinTienBan = tinhTienBan($hoaDon['gio_bat_dau'], $ban['gia_gio'], $comboObj);

            $stmtCt = $pdo->prepare("SELECT ct.*, sp.ten_san_pham, sp.danh_muc, sp.don_vi_tinh 
                                     FROM chi_tiet_hoa_don ct 
                                     JOIN san_pham sp ON ct.san_pham_id = sp.id 
                                     WHERE ct.hoa_don_id = ? ORDER BY ct.id ASC");
            $stmtCt->execute([$hoaDon['id']]);
            $dsMon = $stmtCt->fetchAll();

            foreach ($dsMon as $m) {
                if ((int)$m['la_hang_tang'] === 1) {
                    $soNuocTangDaDung += (int)$m['so_luong'];
                }
            }
        }

        $banTrong = $pdo->query("SELECT id, ten_ban, khu_vuc FROM ban_bida WHERE trang_thai = 'trong' ORDER BY khu_vuc, id")->fetchAll();
        $dsSanPham = $pdo->query("SELECT * FROM san_pham WHERE dang_ban = 1 ORDER BY danh_muc, ten_san_pham")->fetchAll();

        echo json_encode([
            'thanh_cong' => true,
            'ban' => $ban,
            'ds_combo' => $dsCombo,
            'hoa_don' => $hoaDon ?: null,
            'ds_mon' => $dsMon,
            'tien_ban_info' => $thongTinTienBan,
            'so_nuoc_tang_da_dung' => $soNuocTangDaDung,
            'ban_trong' => $banTrong,
            'ds_san_pham' => $dsSanPham
        ]);
        exit;
    }

    // 2. MỞ BÀN BẮT ĐẦU TÍNH GIỜ (GIỜ THƯỜNG HOẶC COMBO)
    if ($hanhDong === 'mo_ban') {
        $banId = (int)$_POST['ban_id'];
        $comboId = !empty($_POST['combo_id']) ? (int)$_POST['combo_id'] : null;
        $tenKhach = trim($_POST['ten_khach_hang'] ?? '');

        $stmtCheck = $pdo->prepare("SELECT trang_thai FROM ban_bida WHERE id = ?");
        $stmtCheck->execute([$banId]);
        $ban = $stmtCheck->fetch();
        if (!$ban || $ban['trang_thai'] === 'dang_choi') {
            echo json_encode(['thanh_cong' => false, 'thong_bao' => 'Bàn này hiện đang có khách chơi!']);
            exit;
        }

        $soNuocTang = 0;
        if ($comboId) {
            $stmtC = $pdo->prepare("SELECT so_nuoc_tang FROM goi_combo WHERE id = ?");
            $stmtC->execute([$comboId]);
            $c = $stmtC->fetch();
            $soNuocTang = $c ? (int)$c['so_nuoc_tang'] : 0;
        }

        $pdo->beginTransaction();
        $maHoaDon = 'MTP-' . date('ymdHis') . '-' . $banId;
        $stmt = $pdo->prepare("INSERT INTO hoa_don (ma_hoa_don, ban_id, nguoi_dung_id, combo_id, so_nuoc_tang_toi_da, ten_khach_hang, gio_bat_dau, trang_thai) 
                               VALUES (?, ?, ?, ?, ?, ?, NOW(), 'dang_choi')");
        $stmt->execute([$maHoaDon, $banId, $nguoiDungId, $comboId, $soNuocTang, $tenKhach ?: null]);

        $pdo->prepare("UPDATE ban_bida SET trang_thai = 'dang_choi', ghi_chu_dat = NULL WHERE id = ?")->execute([$banId]);
        $pdo->commit();

        echo json_encode(['thanh_cong' => true]);
        exit;
    }

    // 3. ĐẶT BÀN TRƯỚC / HỦY ĐẶT TRƯỚC
    if ($hanhDong === 'dat_truoc') {
        $banId = (int)$_POST['ban_id'];
        $ghiChuDat = trim($_POST['ghi_chu_dat'] ?? 'Khách đặt trước');
        $pdo->prepare("UPDATE ban_bida SET trang_thai = 'dat_truoc', ghi_chu_dat = ? WHERE id = ? AND trang_thai = 'trong'")
            ->execute([$ghiChuDat, $banId]);
        echo json_encode(['thanh_cong' => true]);
        exit;
    }

    if ($hanhDong === 'huy_dat_truoc') {
        $banId = (int)$_POST['ban_id'];
        $pdo->prepare("UPDATE ban_bida SET trang_thai = 'trong', ghi_chu_dat = NULL WHERE id = ? AND trang_thai = 'dat_truoc'")
            ->execute([$banId]);
        echo json_encode(['thanh_cong' => true]);
        exit;
    }

    // 4. THÊM ĐỒ ĂN / NƯỚC UỐNG VÀO BÀN (TỰ ĐỘNG TRỪ KHO)
    if ($hanhDong === 'them_mon') {
        $hoaDonId = (int)$_POST['hoa_don_id'];
        $sanPhamId = (int)$_POST['san_pham_id'];
        $soLuong = max(1, (int)($_POST['so_luong'] ?? 1));
        $laHangTang = (!empty($_POST['la_hang_tang']) && $_POST['la_hang_tang'] == '1') ? 1 : 0;

        $stmtSp = $pdo->prepare("SELECT * FROM san_pham WHERE id = ?");
        $stmtSp->execute([$sanPhamId]);
        $sp = $stmtSp->fetch();

        if (!$sp) {
            echo json_encode(['thanh_cong' => false, 'thong_bao' => 'Không tìm thấy sản phẩm!']);
            exit;
        }
        if ((int)$sp['ton_kho'] < $soLuong) {
            echo json_encode(['thanh_cong' => false, 'thong_bao' => "Kho chỉ còn {$sp['ton_kho']} {$sp['don_vi_tinh']} {$sp['ten_san_pham']}!"]);
            exit;
        }

        // Kiểm tra hạn mức nước tặng Combo
        if ($laHangTang === 1) {
            if ($sp['danh_muc'] !== 'nuoc_uong') {
                echo json_encode(['thanh_cong' => false, 'thong_bao' => 'Combo chỉ áp dụng tặng cho nhóm Nước uống!']);
                exit;
            }
            $stmtHd = $pdo->prepare("SELECT so_nuoc_tang_toi_da FROM hoa_don WHERE id = ?");
            $stmtHd->execute([$hoaDonId]);
            $maxTang = (int)$stmtHd->fetchColumn();

            $stmtDaDung = $pdo->prepare("SELECT COALESCE(SUM(so_luong), 0) FROM chi_tiet_hoa_don WHERE hoa_don_id = ? AND la_hang_tang = 1");
            $stmtDaDung->execute([$hoaDonId]);
            $daDung = (int)$stmtDaDung->fetchColumn();

            if ($daDung + $soLuong > $maxTang) {
                echo json_encode(['thanh_cong' => false, 'thong_bao' => 'Bàn này đã hết lượt nước tặng của gói Combo!']);
                exit;
            }
        }

        $donGia = $laHangTang ? 0 : (int)$sp['gia_ban'];

        $pdo->beginTransaction();
        // Gộp dòng nếu đã gọi cùng sản phẩm và cùng trạng thái tặng/bán
        $stmtExist = $pdo->prepare("SELECT id FROM chi_tiet_hoa_don WHERE hoa_don_id = ? AND san_pham_id = ? AND la_hang_tang = ? LIMIT 1");
        $stmtExist->execute([$hoaDonId, $sanPhamId, $laHangTang]);
        $dongCu = $stmtExist->fetch();

        if ($dongCu) {
            $pdo->prepare("UPDATE chi_tiet_hoa_don SET so_luong = so_luong + ? WHERE id = ?")->execute([$soLuong, $dongCu['id']]);
        } else {
            $pdo->prepare("INSERT INTO chi_tiet_hoa_don (hoa_don_id, san_pham_id, so_luong, gia_nhap, don_gia, la_hang_tang) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$hoaDonId, $sanPhamId, $soLuong, $sp['gia_nhap'], $donGia, $laHangTang]);
        }

        // Trừ tồn kho & ghi lịch sử xuất bán
        $pdo->prepare("UPDATE san_pham SET ton_kho = ton_kho - ? WHERE id = ?")->execute([$soLuong, $sanPhamId]);
        $ghiChuKho = $laHangTang ? "Xuất nước tặng Combo - HĐ #$hoaDonId" : "Xuất bán - HĐ #$hoaDonId";
        $pdo->prepare("INSERT INTO lich_su_kho (san_pham_id, nguoi_dung_id, loai_phieu, so_luong, don_gia_nhap, ghi_chu) VALUES (?, ?, 'xuat_ban', ?, ?, ?)")
            ->execute([$sanPhamId, $nguoiDungId, $soLuong, $sp['gia_nhap'], $ghiChuKho]);

        $pdo->commit();
        echo json_encode(['thanh_cong' => true]);
        exit;
    }

    // 5. GIẢM HOẶC XÓA MÓN ĐÃ GỌI (TỰ ĐỘNG HOÀN TỒN KHO)
    if ($hanhDong === 'xoa_mon') {
        $chiTietId = (int)$_POST['chi_tiet_id'];
        $stmtCt = $pdo->prepare("SELECT * FROM chi_tiet_hoa_don WHERE id = ?");
        $stmtCt->execute([$chiTietId]);
        $ct = $stmtCt->fetch();

        if (!$ct) {
            echo json_encode(['thanh_cong' => false, 'thong_bao' => 'Không tìm thấy món cần xóa!']);
            exit;
        }

        $pdo->beginTransaction();
        if ((int)$ct['so_luong'] > 1) {
            $pdo->prepare("UPDATE chi_tiet_hoa_don SET so_luong = so_luong - 1 WHERE id = ?")->execute([$chiTietId]);
        } else {
            $pdo->prepare("DELETE FROM chi_tiet_hoa_don WHERE id = ?")->execute([$chiTietId]);
        }

        // Hoàn lại 1 sản phẩm vào kho
        $pdo->prepare("UPDATE san_pham SET ton_kho = ton_kho + 1 WHERE id = ?")->execute([$ct['san_pham_id']]);
        $pdo->prepare("INSERT INTO lich_su_kho (san_pham_id, nguoi_dung_id, loai_phieu, so_luong, don_gia_nhap, ghi_chu) VALUES (?, ?, 'hoan_kho', 1, ?, ?)")
            ->execute([$ct['san_pham_id'], $nguoiDungId, $ct['gia_nhap'], "Khách trả/xóa món - HĐ #{$ct['hoa_don_id']}"]);
        $pdo->commit();

        echo json_encode(['thanh_cong' => true]);
        exit;
    }

    // 6. CHUYỂN BÀN
    if ($hanhDong === 'chuyen_ban') {
        $hoaDonId = (int)$_POST['hoa_don_id'];
        $banCuId = (int)$_POST['ban_cu_id'];
        $banMoiId = (int)$_POST['ban_moi_id'];

        $pdo->beginTransaction();
        $pdo->prepare("UPDATE hoa_don SET ban_id = ? WHERE id = ?")->execute([$banMoiId, $hoaDonId]);
        $pdo->prepare("UPDATE ban_bida SET trang_thai = 'trong' WHERE id = ?")->execute([$banCuId]);
        $pdo->prepare("UPDATE ban_bida SET trang_thai = 'dang_choi' WHERE id = ?")->execute([$banMoiId]);
        $pdo->commit();

        echo json_encode(['thanh_cong' => true]);
        exit;
    }

    // 7. HỦY BÀN (Mở nhầm -> Hoàn toàn bộ tồn kho đồ đã gọi)
    if ($hanhDong === 'huy_ban') {
        $hoaDonId = (int)$_POST['hoa_don_id'];
        $stmtHd = $pdo->prepare("SELECT * FROM hoa_don WHERE id = ? AND trang_thai = 'dang_choi'");
        $stmtHd->execute([$hoaDonId]);
        $hd = $stmtHd->fetch();

        if (!$hd) {
            echo json_encode(['thanh_cong' => false, 'thong_bao' => 'Hóa đơn không hợp lệ!']);
            exit;
        }

        $pdo->beginTransaction();
        $dsCt = $pdo->prepare("SELECT * FROM chi_tiet_hoa_don WHERE hoa_don_id = ?");
        $dsCt->execute([$hoaDonId]);
        foreach ($dsCt->fetchAll() as $ct) {
            $pdo->prepare("UPDATE san_pham SET ton_kho = ton_kho + ? WHERE id = ?")->execute([$ct['so_luong'], $ct['san_pham_id']]);
            $pdo->prepare("INSERT INTO lich_su_kho (san_pham_id, nguoi_dung_id, loai_phieu, so_luong, don_gia_nhap, ghi_chu) VALUES (?, ?, 'hoan_kho', ?, ?, ?)")
                ->execute([$ct['san_pham_id'], $nguoiDungId, $ct['so_luong'], $ct['gia_nhap'], "Hủy bàn - HĐ #$hoaDonId"]);
        }
        $pdo->prepare("UPDATE hoa_don SET trang_thai = 'da_huy', gio_ket_thuc = NOW() WHERE id = ?")->execute([$hoaDonId]);
        $pdo->prepare("UPDATE ban_bida SET trang_thai = 'trong' WHERE id = ?")->execute([$hd['ban_id']]);
        $pdo->commit();

        echo json_encode(['thanh_cong' => true]);
        exit;
    }

    // 8. THANH TOÁN & CHỐT HÓA ĐƠN
    if ($hanhDong === 'thanh_toan') {
        $hoaDonId = (int)$_POST['hoa_don_id'];
        $giamGia = max(0, (int)($_POST['giam_gia'] ?? 0));
        $phuongThuc = ($_POST['phuong_thuc_tt'] ?? 'tien_mat') === 'chuyen_khoan' ? 'chuyen_khoan' : 'tien_mat';

        $stmtHd = $pdo->prepare("SELECT * FROM hoa_don WHERE id = ? AND trang_thai = 'dang_choi'");
        $stmtHd->execute([$hoaDonId]);
        $hd = $stmtHd->fetch();
        if (!$hd) {
            echo json_encode(['thanh_cong' => false, 'thong_bao' => 'Hóa đơn đã được thanh toán hoặc không tồn tại!']);
            exit;
        }

        $ban = $pdo->query("SELECT * FROM ban_bida WHERE id = " . (int)$hd['ban_id'])->fetch();
        $combo = $hd['combo_id'] ? $pdo->query("SELECT * FROM goi_combo WHERE id = " . (int)$hd['combo_id'])->fetch() : null;

        $tienBanInfo = tinhTienBan($hd['gio_bat_dau'], $ban['gia_gio'], $combo);
        $stmtTienDoAn = $pdo->prepare("SELECT COALESCE(SUM(so_luong * don_gia), 0) FROM chi_tiet_hoa_don WHERE hoa_don_id = ?");
        $stmtTienDoAn->execute([$hoaDonId]);
        $tienDoAn = (int)$stmtTienDoAn->fetchColumn();

        $tongTien = max(0, $tienBanInfo['tien_ban'] + $tienDoAn - $giamGia);

        $pdo->beginTransaction();
        $stmtUp = $pdo->prepare("UPDATE hoa_don SET gio_ket_thuc = NOW(), tien_ban = ?, tien_do_an = ?, giam_gia = ?, tong_tien = ?, trang_thai = 'da_thanh_toan', phuong_thuc_tt = ? WHERE id = ?");
        $stmtUp->execute([$tienBanInfo['tien_ban'], $tienDoAn, $giamGia, $tongTien, $phuongThuc, $hoaDonId]);
        $pdo->prepare("UPDATE ban_bida SET trang_thai = 'trong' WHERE id = ?")->execute([$hd['ban_id']]);
        $pdo->commit();

        echo json_encode(['thanh_cong' => true, 'hoa_don_id' => $hoaDonId]);
        exit;
    }

    echo json_encode(['thanh_cong' => false, 'thong_bao' => 'Hành động không hợp lệ!']);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['thanh_cong' => false, 'thong_bao' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
