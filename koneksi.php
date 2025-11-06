<?php
// koneksi.php - Konfigurasi database
$host = "localhost";
$username = "root";
$password = "";
$database = "toko_sembako";

$koneksi = mysqli_connect($host, $username, $password, $database);
if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Set charset untuk keamanan
mysqli_set_charset($koneksi, "utf8");

// Fungsi format rupiah
function format_rupiah($angka)
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Fungsi generate kode
function generate_kode($prefix, $table, $field)
{
    global $koneksi;
    $query = "SELECT $field FROM $table WHERE $field LIKE '$prefix%' ORDER BY $field DESC LIMIT 1";
    $result = mysqli_query($koneksi, $query);

    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $last_code = $row[$field];
        $num = (int)substr($last_code, strlen($prefix)) + 1;
    } else {
        $num = 1;
    }

    return $prefix . str_pad($num, 3, '0', STR_PAD_LEFT);
}

// Fungsi untuk notifikasi
function set_message($type, $message)
{
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
}

function show_message()
{
    if (isset($_SESSION['message'])) {
        $type = $_SESSION['message_type'];
        $message = $_SESSION['message'];

        $class = 'success';
        if ($type == 'error') $class = 'danger';
        if ($type == 'warning') $class = 'warning';
        if ($type == 'info') $class = 'info';

        echo "<div class='alert alert-$class alert-dismissible fade show' role='alert'>
                $message
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
              </div>";

        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
    }
}

// Fungsi clean input untuk keamanan
function clean_input($data)
{
    global $koneksi;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    $data = mysqli_real_escape_string($koneksi, $data);
    return $data;
}

// Fungsi cek login
function check_login()
{
    if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
        header('Location: login.php');
        exit;
    }
}
?>