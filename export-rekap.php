<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

$pdo = db();

$periode = strtolower(trim((string)($_GET['periode'] ?? 'harian')));
if (!in_array($periode, ['harian', 'bulanan', 'semua'], true)) {
    $periode = 'harian';
}

$tanggalInput = trim((string)($_GET['tanggal'] ?? date('Y-m-d')));
$bulanInput   = trim((string)($_GET['bulan'] ?? date('Y-m')));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalInput)) {
    $tanggalInput = date('Y-m-d');
}
if (!preg_match('/^\d{4}-\d{2}$/', $bulanInput)) {
    $bulanInput = date('Y-m');
}

// Ambil daftar kolom asli dari tabel log_akses
$colsStmt = $pdo->query('SHOW COLUMNS FROM log_akses');
$cols = array_map(static fn(array $r): string => (string)$r['Field'], $colsStmt->fetchAll(PDO::FETCH_ASSOC));
$hasCol = static fn(string $name): bool => in_array($name, $cols, true);

// Ambil daftar kolom asli dari tabel orang
$orangColsStmt = $pdo->query('SHOW COLUMNS FROM orang');
$orangCols = array_map(static fn(array $r): string => (string)$r['Field'], $orangColsStmt->fetchAll(PDO::FETCH_ASSOC));
$hasOrangCol = static fn(string $name): bool => in_array($name, $orangCols, true);

// Tentukan JOIN ke tabel orang jika kolom relasi tersedia
$joinSql = '';
if ($hasCol('orang_id') && $hasOrangCol('id')) {
    $joinSql = 'LEFT JOIN orang o ON o.id = l.orang_id';
} elseif ($hasCol('k') && $hasOrangCol('k')) {
    $joinSql = 'LEFT JOIN orang o ON o.k = l.k';
}

// Pilih ekspresi kolom aman berdasarkan kolom yang benar-benar ada
$waktuCol = $hasCol('waktu')
    ? 'l.waktu'
    : ($hasCol('created_at') ? 'l.created_at' : ($hasCol('ts') ? 'l.ts' : ($hasCol('id') ? 'l.id' : 'NOW()')));

$arahCol = $hasCol('arah')
    ? 'l.arah'
    : ($hasCol('direction') ? 'l.direction' : ($hasCol('dir') ? 'l.dir' : "'-'"));

$metodeCol = $hasCol('metode')
    ? 'l.metode'
    : ($hasCol('met') ? 'l.met' : "'-'");

if ($hasCol('plat')) {
    $platExpr = $joinSql !== '' && $hasOrangCol('kendaraan') ? 'COALESCE(l.plat, o.kendaraan, \'-\')' : 'COALESCE(l.plat, \'-\')';
} elseif ($hasCol('kendaraan')) {
    $platExpr = 'COALESCE(l.kendaraan, \'-\')';
} elseif ($hasCol('veh')) {
    $platExpr = 'COALESCE(l.veh, \'-\')';
} elseif ($joinSql !== '' && $hasOrangCol('kendaraan')) {
    $platExpr = 'COALESCE(o.kendaraan, \'-\')';
} else {
    $platExpr = "'-'";
}

$petugasCol = $hasCol('petugas')
    ? 'l.petugas'
    : ($hasCol('pet') ? 'l.pet' : "'-'");

$ketCol = $hasCol('keterangan')
    ? 'l.keterangan'
    : ($hasCol('alasan') ? 'l.alasan' : ($hasCol('al') ? 'l.al' : "'-'"));

// Kandidat nama / identitas di log_akses
$logFallbackParts = [];
foreach (['kode_qr', 'qr', 'uid', 'k', 'orang_id'] as $cand) {
    if ($hasCol($cand)) {
        $logFallbackParts[] = "CAST(l.{$cand} AS CHAR)";
    }
}
$logFallback = !empty($logFallbackParts)
    ? 'COALESCE(' . implode(', ', $logFallbackParts) . ", '-')"
    : "'-'";

