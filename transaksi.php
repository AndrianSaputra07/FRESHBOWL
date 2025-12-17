<head>
  <meta charset="utf-8">
  <title>Dashboard - Smoothie Bowl</title>

  <link rel="stylesheet" href="assets/css/transaksi.css">
</head>
<?php
include "database.php";


// POST: simpan transaksi dari form
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_transaksi'])){

    // ambil items JSON dengan aman
    $items_json = isset($_POST['items_json']) ? $_POST['items_json'] : '[]';
    $items = json_decode($items_json, true);

    if(!is_array($items) || count($items) === 0){
        die("Tidak ada item di keranjang.");
    }

    $total = isset($_POST['total']) ? (int)$_POST['total'] : 0;
    $pembayaran = isset($_POST['pembayaran']) ? (int)$_POST['pembayaran'] : 0;
    $kembalian = $pembayaran - $total;

    // insert transaksi utama
    $sql_t = "INSERT INTO transaksi (total, pembayaran, kembalian) VALUES ($total, $pembayaran, $kembalian)";
    if(!mysqli_query($koneksi, $sql_t)){
        die("Gagal menyimpan transaksi: " . mysqli_error($koneksi));
    }
    $trans_id = mysqli_insert_id($koneksi);

    // loop tiap item dan insert ke transaksi_item
    foreach($items as $idx => $it){
        // pastikan $it adalah array
        if(!is_array($it)) continue;

        // dapatkan menu_id dari beberapa kemungkinan field
        $menu_id = 0;
        if(isset($it['id']) && $it['id'] !== '') {
            $menu_id = (int)$it['id'];
        } elseif (isset($it['menu_id']) && $it['menu_id'] !== '') {
            $menu_id = (int)$it['menu_id'];
        }

        // nama menu (boleh 'nama' atau 'nama_menu')
        $nama_raw = '';
        if(isset($it['nama'])) $nama_raw = $it['nama'];
        elseif(isset($it['nama_menu'])) $nama_raw = $it['nama_menu'];
        $nama = mysqli_real_escape_string($koneksi, $nama_raw);

        // qty, harga, subtotal - validasi sebagai integer
        $qty = isset($it['qty']) ? (int)$it['qty'] : 0;
        $harga = isset($it['harga']) ? (int)$it['harga'] : 0;
        $subtotal = isset($it['subtotal']) ? (int)$it['subtotal'] : ($qty * $harga);

        // jika menu_id belum ada, coba cari berdasarkan nama di tabel menu
        if($menu_id <= 0 && $nama != ''){
            $search = mysqli_query($koneksi, "SELECT id FROM menu WHERE nama = '".mysqli_real_escape_string($koneksi,$nama)."' LIMIT 1");
            if($search && mysqli_num_rows($search) > 0){
                $rowm = mysqli_fetch_assoc($search);
                $menu_id = (int)$rowm['id'];
            }
        }

        // jika tetap tidak ada menu_id dan nama kosong, skip item (atau bisa hentikan)
        if($menu_id <= 0 && $nama == ''){
            // lewati item ini, tapi catat
            continue;
        }

        // siap insert ke transaksi_item sesuai struktur: transaksi_id, menu_id, nama_menu, qty, harga, subtotal
        $sql_item = "INSERT INTO transaksi_item (transaksi_id, menu_id, nama_menu, qty, harga, subtotal)
                     VALUES ($trans_id, $menu_id, '$nama', $qty, $harga, $subtotal)";
        if(!mysqli_query($koneksi, $sql_item)){
            // jika gagal, rollback sederhana: hapus transaksi utama dan hentikan
            mysqli_query($koneksi, "DELETE FROM transaksi WHERE id = $trans_id");
            die("Gagal menyimpan item ke transaksi_item: " . mysqli_error($koneksi) . " (item index: $idx)");
        }

        // update stok hanya bila menu_id valid (>0)
        if($menu_id > 0 && $qty > 0){
            mysqli_query($koneksi, "UPDATE menu SET stok = stok - $qty WHERE id = $menu_id");
        }
    }

    // selesai, kembali ke dashboard
    header("Location: index.php");
    exit;
}

// ambil menu untuk ditampilkan di halaman transaksi (JS/HTML)
$menu = mysqli_query($koneksi, "SELECT * FROM menu ORDER BY nama ASC");
?>

<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Transaksi - Smoothie Bowl</title>
  <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
