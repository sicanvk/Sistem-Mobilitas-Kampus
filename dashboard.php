<?php
date_default_timezone_set('Asia/Jakarta');

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_pemantauan_kendaraan";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

$petugasId = 1; // Default ID petugas (bisa dihubungkan ke session login)
$notif     = null;
$notifType = "success";

// 1. Proses Check-Out Tamu via QR Keluar (kode / pass_id)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_qr_keluar'])) {
    $kode = mysqli_real_escape_string($conn, strtoupper(trim($_POST['kode_qr'])));
    $qFind = mysqli_query($conn, "SELECT q.id AS qr_id, q.tamu_id, q.status AS qr_status, t.nama, t.nomor_polisi
                           FROM qr_keluar q
                           JOIN tamu t ON t.id = q.tamu_id
                           WHERE q.kode = '$kode' LIMIT 1");
    $qrRow = mysqli_fetch_assoc($qFind);

    if (!$qrRow) {
        $notif = "Kode QR keluar tidak ditemukan.";
        $notifType = "error";
    } elseif ($qrRow['qr_status'] === 'terpakai') {
        $notif = "QR keluar untuk {$qrRow['nama']} sudah terpakai sebelumnya.";
        $notifType = "error";
    } else {
        $qrId   = (int) $qrRow['qr_id'];
        $tamuId = (int) $qrRow['tamu_id'];
        $nopol  = $qrRow['nomor_polisi'] ? "'" . mysqli_real_escape_string($conn, $qrRow['nomor_polisi']) . "'" : "NULL";

        mysqli_query($conn, "UPDATE qr_keluar SET status = 'terpakai' WHERE id = $qrId");
        mysqli_query($conn, "INSERT INTO log_akses (arah, metode, qr_id, tamu_id, nomor_polisi, petugas_id)
                             VALUES ('keluar', 'qr', $qrId, $tamuId, $nopol, $petugasId)");
        $notif = "Akses keluar tamu {$qrRow['nama']} ($kode) berhasil dicatat ke riwayat.";
    }
}

// 2. Proses Tap Kartu RFID Civitas (masuk / keluar otomatis)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_rfid'])) {
    $uid = mysqli_real_escape_string($conn, strtoupper(trim($_POST['uid_rfid'])));
    $qCard = mysqli_query($conn, "SELECT k.id AS kartu_id, k.civitas_id, k.status AS kartu_status, c.nama, c.status AS civitas_status,
                                 (SELECT kend.id FROM kendaraan kend WHERE kend.civitas_id = c.id LIMIT 1) AS kendaraan_id,
                                 (SELECT kend.nomor_polisi FROM kendaraan kend WHERE kend.civitas_id = c.id LIMIT 1) AS nopol
                          FROM kartu_rfid k
                          JOIN civitas c ON c.id = k.civitas_id
                          WHERE k.uid_rfid = '$uid' LIMIT 1");
    $card = mysqli_fetch_assoc($qCard);

    if (!$card) {
        $notif = "UID RFID '$uid' belum terdaftar.";
        $notifType = "error";
    } elseif ($card['kartu_status'] !== 'aktif' || $card['civitas_status'] !== 'aktif') {
        $notif = "Kartu RFID atau data civitas sedang nonaktif/blokir.";
        $notifType = "error";
    } else {
        $kartuId    = (int) $card['kartu_id'];
        $civitasId  = (int) $card['civitas_id'];
        $kendId     = $card['kendaraan_id'] ? (int) $card['kendaraan_id'] : "NULL";
        $nopol      = $card['nopol'] ? "'" . mysqli_real_escape_string($conn, $card['nopol']) . "'" : "NULL";

        $qLast = mysqli_query($conn, "SELECT arah FROM log_akses WHERE civitas_id = $civitasId ORDER BY id DESC LIMIT 1");
        $last  = mysqli_fetch_assoc($qLast);
        $arahBaru = (!$last || $last['arah'] === 'keluar') ? 'masuk' : 'keluar';

        mysqli_query($conn, "INSERT INTO log_akses (arah, metode, kartu_id, civitas_id, kendaraan_id, nomor_polisi, petugas_id)
                             VALUES ('$arahBaru', 'rfid', $kartuId, $civitasId, $kendId, $nopol, $petugasId)");
        $notif = "RFID {$card['nama']} dicatat sebagai " . strtoupper($arahBaru) . ".";
    }
}

// 3. Proses Catat Akses Manual / Darurat (wajib alasan_manual)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_manual'])) {
    $arah    = $_POST['arah_manual'] === 'keluar' ? 'keluar' : 'masuk';
    $namaKet = mysqli_real_escape_string($conn, trim($_POST['keterangan_pihak']));
    $nopol   = strtoupper(trim($_POST['nopol_manual']));
    $nopolSql = $nopol !== '' ? "'" . mysqli_real_escape_string($conn, $nopol) . "'" : "NULL";
    $alasan  = mysqli_real_escape_string($conn, trim($_POST['alasan_manual']));

    if ($alasan === '' || $namaKet === '') {
        $notif = "Nama/pihak terkait dan alasan manual wajib diisi.";
        $notifType = "error";
    } else {
        $alasanGabung = mysqli_real_escape_string($conn, "$namaKet — $alasan");
        mysqli_query($conn, "INSERT INTO log_akses (arah, metode, nomor_polisi, petugas_id, alasan_manual)
                             VALUES ('$arah', 'manual', $nopolSql, $petugasId, '$alasanGabung')");
        $notif = "Akses manual (" . strtoupper($arah) . ") tersimpan ke riwayat.";
    }
}

// Ambil riwayat log_akses terbaru (read-only)
$logs = mysqli_query($conn, "SELECT l.*,
                             c.nama AS nama_civitas, c.nomor_induk,
                             t.nama AS nama_tamu, t.asal_instansi, t.pass_id,
                             u.nama_lengkap AS nama_petugas
                      FROM log_akses l
                      LEFT JOIN civitas c ON c.id = l.civitas_id
                      LEFT JOIN tamu t ON t.id = l.tamu_id
                      LEFT JOIN users u ON u.id = l.petugas_id
                      ORDER BY l.id DESC LIMIT 50");

// Hitung jumlah orang yang sedang berada di dalam kampus (dari log terakhir tiap pelaku)
$qInside = mysqli_query($conn, "SELECT COUNT(*) AS total_inside FROM (
                            SELECT
                              COALESCE(CONCAT('C-', civitas_id), CONCAT('T-', tamu_id), CONCAT('M-', id)) AS pelaku,
                              SUBSTRING_INDEX(GROUP_CONCAT(arah ORDER BY id DESC), ',', 1) AS arah_terakhir
                            FROM log_akses
                            GROUP BY pelaku
                          ) sub WHERE arah_terakhir = 'masuk'");
$insideCount = (int) (mysqli_fetch_assoc($qInside)['total_inside'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Mobilitas Kampus - PKS CWE</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; }</style>
</head>
<body class="p-6">
  <div class="max-w-7xl mx-auto space-y-6">

    <!-- Header -->
    <div class="bg-slate-900 text-white rounded-2xl p-6 flex flex-wrap items-center justify-between gap-4 shadow-lg">
      <div>
        <span class="text-[11px] uppercase tracking-wider font-bold text-indigo-300">Politeknik Kelapa Sawit Citra Widya Edukasi</span>
        <h1 class="text-xl font-extrabold mt-0.5">Dashboard Pencatatan Keluar Masuk Kampus</h1>
        <p class="text-xs text-slate-300 mt-1">Integrasi RFID Civitas, QR Code Tamu & Riwayat Akses (Immutable)</p>
      </div>
      <div class="bg-white/10 border border-white/15 rounded-2xl px-5 py-3 text-right">
        <div class="text-[11px] text-slate-300 uppercase font-semibold">Di Dalam Kampus (Live)</div>
        <div class="text-2xl font-extrabold text-emerald-400"><?= $insideCount ?> <span class="text-xs font-normal text-slate-300">Orang</span></div>
      </div>
    </div>

    <?php if ($notif): ?>
      <div class="p-4 rounded-xl text-xs font-bold border <?= $notifType === 'error' ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-emerald-50 border-emerald-200 text-emerald-800' ?>">
        <?= htmlspecialchars($notif) ?>
      </div>
    <?php endif; ?>

    <!-- 3 Panel Operasional Gerbang -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">

      <!-- Verifikasi QR Keluar Tamu -->
      <div class="bg-white rounded-2xl p-5 shadow border border-slate-200 space-y-3">
        <h2 class="text-sm font-extrabold text-slate-800">1. Verifikasi QR Keluar Tamu</h2>
        <p class="text-[11px] text-slate-500">Scan / masukkan kode Pass ID tamu saat keluar kampus.</p>
        <form method="POST" class="space-y-3">
          <input type="text" name="kode_qr" required placeholder="Contoh: VIS-20261206204700-123" class="w-full text-xs px-3.5 py-2.5 border border-slate-200 rounded-xl bg-slate-50 font-mono uppercase">
          <button type="submit" name="aksi_qr_keluar" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs py-2.5 rounded-xl cursor-pointer">
            Catat Tamu Keluar
          </button>
        </form>
      </div>

      <!-- Tap RFID Civitas -->
      <div class="bg-white rounded-2xl p-5 shadow border border-slate-200 space-y-3">
        <h2 class="text-sm font-extrabold text-slate-800">2. Tap Kartu RFID Civitas</h2>
        <p class="text-[11px] text-slate-500">UID kartu masuk otomatis (masuk/keluar bergantian).</p>
        <form method="POST" class="space-y-3">
          <input type="text" name="uid_rfid" required placeholder="Masukkan / tap UID RFID" class="w-full text-xs px-3.5 py-2.5 border border-slate-200 rounded-xl bg-slate-50 font-mono uppercase">
          <button type="submit" name="aksi_rfid" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs py-2.5 rounded-xl cursor-pointer">
            Proses Tap RFID
          </button>
        </form>
      </div>

      <!-- Catat Manual / Darurat -->
      <div class="bg-white rounded-2xl p-5 shadow border border-slate-200 space-y-3">
        <h2 class="text-sm font-extrabold text-slate-800">3. Catat Akses Manual / Darurat</h2>
        <p class="text-[11px] text-slate-500">Wajib isi keterangan & alasan (kartu lupa, HP mati, dll).</p>
        <form method="POST" class="space-y-2.5">
          <div class="grid grid-cols-2 gap-2">
            <select name="arah_manual" class="text-xs px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 font-semibold">
              <option value="masuk">Masuk</option>
              <option value="keluar">Keluar</option>
            </select>
            <input type="text" name="nopol_manual" placeholder="No. Polisi (opsional)" class="text-xs px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 font-mono uppercase">
          </div>
          <input type="text" name="keterangan_pihak" required placeholder="Nama tamu / civitas" class="w-full text-xs px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
          <input type="text" name="alasan_manual" required placeholder="Alasan manual (wajib)" class="w-full text-xs px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
          <button type="submit" name="aksi_manual" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs py-2.5 rounded-xl cursor-pointer">
            Simpan Log Manual
          </button>
        </form>
      </div>

    </div>

    <!-- Tabel Riwayat Akses (Immutable) -->
    <div class="bg-white rounded-2xl shadow border border-slate-200 overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
        <div>
          <h2 class="text-sm font-extrabold text-slate-800">Riwayat Akses Keluar Masuk (LOG_AKSES)</h2>
          <p class="text-[11px] text-slate-500">Bersifat read-only (immutable) — tidak dapat diubah atau dihapus.</p>
        </div>
        <a href="form-tamu.php" target="_blank" class="text-xs font-bold text-indigo-600 hover:underline">Buka Form Tamu →</a>
      </div>

      <div class="p-6 overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="border-b border-slate-200 text-slate-500 uppercase text-[11px]">
              <th class="py-3 px-3">Waktu</th>
              <th class="py-3 px-3">Arah</th>
              <th class="py-3 px-3">Metode</th>
              <th class="py-3 px-3">Identitas</th>
              <th class="py-3 px-3">No. Polisi</th>
              <th class="py-3 px-3">Catatan / Alasan</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php if ($logs && mysqli_num_rows($logs) > 0): ?>
              <?php while ($r = mysqli_fetch_assoc($logs)): ?>
                <?php
                  $identitas = "-";
                  if ($r['nama_tamu']) {
                      $identitas = htmlspecialchars($r['nama_tamu']) . " <span class='text-slate-400'>(" . htmlspecialchars($r['asal_instansi']) . " • " . htmlspecialchars($r['pass_id']) . ")</span>";
                  } elseif ($r['nama_civitas']) {
                      $identitas = htmlspecialchars($r['nama_civitas']) . " <span class='text-slate-400'>(" . htmlspecialchars($r['nomor_induk']) . ")</span>";
                  } elseif ($r['alasan_manual']) {
                      $identitas = "<span class='text-slate-600 font-semibold'>Akses Manual</span>";
                  }
                ?>
                <tr class="hover:bg-slate-50">
                  <td class="py-3 px-3 font-mono text-slate-700"><?= htmlspecialchars($r['waktu']) ?></td>
                  <td class="py-3 px-3">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $r['arah'] === 'masuk' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800' ?>">
                      <?= htmlspecialchars($r['arah']) ?>
                    </span>
                  </td>
                  <td class="py-3 px-3 uppercase font-bold text-slate-600"><?= htmlspecialchars($r['metode']) ?></td>
                  <td class="py-3 px-3 font-semibold text-slate-800"><?= $identitas ?></td>
                  <td class="py-3 px-3 font-mono"><?= $r['nomor_polisi'] ? htmlspecialchars($r['nomor_polisi']) : '-' ?></td>
                  <td class="py-3 px-3 text-slate-500"><?= $r['alasan_manual'] ? htmlspecialchars($r['alasan_manual']) : '-' ?></td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="6" class="py-6 text-center text-slate-400">Belum ada riwayat akses.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</body>
</html>