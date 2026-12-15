<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function json_out(int $code, array $payload): never
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function require_auth(): array
{
    if (empty($_SESSION['petugas_id'])) {
        json_out(401, ['ok' => false, 'err' => 'Sesi berakhir. Silakan login kembali.']);
    }
    return [
        'id'   => (int)$_SESSION['petugas_id'],
        'kode' => (string)($_SESSION['petugas_kode'] ?? ''),
        'nama' => (string)($_SESSION['petugas_nama'] ?? ''),
    ];
}

function require_csrf(): void
{
    $hdr = (string)($_SERVER['HTTP_X_CSRF'] ?? '');
    $ses = (string)($_SESSION['csrf'] ?? '');
    if ($ses === '' || !hash_equals($ses, $hdr)) {
        json_out(403, ['ok' => false, 'err' => 'Token CSRF tidak valid. Silakan refresh halaman.']);
    }
}

function ekstrak_kode_petugas(array $row): string
{
    foreach (['kode_petugas', 'kode', 'nip', 'id_petugas', 'username'] as $col) {
        if (!empty($row[$col])) {
            return (string)$row[$col];
        }
    }
    return 'PTG-' . (string)($row['id'] ?? '0');
}

function cek_aktif_petugas(array $row): bool
{
    if (!array_key_exists('aktif', $row)) {
        return true;
    }
    $val = $row['aktif'];
    if (is_string($val)) {
        $low = strtolower(trim($val));
        return in_array($low, ['1', 'true', 'aktif', 'active', 'ya'], true);
    }
    return (int)$val === 1;
}

function verifikasi_sandi(string $inputPass, array $row): bool
{
    foreach (['password_hash', 'password', 'sandi', 'pass'] as $col) {
        if (!empty($row[$col])) {
            $stored = (string)$row[$col];
            if (password_verify($inputPass, $stored)) {
                return true;
            }
            if (hash_equals($stored, $inputPass)) {
                return true;
            }
        }
    }
    return false;
}

function parse_orang_id(string $k): int
{
    return (int)preg_replace('/^org_/', '', trim($k));
}

$action = (string)($_GET['a'] ?? '');

