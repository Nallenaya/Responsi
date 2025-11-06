<?php
session_start();
require 'koneksi.php';

// Handle Create/Update/Delete
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];

    if ($action == 'tambah') {
        $kode = generate_kode('BRG', 'barang', 'kode_barang');
        $nama = mysqli_real_escape_string($koneksi, $_POST['nama_barang']);
        $kategori = intval($_POST['kategori_id']);
        $harga_modal = floatval($_POST['harga_modal']);
        $harga_jual = floatval($_POST['harga_jual']);
        $stok = intval($_POST['stok']);
        $stok_min = intval($_POST['stok_minimum']);
        $satuan = mysqli_real_escape_string($koneksi, $_POST['satuan']);

        $query = "INSERT INTO barang (kode_barang, nama_barang, kategori_id, harga_modal, harga_jual, stok, stok_minimum, satuan) 
                  VALUES ('$kode', '$nama', $kategori, $harga_modal, $harga_jual, $stok, $stok_min, '$satuan')";

        if (mysqli_query($koneksi, $query)) {
            // Catat riwayat stok awal
            $barang_id = mysqli_insert_id($koneksi);
            mysqli_query($koneksi, "INSERT INTO riwayat_stok (barang_id, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan, user_id) 
                         VALUES ($barang_id, 'masuk', $stok, 0, $stok, 'Stok awal', {$_SESSION['user_id']})");

            set_message('success', 'Barang berhasil ditambahkan!');
        } else {
            set_message('error', 'Gagal menambahkan barang: ' . mysqli_error($koneksi));
        }
    } elseif ($action == 'edit') {
        $id = intval($_POST['id']);
        $nama = mysqli_real_escape_string($koneksi, $_POST['nama_barang']);
        $kategori = intval($_POST['kategori_id']);
        $harga_modal = floatval($_POST['harga_modal']);
        $harga_jual = floatval($_POST['harga_jual']);
        $stok_min = intval($_POST['stok_minimum']);
        $satuan = mysqli_real_escape_string($koneksi, $_POST['satuan']);

        $query = "UPDATE barang SET 
                  nama_barang = '$nama',
                  kategori_id = $kategori,
                  harga_modal = $harga_modal,
                  harga_jual = $harga_jual,
                  stok_minimum = $stok_min,
                  satuan = '$satuan'
                  WHERE id = $id";

        if (mysqli_query($koneksi, $query)) {
            set_message('success', 'Barang berhasil diupdate!');
        } else {
            set_message('error', 'Gagal mengupdate barang: ' . mysqli_error($koneksi));
        }
    } elseif ($action == 'hapus') {
        $id = intval($_POST['id']);

        if (mysqli_query($koneksi, "DELETE FROM barang WHERE id = $id")) {
            set_message('success', 'Barang berhasil dihapus!');
        } else {
            set_message('error', 'Gagal menghapus barang: ' . mysqli_error($koneksi));
        }
    } elseif ($action == 'update_stok') {
        $id = intval($_POST['id']);
        $jenis = mysqli_real_escape_string($koneksi, $_POST['jenis']);
        $jumlah = intval($_POST['jumlah']);
        $keterangan = mysqli_real_escape_string($koneksi, $_POST['keterangan']);

        // Get stok sekarang
        $result = mysqli_query($koneksi, "SELECT stok FROM barang WHERE id = $id");
        $current = mysqli_fetch_assoc($result);
        $stok_lama = $current['stok'];

        // Hitung stok baru
        if ($jenis == 'masuk') {
            $stok_baru = $stok_lama + $jumlah;
        } else {
            $stok_baru = $stok_lama - $jumlah;
            if ($stok_baru < 0) {
                set_message('error', 'Stok tidak mencukupi!');
                header("Location: barang.php");
                exit;
            }
        }

        // Update stok
        mysqli_query($koneksi, "UPDATE barang SET stok = $stok_baru WHERE id = $id");

        // Catat riwayat
        mysqli_query($koneksi, "INSERT INTO riwayat_stok (barang_id, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan, user_id) 
                     VALUES ($id, '$jenis', $jumlah, $stok_lama, $stok_baru, '$keterangan', {$_SESSION['user_id']})");

        set_message('success', 'Stok berhasil diupdate!');
    }

    header("Location: barang.php");
    exit;
}

// Get all barang with kategori
$search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';
$kategori_filter = isset($_GET['kategori']) ? intval($_GET['kategori']) : 0;

$query = "SELECT b.*, k.nama_kategori 
          FROM barang b 
          LEFT JOIN kategori k ON b.kategori_id = k.id 
          WHERE 1=1";

if ($search) {
    $query .= " AND (b.nama_barang LIKE '%$search%' OR b.kode_barang LIKE '%$search%')";
}

if ($kategori_filter) {
    $query .= " AND b.kategori_id = $kategori_filter";
}

$query .= " ORDER BY b.nama_barang ASC";
$barang_list = mysqli_query($koneksi, $query);

// Get all kategori
$kategori_list = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
$kategori_for_filter = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori ASC");

include 'header.php';
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h2><i class="bi bi-box-seam"></i> Data Barang</h2>
        </div>
        <div class="col-md-6 text-end">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="bi bi-plus-circle"></i> Tambah Barang
            </button>
        </div>
    </div>

    <?php show_message(); ?>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control" name="search"
                            placeholder="Cari nama atau kode barang..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <select class="form-select" name="kategori">
                        <option value="">Semua Kategori</option>
                        <?php while ($k = mysqli_fetch_assoc($kategori_for_filter)): ?>
                        <option value="<?= $k['id'] ?>" <?= $kategori_filter == $k['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($k['nama_kategori']) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Harga Modal</th>
                            <th>Harga Jual</th>
                            <th>Stok</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($barang_list) > 0): ?>
                        <?php
                            $no = 1;
                            while ($item = mysqli_fetch_assoc($barang_list)):
                            ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><code><?= htmlspecialchars($item['kode_barang']) ?></code></td>
                            <td><strong><?= htmlspecialchars($item['nama_barang']) ?></strong></td>
                            <td><span class="badge bg-info"><?= htmlspecialchars($item['nama_kategori']) ?></span></td>
                            <td><?= format_rupiah($item['harga_modal']) ?></td>
                            <td><?= format_rupiah($item['harga_jual']) ?></td>
                            <td>
                                <?php if ($item['stok'] <= $item['stok_minimum']): ?>
                                <span class="badge bg-danger"><?= $item['stok'] ?>
                                    <?= htmlspecialchars($item['satuan']) ?></span>
                                <?php else: ?>
                                <span class="badge bg-success"><?= $item['stok'] ?>
                                    <?= htmlspecialchars($item['satuan']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-warning"
                                        onclick="editBarang(<?= htmlspecialchars(json_encode($item)) ?>)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button class="btn btn-info"
                                        onclick="updateStok(<?= $item['id'] ?>, '<?= htmlspecialchars($item['nama_barang']) ?>', <?= $item['stok'] ?>)">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </button>
                                    <button class="btn btn-danger"
                                        onclick="hapusBarang(<?= $item['id'] ?>, '<?= htmlspecialchars($item['nama_barang']) ?>')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox" style="font-size: 3rem;"></i><br>
                                Tidak ada data barang
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Tambah Barang Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="tambah">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Barang *</label>
                        <input type="text" class="form-control" name="nama_barang" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori *</label>
                        <select class="form-select" name="kategori_id" required>
                            <option value="">Pilih Kategori</option>
                            <?php
                            $kategori_modal = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
                            while ($k = mysqli_fetch_assoc($kategori_modal)):
                            ?>
                            <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Harga Modal *</label>
                            <input type="number" class="form-control hitung-otomatis" name="harga_modal" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Harga Jual *</label>
                            <input type="number" class="form-control hitung-otomatis" name="harga_jual" required>
                        </div>
                    </div>
                    <div id="keuntungan-info" class="mb-3"></div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Stok Awal *</label>
                            <input type="number" class="form-control" name="stok" value="0" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Stok Minimum *</label>
                            <input type="number" class="form-control" name="stok_minimum" value="10" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Satuan *</label>
                        <select class="form-select" name="satuan" required>
                            <option value="pcs">Pcs</option>
                            <option value="kg">Kg</option>
                            <option value="liter">Liter</option>
                            <option value="karung">Karung</option>
                            <option value="bungkus">Bungkus</option>
                            <option value="botol">Botol</option>
                            <option value="kotak">Kotak</option>
                            <option value="batang">Batang</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Barang</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Kode Barang</label>
                        <input type="text" class="form-control" id="edit_kode" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Barang *</label>
                        <input type="text" class="form-control" name="nama_barang" id="edit_nama" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori *</label>
                        <select class="form-select" name="kategori_id" id="edit_kategori" required>
                            <?php
                            $kategori_edit = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
                            while ($k = mysqli_fetch_assoc($kategori_edit)):
                            ?>
                            <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Harga Modal *</label>
                            <input type="number" class="form-control hitung-otomatis" name="harga_modal" id="edit_modal"
                                required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Harga Jual *</label>
                            <input type="number" class="form-control hitung-otomatis" name="harga_jual" id="edit_jual"
                                required>
                        </div>
                    </div>
                    <div id="keuntungan-info" class="mb-3"></div>
                    <div class="mb-3">
                        <label class="form-label">Stok Minimum *</label>
                        <input type="number" class="form-control" name="stok_minimum" id="edit_stok_min" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Satuan *</label>
                        <select class="form-select" name="satuan" id="edit_satuan" required>
                            <option value="pcs">Pcs</option>
                            <option value="kg">Kg</option>
                            <option value="liter">Liter</option>
                            <option value="karung">Karung</option>
                            <option value="bungkus">Bungkus</option>
                            <option value="botol">Botol</option>
                            <option value="kotak">Kotak</option>
                            <option value="batang">Batang</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalStok" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-arrow-repeat"></i> Update Stok</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_stok">
                <input type="hidden" name="id" id="stok_id">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <strong id="stok_nama"></strong><br>
                        Stok saat ini: <strong><span id="stok_current"></span></strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jenis Transaksi *</label>
                        <select class="form-select" name="jenis" required>
                            <option value="masuk">Tambah Stok (Masuk)</option>
                            <option value="keluar">Kurangi Stok (Keluar)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jumlah *</label>
                        <input type="number" class="form-control" name="jumlah" required min="1">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <textarea class="form-control" name="keterangan" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Update Stok</button>
                </div>
            </form>
        </div>
    </div>
</div>

<form method="POST" id="formHapus">
    <input type="hidden" name="action" value="hapus">
    <input type="hidden" name="id" id="hapus_id">
</form>

<script>
function editBarang(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_kode').value = data.kode_barang;
    document.getElementById('edit_nama').value = data.nama_barang;
    document.getElementById('edit_kategori').value = data.kategori_id;
    document.getElementById('edit_modal').value = data.harga_modal;
    document.getElementById('edit_jual').value = data.harga_jual;
    document.getElementById('edit_stok_min').value = data.stok_minimum;
    document.getElementById('edit_satuan').value = data.satuan;

    var modal = new bootstrap.Modal(document.getElementById('modalEdit'));
    modal.show();
}

function updateStok(id, nama, stok) {
    document.getElementById('stok_id').value = id;
    document.getElementById('stok_nama').textContent = nama;
    document.getElementById('stok_current').textContent = stok;

    var modal = new bootstrap.Modal(document.getElementById('modalStok'));
    modal.show();
}

function hapusBarang(id, nama) {
    if (confirm('Apakah Anda yakin ingin menghapus "' + nama + '"?')) {
        document.getElementById('hapus_id').value = id;
        document.getElementById('formHapus').submit();
    }
}
</script>

<?php include 'footer.php'; ?>