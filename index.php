<?php
require_once 'config/db.php';
yeuCauDangNhap();

$dsBan = $pdo->query("SELECT b.*, hd.id AS hoa_don_id, hd.gio_bat_dau, hd.ten_khach_hang, c.ten_combo 
                      FROM ban_bida b 
                      LEFT JOIN hoa_don hd ON b.id = hd.ban_id AND hd.trang_thai = 'dang_choi'
                      LEFT JOIN goi_combo c ON hd.combo_id = c.id
                      ORDER BY b.khu_vuc, b.id")->fetchAll();

$thongKe = [
    'dang_choi' => 0,
    'trong' => 0,
    'dat_truoc' => 0
];
foreach ($dsBan as $b) {
    $thongKe[$b['trang_thai']]++;
}

$doanhThuHomNay = (int)$pdo->query("SELECT COALESCE(SUM(tong_tien), 0) FROM hoa_don WHERE trang_thai = 'da_thanh_toan' AND DATE(gio_ket_thuc) = CURDATE()")->fetchColumn();

$dsKhu = [
    'A' => ['tieu_de' => 'KHU A — BÀN LỖ VIP (6 BÀN)', 'mo_ta' => '70.000đ/h • Combo 2h: 129k (+1 nước) • Combo 3h: 169k (+3 nước)'],
    'B' => ['tieu_de' => 'KHU B — BÀN LỖ TIÊU CHUẨN (10 BÀN)', 'mo_ta' => '60.000đ/h • Combo 2h: 99k • Combo 3h: 159k (+3 nước)'],
    'C' => ['tieu_de' => 'KHU C — BÀN LÍP & 3 BĂNG (9 BÀN)', 'mo_ta' => '5 Bàn Líp: 60.000đ/h • 4 Bàn 3 Băng: 80.000đ/h']
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sơ đồ bàn POS - MTP Billiards</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background-color: #f1f5f9; }
        .table-card {
            cursor: pointer;
            transition: all 0.2s ease;
            border-radius: 14px;
            border: 2px solid transparent;
            min-height: 132px;
        }
        .table-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.12);
        }
        .tt-trong { background: #ecfdf5; border-color: #10b981; }
        .tt-dang_choi { background: #fef2f2; border-color: #ef4444; }
        .tt-dat_truoc { background: #fffbeb; border-color: #f59e0b; }
        .modal-order-box { border-radius: 18px; overflow: hidden; border: none; }
        .menu-scroll { max-height: 390px; overflow-y: auto; padding-right: 4px; }
        .bill-scroll { max-height: 230px; overflow-y: auto; }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="container-fluid py-3 px-4">
    <!-- Thanh thống kê nhanh & Bộ lọc khu vực -->
    <div class="row g-3 align-items-center mb-4">
        <div class="col-lg-7">
            <div class="d-flex flex-wrap gap-2">
                <span class="badge bg-danger fs-6 py-2 px-3"><i class="bi bi-play-circle-fill"></i> Đang chơi: <?= $thongKe['dang_choi'] ?>/25</span>
                <span class="badge bg-success fs-6 py-2 px-3"><i class="bi bi-check-circle-fill"></i> Bàn trống: <?= $thongKe['trong'] ?></span>
                <span class="badge bg-warning text-dark fs-6 py-2 px-3"><i class="bi bi-bookmark-fill"></i> Đặt trước: <?= $thongKe['dat_truoc'] ?></span>
                <span class="badge bg-primary fs-6 py-2 px-3"><i class="bi bi-cash-coin"></i> Doanh thu hôm nay: <?= dinhDangTien($doanhThuHomNay) ?></span>
            </div>
        </div>
        <div class="col-lg-5 text-lg-end">
            <div class="btn-group" role="group">
                <button class="btn btn-dark btn-sm active" onclick="locKhu('ALL', this)">Tất cả (25)</button>
                <button class="btn btn-outline-dark btn-sm" onclick="locKhu('A', this)">Khu A (6)</button>
                <button class="btn btn-outline-dark btn-sm" onclick="locKhu('B', this)">Khu B (10)</button>
                <button class="btn btn-outline-dark btn-sm" onclick="locKhu('C', this)">Khu C (9)</button>
            </div>
        </div>
    </div>

    <!-- Sơ đồ 3 Khu A - B - C -->
    <?php foreach ($dsKhu as $maKhu => $thongTinKhu): ?>
    <div class="khu-section mb-4" data-khu="<?= $maKhu ?>">
        <div class="d-flex flex-wrap justify-content-between align-items-baseline border-bottom border-2 pb-2 mb-3">
            <h5 class="fw-bold text-dark mb-0"><?= $thongTinKhu['tieu_de'] ?></h5>
            <small class="text-muted fw-semibold"><?= $thongTinKhu['mo_ta'] ?></small>
        </div>
        <div class="row g-3">
            <?php foreach ($dsBan as $b): if ($b['khu_vuc'] !== $maKhu) continue; ?>
            <div class="col-6 col-sm-4 col-md-3 col-xl-2">
                <div class="card table-card p-3 tt-<?= $b['trang_thai'] ?> d-flex flex-column justify-content-between" onclick="moTabOrder(<?= $b['id'] ?>)">
                    <div>
                        <div class="d-flex justify-content-between align-items-start gap-1">
                            <span class="fw-bold text-dark"><?= htmlspecialchars($b['ten_ban']) ?></span>
                            <?php if ($b['trang_thai'] === 'dang_choi'): ?>
                                <span class="badge bg-danger">Đang chơi</span>
                            <?php elseif ($b['trang_thai'] === 'dat_truoc'): ?>
                                <span class="badge bg-warning text-dark">Đặt trước</span>
                            <?php else: ?>
                                <span class="badge bg-success">Trống</span>
                            <?php endif; ?>
                        </div>
                        <div class="small text-muted"><?= dinhDangTien($b['gia_gio']) ?>/h</div>
                    </div>

                    <div class="mt-2 pt-2 border-top small">
                        <?php if ($b['trang_thai'] === 'dang_choi'): ?>
                            <div class="text-danger fw-bold">
                                <i class="bi bi-clock-fill"></i> <span class="live-timer" data-start="<?= strtotime($b['gio_bat_dau']) ?>">--:--</span>
                            </div>
                            <div class="text-truncate text-dark" title="<?= htmlspecialchars($b['ten_combo'] ?? 'Tính giờ thường') ?>">
                                <?= htmlspecialchars($b['ten_combo'] ?? 'Tính giờ thường') ?>
                            </div>
                        <?php elseif ($b['trang_thai'] === 'dat_truoc'): ?>
                            <div class="text-warning-emphasis fw-semibold text-truncate">
                                <i class="bi bi-person-fill"></i> <?= htmlspecialchars($b['ghi_chu_dat'] ?: 'Khách đặt') ?>
                            </div>
                        <?php else: ?>
                            <div class="text-success fw-semibold"><i class="bi bi-plus-circle"></i> Nhấn để mở bàn</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- TAB / MODAL ORDER CÂN ĐỐI GIỮA MÀN HÌNH -->
<div class="modal fade" id="orderModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content modal-order-box shadow-lg">
            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title fw-bold" id="modalTieuDe">Chi tiết bàn</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="modalNoiDung"></div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const orderModal = new bootstrap.Modal(document.getElementById('orderModal'));
let banDangChonId = null;
let duLieuBanHienTai = null;
let danhMucLoc = 'ALL';
let tuKhoaTim = '';

// Đồng hồ đếm giờ trực tiếp trên sơ đồ bàn
function capNhatDongHo() {
    const now = Math.floor(Date.now() / 1000);
    document.querySelectorAll('.live-timer').forEach(el => {
        const start = parseInt(el.dataset.start, 10);
        const diff = Math.max(0, now - start);
        const gio = Math.floor(diff / 3600);
        const phut = Math.floor((diff % 3600) / 60);
        el.textContent = `${gio}h ${String(phut).padStart(2, '0')}p`;
    });
}
capNhatDongHo();
setInterval(capNhatDongHo, 15000);

function locKhu(khu, btn) {
    document.querySelectorAll('.btn-group .btn').forEach(b => { b.classList.remove('active', 'btn-dark'); b.classList.add('btn-outline-dark'); });
    btn.classList.remove('btn-outline-dark'); btn.classList.add('active', 'btn-dark');
    document.querySelectorAll('.khu-section').forEach(sec => {
        sec.style.display = (khu === 'ALL' || sec.dataset.khu === khu) ? 'block' : 'none';
    });
}

function formatVND(so) {
    return Number(so || 0).toLocaleString('vi-VN') + 'đ';
}

async function moTabOrder(banId) {
    banDangChonId = banId;
    const res = await fetch(`api/xu_ly_ban.php?hanh_dong=chi_tiet_ban&ban_id=${banId}`);
    const data = await res.json();
    if (!data.thanh_cong) { alert(data.thong_bao); return; }
    duLieuBanHienTai = data;
    renderNoiDungModal(data);
    orderModal.show();
}

function renderNoiDungModal(data) {
    const b = data.ban;
    document.getElementById('modalTieuDe').innerHTML = `🎱 ${b.ten_ban} — Khu ${b.khu_vuc} <span class="badge bg-warning text-dark ms-2">${formatVND(b.gia_gio)}/h</span>`;
    const body = document.getElementById('modalNoiDung');

    // TRƯỜNG HỢP 1: BÀN CHƯA MỞ (TRỐNG HOẶC ĐẶT TRƯỚC)
    if (!data.hoa_don) {
        let comboOpts = `<option value="">⏱️ Chơi tính giờ thường (${formatVND(b.gia_gio)}/h)</option>`;
        data.ds_combo.forEach(c => {
            comboOpts += `<option value="${c.id}">🔥 ${c.ten_combo} — ${formatVND(c.gia_combo)}</option>`;
        });

        body.innerHTML = `
            <div class="row justify-content-center py-2">
                <div class="col-md-7">
                    <div class="p-4 border rounded-4 bg-light">
                        <h5 class="fw-bold text-success text-center mb-3">MỞ BÀN BẮT ĐẦU TÍNH GIỜ</h5>
                        ${b.trang_thai === 'dat_truoc' ? `<div class="alert alert-warning py-2 small"><strong>Đang giữ chỗ:</strong> ${b.ghi_chu_dat || 'Khách đặt trước'}</div>` : ''}
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Chọn hình thức chơi / Gói Combo</label>
                            <select id="chonCombo" class="form-select form-select-lg">${comboOpts}</select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Tên khách hàng (không bắt buộc)</label>
                            <input type="text" id="tenKhachInput" class="form-control" placeholder="VD: Anh Nam / Nhóm sinh viên..." value="${b.ghi_chu_dat || ''}">
                        </div>
                        <button class="btn btn-success btn-lg w-100 fw-bold mb-3" onclick="batDauChoi(${b.id})">
                            <i class="bi bi-play-fill"></i> BẮT ĐẦU TÍNH GIỜ NGAY
                        </button>
                        <hr>
                        ${b.trang_thai === 'trong' ? `
                            <div class="input-group">
                                <input type="text" id="ghiChuDatInput" class="form-control" placeholder="Tên khách & giờ hẹn đặt bàn...">
                                <button class="btn btn-warning fw-semibold" onclick="datTruocBan(${b.id})"><i class="bi bi-bookmark-plus"></i> Đặt bàn trước</button>
                            </div>
                        ` : `
                            <button class="btn btn-outline-secondary w-100" onclick="huyDatTruoc(${b.id})">Hủy giữ chỗ (Trả về bàn trống)</button>
                        `}
                    </div>
                </div>
            </div>`;
        return;
    }

    // TRƯỜNG HỢP 2: BÀN ĐANG CHƠI -> CHIA 2 CỘT CÂN ĐỐI GIỮA MÀN HÌNH
    const hd = data.hoa_don;
    const tb = data.tien_ban_info;
    const nuocTangConLai = Math.max(0, hd.so_nuoc_tang_toi_da - data.so_nuoc_tang_da_dung);

    let tienDoAn = 0;
    let htmlDsMon = data.ds_mon.map(m => {
        const thanhTien = m.so_luong * m.don_gia;
        tienDoAn += thanhTien;
        return `<tr>
            <td>
                <div class="fw-semibold">${m.ten_san_pham} ${m.la_hang_tang == 1 ? '<span class="badge bg-info text-dark">Tặng Combo</span>' : ''}</div>
                <small class="text-muted">${formatVND(m.don_gia)} / ${m.don_vi_tinh}</small>
            </td>
            <td class="text-center align-middle fw-bold">${m.so_luong}</td>
            <td class="text-end align-middle fw-semibold">${formatVND(thanhTien)}</td>
            <td class="text-center align-middle">
                <button class="btn btn-outline-danger btn-sm py-0 px-2" title="Giảm 1 / Xóa món" onclick="xoaMon(${m.id})">−</button>
            </td>
        </tr>`;
    }).join('') || '<tr><td colspan="4" class="text-center text-muted py-3">Chưa gọi đồ ăn / nước uống</td></tr>';

    const tongTamTinh = tb.tien_ban + tienDoAn;
    let optChuyenBan = data.ban_trong.map(bt => `<option value="${bt.id}">${bt.ten_ban} (Khu ${bt.khu_vuc})</option>`).join('');

    body.innerHTML = `
        <div class="row g-4">
            <!-- CỘT TRÁI: THỰC ĐƠN ĐỒ ĂN / NƯỚC UỐNG -->
            <div class="col-lg-6 border-end">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold text-primary mb-0"><i class="bi bi-cup-straw"></i> GỌI ĐỒ ĂN & NƯỚC UỐNG</h6>
                    ${nuocTangConLai > 0 ? `<span class="badge bg-warning text-dark">🎁 Còn ${nuocTangConLai} nước tặng Combo</span>` : ''}
                </div>
                <div class="d-flex gap-2 mb-2">
                    <input type="text" class="form-control form-control-sm" placeholder="Tìm tên món..." value="${tuKhoaTim}" oninput="tuKhoaTim=this.value; renderMenuItems();">
                    <div class="btn-group btn-group-sm">
                        <button class="btn ${danhMucLoc==='ALL'?'btn-primary':'btn-outline-primary'}" onclick="danhMucLoc='ALL'; renderNoiDungModal(duLieuBanHienTai)">Tất cả</button>
                        <button class="btn ${danhMucLoc==='nuoc_uong'?'btn-primary':'btn-outline-primary'}" onclick="danhMucLoc='nuoc_uong'; renderNoiDungModal(duLieuBanHienTai)">Nước</button>
                        <button class="btn ${danhMucLoc==='do_an'?'btn-primary':'btn-outline-primary'}" onclick="danhMucLoc='do_an'; renderNoiDungModal(duLieuBanHienTai)">Đồ ăn</button>
                    </div>
                </div>
                <div class="row g-2 menu-scroll" id="menuContainer"></div>
            </div>

            <!-- CỘT PHẢI: THÔNG TIN GIỜ CHƠI & HÓA ĐƠN -->
            <div class="col-lg-6 d-flex flex-column justify-content-between">
                <div>
                    <div class="alert alert-light border d-flex justify-content-between align-items-center py-2 mb-3">
                        <div class="small">
                            <div><strong>Mã HĐ:</strong> ${hd.ma_hoa_don} ${hd.ten_khach_hang ? `• <strong>${hd.ten_khach_hang}</strong>` : ''}</div>
                            <div><strong>Bắt đầu:</strong> ${hd.gio_bat_dau.slice(11,16)} (${tb.so_phut} phút) — <span class="text-primary fw-semibold">${hd.ten_combo || 'Tính giờ thường'}</span></div>
                            ${tb.phut_qua_gio > 0 ? `<div class="text-danger fw-bold">⚠ Quá giờ Combo ${tb.phut_qua_gio} phút (+${formatVND(tb.tien_qua_gio)})</div>` : ''}
                        </div>
                        <div class="text-end">
                            <small class="text-muted d-block">Tiền giờ bàn</small>
                            <strong class="fs-5 text-danger">${formatVND(tb.tien_ban)}</strong>
                        </div>
                    </div>

                    <div class="bill-scroll mb-3">
                        <table class="table table-sm table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Món đã gọi</th><th class="text-center" width="55">SL</th><th class="text-end" width="95">Thành tiền</th><th width="42"></th></tr>
                            </thead>
                            <tbody>${htmlDsMon}</tbody>
                        </table>
                    </div>
                </div>

                <div class="border-top pt-3">
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="small fw-semibold">Giảm giá (VNĐ)</label>
                            <input type="number" id="giamGiaInput" class="form-control form-control-sm" value="0" min="0" step="5000" oninput="capNhatTongThanhToan(${tongTamTinh})">
                        </div>
                        <div class="col-6">
                            <label class="small fw-semibold">Phương thức thanh toán</label>
                            <select id="phuongThucSelect" class="form-select form-select-sm">
                                <option value="tien_mat">💵 Tiền mặt</option>
                                <option value="chuyen_khoan">🏦 Chuyển khoản / QR</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center bg-success-subtle rounded p-2 px-3 mb-3">
                        <span class="fw-bold">TỔNG THANH TOÁN:</span>
                        <span class="fs-4 fw-bold text-success" id="tongThanhToanLabel">${formatVND(tongTamTinh)}</span>
                    </div>

                    <button class="btn btn-success btn-lg w-100 fw-bold mb-3" onclick="thanhToan(${hd.id})">
                        <i class="bi bi-printer-fill"></i> THANH TOÁN & XUẤT HÓA ĐƠN
                    </button>

                    <div class="d-flex gap-2">
                        <div class="input-group input-group-sm flex-grow-1">
                            <select id="banMoiSelect" class="form-select">${optChuyenBan || '<option value="">Hết bàn trống</option>'}</select>
                            <button class="btn btn-outline-secondary" onclick="chuyenBan(${hd.id}, ${b.id})" ${!optChuyenBan ? 'disabled' : ''}>🔄 Chuyển bàn</button>
                        </div>
                        <button class="btn btn-outline-danger btn-sm text-nowrap" onclick="huyBan(${hd.id})">✖ Hủy bàn</button>
                    </div>
                </div>
            </div>
        </div>`;

    renderMenuItems();
}

function renderMenuItems() {
    const container = document.getElementById('menuContainer');
    if (!container || !duLieuBanHienTai) return;
    const hd = duLieuBanHienTai.hoa_don;
    const nuocTangConLai = Math.max(0, hd.so_nuoc_tang_toi_da - duLieuBanHienTai.so_nuoc_tang_da_dung);

    const dsLoc = duLieuBanHienTai.ds_san_pham.filter(sp => {
        const khopDanhMuc = (danhMucLoc === 'ALL' || sp.danh_muc === danhMucLoc);
        const khopTuKhoa = sp.ten_san_pham.toLowerCase().includes(tuKhoaTim.trim().toLowerCase());
        return khopDanhMuc && khopTuKhoa;
    });

    container.innerHTML = dsLoc.map(sp => `
        <div class="col-6">
            <div class="border rounded-3 p-2 bg-light d-flex justify-content-between align-items-center h-100">
                <div class="pe-1">
                    <div class="fw-semibold small">${sp.ten_san_pham}</div>
                    <div class="text-muted" style="font-size:12px;">${formatVND(sp.gia_ban)} • <span class="${sp.ton_kho <= 10 ? 'text-danger fw-bold' : ''}">Tồn: ${sp.ton_kho}</span></div>
                </div>
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-primary" ${sp.ton_kho <= 0 ? 'disabled' : ''} onclick="themMon(${hd.id}, ${sp.id}, 0)">+1</button>
                    ${(nuocTangConLai > 0 && sp.danh_muc === 'nuoc_uong' && sp.ton_kho > 0) ? `<button class="btn btn-warning" title="Tặng theo gói Combo (0đ)" onclick="themMon(${hd.id}, ${sp.id}, 1)">🎁</button>` : ''}
                </div>
            </div>
        </div>`).join('') || '<div class="text-center text-muted py-4">Không có món phù hợp</div>';
}

function capNhatTongThanhToan(tongGoc) {
    const giam = Math.max(0, parseInt(document.getElementById('giamGiaInput').value || 0, 10));
    document.getElementById('tongThanhToanLabel').textContent = formatVND(Math.max(0, tongGoc - giam));
}

async function guiAPI(params) {
    const fd = new FormData();
    Object.entries(params).forEach(([k, v]) => fd.append(k, v));
    const res = await fetch('api/xu_ly_ban.php', { method: 'POST', body: fd });
    return await res.json();
}

async function batDauChoi(banId) {
    const kq = await guiAPI({
        hanh_dong: 'mo_ban',
        ban_id: banId,
        combo_id: document.getElementById('chonCombo').value,
        ten_khach_hang: document.getElementById('tenKhachInput').value
    });
    if (!kq.thanh_cong) alert(kq.thong_bao);
    else location.reload();
}

async function datTruocBan(banId) {
    await guiAPI({ hanh_dong: 'dat_truoc', ban_id: banId, ghi_chu_dat: document.getElementById('ghiChuDatInput').value });
    location.reload();
}

async function huyDatTruoc(banId) {
    await guiAPI({ hanh_dong: 'huy_dat_truoc', ban_id: banId });
    location.reload();
}

async function themMon(hoaDonId, sanPhamId, laHangTang) {
    const kq = await guiAPI({ hanh_dong: 'them_mon', hoa_don_id: hoaDonId, san_pham_id: sanPhamId, so_luong: 1, la_hang_tang: laHangTang });
    if (!kq.thanh_cong) alert(kq.thong_bao);
    else moTabOrder(banDangChonId);
}

async function xoaMon(chiTietId) {
    const kq = await guiAPI({ hanh_dong: 'xoa_mon', chi_tiet_id: chiTietId });
    if (!kq.thanh_cong) alert(kq.thong_bao);
    else moTabOrder(banDangChonId);
}

async function chuyenBan(hoaDonId, banCuId) {
    const banMoiId = document.getElementById('banMoiSelect').value;
    if (!banMoiId || !confirm('Xác nhận chuyển khách sang bàn mới?')) return;
    const kq = await guiAPI({ hanh_dong: 'chuyen_ban', hoa_don_id: hoaDonId, ban_cu_id: banCuId, ban_moi_id: banMoiId });
    if (!kq.thanh_cong) alert(kq.thong_bao);
    else location.reload();
}

async function huyBan(hoaDonId) {
    if (!confirm('Xác nhận HỦY bàn này? Toàn bộ đồ ăn/nước đã gọi sẽ được hoàn về kho.')) return;
    const kq = await guiAPI({ hanh_dong: 'huy_ban', hoa_don_id: hoaDonId });
    if (!kq.thanh_cong) alert(kq.thong_bao);
    else location.reload();
}

async function thanhToan(hoaDonId) {
    if (!confirm('Xác nhận thanh toán và xuất hóa đơn cho bàn này?')) return;
    const kq = await guiAPI({
        hanh_dong: 'thanh_toan',
        hoa_don_id: hoaDonId,
        giam_gia: document.getElementById('giamGiaInput').value || 0,
        phuong_thuc_tt: document.getElementById('phuongThucSelect').value
    });
    if (!kq.thanh_cong) { alert(kq.thong_bao); return; }
    window.open(`hoa_don.php?id=${kq.hoa_don_id}`, '_blank');
    location.reload();
}
</script>
</body>
</html>
