<?php
session_start();
require 'koneksi.php';

// Default filter
$filter_type = isset($_GET['filter']) ? $_GET['filter'] : 'harian';
$tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');

// Query berdasarkan filter - PERBAIKAN: konsisten gunakan alias
if ($filter_type == 'harian') {
    $where = "DATE(tanggal_transaksi) = '$tanggal'";
    $periode = date('d F Y', strtotime($tanggal));
} else {
    $where = "DATE_FORMAT(tanggal_transaksi, '%Y-%m') = '$bulan'";
    $periode = date('F Y', strtotime($bulan . '-01'));
}

// Statistik ringkasan
$stats_query = "SELECT 
                COUNT(*) as jumlah_transaksi,
                COALESCE(SUM(total_belanja), 0) as total_penjualan,
                COALESCE(SUM(total_modal), 0) as total_modal,
                COALESCE(SUM(keuntungan), 0) as total_keuntungan
                FROM transaksi
                WHERE $where";
$stats = mysqli_fetch_assoc(mysqli_query($koneksi, $stats_query));

// Barang terlaris
$terlaris_query = "SELECT 
                   b.nama_barang, 
                   b.satuan,
                   k.nama_kategori,
                   SUM(dt.jumlah) as total_terjual,
                   SUM(dt.subtotal) as total_penjualan,
                   SUM(dt.keuntungan) as total_keuntungan
                   FROM detail_transaksi dt
                   JOIN barang b ON dt.barang_id = b.id
                   LEFT JOIN kategori k ON b.kategori_id = k.id
                   JOIN transaksi t ON dt.transaksi_id = t.id
                   WHERE $where
                   GROUP BY dt.barang_id
                   ORDER BY total_terjual DESC
                   LIMIT 10";
$barang_terlaris = mysqli_query($koneksi, $terlaris_query);

// Riwayat transaksi - PERBAIKAN: hapus alias t. di WHERE
$transaksi_query = "SELECT * FROM transaksi WHERE $where ORDER BY tanggal_transaksi DESC";
$transaksi_list = mysqli_query($koneksi, $transaksi_query);

// Chart data untuk grafik penjualan (7 hari terakhir atau bulan ini)
if ($filter_type == 'harian') {
    // 7 hari terakhir
    $chart_query = "SELECT 
                    DATE(tanggal_transaksi) as tanggal,
                    COALESCE(SUM(total_belanja), 0) as total,
                    COALESCE(SUM(keuntungan), 0) as keuntungan
                    FROM transaksi
                    WHERE DATE(tanggal_transaksi) >= DATE_SUB('$tanggal', INTERVAL 6 DAY)
                    AND DATE(tanggal_transaksi) <= '$tanggal'
                    GROUP BY DATE(tanggal_transaksi)
                    ORDER BY tanggal ASC";
} else {
    // Per hari dalam bulan
    $chart_query = "SELECT 
                    DATE(tanggal_transaksi) as tanggal,
                    COALESCE(SUM(total_belanja), 0) as total,
                    COALESCE(SUM(keuntungan), 0) as keuntungan
                    FROM transaksi
                    WHERE DATE_FORMAT(tanggal_transaksi, '%Y-%m') = '$bulan'
                    GROUP BY DATE(tanggal_transaksi)
                    ORDER BY tanggal ASC";
}
$chart_data = mysqli_query($koneksi, $chart_query);

