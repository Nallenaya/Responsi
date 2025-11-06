<?php
session_start();
require 'koneksi.php';

// Handle submit transaksi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['proses_transaksi'])) {
    $items = json_decode($_POST['items'], true);
    
    if (empty($items)) {
        set_message('error', 'Tidak ada barang dalam keranjang!');
        header("Location: transaksi.php");
        exit();
    }
    
    // Generate kode transaksi
    $kode_transaksi = 'TRX' . date('Ymd') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    // Hitung total
    $total_belanja = 0;
    $total_modal = 0;
    
    foreach ($items as $item) {
        $total_belanja += $item['subtotal'];
        $total_modal += $item['harga_modal'] * $item['qty'];
    }
    
    $keuntungan = $total_belanja - $total_modal;
    
    // Insert transaksi
    $query = "INSERT INTO transaksi (kode_transaksi, total_belanja, total_modal, keuntungan, user_id) 
              VALUES ('$kode_transaksi', $total_belanja, $total_modal, $keuntungan, {$_SESSION['user_id']})";
    
    if (mysqli_query($koneksi, $query)) {
        $transaksi_id = mysqli_insert_id($koneksi);
        
        // Insert detail dan update stok
        foreach ($items as $item) {
            $barang_id = intval($item['id']);
            $jumlah = intval($item['qty']);
            $harga_modal = floatval($item['harga_modal']);
            $harga_jual = floatval($item['harga_jual']);
            $subtotal = floatval($item['subtotal']);
            $keuntungan_item = ($harga_jual - $harga_modal) * $jumlah;
            
            // Insert detail
            mysqli_query($koneksi, "INSERT INTO detail_transaksi (transaksi_id, barang_id, jumlah, harga_modal, harga_jual, subtotal, keuntungan) 
                         VALUES ($transaksi_id, $barang_id, $jumlah, $harga_modal, $harga_jual, $subtotal, $keuntungan_item)");
            
            // Update stok barang
            $result = mysqli_query($koneksi, "SELECT stok FROM barang WHERE id = $barang_id");
            $barang = mysqli_fetch_assoc($result);
            $stok_lama = $barang['stok'];
            $stok_baru = $stok_lama - $jumlah;
            
            mysqli_query($koneksi, "UPDATE barang SET stok = $stok_baru WHERE id = $barang_id");
            
            // Catat riwayat stok
            mysqli_query($koneksi, "INSERT INTO riwayat_stok (barang_id, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan, user_id) 
                         VALUES ($barang_id, 'keluar', $jumlah, $stok_lama, $stok_baru, 'Penjualan - $kode_transaksi', {$_SESSION['user_id']})");
        }
        
        set_message('success', "Transaksi berhasil! Kode: $kode_transaksi");
    } else {
        set_message('error', 'Gagal menyimpan transaksi: ' . mysqli_error($koneksi));
    }
    
    header("Location: transaksi.php");
    exit();
}

// Get all barang untuk ditampilkan
$barang_list = mysqli_query($koneksi, "SELECT b.*, k.nama_kategori 
                             FROM barang b 
                             LEFT JOIN kategori k ON b.kategori_id = k.id 
                             WHERE b.stok > 0
                             ORDER BY b.nama_barang ASC");

include 'header.php';
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col">
            <h2><i class="bi bi-cart"></i> Transaksi Penjualan</h2>
        </div>
    </div>

    <?php show_message(); ?>

    <div class="row">
        <div class="col-md-7">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-box-seam"></i> Daftar Barang</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <input type="text" class="form-control" id="searchBarang" placeholder="Cari barang...">
                    </div>
                    <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                        <table class="table table-hover">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th>Nama Barang</th>
                                    <th>Harga</th>
                                    <th>Stok</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="barangList">
                                <?php while ($item = mysqli_fetch_assoc($barang_list)): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($item['nama_barang']) ?></strong><br>
                                        <small
                                            class="text-muted"><?= htmlspecialchars($item['nama_kategori']) ?></small>
                                    </td>
                                    <td><?= format_rupiah($item['harga_jual']) ?></td>
                                    <td>
                                        <?php if ($item['stok'] <= $item['stok_minimum']): ?>
                                        <span class="badge bg-warning"><?= $item['stok'] ?></span>
                                        <?php else: ?>
                                        <span class="badge bg-success"><?= $item['stok'] ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-primary"
                                            onclick='addToCart(<?= htmlspecialchars(json_encode($item)) ?>)'>
                                            <i class="bi bi-plus"></i> Tambah
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-cart-check"></i> Keranjang Belanja</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
                        <table class="table table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>Barang</th>
                                    <th>Qty</th>
                                    <th>Harga</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="cartItems">
                                <tr>
                                    <td colspan="4" class="text-center text-muted">
                                        Keranjang kosong
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <hr>

                    <div class="mb-2">
                        <div class="d-flex justify-content-between">
                            <span>Total Item:</span>
                            <strong id="totalItems">0</strong>
                        </div>
                    </div>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between">
                            <span>Total Modal:</span>
                            <strong class="text-danger" id="totalModal">Rp 0</strong>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <span>Total Belanja:</span>
                            <h4 class="text-primary mb-0" id="totalBelanja">Rp 0</h4>
                        </div>
                    </div>
                    <div class="mb-3 p-2 bg-light rounded">
                        <div class="d-flex justify-content-between">
                            <span>Keuntungan:</span>
                            <h5 class="text-success mb-0" id="totalKeuntungan">Rp 0</h5>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button class="btn btn-success btn-lg" onclick="prosesTransaksi()" id="btnProses" disabled>
                            <i class="bi bi-check-circle"></i> Proses Transaksi
                        </button>
                        <button class="btn btn-outline-danger" onclick="clearCart()">
                            <i class="bi bi-trash"></i> Kosongkan Keranjang
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<form method="POST" id="formTransaksi">
    <input type="hidden" name="proses_transaksi" value="1">
    <input type="hidden" name="items" id="itemsData">
</form>

<script>
let cart = [];

// Search barang
document.getElementById('searchBarang').addEventListener('keyup', function() {
    const value = this.value.toLowerCase();
    const rows = document.querySelectorAll('#barangList tr');

    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(value) ? '' : 'none';
    });
});