if ($joinSql !== '') {
    $namaParts = [];
    if ($hasOrangCol('nama')) $namaParts[] = 'o.nama';
    if ($hasOrangCol('n')) $namaParts[] = 'o.n';
    $namaParts[] = $logFallback;
    $namaExpr = 'COALESCE(' . implode(', ', $namaParts) . ')';

    $katParts = [];
    if ($hasOrangCol('kategori')) $katParts[] = 'o.kategori';
    if ($hasOrangCol('cat')) $katParts[] = 'o.cat';
    $katParts[] = "'-'";
    $katExpr = 'COALESCE(' . implode(', ', $katParts) . ')';

    $idParts = [];
    if ($hasOrangCol('nomor_induk')) $idParts[] = 'o.nomor_induk';
    if ($hasOrangCol('kode_qr')) $idParts[] = 'o.kode_qr';
    if ($hasOrangCol('uid')) $idParts[] = 'o.uid';
    $idParts[] = $logFallback;
    $idExpr = 'COALESCE(' . implode(', ', $idParts) . ')';

    $unitExpr = $hasOrangCol('unit') ? "COALESCE(o.unit, '-')" : "'-'";
} else {
    $namaExpr = $logFallback;
    $katExpr  = "'-'";
    $idExpr   = $logFallback;
    $unitExpr = "'-'";
}

$params = [];
if ($periode === 'harian') {
    $whereSql = "DATE({$waktuCol}) = :filter_val";
    $params['filter_val'] = $tanggalInput;
    $labelPeriode = 'Harian (' . $tanggalInput . ')';
    $filename = 'rekap-gerbang-harian-' . $tanggalInput . '.xls';
} elseif ($periode === 'bulanan') {
    $whereSql = "DATE_FORMAT({$waktuCol}, '%Y-%m') = :filter_val";
    $params['filter_val'] = $bulanInput;
    $labelPeriode = 'Bulanan (' . $bulanInput . ')';
    $filename = 'rekap-gerbang-bulanan-' . $bulanInput . '.xls';
} else {
    $whereSql = '1=1';
    $labelPeriode = 'Semua Data';
    $filename = 'rekap-gerbang-semua-' . date('Y-m-d') . '.xls';
}

$orderBy = $hasCol('id') ? "{$waktuCol} DESC, l.id DESC" : "{$waktuCol} DESC";

$sql = "
    SELECT
        {$waktuCol} AS waktu_log,
        {$namaExpr} AS nama_subjek,
        {$katExpr} AS kategori,
        {$idExpr} AS identitas_kode,
        {$unitExpr} AS unit_instansi,
        COALESCE({$arahCol}, '-') AS arah_akses,
        COALESCE({$metodeCol}, '-') AS metode_akses,
        {$platExpr} AS plat_kendaraan,
        COALESCE({$petugasCol}, '-') AS petugas_verifikasi,
        COALESCE({$ketCol}, '-') AS keterangan_log
    FROM log_akses l
    {$joinSql}
    WHERE {$whereSql}
    ORDER BY {$orderBy}
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

echo "\xEF\xBB\xBF";
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <style>
    table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 12px; }
    th { background-color: #0d3b8e; color: #ffffff; font-weight: bold; border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
    td { border: 1px solid #cbd5e1; padding: 6px 8px; vertical-align: top; }
    .title { font-size: 16px; font-weight: bold; color: #0d3b8e; }
    .meta { font-size: 12px; color: #334155; margin-bottom: 10px; }
  </style>
</head>
<body>
  <div class="title">REKAP DATA AKSES GERBANG - GATESMART</div>
  <div class="meta">
    Periode: <strong><?= htmlspecialchars($labelPeriode, ENT_QUOTES, 'UTF-8') ?></strong> |
    Dicetak: <?= htmlspecialchars(date('Y-m-d H:i:s'), ENT_QUOTES, 'UTF-8') ?> |
    Total Baris: <strong><?= count($rows) ?></strong>
  </div>

  <table>
    <thead>
      <tr>
        <th>No</th>
        <th>Waktu</th>
        <th>Nama / Subjek</th>
        <th>Kategori</th>
        <th>NIM / NIP / Kode QR</th>
        <th>Unit / Instansi</th>
        <th>Arah</th>
        <th>Metode</th>
        <th>Plat Kendaraan</th>
        <th>Petugas</th>
        <th>Keterangan</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($rows)): ?>
        <tr>
          <td colspan="11" style="text-align:center;">Tidak ada data rekap untuk periode ini.</td>
        </tr>
      <?php else: ?>
        <?php foreach ($rows as $idx => $r): ?>
          <tr>
            <td><?= $idx + 1 ?></td>
            <td><?= htmlspecialchars((string)$r['waktu_log'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)$r['nama_subjek'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars(strtoupper((string)$r['kategori']), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)$r['identitas_kode'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)$r['unit_instansi'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars(strtoupper((string)$r['arah_akses']), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars(strtoupper((string)$r['metode_akses']), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)$r['plat_kendaraan'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)$r['petugas_verifikasi'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)$r['keterangan_log'], ENT_QUOTES, 'UTF-8') ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</body>
</html>