include 'header.php';
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h2><i class="bi bi-file-earmark-bar-graph"></i> Laporan Penjualan</h2>
        </div>
        <div class="col-md-6 text-end">
            <button class="btn btn-success" onclick="window.print()">
                <i class="bi bi-printer"></i> Cetak Laporan
            </button>
        </div>
    </div>

    <?php show_message(); ?>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Tipe Laporan</label>
                    <select class="form-select" name="filter" onchange="toggleFilter(this.value)">
                        <option value="harian" <?= $filter_type == 'harian' ? 'selected' : '' ?>>Harian</option>
                        <option value="bulanan" <?= $filter_type == 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
                    </select>
                </div>
                <div class="col-md-3" id="filterHarian" <?= $filter_type != 'harian' ? 'style="display:none;"' : '' ?>>
                    <label class="form-label">Tanggal</label>
                    <input type="date" class="form-control" name="tanggal" value="<?= $tanggal ?>">
                </div>
                <div class="col-md-3" id="filterBulanan"
                    <?= $filter_type != 'bulanan' ? 'style="display:none;"' : '' ?>>
                    <label class="form-label">Bulan</label>
                    <input type="month" class="form-control" name="bulan" value="<?= $bulan ?>">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Tampilkan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h6 class="text-white-50 mb-2">Jumlah Transaksi</h6>
                    <h3><?= $stats['jumlah_transaksi'] ?></h3>
                    <small>Periode: <?= $periode ?></small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h6 class="text-white-50 mb-2">Total Penjualan</h6>
                    <h3><?= format_rupiah($stats['total_penjualan']) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h6 class="text-white-50 mb-2">Total Modal</h6>
                    <h3><?= format_rupiah($stats['total_modal']) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h6 class="text-white-50 mb-2">Total Keuntungan</h6>
                    <h3><?= format_rupiah($stats['total_keuntungan']) ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-graph-up"></i> Grafik Penjualan</h5>
        </div>
        <div class="card-body">
            <canvas id="chartPenjualan" height="80"></canvas>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-trophy"></i> Top 10 Barang Terlaris</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Nama Barang</th>
                                    <th>Terjual</th>
                                    <th>Keuntungan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($barang_terlaris) > 0): ?>
                                <?php $rank = 1; while ($item = mysqli_fetch_assoc($barang_terlaris)): ?>
                                <tr>
                                    <td>
                                        <?php if ($rank == 1): ?>
                                        <i class="bi bi-trophy-fill text-warning fs-5"></i>
                                        <?php elseif ($rank == 2): ?>
                                        <i class="bi bi-trophy-fill text-secondary fs-5"></i>
                                        <?php elseif ($rank == 3): ?>
                                        <i class="bi bi-trophy-fill text-danger fs-5"></i>
                                        <?php else: ?>
                                        <strong><?= $rank ?></strong>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($item['nama_barang']) ?></strong><br>
                                        <small
                                            class="text-muted"><?= htmlspecialchars($item['nama_kategori']) ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary"><?= $item['total_terjual'] ?>
                                            <?= htmlspecialchars($item['satuan']) ?></span>
                                    </td>
                                    <td class="text-success">
                                        <strong><?= format_rupiah($item['total_keuntungan']) ?></strong>
                                    </td>
                                </tr>
                                <?php $rank++; endwhile; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-3 text-muted">
                                        Tidak ada data penjualan
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="bi bi-clock-history"></i> Riwayat Transaksi</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                        <table class="table table-hover mb-0">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th>Kode</th>
                                    <th>Waktu</th>
                                    <th>Total</th>
                                    <th>Untung</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($transaksi_list) > 0): ?>
                                <?php while ($trx = mysqli_fetch_assoc($transaksi_list)): ?>
                                <tr>
                                    <td><code><?= htmlspecialchars($trx['kode_transaksi']) ?></code></td>
                                    <td>
                                        <small><?= date('H:i', strtotime($trx['tanggal_transaksi'])) ?></small>
                                    </td>
                                    <td><?= format_rupiah($trx['total_belanja']) ?></td>
                                    <td class="text-success">
                                        <strong><?= format_rupiah($trx['keuntungan']) ?></strong>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-3 text-muted">
                                        Tidak ada transaksi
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

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
function toggleFilter(type) {
    if (type === 'harian') {
        document.getElementById('filterHarian').style.display = 'block';
        document.getElementById('filterBulanan').style.display = 'none';
    } else {
        document.getElementById('filterHarian').style.display = 'none';
        document.getElementById('filterBulanan').style.display = 'block';
    }
}

// Chart data
const chartData = {
    labels: [],
    penjualan: [],
    keuntungan: []
};

<?php 
$chart_data_reset = mysqli_query($koneksi, $chart_query);
while ($row = mysqli_fetch_assoc($chart_data_reset)): 
?>
chartData.labels.push('<?= date('d/m', strtotime($row['tanggal'])) ?>');
chartData.penjualan.push(<?= $row['total'] ?>);
chartData.keuntungan.push(<?= $row['keuntungan'] ?>);
<?php endwhile; ?>

// Create chart
const ctx = document.getElementById('chartPenjualan').getContext('2d');
const chart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: chartData.labels,
        datasets: [{
            label: 'Penjualan',
            data: chartData.penjualan,
            borderColor: '#0dcaf0',
            backgroundColor: 'rgba(13, 202, 240, 0.1)',
            tension: 0.4,
            fill: true
        }, {
            label: 'Keuntungan',
            data: chartData.keuntungan,
            borderColor: '#198754',
            backgroundColor: 'rgba(25, 135, 84, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'top',
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        let label = context.dataset.label || '';
                        if (label) {
                            label += ': ';
                        }
                        label += 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                        return label;
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'Rp ' + value.toLocaleString('id-ID');
                    }
                }
            }
        }
    }
});
</script>

<?php include 'footer.php'; ?>