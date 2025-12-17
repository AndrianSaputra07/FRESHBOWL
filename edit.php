<head>
  <meta charset="utf-8">
  <title>Dashboard - Smoothie Bowl</title>

  <link rel="stylesheet" href="assets/css/edit.css">
</head>
<?php
include "database.php";
if(!isset($_GET['id'])) { header("Location: index.php"); exit; }
$id = (int)$_GET['id'];
$rowq = mysqli_query($koneksi, "SELECT * FROM menu WHERE id=$id");
if(mysqli_num_rows($rowq) == 0){ header("Location: index.php"); exit; }
$data = mysqli_fetch_assoc($rowq);

if(isset($_POST['update'])){
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $harga = (int)$_POST['harga'];
    $stok  = (int)$_POST['stok'];
    $kategori = mysqli_real_escape_string($koneksi, $_POST['kategori']);

    // foto baru?
    if(isset($_FILES['foto']) && $_FILES['foto']['error'] == 0){
        $fotoName = time().'-'.preg_replace('/[^a-z0-9._-]/i','',$_FILES['foto']['name']);
        move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__ . '/uploads/' . $fotoName);
        // hapus foto lama jika ada
        if($data['foto'] && file_exists(__DIR__ . '/uploads/' . $data['foto'])) unlink(__DIR__ . '/uploads/' . $data['foto']);
        $foto_sql = ", foto='".mysqli_real_escape_string($koneksi,$fotoName)."'";
    } else { $foto_sql = ""; }

    mysqli_query($koneksi, "UPDATE menu SET
        nama='$nama', harga=$harga, stok=$stok, kategori='$kategori' $foto_sql
        WHERE id=$id
    ");
    header("Location: index.php");
    exit;
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Edit Menu</title>
  <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
<div class="container">
  <a href="index.php" style="text-decoration:none;color:#666;margin-bottom:10px;display:inline-block">← Kembali</a>
  <div class="form-card">
    <h3>Edit Menu</h3>
    <form method="post" enctype="multipart/form-data">
      <div class="label">Nama Menu</div>
      <input class="input" type="text" name="nama" value="<?php echo htmlspecialchars($data['nama']); ?>" required>

      <div class="label">Harga (Rp)</div>
      <input class="input" type="number" name="harga" value="<?php echo $data['harga']; ?>" required>

      <div class="label">Stok</div>
      <input class="input" type="number" name="stok" value="<?php echo $data['stok']; ?>" required>

      <div class="label">Kategori</div>
      <select class="input" name="kategori">
        <option <?php echo $data['kategori']=='Classic'?'selected':''; ?>>Classic</option>
        <option <?php echo $data['kategori']=='Fruit'?'selected':''; ?>>Fruit</option>
        <option <?php echo $data['kategori']=='Protein'?'selected':''; ?>>Protein</option>
      </select>

      <div class="label">Foto Saat Ini</div>
      <?php if($data['foto'] && file_exists(__DIR__.'/uploads/'.$data['foto'])): ?>
        <img src="uploads/<?php echo $data['foto']; ?>" style="width:120px;border-radius:10px;margin-bottom:8px"><br>
      <?php else: ?>
        <div style="color:#666;font-size:13px">Tidak ada foto</div>
      <?php endif; ?>

      <div class="label">Ganti Foto (opsional)</div>
      <input type="file" name="foto" accept="image/*">

      <div style="margin-top:12px">
        <button class="btn btn-add" name="update" type="submit">Update</button>
      </div>
    </form>
  </div>
</div>
</body>
</html>
