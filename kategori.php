<?php
session_start();
require 'koneksi.php';

// Handle CRUD
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    if ($action == 'tambah') {
        $nama = clean_input($_POST['nama_kategori']);
        $deskripsi = clean_input($_POST['deskripsi']);
        
        if (mysqli_query($koneksi, "INSERT INTO kategori (nama_kategori, deskripsi) VALUES ('$nama', '$deskripsi')")) {
            set_message('success', 'Kategori berhasil ditambahkan!');
        } else {
            set_message('error', 'Gagal menambahkan kategori!');
        }
        
    } elseif ($action == 'edit') {
        $id = intval($_POST['id']);
        $nama = clean_input($_POST['nama_kategori']);
        $deskripsi = clean_input($_POST['deskripsi']);
        
        if (mysqli_query($koneksi, "UPDATE kategori SET nama_kategori='$nama', deskripsi='$deskripsi' WHERE id=$id")) {
            set_message('success', 'Kategori berhasil diupdate!');
        } else {
            set_message('error', 'Gagal mengupdate kategori!');
        }
        
    } elseif ($action == 'hapus') {
        $id = intval($_POST['id']);
        
        // Cek apakah kategori digunakan
        $check = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM barang WHERE kategori_id = $id");
        $result = mysqli_fetch_assoc($check);
        
        if ($result['total'] > 0) {
            set_message('error', 'Kategori tidak bisa dihapus karena masih digunakan oleh barang!');
        } else {
            if (mysqli_query($koneksi, "DELETE FROM kategori WHERE id = $id")) {
                set_message('success', 'Kategori berhasil dihapus!');
            } else {
                set_message('error', 'Gagal menghapus kategori!');
            }
        }
    }
    
    header("Location: kategori.php");
    exit();
}

// Get all kategori dengan jumlah barang
$query = "SELECT k.*, COUNT(b.id) as jumlah_barang 
          FROM kategori k 
          LEFT JOIN barang b ON k.id = b.kategori_id 
          GROUP BY k.id 
          ORDER BY k.nama_kategori ASC";
$kategori_list = mysqli_query($koneksi, $query);

include 'header.php';
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h2><i class="bi bi-tags"></i> Manajemen Kategori</h2>
        </div>
        <div class="col-md-6 text-end">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="bi bi-plus-circle"></i> Tambah Kategori
            </button>
        </div>
    </div>

    <?php show_message(); ?>

    <div class="row">
        <?php while ($kat = mysqli_fetch_assoc($kategori_list)): ?>
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-tag-fill text-primary"></i>
                            <?= htmlspecialchars($kat['nama_kategori']) ?>
                        </h5>
                        <span class="badge bg-primary rounded-pill"><?= $kat['jumlah_barang'] ?> item</span>
                    </div>
                    <p class="card-text text-muted">
                        <?= $kat['deskripsi'] ? htmlspecialchars($kat['deskripsi']) : '<em>Tidak ada deskripsi</em>' ?>
                    </p>
                </div>
                <div class="card-footer bg-transparent">
                    <div class="btn-group w-100">
                        <button class="btn btn-sm btn-warning"
                            onclick='editKategori(<?= htmlspecialchars(json_encode($kat)) ?>)'>
                            <i class="bi bi-pencil"></i> Edit
                        </button>
                        <button class="btn btn-sm btn-danger"
                            onclick="hapusKategori(<?= $kat['id'] ?>, '<?= htmlspecialchars($kat['nama_kategori']) ?>')">
                            <i class="bi bi-trash"></i> Hapus
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Tambah Kategori</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="tambah">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Kategori *</label>
                        <input type="text" class="form-control" name="nama_kategori" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="deskripsi" rows="3"></textarea>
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
                <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Kategori</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Kategori *</label>
                        <input type="text" class="form-control" name="nama_kategori" id="edit_nama" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="deskripsi" id="edit_deskripsi" rows="3"></textarea>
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

<form method="POST" id="formHapus">
    <input type="hidden" name="action" value="hapus">
    <input type="hidden" name="id" id="hapus_id">
</form>

<script>
function editKategori(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_nama').value = data.nama_kategori;
    document.getElementById('edit_deskripsi').value = data.deskripsi || '';

    var modal = new bootstrap.Modal(document.getElementById('modalEdit'));
    modal.show();
}

function hapusKategori(id, nama) {
    if (confirm('Apakah Anda yakin ingin menghapus kategori "' + nama +
            '"?\n\nKategori tidak bisa dihapus jika masih ada barang yang menggunakannya.')) {
        document.getElementById('hapus_id').value = id;
        document.getElementById('formHapus').submit();
    }
}
</script>

<?php include 'footer.php'; ?>