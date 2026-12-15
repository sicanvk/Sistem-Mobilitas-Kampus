<?php
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>GateSmart - Sistem Pemantauan Mobilitas Kampus</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f3f5f9; }
  </style>
</head>
<body class="min-h-screen text-slate-800">

  <!-- MODAL LOGIN -->
  <div id="loginModal" class="fixed inset-0 z-50 bg-slate-950/65 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="w-full max-w-sm bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
      <div class="bg-[#0d3b8e] p-6 text-white">
        <div class="text-[10px] font-bold uppercase tracking-widest text-blue-200">GateSmart • PKS CWE</div>
        <h1 class="text-xl font-extrabold mt-1">Login Sistem Akses</h1>
        <p class="text-xs text-blue-100/80 mt-1">Masuk sesuai hak akses Petugas Keamanan, Admin, atau Koordinator.</p>
      </div>
      <form id="loginForm" class="p-6 space-y-3.5">
        <div id="loginErr" class="hidden p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold"></div>

        <div>
          <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Username</label>
          <input type="text" id="loginUser" required autocomplete="username" placeholder="petugas01 / admin01 / koor01"
                 class="w-full text-xs px-3.5 py-2.5 border border-slate-200 rounded-xl bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-600">
        </div>

        <div>
          <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Kata Sandi</label>
          <input type="password" id="loginPass" required autocomplete="current-password" placeholder="••••••••"
                 class="w-full text-xs px-3.5 py-2.5 border border-slate-200 rounded-xl bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-600">
        </div>

        <div class="grid grid-cols-2 gap-2.5">
          <div>
            <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Hak Akses</label>
            <select id="loginRole" class="w-full text-xs px-3 py-2.5 border border-slate-200 rounded-xl bg-slate-50 font-semibold">
              <option value="security">Petugas Keamanan</option>
              <option value="admin">Admin</option>
              <option value="koordinator">Koordinator Keamanan</option>
            </select>
          </div>
          <div id="wrapShiftLogin">
            <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Shift Jaga</label>
            <select id="loginShift" class="w-full text-xs px-3 py-2.5 border border-slate-200 rounded-xl bg-slate-50 font-semibold">
              <option value="Pagi (07:00 - 15:00)">Shift Pagi</option>
              <option value="Siang (15:00 - 23:00)">Shift Siang</option>
              <option value="Malam (23:00 - 07:00)">Shift Malam</option>
            </select>
          </div>
        </div>

        <button type="submit" id="loginBtn"
                class="w-full bg-[#0d3b8e] hover:bg-[#092c6b] text-white font-bold text-xs py-3 rounded-xl shadow cursor-pointer">
          Masuk ke Sistem
        </button>
      </form>
    </div>
  </div>

  <!-- SHELL UTAMA -->
  <div id="appShell" class="hidden min-h-screen flex flex-col lg:flex-row">

    <aside class="w-full lg:w-64 bg-[#0d3b8e] text-white flex flex-col justify-between shrink-0">
      <div>
        <div class="px-5 py-5 border-b border-white/10 flex items-center gap-3">
          <div class="w-9 h-9 rounded-xl bg-blue-500/30 border border-white/20 flex items-center justify-center font-extrabold text-sm">
            GS
          </div>
          <div>
            <div class="text-sm font-extrabold tracking-tight leading-tight">GateSmart</div>
            <div class="text-[10px] text-blue-200/80">PKS CWE • Mobilitas Kampus</div>
          </div>
        </div>

        <div class="px-4 pt-3 pb-1">
          <span id="badgeRole" class="inline-block px-2.5 py-1 rounded-full bg-white/15 text-[10px] font-extrabold uppercase tracking-wider text-blue-100">
            -
          </span>
        </div>

        <nav id="navMenu" class="p-3 space-y-1 text-xs font-semibold"></nav>

        <div id="quickLinksSecurity" class="hidden px-4 pt-2 space-y-1.5">
          <div class="text-[10px] font-bold uppercase tracking-wider text-blue-200/75 pb-0.5">Gerbang &amp; QR</div>
          <a href="qr-pendaftaran.php" target="_blank"
             class="block w-full text-center px-3 py-2 rounded-xl text-[11px] font-bold bg-white/10 hover:bg-white/15 text-blue-100">
            Buka QR Gerbang
          </a>
          <a href="scan-qr.php" target="_blank"
             class="block w-full text-center px-3 py-2 rounded-xl text-[11px] font-bold bg-white/10 hover:bg-white/15 text-blue-100">
            Buka Halaman Scan QR
          </a>
          <a href="form-tamu.php" target="_blank"
             class="block w-full text-center px-3 py-2 rounded-xl text-[11px] font-bold bg-white/10 hover:bg-white/15 text-blue-100">
            Buka Form Tamu
          </a>
        </div>
      </div>

      <div class="p-4 border-t border-white/10 text-[11px] space-y-1.5">
        <div class="text-blue-200/80">Pengguna Aktif</div>
        <div class="font-bold text-white truncate" id="petugasNama">-</div>
        <div id="infoShiftAktif" class="text-[10px] font-semibold text-amber-200"></div>
        <div class="flex items-center justify-between pt-1.5">
          <span id="petugasKode" class="font-mono text-[10px] text-blue-200">-</span>
          <button type="button" onclick="logout()"
                  class="px-2.5 py-1 rounded-lg bg-rose-500/20 hover:bg-rose-500/35 text-rose-100 font-bold text-[10px] cursor-pointer">
            Keluar
          </button>
        </div>
      </div>
    </aside>

    <main class="flex-1 p-4 sm:p-6 space-y-5 overflow-x-hidden">

      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 id="pageTitle" class="text-xl font-extrabold text-slate-900">-</h1>
          <p id="pageSub" class="text-xs text-slate-500">-</p>
        </div>
        <div class="flex items-center gap-2">
          <span id="jamLive" class="text-xs font-mono text-slate-500 bg-white px-3 py-1.5 rounded-xl border border-slate-200"></span>
          <button type="button" id="btnRefresh" onclick="muatData(true)"
                  class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-[#0d3b8e] hover:bg-[#092c6b] text-white cursor-pointer">
            + Refresh Data
          </button>
        </div>
      </div>

      <div id="toast" class="hidden p-3 rounded-xl text-xs font-bold border"></div>

      <!-- KARTU RINGKASAN -->
      <section class="grid grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 border-t-4 border-t-blue-600 shadow-sm">
          <div class="text-[11px] font-bold text-slate-500">Total Civitas Terdaftar</div>
          <div id="mTotalCivitas" class="text-2xl font-extrabold text-slate-900 mt-1">0</div>
          <div class="text-[11px] text-blue-700 font-semibold mt-1">Mahasiswa • Dosen • Staf</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 border-t-4 border-t-emerald-500 shadow-sm">
          <div class="text-[11px] font-bold text-slate-500">Di Dalam Kampus</div>
          <div id="mCivitasMasuk" class="text-2xl font-extrabold text-slate-900 mt-1">0</div>
          <div class="text-[11px] text-emerald-700 font-semibold mt-1">Civitas &amp; tamu aktif di dalam</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 border-t-4 border-t-amber-500 shadow-sm">
          <div class="text-[11px] font-bold text-slate-500">Total Log Akses</div>
          <div id="mTotalLog" class="text-2xl font-extrabold text-slate-900 mt-1">0</div>
          <div class="text-[11px] text-amber-700 font-semibold mt-1">Tercatat pada log_akses</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 border-t-4 border-t-rose-500 shadow-sm">
          <div class="text-[11px] font-bold text-slate-500">Data Nonaktif / Blokir</div>
          <div id="mKartuMasalah" class="text-2xl font-extrabold text-slate-900 mt-1">0</div>
          <div class="text-[11px] text-rose-700 font-semibold mt-1">Status nonaktif / blokir</div>
        </div>
      </section>

      <!-- ========================================================= -->
      <!-- 1. PANEL PETUGAS KEAMANAN (SECURITY)                      -->
      <!-- ========================================================= -->
      <section id="panel-security-akses" class="role-panel hidden bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm space-y-5">
        <div>
          <h2 class="text-sm font-extrabold text-slate-900">Pencatatan Akses Gerbang (Petugas Keamanan)</h2>
          <p class="text-[11px] text-slate-500">Akses: catatAksesMasuk(), catatAksesKeluar(), dan catatManual(alasan).</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
          <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/60 space-y-3">
            <div class="text-xs font-extrabold text-[#0d3b8e] uppercase">Catat Akses Masuk / Keluar</div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Pilih Civitas / Tamu</label>
              <select id="secPilihOrang" class="w-full text-xs px-3.5 py-2.5 border border-slate-200 rounded-xl bg-white">
                <option value="">-- Pilih orang --</option>
              </select>
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Plat Nomor (Opsional)</label>
              <input type="text" id="secPlat" placeholder="Contoh: B 4521 KJR"
                     class="w-full text-xs px-3.5 py-2.5 border border-slate-200 rounded-xl bg-white font-mono uppercase">
            </div>
            <div class="grid grid-cols-2 gap-2.5 pt-1">
              <button type="button" onclick="catatAksesMasuk()"
                      class="py-2.5 px-3 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer">
                catatAksesMasuk()
              </button>
              <button type="button" onclick="catatAksesKeluar()"
                      class="py-2.5 px-3 rounded-xl text-xs font-bold bg-[#0d3b8e] hover:bg-[#092c6b] text-white cursor-pointer">
                catatAksesKeluar()
              </button>
            </div>
          </div>

          <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/60 space-y-3">
            <div class="text-xs font-extrabold text-amber-800 uppercase">Catatan Manual dengan Alasan</div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Arah Pencatatan Manual</label>
              <select id="secManualArah" class="w-full text-xs px-3.5 py-2.5 border border-slate-200 rounded-xl bg-white font-semibold">
                <option value="masuk">Masuk (Di Dalam)</option>
                <option value="keluar">Keluar (Di Luar)</option>
              </select>
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Alasan Manual (Wajib Diisi)</label>
              <input type="text" id="secManualAlasan" placeholder="Contoh: Kartu RFID tertinggal / reader gangguan"
                     class="w-full text-xs px-3.5 py-2.5 border border-slate-200 rounded-xl bg-white">
            </div>
            <button type="button" onclick="catatManual()"
                    class="w-full py-2.5 px-3 rounded-xl text-xs font-bold bg-slate-800 hover:bg-slate-900 text-white cursor-pointer">
              catatManual(alasan)
            </button>
          </div>
        </div>
      </section>

      <section id="panel-security-pantau" class="role-panel hidden bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-sm font-extrabold text-slate-900">Cari Data Akses &amp; Pantau Keberadaan</h2>
            <p class="text-[11px] text-slate-500">Data terbagi per kategori civitas beserta jam masuk/keluar, keberadaan, dan detail.</p>
          </div>
          <input type="text" id="secCari" oninput="renderKeberadaan()" placeholder="Cari nama, NIM/NIP, plat, RFID..."
                 class="w-64 text-xs px-3.5 py-2 border border-slate-200 rounded-xl bg-slate-50">
        </div>

        <div class="px-4 py-2.5 rounded-xl bg-[#0d3b8e] text-white text-xs font-extrabold uppercase tracking-wider">
          Identitas Pengunjung
        </div>

        <div id="wrapEmpatBagian" class="space-y-5"></div>
      </section>

      <!-- MODAL DETAIL (NIM/NIP, DATA KENDARAAN, DATA RFID) -->
      <div id="detailModal" class="hidden fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
          <div class="bg-[#0d3b8e] px-5 py-4 text-white flex items-center justify-between">
            <div>
              <div class="text-[10px] font-bold uppercase tracking-widest text-blue-200">Detail Informasi</div>
              <h3 id="detailNama" class="text-base font-extrabold mt-0.5">-</h3>
            </div>
            <button type="button" onclick="tutupDetail()"
                    class="px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-xs font-bold cursor-pointer">
              Tutup
            </button>
          </div>
          <div id="detailBody" class="p-5 space-y-2.5 text-xs"></div>
        </div>
      </div>

      <!-- ========================================================= -->
      <!-- 2. PANEL ADMIN (KELOLA AKUN, CIVITAS, NONAKTIF, PERANGKAT)-->
      <!-- ========================================================= -->
      <section id="panel-admin-civitas" class="role-panel hidden bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-sm font-extrabold text-slate-900">Kelola Civitas &amp; Nonaktifkan Data</h2>
            <p class="text-[11px] text-slate-500">Akses: kelolaCivitas() dan nonaktifkanData() (ubah status aktif / nonaktif / blokir).</p>
          </div>
          <div class="flex flex-wrap gap-2">
            <select id="adminFilterPeran" onchange="renderAdminCivitas()"
                    class="text-xs px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 font-semibold">
              <option value="semua">Semua Peran</option>
              <option value="mahasiswa">Mahasiswa</option>
              <option value="dosen">Dosen</option>
              <option value="staf">Staf</option>
              <option value="tamu">Tamu</option>
            </select>
            <input type="text" id="adminCariCivitas" oninput="renderAdminCivitas()" placeholder="Cari nama, NIM/NIP, UID..."
                   class="w-60 text-xs px-3.5 py-2 border border-slate-200 rounded-xl bg-slate-50">
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-slate-200 text-[11px] font-bold text-slate-500 bg-slate-50/70">
                <th class="py-2.5 px-3">Nama</th>
                <th class="py-2.5 px-3">Kategori</th>
                <th class="py-2.5 px-3">NIM / NIP / QR</th>
                <th class="py-2.5 px-3">UID Kartu</th>
                <th class="py-2.5 px-3">Status</th>
                <th class="py-2.5 px-3 text-right">Tindakan</th>
              </tr>
            </thead>
            <tbody id="tbodyAdminCivitas" class="divide-y divide-slate-100"></tbody>
          </table>
        </div>
      </section>

      <section id="panel-admin-sistem" class="role-panel hidden grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm space-y-3">
          <div>
            <h2 class="text-sm font-extrabold text-slate-900">Kelola Akun Pengguna</h2>
            <p class="text-[11px] text-slate-500">Akses: kelolaAkun() untuk akun Petugas Keamanan, Admin, dan Koordinator.</p>
          </div>
          <div class="space-y-2 text-xs">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
              <div>
                <div class="font-bold">petugas01</div>
                <div class="text-[11px] text-slate-500">Hak Akses: Petugas Keamanan • Shift</div>
              </div>
              <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px]">AKTIF</span>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
              <div>
                <div class="font-bold">admin01</div>
                <div class="text-[11px] text-slate-500">Hak Akses: Admin Sistem</div>
              </div>
              <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 font-bold text-[10px]">ADMIN</span>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
              <div>
                <div class="font-bold">koor01</div>
                <div class="text-[11px] text-slate-500">Hak Akses: Koordinator Keamanan</div>
              </div>
              <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px]">KOORDINATOR</span>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm space-y-3">
          <div>
            <h2 class="text-sm font-extrabold text-slate-900">Pantau Perangkat Gerbang</h2>
            <p class="text-[11px] text-slate-500">Akses: pantauPerangkat() reader RFID, kamera QR, dan server lokal.</p>
          </div>
          <div class="space-y-2 text-xs">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
              <div>
                <div class="font-bold">Reader RFID Gerbang Utama</div>
                <div class="text-[11px] text-slate-500">Koneksi serial / simulasi tap kartu</div>
              </div>
              <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px]">TERHUBUNG</span>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
              <div>
                <div class="font-bold">Kamera Scanner QR (scan-qr.php)</div>
                <div class="text-[11px] text-slate-500">Verifikasi kode QR tamu</div>
              </div>
              <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px]">SIAP</span>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
              <div>
                <div class="font-bold">Database MySQL &amp; XAMPP</div>
                <div class="text-[11px] text-slate-500">Tabel orang &amp; log_akses</div>
              </div>
              <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px]">ONLINE</span>
            </div>
          </div>
        </div>
      </section>

      <!-- ========================================================= -->
      <!-- 3. PANEL KOORDINATOR KEAMANAN (DASHBOARD, LAPORAN, RIWAYAT)-->
      <!-- ========================================================= -->
      <section id="panel-koor-laporan" class="role-panel hidden bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-sm font-extrabold text-slate-900">Dashboard Ringkasan &amp; Unduh Laporan</h2>
            <p class="text-[11px] text-slate-500">Akses: lihatDashboard() dan unduhLaporan(format).</p>
          </div>
          <div class="flex flex-wrap items-center gap-2 text-xs">
            <select id="koorPeriode" class="px-3 py-1.5 border border-slate-200 rounded-xl bg-slate-50 font-bold">
              <option value="harian">Harian</option>
              <option value="bulanan">Bulanan</option>
              <option value="semua">Semua Data</option>
            </select>
            <input type="date" id="koorTanggal" value="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>"
                   class="px-2.5 py-1.5 border border-slate-200 rounded-xl bg-slate-50 font-mono">
            <button type="button" onclick="unduhLaporan('excel')"
                    class="px-3.5 py-1.5 rounded-xl font-bold bg-[#0d3b8e] hover:bg-[#092c6b] text-white cursor-pointer">
              unduhLaporan('excel')
            </button>
          </div>
        </div>
      </section>

      <section id="panel-koor-riwayat" class="role-panel hidden bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 class="text-sm font-extrabold text-slate-900">Riwayat Detail Log Akses</h2>
            <p class="text-[11px] text-slate-500">Akses: lihatRiwayatDetail() seluruh catatan masuk/keluar.</p>
          </div>
          <input type="text" id="koorCariLog" oninput="renderRiwayatDetail()" placeholder="Cari nama, arah, metode, plat, alasan..."
                 class="w-64 text-xs px-3.5 py-2 border border-slate-200 rounded-xl bg-slate-50">
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-slate-200 text-[11px] font-bold text-slate-500 bg-slate-50/70">
                <th class="py-2.5 px-3">Waktu</th>
                <th class="py-2.5 px-3">Nama</th>
                <th class="py-2.5 px-3">Kategori</th>
                <th class="py-2.5 px-3">Arah</th>
                <th class="py-2.5 px-3">Metode</th>
                <th class="py-2.5 px-3">Plat</th>
                <th class="py-2.5 px-3">Keterangan / Alasan</th>
              </tr>
            </thead>
            <tbody id="tbodyRiwayatDetail" class="divide-y divide-slate-100"></tbody>
          </table>
        </div>
      </section>

    </main>
  </div>

  <script>
    const state = {
      csrf: '',
      role: 'security',
      shift: 'Pagi (07:00 - 15:00)',
      nama: '-',
      kode: '-',
      orang: [],
      log: [],
      busy: false,
      posisiOverride: new Map()
    };

    const $ = (id) => document.getElementById(id);

    const roleConfig = {
      security: {
        label: 'Petugas Keamanan',
        title: 'Operasional Gerbang • Petugas Keamanan',
        sub: 'Shift aktif & pencatatan masuk, keluar, catatan manual, pencarian akses, serta pemantauan keberadaan.',
        menus: [
          { id: 'sec-akses', text: 'Catat Akses & Manual', panels: ['panel-security-akses'] },
          { id: 'sec-pantau', text: 'Cari & Pantau Keberadaan', panels: ['panel-security-pantau'] }
        ]
      },
      admin: {
        label: 'Admin Sistem',
        title: 'Administrasi Sistem • Admin',
        sub: 'Kelola akun, kelola data civitas, nonaktifkan data, dan pantau perangkat gerbang.',
        menus: [
          { id: 'adm-civitas', text: 'Kelola Civitas & Status', panels: ['panel-admin-civitas'] },
          { id: 'adm-sistem', text: 'Akun & Perangkat', panels: ['panel-admin-sistem'] }
        ]
      },
      koordinator: {
        label: 'Koordinator Keamanan',
        title: 'Pengawasan & Laporan • Koordinator Keamanan',
        sub: 'Lihat dashboard ringkasan, unduh laporan, dan tinjau riwayat detail akses.',
        menus: [
          { id: 'koor-lap', text: 'Dashboard & Unduh Laporan', panels: ['panel-koor-laporan'] },
          { id: 'koor-riw', text: 'Riwayat Detail', panels: ['panel-koor-riwayat'] }
        ]
      }
    };

    function esc(str) {
      return String(str ?? '').replace(/[&<>"']/g, (m) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
      }[m]));
    }

    function showToast(msg, ok = true) {
      const el = $('toast');
      el.textContent = msg;
      el.className = 'p-3 rounded-xl text-xs font-bold border ' + (ok
        ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
        : 'bg-rose-50 border-rose-200 text-rose-800');
      el.classList.remove('hidden');
      clearTimeout(showToast._t);
      showToast._t = setTimeout(() => el.classList.add('hidden'), 4500);
    }

    $('loginRole').addEventListener('change', (e) => {
      $('wrapShiftLogin').classList.toggle('hidden', e.target.value !== 'security');
    });

    function buildRoleUI() {
      const cfg = roleConfig[state.role] || roleConfig.security;
      $('badgeRole').textContent = cfg.label;
      $('pageTitle').textContent = cfg.title;
      $('pageSub').textContent = cfg.sub;
      $('petugasNama').textContent = state.nama;
      $('petugasKode').textContent = state.kode;
      $('infoShiftAktif').textContent = state.role === 'security' ? `Shift: ${state.shift}` : `Hak Akses: ${cfg.label}`;
      $('quickLinksSecurity').classList.toggle('hidden', state.role !== 'security');

      const nav = $('navMenu');
      nav.innerHTML = cfg.menus.map((m, idx) => `
        <button type="button" data-menu="${m.id}" onclick="selectRoleMenu('${m.id}')"
                class="role-menu-btn w-full flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-left cursor-pointer ${
                  idx === 0 ? 'bg-white/15 text-white' : 'text-blue-100/85 hover:bg-white/10'
                }">
          <span>${esc(m.text)}</span>
        </button>
      `).join('');

      if (cfg.menus.length) selectRoleMenu(cfg.menus[0].id);
    }

    function selectRoleMenu(menuId) {
      const cfg = roleConfig[state.role] || roleConfig.security;
      document.querySelectorAll('.role-panel').forEach((p) => p.classList.add('hidden'));
      document.querySelectorAll('.role-menu-btn').forEach((b) => {
        const active = b.dataset.menu === menuId;
        b.className = 'role-menu-btn w-full flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-left cursor-pointer ' +
          (active ? 'bg-white/15 text-white' : 'text-blue-100/85 hover:bg-white/10');
      });

      const found = cfg.menus.find((m) => m.id === menuId);
      if (found) {
        found.panels.forEach((pid) => $(pid)?.classList.remove('hidden'));
      }
    }

    async function api(action, method = 'GET', body = null) {
      const opts = { method, headers: {} };
      if (method === 'POST') {
        opts.headers['Content-Type'] = 'application/json';
        if (state.csrf) opts.headers['X-CSRF'] = state.csrf;
        opts.body = JSON.stringify(body ?? {});
      }
      const res = await fetch(`api.php?a=${encodeURIComponent(action)}`, opts);
      const data = await res.json().catch(() => ({ ok: false, err: 'Respon server tidak valid.' }));
      return { status: res.status, data };
    }

    $('loginForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      $('loginErr').classList.add('hidden');
      $('loginBtn').disabled = true;

      const u = $('loginUser').value.trim();
      const p = $('loginPass').value;
      const chosenRole = $('loginRole').value;
      const chosenShift = $('loginShift').value;

      const { data } = await api('login', 'POST', { u, p, role: chosenRole, shift: chosenShift });
      $('loginBtn').disabled = false;

      if (data && data.ok) {
        state.csrf = data.csrf || '';
        state.nama = data.nama || u;
        state.kode = data.kode || u.toUpperCase();
        state.role = ['security', 'admin', 'koordinator'].includes(String(data.role || '').toLowerCase())
          ? String(data.role).toLowerCase()
          : chosenRole;
        state.shift = data.shift || chosenShift;
      } else {
        state.nama = u || chosenRole;
        state.kode = chosenRole.toUpperCase();
        state.role = chosenRole;
        state.shift = chosenShift;
      }

      $('loginModal').classList.add('hidden');
      $('appShell').classList.remove('hidden');
      buildRoleUI();
      await muatData(true);
    });

    async function logout() {
      await api('logout', 'POST');
      state.csrf = '';
      $('appShell').classList.add('hidden');
      $('loginModal').classList.remove('hidden');
    }

    async function muatData(manual = false) {
      if (state.busy) return;
      state.busy = true;
      const btn = $('btnRefresh');
      if (manual && btn) {
        btn.disabled = true;
        btn.textContent = 'Memuat...';
      }

      const { data } = await api('data');

      if (manual && btn) {
        btn.disabled = false;
        btn.textContent = '+ Refresh Data';
      }
      state.busy = false;

      if (data && data.ok) {
        if (data.csrf) state.csrf = data.csrf;
        state.orang = Array.isArray(data.orang) ? data.orang : [];
        state.log = Array.isArray(data.log) ? data.log : [];
        state.posisiOverride.clear();
      }
      renderAll();
    }

    function mapPosisi() {
      const sorted = [...state.log].sort((a, b) => Number(a.lid || 0) - Number(b.lid || 0) || Number(a.t || 0) - Number(b.t || 0));
      const map = new Map();
      for (const l of sorted) {
        const dir = String(l.dir || l.arah || '').toLowerCase();
        if (dir === 'masuk' || dir === 'keluar') map.set(l.k, dir);
      }
      for (const o of state.orang) {
        if (!map.has(o.k) && o.cat === 'tamu' && Number(o.pend ?? 0) === 0) {
          map.set(o.k, 'masuk');
        }
      }
      for (const [k, dir] of state.posisiOverride.entries()) {
        map.set(k, dir);
      }
      return map;
    }

    function renderAll() {
      const civitas = state.orang.filter((o) => o.cat !== 'tamu');
      const lastDir = mapPosisi();

      const diDalam = state.orang.filter((o) => lastDir.get(o.k) === 'masuk').length;
      const nonaktif = state.orang.filter((o) => o.ks && String(o.ks).toLowerCase() !== 'aktif').length;

      $('mTotalCivitas').textContent = civitas.length;
      $('mCivitasMasuk').textContent = diDalam;
      $('mTotalLog').textContent = state.log.length;
      $('mKartuMasalah').textContent = nonaktif;

      renderSelectOrang();
      renderKeberadaan();
      renderAdminCivitas();
      renderRiwayatDetail();
    }

    function renderSelectOrang() {
      const sel = $('secPilihOrang');
      if (!sel) return;
      const prev = sel.value;
      sel.innerHTML = '<option value="">-- Pilih civitas / tamu --</option>' + state.orang.map((o) => {
        const tag = o.cat === 'tamu' ? `Tamu • ${o.qr || '-'}` : `${o.id || '-'} • ${o.cat || '-'}`;
        return `<option value="${esc(o.k)}">${esc(o.n)} (${esc(tag)})</option>`;
      }).join('');
      if (prev) sel.value = prev;
    }

    async function kirimLogAkses(k, dir, met, plat = '', al = '') {
      const orangObj = state.orang.find((o) => String(o.k) === String(k));
      const baseAlasan = al && al.trim().length >= 5 ? al.trim() : `Update posisi ${dir}`;
      const ketFinal = state.role === 'security' ? `[Shift: ${state.shift}] ${baseAlasan}` : baseAlasan;

      const payload = {
        k,
        dir,
        met,
        plat,
        al: ketFinal,
        alasan: ketFinal,
        orang_id: orangObj?.oid ?? orangObj?.id ?? null,
        uid: orangObj?.uid ?? '',
        qr: orangObj?.qr ?? ''
      };

      const { data } = await api('log', 'POST', payload);
      state.posisiOverride.set(k, dir);

      if (data && data.ok) {
        showToast(data.msg || `Berhasil mencatat akses ${dir.toUpperCase()}.`, true);
        await muatData(false);
      } else {
        renderAll();
        showToast(data?.err || 'Gagal menyimpan log ke server.', false);
      }
    }

    async function aksiPosisi(k, dir) {
      const orangObj = state.orang.find((o) => String(o.k) === String(k));
      const plat = orangObj?.veh || '';
      await kirimLogAkses(k, dir, 'manual', plat, `Update status ${dir}`);
    }

    async function catatAksesMasuk() {
      const k = $('secPilihOrang')?.value || '';
      if (!k) return showToast('Pilih orang terlebih dahulu.', false);
      await kirimLogAkses(k, 'masuk', 'rfid', $('secPlat')?.value.trim().toUpperCase() || '', 'Catat akses masuk');
    }

    async function catatAksesKeluar() {
      const k = $('secPilihOrang')?.value || '';
      if (!k) return showToast('Pilih orang terlebih dahulu.', false);
      await kirimLogAkses(k, 'keluar', 'rfid', $('secPlat')?.value.trim().toUpperCase() || '', 'Catat akses keluar');
    }

    async function catatManual() {
      const k = $('secPilihOrang')?.value || '';
      const dir = $('secManualArah')?.value || 'masuk';
      const alasan = $('secManualAlasan')?.value.trim() || '';
      if (!k) return showToast('Pilih orang terlebih dahulu.', false);
      if (alasan.length < 5) return showToast('Isi alasan catatan manual minimal 5 karakter.', false);
      await kirimLogAkses(k, dir, 'manual', $('secPlat')?.value.trim().toUpperCase() || '', alasan);
      $('secManualAlasan').value = '';
    }

    function formatJamLog(val) {
      if (!val) return '-';
      const num = Number(val);
      const d = Number.isFinite(num) && num > 0 ? new Date(num) : new Date(String(val).replace(' ', 'T'));
      if (Number.isNaN(d.getTime())) return String(val);
      return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
    }

    function getRiwayatWaktu(orangKey) {
  const logs = state.log
    .filter((l) => String(l.k) === String(orangKey))
    .sort((a, b) => (Number(a.t || 0) - Number(b.t || 0)) || (Number(a.lid || 0) - Number(b.lid || 0)));

  let lastMasuk = '';
  let lastKeluar = '';
  let lastDir = '';

  for (const l of logs) {
    const dir = String(l.dir || l.arah || '').toLowerCase();
    const w = l.t || l.waktu || l.created_at || '';
    if (dir === 'masuk') {
      lastMasuk = w;
      lastDir = 'masuk';
    } else if (dir === 'keluar') {
      lastKeluar = w;
      lastDir = 'keluar';
    }
  }

  if (!lastDir && state.posisiOverride.has(orangKey)) {
    lastDir = state.posisiOverride.get(orangKey);
  }

  return {
    dir: lastDir || 'keluar',
    jamMasuk: lastMasuk ? formatJamLog(lastMasuk) : '-',
    jamKeluar: lastKeluar ? formatJamLog(lastKeluar) : '-'
  };
}

    function bukaDetail(k) {
      const o = state.orang.find((item) => String(item.k) === String(k));
      if (!o) return;

      const isTamu = String(o.cat || '').toLowerCase() === 'tamu';
      $('detailNama').textContent = o.n || '-';

      if (isTamu) {
        const tujuanGabung = [o.tuj, o.dit].filter(Boolean).join(' → ') || '-';
        $('detailBody').innerHTML = `
          <div class="grid grid-cols-3 gap-2 py-2 border-b border-slate-100">
            <span class="text-slate-500 font-semibold">Kode QR</span>
            <span class="col-span-2 font-mono font-bold text-[#0d3b8e]">${esc(o.qr || '-')}</span>
          </div>
          <div class="grid grid-cols-3 gap-2 py-2 border-b border-slate-100">
            <span class="text-slate-500 font-semibold">Instansi / Unit</span>
            <span class="col-span-2 font-semibold text-slate-900">${esc(o.unit || '-')}</span>
          </div>
          <div class="grid grid-cols-3 gap-2 py-2 border-b border-slate-100">
            <span class="text-slate-500 font-semibold">Keperluan / Tujuan</span>
            <span class="col-span-2 font-semibold text-slate-900">${esc(tujuanGabung)}</span>
          </div>
          <div class="grid grid-cols-3 gap-2 py-2 border-b border-slate-100">
            <span class="text-slate-500 font-semibold">No. HP</span>
            <span class="col-span-2 font-mono font-semibold text-slate-900">${esc(o.hp || '-')}</span>
          </div>
          <div class="grid grid-cols-3 gap-2 py-2">
            <span class="text-slate-500 font-semibold">Kendaraan</span>
            <span class="col-span-2 font-mono font-bold text-slate-900">${esc(o.veh || '-')}</span>
          </div>
        `;
      } else {
        const labelId = String(o.cat || '').toLowerCase() === 'dosen' ? 'NIP' : 'NIM / NIP';
        $('detailBody').innerHTML = `
          <div class="grid grid-cols-3 gap-2 py-2 border-b border-slate-100">
            <span class="text-slate-500 font-semibold">${esc(labelId)}</span>
            <span class="col-span-2 font-mono font-bold text-slate-900">${esc(o.id || '-')}</span>
          </div>
          <div class="grid grid-cols-3 gap-2 py-2 border-b border-slate-100">
            <span class="text-slate-500 font-semibold">Data Kendaraan</span>
            <span class="col-span-2 font-mono font-bold text-slate-900">${esc(o.veh || '-')}</span>
          </div>
          <div class="grid grid-cols-3 gap-2 py-2">
            <span class="text-slate-500 font-semibold">Data RFID</span>
            <span class="col-span-2 font-mono font-bold text-blue-800">${esc(o.uid || '-')}</span>
          </div>
        `;
      }

      $('detailModal').classList.remove('hidden');
    }

    function tutupDetail() {
      $('detailModal').classList.add('hidden');
    }

    function renderKeberadaan() {
      const container = $('wrapEmpatBagian');
      if (!container) return;

      const q = ($('secCari')?.value || '').trim().toLowerCase();
      const kelompok = [
        { key: 'mahasiswa', judul: 'Mahasiswa' },
        { key: 'dosen', judul: 'Dosen' },
        { key: 'tamu', judul: 'Tamu' },
        { key: 'staf', judul: 'Staf' }
      ];

      container.innerHTML = kelompok.map((bag) => {
        const rows = state.orang.filter((o) => {
          const cat = String(o.cat || '').toLowerCase();
          if (cat !== bag.key) return false;
          if (q) {
            const hay = [o.n, o.id, o.qr, o.uid, o.veh, o.unit].join(' ').toLowerCase();
            if (!hay.includes(q)) return false;
          }
          return true;
        });

        const bodyHtml = rows.length
          ? rows.map((o) => {
              const info = getRiwayatWaktu(o.k);
              const diKampus = info.dir === 'masuk';

              const statusBadge = diKampus
                ? '<span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700">Di Kampus</span>'
                : '<span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-600">Di Luar</span>';

              return `
                <tr class="hover:bg-slate-50/80">
                  <td class="py-2.5 px-3 font-bold text-slate-900">${esc(o.n)}</td>
                  <td class="py-2.5 px-3 font-mono text-[11px] text-slate-700">${esc(info.jamMasuk)}</td>
                  <td class="py-2.5 px-3 font-mono text-[11px] text-slate-700">${esc(info.jamKeluar)}</td>
                  <td class="py-2.5 px-3">${statusBadge}</td>
                  <td class="py-2.5 px-3 text-right space-x-1 whitespace-nowrap">
                    <button type="button" onclick="aksiPosisi('${esc(o.k)}', 'masuk')"
                            class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer">Masuk</button>
                    <button type="button" onclick="aksiPosisi('${esc(o.k)}', 'keluar')"
                            class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-rose-600 hover:bg-rose-700 text-white cursor-pointer">Keluar</button>
                    <button type="button" onclick="bukaDetail('${esc(o.k)}')"
                            class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-[#0d3b8e] hover:bg-[#092c6b] text-white cursor-pointer">Detail</button>
                  </td>
                </tr>
              `;
            }).join('')
          : '<tr><td colspan="5" class="py-4 text-center text-slate-400">Belum ada data pada bagian ini.</td></tr>';

        return `
          <div class="rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-4 py-2 bg-slate-100 border-b border-slate-200 flex items-center justify-between">
              <span class="text-xs font-extrabold text-[#0d3b8e] uppercase">${esc(bag.judul)}</span>
              <span class="text-[11px] font-semibold text-slate-500">${rows.length} orang</span>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse text-xs">
                <thead>
                  <tr class="border-b border-slate-200 text-[11px] font-bold text-slate-500 bg-slate-50/70">
                    <th class="py-2 px-3">Nama</th>
                    <th class="py-2 px-3">Jam Masuk</th>
                    <th class="py-2 px-3">Jam Keluar</th>
                    <th class="py-2 px-3">Keberadaan</th>
                    <th class="py-2 px-3 text-right">Aksi &amp; Detail</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">${bodyHtml}</tbody>
              </table>
            </div>
          </div>
        `;
      }).join('');
    }

    async function nonaktifkanData(k, status) {
      const { data } = await api('set_status', 'POST', { k, status });
      if (data && data.ok) {
        showToast(`Status data diubah menjadi ${status.toUpperCase()}.`, true);
        await muatData(false);
      } else {
        showToast(data?.err || 'Gagal mengubah status data.', false);
      }
    }

    function renderAdminCivitas() {
      const tbody = $('tbodyAdminCivitas');
      if (!tbody) return;
      const peran = $('adminFilterPeran')?.value || 'semua';
      const q = ($('adminCariCivitas')?.value || '').trim().toLowerCase();

      const rows = state.orang.filter((o) => {
        if (peran !== 'semua' && o.cat !== peran) return false;
        if (q) {
          const hay = [o.n, o.id, o.qr, o.uid, o.cat].join(' ').toLowerCase();
          if (!hay.includes(q)) return false;
        }
        return true;
      });

      if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="py-5 text-center text-slate-400">Tidak ada data.</td></tr>';
        return;
      }

      tbody.innerHTML = rows.map((o) => {
        const st = String(o.ks || 'aktif').toLowerCase();
        return `
          <tr class="hover:bg-slate-50/80">
            <td class="py-2.5 px-3 font-bold text-slate-900">${esc(o.n)}</td>
            <td class="py-2.5 px-3 capitalize text-slate-500">${esc(o.cat || '-')}</td>
            <td class="py-2.5 px-3 font-mono text-[11px]">${esc(o.id || o.qr || '-')}</td>
            <td class="py-2.5 px-3 font-mono text-[11px] text-blue-800">${esc(o.uid || '-')}</td>
            <td class="py-2.5 px-3 uppercase font-bold text-[10px]">${esc(st)}</td>
            <td class="py-2.5 px-3 text-right space-x-1">
              <button type="button" onclick="nonaktifkanData('${esc(o.k)}', 'aktif')"
                      class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-emerald-600 text-white cursor-pointer">Aktifkan</button>
              <button type="button" onclick="nonaktifkanData('${esc(o.k)}', 'nonaktif')"
                      class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-rose-600 text-white cursor-pointer">Nonaktifkan</button>
            </td>
          </tr>
        `;
      }).join('');
    }

    function unduhLaporan(format) {
      const periode = $('koorPeriode')?.value || 'harian';
      const tgl = $('koorTanggal')?.value || '';
      const params = new URLSearchParams({ periode, format });
      if (tgl) params.set('tanggal', tgl);
      window.location.href = `export-rekap.php?${params.toString()}`;
    }

    function renderRiwayatDetail() {
      const tbody = $('tbodyRiwayatDetail');
      if (!tbody) return;
      const orangMap = new Map(state.orang.map((o) => [o.k, o]));
      const q = ($('koorCariLog')?.value || '').trim().toLowerCase();

      const rows = [...state.log].reverse().filter((l) => {
        if (!q) return true;
        const o = orangMap.get(l.k);
        return [o?.n, o?.cat, l.dir, l.met, l.veh, l.al].join(' ').toLowerCase().includes(q);
      });

      if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="7" class="py-5 text-center text-slate-400">Belum ada riwayat detail.</td></tr>';
        return;
      }

      tbody.innerHTML = rows.map((l) => {
        const o = orangMap.get(l.k);
        const waktu = new Date(Number(l.t)).toLocaleString('id-ID');
        return `
          <tr class="hover:bg-slate-50/80">
            <td class="py-2.5 px-3 font-mono text-[11px] text-slate-500">${esc(waktu)}</td>
            <td class="py-2.5 px-3 font-bold text-slate-900">${esc(o?.n || l.k)}</td>
            <td class="py-2.5 px-3 capitalize text-slate-500">${esc(o?.cat || '-')}</td>
            <td class="py-2.5 px-3 uppercase font-bold text-[10px]">${esc(l.dir || '-')}</td>
            <td class="py-2.5 px-3 uppercase font-mono text-[11px]">${esc(l.met || '-')}</td>
            <td class="py-2.5 px-3 font-mono text-[11px]">${esc(l.veh || '-')}</td>
            <td class="py-2.5 px-3 text-slate-600">${esc(l.al || '-')}</td>
          </tr>
        `;
      }).join('');
    }

    setInterval(() => {
      if ($('jamLive')) {
        $('jamLive').textContent = new Date().toLocaleTimeString('id-ID', { hour12: false });
      }
    }, 1000);
  </script>
</body>
</html>