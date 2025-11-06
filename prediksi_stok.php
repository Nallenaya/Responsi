<?php
session_start();
require 'koneksi.php';

// Hitung prediksi kebutuhan stok berdasarkan rata-rata penjualan 30 hari terakhir
$prediksi_query = "SELECT 
                   b.id,
                   b.kode_barang,
                   b.nama_barang,
                   b.stok,
                   b.stok_minimum,
                   b.satuan,
                   b.harga_modal,
                   k.nama_kategori,
                   COALESCE(SUM(dt.jumlah), 0) as total_terjual_30hari,
                   COALESCE(AVG(daily_sales.daily_qty), 0) as rata_rata_harian,
                   COALESCE(SUM(dt.keuntungan), 0) as total_keuntungan
                   FROM barang b
                   LEFT JOIN kategori k ON b.kategori_id = k.id
                   LEFT JOIN detail_transaksi dt ON b.id = dt.barang_id
                   LEFT JOIN transaksi t ON dt.transaksi_id = t.id 
                        AND t.tanggal_transaksi >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                   LEFT JOIN (
                       SELECT 
                           dt2.barang_id,
                           DATE(t2.tanggal_transaksi) as tanggal,
                           SUM(dt2.jumlah) as daily_qty
                       FROM detail_transaksi dt2
                       JOIN transaksi t2 ON dt2.transaksi_id = t2.id
                       WHERE t2.tanggal_transaksi >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                       GROUP BY dt2.barang_id, DATE(t2.tanggal_transaksi)
                   ) as daily_sales ON b.id = daily_sales.barang_id
                   GROUP BY b.id
                   ORDER BY rata_rata_harian DESC";

$prediksi_list = mysqli_query($koneksi, $prediksi_query);

include 'header.php';
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2><i class="bi bi-graph-up-arrow"></i> Prediksi Kebutuhan Stok</h2>
            <p class="text-muted">Analisis berdasarkan data penjualan 30 hari terakhir</p>
        </div>
    </div>

    <?php show_message(); ?>

    <div class="row g-3 mb-4">
        <div class="col-md-12">
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i>
                <strong>Cara Membaca Prediksi:</strong>
                <ul class="mb-0 mt-2">
                    <li><strong>Rata-rata Harian:</strong> Jumlah barang yang terjual per hari dalam 30 hari terakhir
                    </li>
                    <li><strong>Prediksi 7 Hari:</strong> Perkiraan stok yang dibutuhkan untuk 7 hari ke depan</li>
                    <li><strong>Prediksi 30 Hari:</strong> Perkiraan stok yang dibutuhkan untuk 1 bulan ke depan</li>
                    <li><strong>Status:</strong>
                        <span class="badge bg-success">Aman</span> = Stok mencukupi |
                        <span class="badge bg-warning">Peringatan</span> = Stok kurang dari kebutuhan 7 hari |
                        <span class="badge bg-danger">Kritis</span> = Stok hampir habis
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-calculator"></i> Analisis & Rekomendasi Stok</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Barang</th>
                            <th>Stok Saat Ini</th>
                            <th>Rata² Harian</th>
                            <th>Prediksi 7 Hari</th>
                            <th>Prediksi 30 Hari</th>
                            <th>Rekomendasi Beli</th>
                            <th>Estimasi Modal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($prediksi_list) > 0): ?>
                        <?php while ($item = mysqli_fetch_assoc($prediksi_list)): 
                                $rata_harian = round($item['rata_rata_harian'], 1);
                                $prediksi_7hari = ceil($rata_harian * 7);
                                $prediksi_30hari = ceil($rata_harian * 30);
                                $stok_sekarang = $item['stok'];
                                
                                // Hitung rekomendasi pembelian
                                $buffer = $item['stok_minimum']; // Buffer stok
                                $kebutuhan_optimal = $prediksi_30hari + $buffer;
                                $rekomendasi_beli = max(0, $kebutuhan_optimal - $stok_sekarang);
                                $estimasi_modal = $rekomendasi_beli * $item['harga_modal'];
                                
                                // Tentukan status
                                if ($stok_sekarang == 0) {
                                    $status = '<span class="badge bg-danger">Habis</span>';
                                    $status_class = 'table-danger';
                                } elseif ($stok_sekarang < $prediksi_7hari) {
                                    $status = '<span class="badge bg-danger">Kritis</span>';
                                    $status_class = 'table-danger';
                                } elseif ($stok_sekarang < $prediksi_30hari) {
                                    $status = '<span class="badge bg-warning">Peringatan</span>';
                                    $status_class = 'table-warning';
                                } else {
                                    $status = '<span class="badge bg-success">Aman</span>';
                                    $status_class = '';
                                }
                            ?>
                        <tr class="<?= $status_class ?>">
                            <td>
                                <strong><?= htmlspecialchars($item['nama_barang']) ?></strong><br>
                                <small class="text-muted">
                                    <i class="bi bi-tag"></i> <?= htmlspecialchars($item['nama_kategori']) ?> |
                                    <i class="bi bi-graph-up"></i> <?= $item['total_terjual_30hari'] ?> terjual
                                </small>
                            </td>
                            <td>
                                <strong><?= $stok_sekarang ?></strong> <?= htmlspecialchars($item['satuan']) ?>
                            </td>
                            <td>
                                <?php if ($rata_harian > 0): ?>
                                <span class="badge bg-info"><?= $rata_harian ?>
                                    <?= htmlspecialchars($item['satuan']) ?>/hari</span>
                                <?php else: ?>
                                <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($prediksi_7hari > 0): ?>
                                <strong><?= $prediksi_7hari ?></strong> <?= htmlspecialchars($item['satuan']) ?>
                                <?php else: ?>
                                <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($prediksi_30hari > 0): ?>
                                <strong><?= $prediksi_30hari ?></strong> <?= htmlspecialchars($item['satuan']) ?>
                                <?php else: ?>
                                <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($rekomendasi_beli > 0): ?>
                                <strong class="text-primary"><?= $rekomendasi_beli ?></strong>
                                <?= htmlspecialchars($item['satuan']) ?>
                                <?php else: ?>
                                <span class="text-success">✓ Cukup</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($rekomendasi_beli > 0): ?>
                                <small><?= format_rupiah($estimasi_modal) ?></small>
                                <?php else: ?>
                                <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $status ?></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                Belum ada data untuk analisis
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php 
    // Reset pointer untuk query kedua
    mysqli_data_seek($prediksi_list, 0);
    
    $total_modal_rekomendasi = 0;
    $total_item_perlu_beli = 0;
    
    while ($item = mysqli_fetch_assoc($prediksi_list)) {
        $rata_harian = round($item['rata_rata_harian'], 1);
        $prediksi_30hari = ceil($rata_harian * 30);
        $buffer = $item['stok_minimum'];
        $kebutuhan_optimal = $prediksi_30hari + $buffer;
        $rekomendasi_beli = max(0, $kebutuhan_optimal - $item['stok']);
        
        if ($rekomendasi_beli > 0) {
            $total_item_perlu_beli++;
            $total_modal_rekomendasi += $rekomendasi_beli * $item['harga_modal'];
        }
    }
    ?>

    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h6 class="text-white-50">Barang Perlu Restok</h6>
                    <h3><?= $total_item_perlu_beli ?> Item</h3>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h6 class="text-white-50">Estimasi Modal Dibutuhkan</h6>
                    <h3><?= format_rupiah($total_modal_rekomendasi) ?></h3>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>