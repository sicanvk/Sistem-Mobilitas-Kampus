<?php
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Scan QR Pendaftaran Tamu - GateSmart</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background-color: #f3f5f9;
    }
  </style>
</head>
<body class="min-h-screen text-slate-800 flex items-center justify-center p-4">
  <div class="w-full max-w-sm bg-white rounded-2xl shadow-xl border border-slate-200/90 overflow-hidden text-center">
    <div class="bg-gradient-to-br from-[#0d3b8e] via-[#0d3b8e] to-[#08255a] px-6 py-6 text-white">
      <div class="inline-block px-3 py-1 rounded-full bg-white/15 border border-white/15 text-[10px] font-bold uppercase tracking-widest text-blue-100">
        Pos Gerbang Masuk
      </div>
      <h1 class="text-lg font-extrabold mt-2.5 tracking-tight">Scan QR Pendaftaran Tamu</h1>
      <p class="text-xs text-blue-100/85 mt-1 leading-relaxed">
        Arahkan kamera HP ke QR Code ini untuk langsung mengisi formulir.
      </p>
    </div>

    <div class="p-6 flex flex-col items-center space-y-4">
      <div class="p-3.5 bg-[#f8fafc] rounded-2xl border border-slate-200">
        <div id="qrcode" class="flex items-center justify-center"></div>
      </div>

      <div class="space-y-1">
        <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#0d3b8e]">
          Khusus Tamu Tanpa RFID
        </div>
        <a id="linkFormTamu" href="form-tamu.php"
           class="block text-[11px] font-mono text-slate-500 hover:text-[#0d3b8e] break-all underline">
          form-tamu.php
        </a>
      </div>
    </div>
  </div>

  <script>
    const ngrokBase = 'https://designing-starring-reabsorb.ngrok-free.dev/sistem-parkir/';
    const targetUrl = new URL('form-tamu.php', ngrokBase).href;

    const linkEl = document.getElementById('linkFormTamu');
    linkEl.href = targetUrl;
    linkEl.textContent = targetUrl;

    new QRCode(document.getElementById('qrcode'), {
      text: targetUrl,
      width: 210,
      height: 210,
      colorDark: '#0f172a',
      colorLight: '#f8fafc',
      correctLevel: QRCode.CorrectLevel.M
    });
  </script>
</body>
</html>