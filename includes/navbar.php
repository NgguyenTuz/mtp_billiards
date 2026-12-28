<?php
$trangHienTai = basename($_SERVER['PHP_SELF']);
$nd = $_SESSION['nguoi_dung'];
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm sticky-top px-3">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold text-warning d-flex align-items-center gap-2" href="index.php">
            <span>🎱</span> <span>MTP BILLIARDS</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $trangHienTai === 'index.php' ? 'active fw-bold text-warning' : '' ?>" href="index.php">
                        <i class="bi bi-grid-3x3-gap-fill"></i> Sơ đồ bàn (POS)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $trangHienTai === 'lich_su_hoa_don.php' ? 'active fw-bold text-warning' : '' ?>" href="lich_su_hoa_don.php">
                        <i class="bi bi-receipt-cutoff"></i> Lịch sử hóa đơn
                    </a>
                </li>
                <?php if ($nd['vai_tro'] === 'quan_ly'): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $trangHienTai === 'kho_hang.php' ? 'active fw-bold text-warning' : '' ?>" href="kho_hang.php">
                        <i class="bi bi-box-seam-fill"></i> Kho & Thực đơn
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $trangHienTai === 'thu_chi.php' ? 'active fw-bold text-warning' : '' ?>" href="thu_chi.php">
                        <i class="bi bi-graph-up-arrow"></i> Thu Chi & Lời Lãi
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $trangHienTai === 'nhan_vien.php' ? 'active fw-bold text-warning' : '' ?>" href="nhan_vien.php">
                        <i class="bi bi-people-fill"></i> Nhân viên
                    </a>
                </li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-3">
                <div class="text-light small text-end">
                    <div class="fw-semibold"><?= htmlspecialchars($nd['ho_ten']) ?></div>
                    <span class="badge <?= $nd['vai_tro'] === 'quan_ly' ? 'bg-warning text-dark' : 'bg-info text-dark' ?>">
                        <?= $nd['vai_tro'] === 'quan_ly' ? 'Quản lý' : 'Thu ngân' ?>
                    </span>
                </div>
                <a href="logout.php" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Đăng xuất
                </a>
            </div>
        </div>
    </div>
</nav>
