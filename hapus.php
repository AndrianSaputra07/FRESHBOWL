<?php
include "database.php";
if(!isset($_GET['id'])) { header("Location: index.php"); exit; }
$id = (int)$_GET['id'];
// hapus foto jika ada
$r = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT foto FROM menu WHERE id=$id"));
if($r && $r['foto'] && file_exists(__DIR__.'/uploads/'.$r['foto'])) unlink(__DIR__.'/uploads/'.$r['foto']);
mysqli_query($koneksi, "DELETE FROM menu WHERE id=$id");
header("Location: index.php");
exit;
?>