function addToCart(item) {
    const existingIndex = cart.findIndex(c => c.id === item.id);

    if (existingIndex > -1) {
        if (cart[existingIndex].qty < item.stok) {
            cart[existingIndex].qty++;
            cart[existingIndex].subtotal = cart[existingIndex].qty * cart[existingIndex].harga_jual;
        } else {
            alert('Stok tidak mencukupi!');
            return;
        }
    } else {
        cart.push({
            id: item.id,
            nama_barang: item.nama_barang,
            harga_modal: parseFloat(item.harga_modal),
            harga_jual: parseFloat(item.harga_jual),
            stok: parseInt(item.stok),
            satuan: item.satuan,
            qty: 1,
            subtotal: parseFloat(item.harga_jual)
        });
    }

    updateCart();
}

function removeFromCart(index) {
    cart.splice(index, 1);
    updateCart();
}

function updateQty(index, newQty) {
    newQty = parseInt(newQty);

    if (newQty <= 0) {
        removeFromCart(index);
        return;
    }

    if (newQty > cart[index].stok) {
        alert('Stok tidak mencukupi!');
        return;
    }

    cart[index].qty = newQty;
    cart[index].subtotal = cart[index].qty * cart[index].harga_jual;
    updateCart();
}

function updateCart() {
    let html = '';
    let totalItems = 0;
    let totalBelanja = 0;
    let totalModal = 0;

    if (cart.length === 0) {
        html = '<tr><td colspan="4" class="text-center text-muted">Keranjang kosong</td></tr>';
    } else {
        cart.forEach((item, index) => {
            totalItems += item.qty;
            totalBelanja += item.subtotal;
            totalModal += item.harga_modal * item.qty;

            html += `
                <tr>
                    <td>
                        <small><strong>${item.nama_barang}</strong></small><br>
                        <small class="text-muted">${formatRupiah(item.harga_jual)}</small>
                    </td>
                    <td>
                        <input type="number" class="form-control form-control-sm" 
                               value="${item.qty}" min="1" max="${item.stok}"
                               onchange="updateQty(${index}, this.value)"
                               style="width: 60px;">
                    </td>
                    <td><small>${formatRupiah(item.subtotal)}</small></td>
                    <td>
                        <button class="btn btn-sm btn-danger" onclick="removeFromCart(${index})">
                            <i class="bi bi-x"></i>
                        </button>
                    </td>
                </tr>
            `;
        });
    }

    document.getElementById('cartItems').innerHTML = html;
    document.getElementById('totalItems').textContent = totalItems;
    document.getElementById('totalModal').textContent = formatRupiah(totalModal);
    document.getElementById('totalBelanja').textContent = formatRupiah(totalBelanja);
    document.getElementById('totalKeuntungan').textContent = formatRupiah(totalBelanja - totalModal);

    document.getElementById('btnProses').disabled = cart.length === 0;
}

function clearCart() {
    if (cart.length > 0 && confirm('Kosongkan keranjang?')) {
        cart = [];
        updateCart();
    }
}

function prosesTransaksi() {
    if (cart.length === 0) {
        alert('Keranjang masih kosong!');
        return;
    }

    if (confirm('Proses transaksi ini?')) {
        document.getElementById('itemsData').value = JSON.stringify(cart);
        document.getElementById('formTransaksi').submit();
    }
}

// Initialize
updateCart();
</script>

<?php include 'footer.php'; ?>