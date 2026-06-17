<?php
    class User {
        public $nama, $noHp;
        public function __construct($nama, $noHp) {
        $this->nama = $nama;
        $this->noHp = $noHp;
        }
        public function getNama()   { return $this->nama; }
        public function getStatus() { return "User"; }
}

    class Pelanggan extends User {
        public $poin = 0;
        public function getStatus() { return "Pelanggan"; }
        public function tambahPoin($bayar) {
            $this->poin += floor($bayar / 10000);
        }
}

    class Layanan {
        public $nama, $tarif;
        public static $daftar = [
            'goride'    => ['nama' => 'GoRide Reguler',   'tarif' => 2500],
            'goridepri' => ['nama' => 'GoRide Prioritas', 'tarif' => 3000],
            'gocar'     => ['nama' => 'GoCar',            'tarif' => 4500],
            'gocarxl'   => ['nama' => 'GoCar XL',         'tarif' => 6000],
            'gofood'    => ['nama' => 'GoFood',            'tarif' => 2000],
        ];
        public function __construct($k) {
            $this->nama  = self::$daftar[$k]['nama'];
            $this->tarif = self::$daftar[$k]['tarif'];
        }
}

    class Voucher {
        public $kode, $persen;
        public static $daftar = ['HEMAT10' => 10, 'HEMAT20' => 20, 'HEMAT30' => 30];
        public function __construct($kode) {
            $this->kode   = strtoupper($kode);
            $this->persen = self::$daftar[$this->kode];
        }
        public function hitungDiskon($subtotal) {
            return $subtotal * ($this->persen / 100);
        }
}

    class Pembayaran {
        public function getMetode() { return "Umum"; }
        public function getDiskon() { return 0; }
}
    class EWallet extends Pembayaran {
        public function getMetode() { return "E-Wallet"; }
        public function getDiskon() { return 1000; }
}
    class TransferBank extends Pembayaran {
        public function getMetode() { return "Transfer Bank"; }
        public function getDiskon() { return 2500; }
}
    class Cash extends Pembayaran {
        public function getMetode() { return "Cash"; }
}

    class Transaksi {
        private static $totalTransaksi = 0;
        public $pelanggan, $layanan, $pembayaran, $voucher, $jarak;

        public function __construct($pelanggan, $layanan, $pembayaran, $jarak, $voucher = null) {
            $this->pelanggan  = $pelanggan;
            $this->layanan    = $layanan;
            $this->pembayaran = $pembayaran;
            $this->jarak      = $jarak;
            $this->voucher    = $voucher;
            self::$totalTransaksi++;
        }

        public function hitungSubtotal()      { return $this->jarak * $this->layanan->tarif; }
        public function hitungDiskonMember()  { return $this->hitungSubtotal() > 50000 ? $this->hitungSubtotal() * 0.05 : 0; }
        public function hitungDiskonVoucher() { return $this->voucher ? $this->voucher->hitungDiskon($this->hitungSubtotal()) : 0; }
        public function hitungBiayaAdmin()    { return $this->pembayaran->getDiskon(); }
        public function hitungTotal() {
            return $this->hitungSubtotal() - $this->hitungDiskonMember() - $this->hitungDiskonVoucher() - $this->hitungBiayaAdmin();
        }
        public static function getTotalTransaksi() { return self::$totalTransaksi; }
}

$hasil  = null;
$errors = [];

if ($_POST) {
    $nama   = trim($_POST['nama']   ?? '');
    $noHp   = trim($_POST['noHp']   ?? '');
    $jenis  = $_POST['layanan']     ?? '';
    $jarak  = (float)($_POST['jarak'] ?? 0);
    $metode = $_POST['metode']      ?? '';
    $kode   = strtoupper(trim($_POST['voucher'] ?? ''));

        if (!$nama)                          $errors[] = "Nama tidak boleh kosong!";
        if (strlen($noHp) < 10)             $errors[] = "Nomor HP minimal 10 digit.";
        if ($jarak <= 0)                     $errors[] = "Jarak harus lebih dari 0.";
        if (!isset(Layanan::$daftar[$jenis])) $errors[] = "Pilih jenis layanan.";

        if (!$errors) {
            $pelanggan = new Pelanggan($nama, $noHp);
            $layanan   = new Layanan($jenis);

            if ($metode == 'ewallet')          $pembayaran = new EWallet();
            elseif ($metode == 'transferbank') $pembayaran = new TransferBank();
            else                               $pembayaran = new Cash();

            $voucher   = $kode ? new Voucher($kode) : null;
            $transaksi = new Transaksi($pelanggan, $layanan, $pembayaran, $jarak, $voucher);
            $total     = $transaksi->hitungTotal();
            $pelanggan->tambahPoin($total);

            $hasil = [
                'transaksi' => $transaksi,
                'pelanggan' => $pelanggan,
                'total'     => $total,
                'voucher'   => $voucher ? "$kode (-{$voucher->persen}%)" : '-',
            ];
        }
}

    function rp($n) { return 'Rp ' . number_format($n, 0, ',', '.'); }
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
    <meta charset="UTF-8">
    <title>Ojek Onlinew</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                max-width: 480px;
                margin: 30px auto;
                padding: 0 20px;
            }
            h1 { 
                text-align: center; 
                color: #000000; 
            }
            h2 { 
                font-size: 14px; 
                color: #4b4b4b; 
            }
            label { 
                display: block; 
                font-size: 13px; 
                margin: 10px 0 3px; 
            }
            input, select { 
                width: 100%; 
                padding: 8px 10px; 
                border: 1px solid #ccc; 
                font-size: 14px; 
                box-sizing: border-box; 
            }
            button[type=submit] { 
                width: 100%; 
                padding: 11px; 
                background: #00a651; 
                color: white; 
                border: none; 
                font-size: 15px; 
                font-weight: bold; 
                cursor: pointer; 
                margin-top: 10px; 
            }
            .error { 
                color: #c0392b; 
                font-size: 13px; 
            }
            hr { 
                border: none; 
                border-top: 1px solid #eee; 
                margin: 20px 0; 
            }
            table { 
                width: 100%; 
                border-collapse: collapse; 
                font-size: 14px; 
            }
            td { 
                padding: 6px 4px; 
                border-bottom: 1px solid #f0f0f0; 
            }
            td:last-child { 
                text-align: right; 
            }
            .diskon td:last-child { 
                color: #00a651; 
            }
            .total td { 
                font-weight: bold; 
                color: #00a651; 
                border-top: 1px solid #ccc; 
                border-bottom: none; 
                }
        </style>
    </head>
    <body>

