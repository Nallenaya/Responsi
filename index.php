<?php
session_start();
require 'auth_check.php';
require 'koneksi.php';


// Statistik Dashboard
$total_barang = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM barang"))['total'];
$total_stok = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(stok) as total FROM barang"))['total'];
$barang_hampir_habis = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM barang WHERE stok <= stok_minimum"))['total'];

// Penjualan hari ini
$today = date('Y-m-d');
$penjualan_hari_ini = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COALESCE(SUM(total_belanja), 0) as total FROM transaksi WHERE DATE(tanggal_transaksi) = '$today'"))['total'];
$keuntungan_hari_ini = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COALESCE(SUM(keuntungan), 0) as total FROM transaksi WHERE DATE(tanggal_transaksi) = '$today'"))['total'];

// Penjualan bulan ini
$bulan_ini = date('Y-m');
$penjualan_bulan_ini = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COALESCE(SUM(total_belanja), 0) as total FROM transaksi WHERE DATE_FORMAT(tanggal_transaksi, '%Y-%m') = '$bulan_ini'"))['total'];
$keuntungan_bulan_ini = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COALESCE(SUM(keuntungan), 0) as total FROM transaksi WHERE DATE_FORMAT(tanggal_transaksi, '%Y-%m') = '$bulan_ini'"))['total'];

// Barang hampir habis
$query_hampir_habis = "SELECT b.*, k.nama_kategori 
                       FROM barang b 
                       LEFT JOIN kategori k ON b.kategori_id = k.id 
                       WHERE b.stok <= b.stok_minimum 
                       ORDER BY b.stok ASC 
                       LIMIT 5";
$barang_hampir_habis_list = mysqli_query($koneksi, $query_hampir_habis);

// Top 5 barang terlaris bulan ini
$query_terlaris = "SELECT b.nama_barang, b.satuan, SUM(dt.jumlah) as total_terjual, 
                   SUM(dt.keuntungan) as total_keuntungan
                   FROM detail_transaksi dt
                   JOIN barang b ON dt.barang_id = b.id
                   JOIN transaksi t ON dt.transaksi_id = t.id
                   WHERE DATE_FORMAT(t.tanggal_transaksi, '%Y-%m') = '$bulan_ini'
                   GROUP BY dt.barang_id
                   ORDER BY total_terjual DESC
                   LIMIT 5";
$barang_terlaris = mysqli_query($koneksi, $query_terlaris);

include 'header.php';
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col">
            <h2><i class="bi bi-speedometer2"></i> Dashboard</h2>
            <p class="text-muted">Selamat datang, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?>!</p>
        </div>
    </div>

    <?php show_message(); ?>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card stat-card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 mb-1">Total Barang</h6>
                            <h3 class="mb-0"><?= $total_barang ?></h3>
                        </div>
                        <i class="bi bi-box-seam stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card stat-card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 mb-1">Total Stok</h6>
                            <h3 class="mb-0"><?= number_format($total_stok) ?></h3>
                        </div>
                        <i class="bi bi-stack stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card stat-card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 mb-1">Stok Menipis</h6>
                            <h3 class="mb-0"><?= $barang_hampir_habis ?></h3>
                        </div>
                        <i class="bi bi-exclamation-triangle stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card stat-card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 mb-1">Penjualan Hari Ini</h6>
                            <h3 class="mb-0"><?= format_rupiah($penjualan_hari_ini) ?></h3>
                        </div>
                        <i class="bi bi-cash-coin stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-calendar-day"></i> Penjualan Hari Ini</h5>
                    <div class="row text-center mt-3">
                        <div class="col-6">
                            <h6 class="text-muted">Total Penjualan</h6>
                            <h4 class="text-primary"><?= format_rupiah($penjualan_hari_ini) ?></h4>
                        </div>
                        <div class="col-6">
                            <h6 class="text-muted">Keuntungan</h6>
                            <h4 class="text-success"><?= format_rupiah($keuntungan_hari_ini) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-calendar-month"></i> Penjualan Bulan Ini</h5>
                    <div class="row text-center mt-3">
                        <div class="col-6">
                            <h6 class="text-muted">Total Penjualan</h6>
                            <h4 class="text-primary"><?= format_rupiah($penjualan_bulan_ini) ?></h4>
                        </div>
                        <div class="col-6">
                            <h6 class="text-muted">Keuntungan</h6>
                            <h4 class="text-success"><?= format_rupiah($keuntungan_bulan_ini) ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-warning text-white">
                    <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Barang Hampir Habis</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Nama Barang</th>
                                    <th>Stok</th>
                                    <th>Min</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($barang_hampir_habis_list) > 0): ?>
                                <?php while ($item = mysqli_fetch_assoc($barang_hampir_habis_list)): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($item['nama_barang']) ?></strong><br>
                                        <small
                                            class="text-muted"><?= htmlspecialchars($item['nama_kategori']) ?></small>
                                    </td>
                                    <td><span class="badge bg-danger"><?= $item['stok'] ?>
                                            <?= htmlspecialchars($item['satuan']) ?></span></td>
                                    <td><?= $item['stok_minimum'] ?></td>
                                    <td>
                                        <?php if ($item['stok'] == 0): ?>
                                        <span class="badge bg-danger">Habis</span>
                                        <?php else: ?>
                                        <span class="badge bg-warning">Menipis</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-3 text-muted">
                                        <i class="bi bi-check-circle"></i> Semua barang aman!
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-trophy"></i> Top 5 Barang Terlaris Bulan Ini</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Barang</th>
                                    <th>Terjual</th>
                                    <th>Untung</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($barang_terlaris) > 0): ?>
                                <?php
                                    $no = 1;
                                    while ($item = mysqli_fetch_assoc($barang_terlaris)):
                                    ?>
                                <tr>
                                    <td>
                                        <?php if ($no == 1): ?>
                                        <i class="bi bi-trophy-fill text-warning"></i>
                                        <?php elseif ($no == 2): ?>
                                        <i class="bi bi-trophy-fill text-secondary"></i>
                                        <?php elseif ($no == 3): ?>
                                        <i class="bi bi-trophy-fill text-danger"></i>
                                        <?php else: ?>
                                        <?= $no ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?= htmlspecialchars($item['nama_barang']) ?></strong></td>
                                    <td><span class="badge bg-primary"><?= $item['total_terjual'] ?>
                                            <?= htmlspecialchars($item['satuan']) ?></span></td>
                                    <td class="text-success"><?= format_rupiah($item['total_keuntungan']) ?></td>
                                </tr>
                                <?php
                                        $no++;
                                    endwhile;
                                    ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-3 text-muted">
                                        Belum ada data penjualan bulan ini
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>