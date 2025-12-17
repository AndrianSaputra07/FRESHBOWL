<?php
include "database.php";

$menu = mysqli_query($koneksi, "SELECT * FROM menu ORDER BY id DESC");
$total_menu = mysqli_num_rows($menu);

$stok_habis_q = mysqli_query($koneksi, "SELECT COUNT(*) as c FROM menu WHERE stok <= 3");
$stok_habis = mysqli_fetch_assoc($stok_habis_q)['c'];

$trans_q = mysqli_query($koneksi, "SELECT COUNT(*) as c FROM transaksi");
$trans_count = mysqli_fetch_assoc($trans_q)['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Dashboard - Smoothie Bowl</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">

    <!-- Header -->
    <div class="header">
        <div class="brand">
            <div class="logo">FB</div>
            <div class="title">
                <h1>FreshBowl Cashier</h1>
                <p>Dashboard Kasir • PutraDev</p>
            </div>
        </div>
        <div class="header-actions">
            <a class="btn btn-add" href="tambah.php">+ Tambah Menu</a>
            <a class="btn btn-trans" href="transaksi.php">💸 Transaksi Baru</a>
        </div>
    </div>

    <!-- Cards -->
    <div class="cards">
        <div class="card">
            <h3>Total Menu</h3>
            <p><?php echo $total_menu; ?></p>
        </div>
        <div class="card">
            <h3>Stok Menipis (≤3)</h3>
            <p><?php echo $stok_habis; ?></p>
        </div>
        <div class="card">
            <h3>Jumlah Transaksi</h3>
            <p><?php echo $trans_count; ?></p>
        </div>
    </div>

    <!-- Daftar Menu Tanpa Foto -->
    <h2>Daftar Menu</h2>
    <div class="menu-grid">
        <?php while($m = mysqli_fetch_assoc($menu)) { ?>
        <div class="menu-card">
            <div class="menu-info">
                <h4><?php echo htmlspecialchars($m['nama']); ?></h4>
                <div class="meta">
                    Rp <?php echo number_format($m['harga'],0,',','.'); ?> • Stok: <?php echo $m['stok']; ?> • <?php echo htmlspecialchars($m['kategori']); ?>
                </div>
            </div>
            <div class="menu-actions">
                <a class="small-btn btn-edit" href="edit.php?id=<?php echo $m['id']; ?>">Edit</a>
                <a class="small-btn btn-delete" href="hapus.php?id=<?php echo $m['id']; ?>" onclick="return confirm('Hapus menu ini?')">Hapus</a>
            </div>
        </div>
        <?php } ?>
    </div>

</div>
</body>
</html>
