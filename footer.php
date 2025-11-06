<footer class="mt-5 py-3 bg-light">
    <div class="container text-center">
        <p class="text-muted mb-0">
            &copy; <?= date('Y') ?> Toko Sembako Pak Bintang. Sistem Manajemen Toko Sederhana.
        </p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script>
// Auto hide alerts after 5 seconds
setTimeout(function() {
    $('.alert').fadeOut('slow');
}, 5000);

// Konfirmasi delete
function confirmDelete(message) {
    return confirm(message || 'Apakah Anda yakin ingin menghapus data ini?');
}

// Format rupiah
function formatRupiah(angka, prefix = 'Rp ') {
    var number_string = angka.toString().replace(/[^,\d]/g, ''),
        split = number_string.split(','),
        sisa = split[0].length % 3,
        rupiah = split[0].substr(0, sisa),
        ribuan = split[0].substr(sisa).match(/\d{3}/gi);

    if (ribuan) {
        separator = sisa ? '.' : '';
        rupiah += separator + ribuan.join('.');
    }

    rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
    return prefix + rupiah;
}

// Auto calculate
$('.hitung-otomatis').on('input', function() {
    calculateTotal();
});

function calculateTotal() {
    var hargaModal = parseFloat($('input[name="harga_modal"]').val()) || 0;
    var hargaJual = parseFloat($('input[name="harga_jual"]').val()) || 0;
    var selisih = hargaJual - hargaModal;
    var persentase = hargaModal > 0 ? ((selisih / hargaModal) * 100).toFixed(2) : 0;

    $('#keuntungan-info').html(
        '<small class="text-muted">Keuntungan: <strong class="text-success">' +
        formatRupiah(selisih) + ' (' + persentase + '%)</strong></small>'
    );
}
</script>
</body>

</html>