<div class="container">
  <a href="index.php" style="text-decoration:none;color:#666;margin-bottom:10px;display:inline-block">← Kembali</a>
  <h3>Transaksi Baru</h3>
  <div style="display:flex;gap:16px;flex-wrap:wrap">
    <div style="flex:1;min-width:320px">
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px">
        <?php while($m = mysqli_fetch_assoc($menu)): ?>
          <div style="background:#fff;padding:10px;border-radius:12px;box-shadow:0 6px 14px rgba(0,0,0,0.04);display:flex;flex-direction:column;gap:8px">
            <div style="font-weight:600"><?php echo htmlspecialchars($m['nama']); ?></div>
            <div style="font-size:13px;color:#666">Rp <?php echo number_format($m['harga'],0,',','.'); ?></div>
            <div style="font-size:12px;color:#999">Stok: <?php echo $m['stok']; ?></div>
            <button class="btn" style="margin-top:8px;background:linear-gradient(90deg,var(--soft),#CDB8FF);color:#4B2E83" onclick="addToCart(<?php echo $m['id']; ?>,'<?php echo addslashes($m['nama']); ?>',<?php echo $m['harga']; ?>)">+ Tambah</button>
          </div>
        <?php endwhile; ?>
      </div>
    </div>

    <div style="width:360px">
      <div class="cart">
        <h4>Keranjang</h4>
        <div id="cartItems"></div>
        <hr>
        <div style="display:flex;justify-content:space-between">
          <div>Total</div>
          <div id="totalText">Rp 0</div>
        </div>

        <form method="post" onsubmit="prepareAndSubmit(event)">
          <input type="hidden" name="items_json" id="items_json">
          <input type="hidden" name="total" id="total_input">
          <div style="margin-top:8px">
            <label class="label">Pembayaran (Rp)</label>
            <input class="input" type="number" id="bayar" name="pembayaran" required>
          </div>
          <div style="margin-top:10px;display:flex;gap:8px">
            <button class="btn btn-add" type="submit" name="simpan_transaksi">Simpan Transaksi</button>
            <button class="btn" type="button" onclick="clearCart()">Bersihkan</button>
          </div>
          <div style="margin-top:10px;color:#666">Kembalian: <span id="kembalianText">Rp 0</span></div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
let cart = [];

function addToCart(id,nama,harga){
  let found = cart.find(i=>i.id===id);
  if(found){
    found.qty += 1;
    found.subtotal = found.qty * found.harga;
  } else {
    cart.push({id:id,nama:nama,qty:1,harga:harga,subtotal:harga});
  }
  renderCart();
}

function renderCart(){
  const el = document.getElementById('cartItems');
  el.innerHTML = '';
  let total = 0;
  cart.forEach((it, idx) => {
    total += it.subtotal;
    const row = document.createElement('div');
    row.style.display='flex';
    row.style.justifyContent='space-between';
    row.style.marginBottom='6px';
    row.innerHTML = `<div>${it.nama} x <input type="number" value="${it.qty}" min="1" style="width:50px" onchange="updateQty(${idx},this.value)"></div>
                     <div>Rp ${numberWithCommas(it.subtotal)} <button onclick="removeItem(${idx})" style="margin-left:8px">✕</button></div>`;
    el.appendChild(row);
  });
  document.getElementById('totalText').innerText = 'Rp ' + numberWithCommas(total);
  document.getElementById('total_input').value = total;
  updateKembalian();
}

function updateQty(idx,val){
  val = parseInt(val) || 1;
  cart[idx].qty = val;
  cart[idx].subtotal = cart[idx].qty * cart[idx].harga;
  renderCart();
}

function removeItem(idx){
  cart.splice(idx,1);
  renderCart();
}

function clearCart(){
  cart = [];
  renderCart();
  document.getElementById('bayar').value = '';
  document.getElementById('kembalianText').innerText = 'Rp 0';
}

function prepareAndSubmit(e){
  if(cart.length === 0){ alert('Keranjang kosong'); e.preventDefault(); return false; }
  const bayar = parseInt(document.getElementById('bayar').value) || 0;
  const total = parseInt(document.getElementById('total_input').value) || 0;
  if(bayar < total){ alert('Pembayaran kurang'); e.preventDefault(); return false; }
  document.getElementById('items_json').value = JSON.stringify(cart);
  // allow submit
}

function updateKembalian(){
  const bayar = parseInt(document.getElementById('bayar').value) || 0;
  const total = parseInt(document.getElementById('total_input').value) || 0;
  const k = bayar - total;
  document.getElementById('kembalianText').innerText = 'Rp ' + numberWithCommas(Math.max(0,k));
}

document.getElementById('bayar')?.addEventListener('input', updateKembalian);

function numberWithCommas(x){
  return x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}
</script>
</body>
</html>
