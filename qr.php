<?php
/**
 * index.php — QR com token efêmero (IIS/Windows, simples)
 * v2025-09-18 — Levi Saraiva (enxuto, comentado, sem libs)
 *
 * Rotas:
 *  - ?a=page   (padrão) → página com QR (busca token via fetch)
 *  - ?a=token           → emite JSON {ok,url,ttl}
 *  - ?a=go&token=...    → valida e redireciona ao destino final
 *  - ?a=health          → diagnóstico rápido
 */

declare(strict_types=1);
date_default_timezone_set('America/Manaus');

/* =========================
   CONFIG (edite aqui)
   ========================= */
const TARGET_URL   = 'https://dashboard.ivelsupport.com.br/dashboard/engeman/'; // destino real
const TTL_SECONDS  = 45;               // validade do token
const ONE_TIME_USE = true;             // marcar uso único?
const SECRET_HEX   = '9e2bc2c5b0b44a5e8a19b060d7b0d2f7c6a4b3d2e1f0a9b8c7d6e5f4a3b2c1d0'; // troque!
const STORE_DIR    = __DIR__ . DIRECTORY_SEPARATOR . 'tokens'; // pasta local para uso único

/* =========================
   HELPERS
   ========================= */
function b64u(string $bin): string { return rtrim(strtr(base64_encode($bin), '+/', '-_'), '='); }
function b64ud(string $txt): string {
  $txt = strtr($txt, '-_', '+/'); return base64_decode($txt . str_repeat('=', (4 - strlen($txt) % 4) % 4));
}
function hmac_data(string $data): string {
  $key = hex2bin(SECRET_HEX);
  if ($key === false) { http_response_code(500); exit('SECRET_HEX inválido'); }
  return b64u(hash_hmac('sha256', $data, $key, true));
}
function json_out(array $data, int $code=200): void {
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
  http_response_code($code);
  echo json_encode($data, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
  exit;
}
function ensure_store(): void {
  if (!ONE_TIME_USE) return;
  if (!is_dir(STORE_DIR)) @mkdir(STORE_DIR, 0775, true);
  if (!is_dir(STORE_DIR) || !is_writable(STORE_DIR)) {
    json_out(['ok'=>false,'error'=>'STORE_DIR sem escrita','dir'=>STORE_DIR], 500);
  }
}
function base_url(): string {
  $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
  $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
  $path   = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\');
  return $scheme . '://' . $host . ($path ? $path : '');
}
function issue_token(int $ttl=TTL_SECONDS): string {
  $hdr = ['alg'=>'HS256','typ'=>'JWT'];
  $nonce = bin2hex(random_bytes(16));            // 128 bits
  $pld = ['exp'=>time()+$ttl, 'n'=>$nonce];      // payload mínimo

  $h = b64u(json_encode($hdr));
  $p = b64u(json_encode($pld, JSON_UNESCAPED_SLASHES));
  $s = hmac_data("$h.$p");
  return "$h.$p.$s";
}
function verify_token(string $tok): array {
  $parts = explode('.', $tok);
  if (count($parts)!==3) return ['ok'=>false,'err'=>'formato'];
  [$h,$p,$s] = $parts;
  if (!hash_equals(hmac_data("$h.$p"), $s)) return ['ok'=>false,'err'=>'assinatura'];

  $pld = json_decode(b64ud($p), true);
  if (!is_array($pld) || !isset($pld['exp'],$pld['n'])) return ['ok'=>false,'err'=>'payload'];
  if (time() > (int)$pld['exp']) return ['ok'=>false,'err'=>'expirado'];

  if (ONE_TIME_USE) {
    ensure_store();
    $flag = STORE_DIR . DIRECTORY_SEPARATOR . 'used_' . $pld['n'] . '.txt';
    if (is_file($flag)) return ['ok'=>false,'err'=>'reuso'];
    @file_put_contents($flag, (string)time());
  }
  return ['ok'=>true,'pld'=>$pld];
}

/* =========================
   ROUTER
   ========================= */
$a = $_GET['a'] ?? 'page';

if ($a === 'token') {
  $token = issue_token();
  $go = base_url() . '/index.php?a=go&token=' . rawurlencode($token);
  json_out(['ok'=>true,'url'=>$go,'ttl'=>TTL_SECONDS,'one_time'=>ONE_TIME_USE]);
}

if ($a === 'go') {
  $token = $_GET['token'] ?? '';
  $v = verify_token($token);
  if (!$v['ok']) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Acesso negado: " . $v['err'];
    exit;
  }
  header('Cache-Control: no-store');
  header('Location: ' . TARGET_URL);
  exit;
}

if ($a === 'health') {
  json_out([
    'ok'=>true,
    'php'=>PHP_VERSION,
    'time'=>date('c'),
    'target'=>TARGET_URL,
    'ttl'=>TTL_SECONDS,
    'one_time'=>ONE_TIME_USE,
    'store'=>STORE_DIR,
    'store_ok'=> ONE_TIME_USE ? (is_dir(STORE_DIR) && is_writable(STORE_DIR)) : true,
  ]);
}

