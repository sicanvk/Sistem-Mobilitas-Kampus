<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$pdo = db();
$pesanSukses = '';
$pesanErr = '';
$dataTamu = null;

$kodeAwal = strtoupper(trim((string)($_GET['kode'] ?? '')));

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $aksi    = (string)($_POST['aksi'] ?? 'cek');
    $kodeQr  = strtoupper(trim((string)($_POST['kode_qr'] ?? '')));
    $gerbang = trim((string)($_POST['gerbang'] ?? 'Gerbang Utama'));

    if ($kodeQr === '') {
        $pesanErr = 'Masukkan atau scan Kode QR tamu terlebih dahulu.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM orang WHERE UPPER(kode_qr) = ? AND kategori = "tamu" LIMIT 1');
        $stmt->execute([$kodeQr]);
        $dataTamu = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        if (!$dataTamu) {
            $pesanErr = 'Kode QR "' . htmlspecialchars($kodeQr, ENT_QUOTES, 'UTF-8') . '" tidak ditemukan pada data tamu.';
        } elseif (($dataTamu['status_qr'] ?? 'aktif') !== 'aktif') {
            $pesanErr = 'Status QR tamu ini tidak aktif.';
        } elseif ($aksi === 'masuk' || $aksi === 'keluar') {
            $arahLower = $aksi === 'masuk' ? 'masuk' : 'keluar';
            $arahLabel = strtoupper($arahLower);
            $statusMenunggu = $aksi === 'masuk' ? 0 : 1;
            $statusQrBaru = $aksi === 'masuk' ? 'aktif' : 'digunakan';

            $platTamu = trim((string)($dataTamu['kendaraan'] ?? ''));
            $platFinal = $platTamu !== '' ? strtoupper($platTamu) : '-';

            $petugasId = !empty($_SESSION['petugas_id']) ? (int)$_SESSION['petugas_id'] : null;

            $perangkatId = null;
            $stmtDev = $pdo->prepare('SELECT id FROM perangkat WHERE jenis = "qr" ORDER BY id ASC LIMIT 1');
            $stmtDev->execute();
            $devId = $stmtDev->fetchColumn();
            if ($devId !== false) {
                $perangkatId = (int)$devId;
            }

            $alasanTamu = 'QR Tamu (' . $dataTamu['kode_qr'] . ') - ' . ($gerbang !== '' ? $gerbang : 'Gerbang Utama');

            $pdo->beginTransaction();
            try {
                $stmtLog = $pdo->prepare(
                    'INSERT INTO log_akses (orang_id, arah, metode, waktu, plat, perangkat_id, petugas_id, alasan)
                     VALUES (?, ?, "qr", NOW(), ?, ?, ?, ?)'
                );
                $stmtLog->execute([
                    $dataTamu['id'],
                    $arahLower,
                    $platFinal,
                    $perangkatId,
                    $petugasId,
                    $alasanTamu,
                ]);

                $stmtUpd = $pdo->prepare('UPDATE orang SET menunggu = ?, status_qr = ? WHERE id = ?');
                $stmtUpd->execute([$statusMenunggu, $statusQrBaru, $dataTamu['id']]);

                $pdo->commit();

                $stmtRefresh = $pdo->prepare('SELECT * FROM orang WHERE id = ? LIMIT 1');
                $stmtRefresh->execute([$dataTamu['id']]);
                $dataTamu = $stmtRefresh->fetch(PDO::FETCH_ASSOC) ?: $dataTamu;

                $pesanSukses = 'Akses ' . $arahLabel . ' berhasil dicatat untuk ' . $dataTamu['nama'] . ' (' . $dataTamu['kode_qr'] . ').';
            } catch (Throwable $e) {
                $pdo->rollBack();
                $pesanErr = 'Gagal mencatat log akses: ' . $e->getMessage();
            }
        }
    }
} elseif ($kodeAwal !== '') {
    $stmt = $pdo->prepare('SELECT * FROM orang WHERE UPPER(kode_qr) = ? AND kategori = "tamu" LIMIT 1');
    $stmt->execute([$kodeAwal]);
    $dataTamu = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Scan QR Tamu - GateSmart</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/html5-qrcode"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f3f5f9; }
  </style>
</head>
<body class="min-h-screen text-slate-800 p-4 flex items-center justify-center">
  <div class="w-full max-w-lg bg-white rounded-2xl shadow-xl border border-slate-200/90 overflow-hidden">
    <div class="bg-gradient-to-br from-[#0d3b8e] via-[#0d3b8e] to-[#08255a] px-6 py-5 text-white flex items-center justify-between gap-3">
      <div>
        <div class="text-[10px] font-bold uppercase tracking-widest text-blue-200">Verifikasi Petugas</div>
        <h1 class="text-lg font-extrabold mt-0.5">Scan &amp; Cek QR Tamu</h1>
      </div>
      <a href="index.php" class="px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-bold whitespace-nowrap">
        Dashboard
      </a>
    </div>

    <div class="p-6 space-y-4">
      <?php if ($pesanErr !== ''): ?>
        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold">
          <?= htmlspecialchars($pesanErr, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <?php if ($pesanSukses !== ''): ?>
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
          <?= htmlspecialchars($pesanSukses, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <div class="space-y-2">
        <button type="button" id="btnKamera"
                class="w-full py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-extrabold border border-slate-300 cursor-pointer">
          Buka / Tutup Kamera Scan QR
        </button>
        <div id="reader" class="hidden rounded-xl overflow-hidden border border-slate-200"></div>
      </div>

      <form method="post" id="formScanQr" class="space-y-3 text-xs">
        <div>
          <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Kode QR Tamu</label>
          <input type="text" id="inputKodeQr" name="kode_qr" required
                 value="<?= htmlspecialchars($dataTamu['kode_qr'] ?? $kodeAwal, ENT_QUOTES, 'UTF-8') ?>"
                 placeholder="Contoh: QR-2FF7FE"
                 class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 font-mono uppercase font-bold">
        </div>

        <div>
          <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Lokasi Gerbang / Pos</label>
          <input type="text" name="gerbang" value="Gerbang Utama"
                 class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
        </div>

        <div class="grid grid-cols-3 gap-2 pt-1">
          <button type="submit" name="aksi" value="cek"
                  class="py-2.5 px-3 rounded-xl bg-slate-700 hover:bg-slate-800 text-white font-bold cursor-pointer">
            Cek Data
          </button>
          <button type="submit" name="aksi" value="masuk"
                  class="py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">
            Catat Masuk
          </button>
          <button type="submit" name="aksi" value="keluar"
                  class="py-2.5 px-3 rounded-xl bg-[#0d3b8e] hover:bg-[#092c6b] text-white font-bold cursor-pointer">
            Catat Keluar
          </button>
        </div>
      </form>

      <?php if ($dataTamu !== null): ?>
        <div class="p-4 rounded-xl bg-[#f8fafc] border border-slate-200 space-y-1.5 text-xs">
          <div class="flex items-center justify-between">
            <span class="font-extrabold text-sm text-slate-900"><?= htmlspecialchars((string)$dataTamu['nama'], ENT_QUOTES, 'UTF-8') ?></span>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= (int)($dataTamu['menunggu'] ?? 1) === 1 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' ?>">
              <?= (int)($dataTamu['menunggu'] ?? 1) === 1 ? 'Di Luar / Belum Masuk' : 'Sedang Di Dalam' ?>
            </span>
          </div>
          <div>Kode QR: <b class="font-mono text-[#0d3b8e]"><?= htmlspecialchars((string)$dataTamu['kode_qr'], ENT_QUOTES, 'UTF-8') ?></b></div>
          <div>Instansi/Unit: <b><?= htmlspecialchars((string)($dataTamu['unit'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></b></div>
          <div>Kendaraan: <b><?= htmlspecialchars((string)($dataTamu['kendaraan'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></b></div>
          <div>Tujuan: <b><?= htmlspecialchars((string)($dataTamu['tujuan'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></b> → <b><?= htmlspecialchars((string)($dataTamu['dituju'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></b></div>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <script>
    const btnKamera = document.getElementById('btnKamera');
    const readerEl = document.getElementById('reader');
    const inputKode = document.getElementById('inputKodeQr');
    const formScan = document.getElementById('formScanQr');
    let html5QrCode = null;
    let aktif = false;

    btnKamera.addEventListener('click', async () => {
      if (!aktif) {
        readerEl.classList.remove('hidden');
        html5QrCode = new Html5Qrcode('reader');
        try {
          await html5QrCode.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 220, height: 220 } },
            async (decodedText) => {
              inputKode.value = decodedText.trim().toUpperCase();
              await html5QrCode.stop();
              readerEl.classList.add('hidden');
              aktif = false;
              formScan.submit();
            },
            () => {}
          );
          aktif = true;
        } catch (err) {
          alert('Kamera tidak bisa dibuka: ' + err);
          readerEl.classList.add('hidden');
        }
      } else if (html5QrCode) {
        await html5QrCode.stop();
        readerEl.classList.add('hidden');
        aktif = false;
      }
    });
  </script>
</body>
</html>