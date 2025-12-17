<head>
  <meta charset="utf-8">
  <title>Dashboard - Smoothie Bowl</title>

  <link rel="stylesheet" href="assets/css/tambah.css">
</head>
<?php
include "database.php";

function esc($koneksi, $v){
    return mysqli_real_escape_string($koneksi, $v);
}

if(isset($_POST['submit'])){

    // ambil input dasar (pastikan nama input di form sesuai)
    $nama = isset($_POST['nama']) ? esc($koneksi, $_POST['nama']) : '';
    $harga = isset($_POST['harga']) ? (int)$_POST['harga'] : 0;
    $stok  = isset($_POST['stok']) ? (int)$_POST['stok'] : 0;
    $kategori = isset($_POST['kategori']) ? esc($koneksi, $_POST['kategori']) : null;

    $fotoName = null;
    if(isset($_FILES['foto']) && $_FILES['foto']['error'] == 0){
        $fotoName = time() . "-" . preg_replace('/[^a-z0-9._-]/i','', $_FILES['foto']['name']);
        move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__ . "/uploads/" . $fotoName);
    }

    $cols = ['nama','harga','stok'];
    $vals = ["'{$nama}'", $harga, $stok];

    if($kategori !== null){
        $cols[] = 'kategori';
        $vals[] = "'{$kategori}'";
    }

    if($fotoName){
        $cols[] = 'foto';
        $vals[] = "'" . esc($koneksi, $fotoName) . "'";
    }

    $col_list = implode(',', $cols);
    $val_list = implode(',', $vals);

    $sql = "INSERT INTO menu ({$col_list}) VALUES ({$val_list})";
    mysqli_query($koneksi, $sql);

    header("Location: index.php");
    exit;
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Tambah Menu - Smoothie Bowl</title>
  <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
<div class="container">
  <a href="index.php" style="text-decoration:none;color:#666;margin-bottom:10px;display:inline-block">← Kembali</a>

  <div class="form-card">
    <h3>Tambah Menu Baru</h3>
    <form method="post" enctype="multipart/form-data">
    <div class="label">Nama Menu</div>
    <select class="input" name="nama" required>
        <option value="">-- Pilih Menu --</option>
        <option>Berry Bliss Bowl</option>
        <option>Tropical Paradise</option>
        <option>Green Power Bowl</option>
        <option>Local Fresh Bowl</option>
        <option>Cocoa Banana Bowl</option>
        <option>vanilla Cream Bowl</option>
    </select>


      <div class="label">Harga (Rp)</div>
      <input class="input" type="number" name="harga" required>

      <div class="label">Stok</div>
      <input class="input" type="number" name="stok" value="10" required>

      <!-- Jika ingin kategori, biarkan elemen ini. Jika tidak, hapus saja -->
      <div class="label">Kategori (opsional)</div>
      <select class="input" name="kategori">
        <option value="">- Pilih -</option>
        <option>Classic</option>
        <option>Fruit</option>
        <option>Protein</option>
      </select>

      <div style="margin-top:12px">
        <button class="btn btn-add" name="submit" type="submit">Simpan Menu</button>
      </div>
    </form>
  </div>
</div>
</body>
</html>