/* =========================
   PAGE (default)
   ========================= */
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>QR — Abrir OS (protegido)</title>
<meta name="color-scheme" content="light dark">
<style>
  :root{
    --bg:#0b1220; --ink:#e8f0ff; --muted:#b8c2d6; --accent:#60a5fa;
    --pad: clamp(12px, 4vmin, 32px);
    --gap: clamp(16px, 4vmin, 48px);
    --qr-pad: clamp(6px, 1.5vmin, 12px);
    --qr-radius: 16px;
    --qr-shadow: 0 14px 40px #000a, inset 0 0 0 1px #0002;
  }
  *{box-sizing:border-box}
  html,body{height:100%}
  body{
    margin:0; background:var(--bg); color:var(--ink);
    font:16px/1.45 system-ui,Segoe UI,Roboto,Arial;
    display:grid; place-items:center;
  }
  .wrap{ width:min(1200px, 100vw); padding:var(--pad); }
  .content{
    display:grid; align-items:center; gap:var(--gap);
    grid-template-columns: minmax(240px, 60vmin) 1fr;
  }
  @media (max-width:820px){ .content{ grid-template-columns:1fr; } }
  .qr-box{
    background:#fff; border-radius:var(--qr-radius); padding:var(--qr-pad);
    box-shadow:var(--qr-shadow); width:100%; aspect-ratio:1/1;
    display:grid; place-items:center; cursor:pointer; transition:transform .2s;
  }
  .qr-box:hover{ transform: scale(1.02); }
  #qr, #qr>*{ width:100% !important; height:100% !important; }
  .text{ text-align:left; max-width:60ch; }
  .title{
    margin:0 0 .2em 0; font-weight:900; letter-spacing:.06em; text-transform:uppercase;
    font-size:clamp(20px, 4.6vmin, 40px); text-shadow:0 2px 8px #0008;
  }
  .title .accent{ color:var(--accent); }
  .desc{ margin:.3em 0 0 0; font-weight:700; font-size:clamp(15px, 2.8vmin, 22px); color:var(--muted); }
  .pill{display:inline-block;margin-top:8px;padding:6px 10px;border:1px solid #ffffff33;border-radius:999px;font-size:12px;color:#b7c7ff;opacity:.9}
</style>
</head>
<body>
  <main class="wrap" role="main" aria-label="QR com token efêmero">
    <section class="content">
      <div class="qr-box" id="qrBox" title="Clique para abrir">
        <div id="qr" role="img" aria-label="QR"></div>
      </div>
      <div class="text">
        <h1 class="title"><span class="accent">Escaneie</span> para abrir a S.S</h1>
        <p class="desc">Link protegido por token efêmero (<span id="ttl">--</span>s<?= ONE_TIME_USE?', uso único':'' ?>). Compartilhar o link não funciona após expirar ou ser usado.</p>
        <span class="pill">Dica: você também pode clicar no QR</span>
      </div>
    </section>
  </main>

  <!-- QRCode JS (CDN leve). Caso falhe, cai no fallback de imagem -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <script>
    const ttlSpan = document.getElementById('ttl');
    let goUrl = null, ttl = <?= (int)TTL_SECONDS ?>;

    // Atualiza contador simples de TTL na interface
    function tickTTL(){
      ttlSpan.textContent = ttl;
      const iv = setInterval(() => {
        ttl--;
        ttlSpan.textContent = Math.max(ttl, 0);
        if (ttl <= 0) clearInterval(iv);
      }, 1000);
    }

    // Gera/pega a URL protegida no servidor
    async function fetchProtectedUrl(){
      const res = await fetch('index.php?a=token', { cache:'no-store' });
      const j = await res.json();
      if (!j.ok) throw new Error('Falha ao obter token');
      goUrl = j.url;
      ttl   = j.ttl ?? ttl;
      tickTTL();
      return goUrl;
    }

    function calcSize(){
      const el = document.getElementById('qr');
      const w = Math.floor(el.getBoundingClientRect().width || 300);
      return Math.max(180, Math.min(1024, w));
    }

    async function renderQR(){
      const el = document.getElementById('qr');
      el.innerHTML = '';
      const url = await fetchProtectedUrl();
      const size = calcSize();

      if (typeof QRCode === 'function'){
        new QRCode(el, { text: url, width: size, height: size, correctLevel: QRCode.CorrectLevel.M });
      } else {
        el.innerHTML = `<img alt="QR" width="${size}" height="${size}"
          src="https://api.qrserver.com/v1/create-qr-code/?size=${size}x${size}&data=${encodeURIComponent(url)}">`;
      }
    }

    // Clique no QR também redireciona
    document.getElementById('qrBox').addEventListener('click', () => {
      if (goUrl) window.location.href = goUrl;
    });

    // Debounce de resize
    let t; addEventListener('resize', () => { clearTimeout(t); t=setTimeout(renderQR,120); });
    addEventListener('orientationchange', () => { clearTimeout(t); t=setTimeout(renderQR,120); });

    // Inicia
    addEventListener('load', renderQR);
  </script>
</body>
</html>