<h1>Ojek Online Premium</h1>

<?php if ($errors): ?>
    <div class="error">
        <strong>Ada kesalahan:</strong>
        <ul><?php foreach ($errors as $e) echo "<li>$e</li>"; ?></ul>
    </div>
<?php endif; ?>

    <form method="POST">
        <h2>Data Pelanggan</h2>
        <label>Nama Lengkap</label>
        <input type="text" name="nama" placeholder="Masukkan nama...">
        <label>Nomor HP</label>
        <input type="tel" name="noHp" placeholder="08xxxxxxxxxx">

        <hr>
        <h2>Pilih Layanan & Jarak</h2>
        <label>Jenis Layanan</label>
        <select name="layanan">
            <option value="">Pilih layanan</option>
            <?php foreach (Layanan::$daftar as $k => $v): ?>
            <option value="<?= $k ?>"><?= $v['nama'] ?> - Rp <?= number_format($v['tarif'], 0, ',', '.') ?>/km</option>
            <?php endforeach; ?>
        </select>
        <label>Jarak Tempuh (km)</label>
        <input type="number" name="jarak" placeholder="Contoh: 5" min="0.1" step="0.1">

        <hr>
        <h2>Pembayaran & Voucher</h2>
        <label>Metode Pembayaran</label>
        <select name="metode">
            <option value="ewallet">E-Wallet (Diskon Rp1.000)</option>
            <option value="transferbank">Transfer Bank (Diskon Rp2.500)</option>
            <option value="cash">Cash</option>
        </select>
        <label>Voucher Diskon</label>
        <select name="voucher">
            <option value="">Tanpa voucher</option>
            <?php foreach (Voucher::$daftar as $k => $p): ?>
            <option value="<?= $k ?>"><?= $k ?> (Diskon <?= $p ?>%)</option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Pesan Sekarang</button>
    </form>

<?php if ($hasil): ?>
<?php
    $tx = $hasil['transaksi'];
    $pl = $hasil['pelanggan'];
    
?>
<hr>
<h2>Struk Transaksi</h2>
<table>
    <tr><td>Nama</td><td><?= $pl->getNama() ?></td></tr>
    <tr><td>Layanan</td><td><?= $tx->layanan->nama ?></td></tr>
    <tr><td>Jarak</td><td><?= $tx->jarak ?> km</td></tr>
    <tr><td>Tarif</td><td><?= rp($tx->layanan->tarif) ?>/km</td></tr>
    <tr><td>Metode Bayar</td><td><?= $tx->pembayaran->getMetode() ?></td></tr>
    <tr><td>Voucher</td><td><?= $hasil['voucher'] ?></td></tr>
    <tr><td>Subtotal</td><td><?= rp($tx->hitungSubtotal()) ?></td></tr>
    <?php if ($tx->hitungDiskonMember()  > 0): ?><tr class="diskon"><td>Diskon Member (5%)</td><td>- <?= rp($tx->hitungDiskonMember()) ?></td></tr><?php endif; ?>
    <?php if ($tx->hitungDiskonVoucher() > 0): ?><tr class="diskon"><td>Diskon Voucher</td><td>- <?= rp($tx->hitungDiskonVoucher()) ?></td></tr><?php endif; ?>
    <?php if ($tx->hitungBiayaAdmin()    > 0): ?><tr class="diskon"><td>Diskon Pembayaran</td><td>- <?= rp($tx->hitungBiayaAdmin()) ?></td></tr><?php endif; ?>
    <tr class="total"><td>TOTAL BAYAR</td><td><?= rp($hasil['total']) ?></td></tr>
</table>
<p style="font-size:13px; color:#2c5fa8">
    Poin didapat: <strong><?= $pl->poin ?> poin</strong> &nbsp;|&nbsp;
    Total transaksi: <strong><?= Transaksi::getTotalTransaksi() ?></strong>
</p>
<?php endif; ?>

</body>
</html>