try {
    $pdo = db();

    if ($action === 'login') {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            json_out(405, ['ok' => false, 'err' => 'Metode harus POST.']);
        }

        $raw = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($raw)) {
            $raw = $_POST;
        }

        $username = trim((string)($raw['u'] ?? $raw['username'] ?? ''));
        $password = (string)($raw['p'] ?? $raw['password'] ?? '');

        if ($username === '' || $password === '') {
            json_out(400, ['ok' => false, 'err' => 'Username dan kata sandi wajib diisi.']);
        }

        $stmt = $pdo->prepare('SELECT * FROM petugas WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $petugas = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$petugas || !cek_aktif_petugas($petugas) || !verifikasi_sandi($password, $petugas)) {
            json_out(401, ['ok' => false, 'err' => 'Username atau kata sandi salah.']);
        }

        session_regenerate_id(true);
        $_SESSION['petugas_id']   = (int)$petugas['id'];
        $_SESSION['petugas_kode'] = ekstrak_kode_petugas($petugas);
        $_SESSION['petugas_nama'] = (string)($petugas['nama'] ?? $petugas['username'] ?? 'Petugas');
        $_SESSION['csrf']         = bin2hex(random_bytes(32));

        json_out(200, [
            'ok'   => true,
            'csrf' => $_SESSION['csrf'],
            'kode' => $_SESSION['petugas_kode'],
            'nama' => $_SESSION['petugas_nama'],
        ]);
    }

    if ($action === 'logout') {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            json_out(405, ['ok' => false, 'err' => 'Metode harus POST.']);
        }
        require_csrf();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        json_out(200, ['ok' => true]);
    }

    if ($action === 'data') {
        require_auth();

        $orangRows = $pdo->query(
            'SELECT id, kategori, nama, nomor_induk, unit, uid_kartu, status_kartu,
                    kendaraan, tujuan, dituju, hp, kode_qr, status_qr, menunggu
             FROM orang
             ORDER BY FIELD(kategori, "mahasiswa", "dosen", "staf", "tamu"), id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $orang = array_map(static function (array $r): array {
            return [
                'k'    => 'org_' . (int)$r['id'],
                'oid'  => (int)$r['id'],
                'cat'  => (string)($r['kategori'] ?? ''),
                'n'    => (string)($r['nama'] ?? ''),
                'id'   => (string)($r['nomor_induk'] ?? '-'),
                'unit' => (string)($r['unit'] ?? ''),
                'uid'  => (string)($r['uid_kartu'] ?? ''),
                'ks'   => (string)($r['status_kartu'] ?? ''),
                'veh'  => (string)($r['kendaraan'] ?? ''),
                'tuj'  => (string)($r['tujuan'] ?? ''),
                'dit'  => (string)($r['dituju'] ?? ''),
                'hp'   => (string)($r['hp'] ?? ''),
                'qr'   => (string)($r['kode_qr'] ?? ''),
                'qrs'  => (string)($r['status_qr'] ?? ''),
                'pend' => (int)($r['menunggu'] ?? 0),
            ];
        }, $orangRows);

        $petugasMap = [];
        foreach ($pdo->query('SELECT * FROM petugas')->fetchAll(PDO::FETCH_ASSOC) as $pRow) {
            if (isset($pRow['id'])) {
                $petugasMap[(int)$pRow['id']] = ekstrak_kode_petugas($pRow);
            }
        }

        $logStmt = $pdo->prepare(
            'SELECT id, orang_id, arah, metode, waktu, plat, alasan, petugas_id
             FROM log_akses
             WHERE waktu >= (NOW() - INTERVAL 7 DAY)
             ORDER BY waktu ASC, id ASC'
        );
        $logStmt->execute();
        $logRows = $logStmt->fetchAll(PDO::FETCH_ASSOC);

        $log = array_map(static function (array $l) use ($petugasMap): array {
            $ts = strtotime((string)$l['waktu']);
            $pid = (int)($l['petugas_id'] ?? 0);
            return [
                'lid' => (int)$l['id'],
                'k'   => 'org_' . (int)$l['orang_id'],
                'dir' => (string)($l['arah'] ?? 'masuk'),
                'met' => (string)($l['metode'] ?? 'rfid'),
                't'   => ($ts !== false ? $ts * 1000 : time() * 1000),
                'veh' => (string)($l['plat'] ?? ''),
                'pet' => $petugasMap[$pid] ?? '-',
                'al'  => (string)($l['alasan'] ?? ''),
            ];
        }, $logRows);

        json_out(200, [
            'ok'    => true,
            'csrf'  => $_SESSION['csrf'],
            'orang' => $orang,
            'log'   => $log,
        ]);
    }

    // Ubah status kartu (aktif / nonaktif / blokir) di tabel orang
    if ($action === 'set_status') {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            json_out(405, ['ok' => false, 'err' => 'Metode harus POST.']);
        }
        require_auth();
        require_csrf();

        $raw = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($raw)) {
            $raw = $_POST;
        }

        $orangId = parse_orang_id((string)($raw['k'] ?? ''));
        $status  = strtolower(trim((string)($raw['status'] ?? '')));

        if ($orangId <= 0) {
            json_out(400, ['ok' => false, 'err' => 'Data orang tidak valid.']);
        }
        if (!in_array($status, ['aktif', 'nonaktif', 'blokir'], true)) {
            json_out(400, ['ok' => false, 'err' => 'Status harus aktif, nonaktif, atau blokir.']);
        }

        $upd = $pdo->prepare('UPDATE orang SET status_kartu = ? WHERE id = ?');
        $upd->execute([$status, $orangId]);

        json_out(200, ['ok' => true, 'status' => $status]);
    }

    // Catat log masuk/keluar (RFID, QR, Manual, atau ubah posisi masuk/keluar)
    if ($action === 'log') {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            json_out(405, ['ok' => false, 'err' => 'Metode harus POST.']);
        }
        $petugas = require_auth();
        require_csrf();

        $raw = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($raw)) {
            $raw = $_POST;
        }

        $k      = trim((string)($raw['k'] ?? ''));
        $qrCode = trim((string)($raw['qr'] ?? ''));
        $dir    = strtolower(trim((string)($raw['dir'] ?? 'masuk')));
        $met    = strtolower(trim((string)($raw['met'] ?? 'rfid')));
        $plat   = strtoupper(trim((string)($raw['plat'] ?? '')));
        $alasan = trim((string)($raw['al'] ?? $raw['alasan'] ?? ''));

        if (!in_array($dir, ['masuk', 'keluar'], true)) {
            json_out(400, ['ok' => false, 'err' => 'Arah akses harus masuk atau keluar.']);
        }
        if (!in_array($met, ['rfid', 'qr', 'manual'], true)) {
            json_out(400, ['ok' => false, 'err' => 'Metode akses tidak dikenal.']);
        }
        if ($met === 'manual' && mb_strlen($alasan) < 5) {
            json_out(400, ['ok' => false, 'err' => 'Alasan akses manual minimal 5 karakter.']);
        }

        if ($k !== '') {
            $orangId = parse_orang_id($k);
            $stmtOrang = $pdo->prepare('SELECT * FROM orang WHERE id = ? LIMIT 1');
            $stmtOrang->execute([$orangId]);
            $orang = $stmtOrang->fetch(PDO::FETCH_ASSOC);
        } elseif ($qrCode !== '') {
            $stmtOrang = $pdo->prepare('SELECT * FROM orang WHERE LOWER(kode_qr) = LOWER(?) LIMIT 1');
            $stmtOrang->execute([$qrCode]);
            $orang = $stmtOrang->fetch(PDO::FETCH_ASSOC);
            $orangId = $orang ? (int)$orang['id'] : 0;
        } else {
            json_out(400, ['ok' => false, 'err' => 'Data orang atau kode QR tidak valid.']);
        }

        if (!$orang || $orangId <= 0) {
            json_out(404, ['ok' => false, 'err' => 'Data orang / kode QR tidak ditemukan.']);
        }

        if ($met === 'rfid') {
            $statusKartu = strtolower((string)($orang['status_kartu'] ?? ''));
            if ($statusKartu !== 'aktif') {
                json_out(422, ['ok' => false, 'err' => 'Kartu RFID ' . ($statusKartu !== '' ? $statusKartu : 'tidak aktif') . '. Akses ditolak.']);
            }
        }

       $platFinal = $plat !== '' ? $plat : (string)($orang['kendaraan'] ?? '');
        $platFinal = $platFinal !== '' ? $platFinal : '-';

        $perangkatId = null;
        $stmtDev = $pdo->prepare('SELECT id FROM perangkat WHERE jenis = ? ORDER BY id ASC LIMIT 1');
        $stmtDev->execute([$met]);
        $devId = $stmtDev->fetchColumn();
        if ($devId !== false) {
            $perangkatId = (int)$devId;
        }

        $pdo->beginTransaction();

        $ins = $pdo->prepare(
            'INSERT INTO log_akses (orang_id, arah, metode, waktu, plat, perangkat_id, petugas_id, alasan)
             VALUES (?, ?, ?, NOW(), ?, ?, ?, ?)'
        );
        $alasanFinal = $alasan !== '' ? $alasan : '-';

        $ins->execute([
            $orangId,
            $dir,
            $met,
            $platFinal,
            $perangkatId,
            $petugas['id'],
            $alasanFinal,
        ]);

        if (($orang['kategori'] ?? '') === 'tamu') {
            if ($dir === 'masuk') {
                $upd = $pdo->prepare('UPDATE orang SET menunggu = 0, status_qr = "aktif" WHERE id = ?');
                $upd->execute([$orangId]);
            } elseif ($dir === 'keluar') {
                $upd = $pdo->prepare('UPDATE orang SET menunggu = 0, status_qr = "digunakan" WHERE id = ?');
                $upd->execute([$orangId]);
            }
        }

        $pdo->commit();

        json_out(200, [
            'ok'      => true,
            'log_id'  => (int)$pdo->lastInsertId(),
            'petugas' => $petugas['kode'],
            'nama'    => (string)($orang['nama'] ?? ''),
        ]);
    }

    json_out(400, ['ok' => false, 'err' => 'Aksi API tidak dikenal.']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_out(500, ['ok' => false, 'err' => 'Kesalahan server: ' . $e->getMessage()]);
}