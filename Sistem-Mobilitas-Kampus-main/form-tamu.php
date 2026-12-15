<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

$pdo = db();
$pesanErr = '';$tamuBaru = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $nama      = trim((string)($_POST['nama'] ?? ''));
    $alamat    = trim((string)($_POST['alamat'] ?? ''));
    $instansi  = trim((string)($_POST['instansi'] ?? ''));
    $hp        = trim((string)($_POST['hp'] ?? ''));
    $kendaraan = trim((string)($_POST['kendaraan'] ?? ''));
    $tujuan    = trim((string)($_POST['tujuan'] ?? ''));
    $dituju    = trim((string)($_POST['dituju'] ?? ''));

   if ($nama === '' || $instansi === '' || $tujuan === '' || $dituju === '') {
    } else {
        $kodeQr = 'QR-' . strtoupper(bin2hex(random_bytes(3)));
        $unitGabungan =$instansi . ($alamat !== '' ? ' (' .$alamat . ')' : '');
        $kendaraanFinal =$kendaraan !== '' ? strtoupper($kendaraan) : '-';$hpFinal = $hp !== '' ?$hp : '-';

        $pdo->beginTransaction();
        try {
            // Deteksi kolom tabel orang secara aman
            $orangColsStmt =$pdo->query('SHOW COLUMNS FROM orang');
            $orangCols = array_map(static fn(array$r): string => (string)$r['Field'],$orangColsStmt->fetchAll(PDO::FETCH_ASSOC));
            $hasOrangCol = static fn(string$c): bool => in_array($c,$orangCols, true);

            $insertData = [
                'kategori'    => 'tamu',
                'nama'        => $nama,
                'nomor_induk' => $kodeQr,
                'unit'        => $unitGabungan,
                'kendaraan'   => $kendaraanFinal,
                'tujuan'      => $tujuan,
                'dituju'      => $dituju,
                'hp'          => $hpFinal,
                'kode_qr'     => $kodeQr,
                'status_qr'   => 'aktif',
                'menunggu'    => 0,
                'posisi'      => 'masuk',
            ];

            if ($hasOrangCol('k')) {$insertData['k'] = 'tamu_' . strtolower(bin2hex(random_bytes(4)));
            }

            $fields = [];
            $placeholders = [];$values = [];
            foreach ($insertData as $col =>$val) {
                if ($hasOrangCol($col)) {
                    $fields[] =$col;
                    $placeholders[] = '?';
                    $values[] =$val;
                }
            }

            $sqlInsert = 'INSERT INTO orang (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $placeholders) . ')';$stmt = $pdo->prepare($sqlInsert);
            $stmt->execute($values);
            $orangId = (int)$pdo->lastInsertId();

            // Otomatis catat log MASUK saat form disubmit
            $logColsStmt =$pdo->query('SHOW COLUMNS FROM log_akses');
            $logCols = array_map(static fn(array$r): string => (string)$r['Field'],$logColsStmt->fetchAll(PDO::FETCH_ASSOC));
            $hasLogCol = static fn(string$c): bool => in_array($c,$logCols, true);

            $logData = [
                'orang_id'   => $orangId > 0 ?$orangId : null,
                'k'          => $insertData['k'] ?? null,
                'metode'     => 'qr',
                'met'        => 'qr',
                'identitas'  => $kodeQr,
                'arah'       => 'MASUK',
                'dir'        => 'masuk',
                'plat'       => $kendaraanFinal,
                'kendaraan'  => $kendaraanFinal,
                'veh'        => $kendaraanFinal,
                'lokasi'     => 'Gerbang Utama',
                'status'     => 'DIIZINKAN',
                'keterangan' => 'Otomatis masuk saat isi form tamu (' . $tujuan . ' -> ' .$dituju . ')',
                'alasan'     => 'Otomatis masuk saat isi form tamu (' . $tujuan . ' -> ' .$dituju . ')',
                'al'         => 'Otomatis masuk saat isi form tamu',
            ];

            $lFields = [];
            $lPlaceholders = [];$lValues = [];
            foreach ($logData as $col =>$val) {
                if ($hasLogCol($col) &&$val !== null) {
                    $lFields[] =$col;
                    $lPlaceholders[] = '?';
                    $lValues[] =$val;
                }
            }

            if (!empty($lFields)) {$sqlLog = 'INSERT INTO log_akses (' . implode(', ', $lFields) . ') VALUES (' . implode(', ', $lPlaceholders) . ')';$stmtLog = $pdo->prepare($sqlLog);
                $stmtLog->execute($lValues);
            }

            $pdo->commit();

            $tamuBaru = [
                'nama'      => $nama,
                'unit'      => $unitGabungan,
                'kendaraan' => $kendaraanFinal,
                'tujuan'    => $tujuan,
                'dituju'    => $dituju,
                'kode_qr'   => $kodeQr,
            ];
        } catch (Throwable $e) {$pdo->rollBack();
            $pesanErr = 'Gagal menyimpan data tamu: ' .$e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Buku Tamu Digital - GateSmart</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f3f5f9; }
  </style>
</head>
<body class="min-h-screen text-slate-800 flex items-center justify-center p-4">
  <div class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-200/90 overflow-hidden">
    <div class="bg-gradient-to-br from-[#0d3b8e] via-[#0d3b8e] to-[#08255a] p-5 text-white">
      <div class="text-[10px] font-bold uppercase tracking-widest text-blue-200">Formulir Tamu</div>
      <h1 class="text-lg font-extrabold mt-0.5">Buku Tamu Digital</h1>
      <p class="text-xs text-blue-100/85 mt-1">
        <?= $tamuBaru !== null
          ? 'Data tersimpan dan otomatis tercatat masuk. Simpan QR Code ini untuk keluar.'
          : 'Isi data kunjungan—status otomatis tercatat masuk dan QR Code langsung terbit.' ?>
      </p>
    </div>

    <div class="p-5 space-y-4">
      <?php if ($pesanErr !== ''): ?>
        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold">
          <?= htmlspecialchars($pesanErr, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <?php if ($tamuBaru !== null): ?>
        <div class="p-4 rounded-xl bg-emerald-50/80 border border-emerald-200 text-slate-800 space-y-3 text-xs">
          <div class="font-extrabold text-emerald-800 text-sm text-center">Tercatat Masuk &amp; QR Terbit</div>

          <div class="flex flex-col items-center justify-center py-2">
            <div class="p-3 bg-white rounded-2xl border border-slate-200 shadow-sm">
              <div id="qrTamu" class="flex items-center justify-center"></div>
            </div>
            <div class="mt-2 px-3 py-1 rounded-lg bg-white border border-slate-200 font-mono text-xs font-extrabold text-[#0d3b8e]">
              <?= htmlspecialchars($tamuBaru['kode_qr'], ENT_QUOTES, 'UTF-8') ?>
            </div>
          </div>

          <div class="space-y-1 bg-white/80 p-3 rounded-xl border border-emerald-100">
            <div>Status Akses: <b class="text-emerald-700">MASUK (DI DALAM)</b></div>
            <div>Nama: <b><?= htmlspecialchars($tamuBaru['nama'], ENT_QUOTES, 'UTF-8') ?></b></div>
            <div>Instansi/Unit: <b><?= htmlspecialchars($tamuBaru['unit'], ENT_QUOTES, 'UTF-8') ?></b></div>
            <div>Tujuan: <b><?= htmlspecialchars($tamuBaru['tujuan'], ENT_QUOTES, 'UTF-8') ?></b> → <b><?= htmlspecialchars($tamuBaru['dituju'], ENT_QUOTES, 'UTF-8') ?></b></div>
            <div>Kendaraan: <b><?= htmlspecialchars($tamuBaru['kendaraan'], ENT_QUOTES, 'UTF-8') ?></b></div>
          </div>

          <div class="pt-1 text-center">
            <a href="form-tamu.php"
               class="inline-block px-4 py-2 rounded-xl bg-[#0d3b8e] hover:bg-[#092c6b] text-white font-bold">
              Input Tamu Baru
            </a>
          </div>
        </div>

        <script>
          new QRCode(document.getElementById('qrTamu'), {
            text: <?= json_encode($tamuBaru['kode_qr'], JSON_UNESCAPED_SLASHES) ?>,
            width: 180,
            height: 180,
            colorDark: '#0f172a',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
          });
        </script>
      <?php else: ?>
        <form method="post" class="space-y-3 text-xs">
          <div>
            <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Nama Pengunjung *</label>
            <input type="text" name="nama" required placeholder="Masukkan nama lengkap"
                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
          </div>
          <div>
            <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Alamat</label>
            <input type="text" name="alamat" placeholder="Contoh: Jl. Merdeka No. 12, Bekasi"
                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
          </div>
          <div class="grid grid-cols-2 gap-2.5">
            <div>
              <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Asal Instansi *</label>
              <input type="text" name="instansi" required placeholder="PT / Umum"
                     class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
            </div>
            <div>
              <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Nomor HP</label>
              <input type="text" name="hp" placeholder="0812xxxxxxxx"
                     class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
            </div>
          </div>
          <div>
            <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Nomor Polisi Kendaraan (Opsional)</label>
            <input type="text" name="kendaraan" placeholder="Contoh: T 9991 Z"
                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 font-mono uppercase">
          </div>
          <div>
            <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Tujuan Kedatangan *</label>
            <input type="text" name="tujuan" required placeholder="Contoh: Konsultasi Akademik"
                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
          </div>
          <div>
            <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Orang Yang Dituju *</label>
            <input type="text" name="dituju" required placeholder="Contoh: Bapak Ahmad Rizal"
                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
          </div>
          <button type="submit"
                  class="w-full bg-[#0d3b8e] hover:bg-[#092c6b] text-white font-bold py-2.5 rounded-xl shadow cursor-pointer">
            Submit Masuk &amp; Terbitkan QR
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>