<?php
declare(strict_types=1);
date_default_timezone_set('America/Manaus');

/*
|--------------------------------------------------------------------------
| CONFIGURAÇÃO DA VALIDAÇÃO
|--------------------------------------------------------------------------
| true  = solicita CPF/matrícula antes de acessar
| false = ao ler o QR Code já vai direto para a página do refeitório
*/
$solicitarValidacao = false;

/*
|--------------------------------------------------------------------------
| TIPO DE VALIDAÇÃO
|--------------------------------------------------------------------------
| 'ambos'     = aceita CPF ou matrícula
| 'cpf'       = aceita somente CPF
| 'matricula' = aceita somente matrícula
*/
$tipoValidacao = 'ambos';

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$path   = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\');

$basePath = $path ? $path : '';
$scanMode = isset($_GET['scan']);

/*
|--------------------------------------------------------------------------
| DESTINO FINAL
|--------------------------------------------------------------------------
*/
$destinoFinal = 'https://dashboard.ivelsupport.com.br/dashboard/refeitorio/index_vertical.html';

$tipoValidacao = in_array($tipoValidacao, ['ambos', 'cpf', 'matricula'], true)
    ? $tipoValidacao
    : 'ambos';

$textoDocumento = match ($tipoValidacao) {
    'cpf'       => 'CPF',
    'matricula' => 'matrícula',
    default     => 'matrícula ou CPF'
};

$placeholderDocumento = match ($tipoValidacao) {
    'cpf'       => 'Ex: 000.000.000-00',
    'matricula' => 'Ex: 123456',
    default     => 'Ex: 123456 ou 000.000.000-00'
};

/*
|--------------------------------------------------------------------------
| URL DO QR CODE
|--------------------------------------------------------------------------
| Se validação estiver desativada, o QR aponta direto para o destino final.
| Se estiver ativada, o QR aponta para a própria página em modo scan.
*/
$scanUrl = $solicitarValidacao
    ? ($scheme . '://' . $host . $basePath . '/qrcode.php?scan=1')
    : $destinoFinal;
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>QR — VV Refeições</title>
<style>
:root{
  --bg:#f8fafc;
  --ink:#0f172a;
  --muted:#64748b;
  --accent:#2563eb;
  --accent-light:#3b82f6;
  --accent-soft:#dbeafe;
  --success:#16a34a;
  --success-soft:#dcfce7;
  --error:#ef4444;
  --error-soft:#fee2e2;
  --white:#ffffff;
  --shadow-sm:0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
  --shadow-md:0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
  --shadow-lg:0 25px 50px -12px rgb(0 0 0 / 0.25);
  --radius-sm:12px;
  --radius-md:16px;
  --radius-lg:24px;
  --transition:all 0.2s ease;
}

*{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%}

body{
  background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);
  font:16px/1.5 'Inter',system-ui,-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;
  display:flex;
  align-items:center;
  justify-content:center;
  min-height:100vh;
  padding:20px;
}

.card{
  max-width:1200px;
  width:100%;
  background:rgba(255,255,255,0.95);
  backdrop-filter:blur(10px);
  border-radius:var(--radius-lg);
  box-shadow:var(--shadow-lg);
  overflow:hidden;
  padding:clamp(24px,5vw,48px);
  position:relative;
}

.card::before{
  content:'';
  position:absolute;
  top:0;
  left:0;
  right:0;
  height:4px;
  background:linear-gradient(90deg,var(--accent),var(--accent-light));
}

.card-logo{
  position:absolute;
  top:30px;
  right:24px;
  z-index:10;
  background:rgba(255,255,255,0.95);
  backdrop-filter:blur(8px);
  padding:12px 24px;
  border-radius:100px;
  box-shadow:var(--shadow-md);
  border:1px solid rgba(255,255,255,0.5);
  transition:var(--transition);
}

.card-logo:hover{
  transform:scale(1.05);
  box-shadow:var(--shadow-lg);
}

.card-logo img{
  height:65px;
  width:auto;
  display:block;
}

.content{
  display:grid;
  grid-template-columns:1fr 1fr;
  gap:clamp(24px,5vw,60px);
  align-items:center;
  margin-top:50px;
}

@media (max-width:992px){
  .card-logo{
    top:16px;
    right:20px;
    padding:10px 20px;
  }

  .card-logo img{
    height:55px;
  }

  .content{
    margin-top:60px;
  }
}

@media (max-width:768px){
  .content{
    grid-template-columns:1fr;
    margin-top:70px;
  }

  .card-logo{
    top:12px;
    right:16px;
    padding:8px 16px;
  }

  .card-logo img{
    height:45px;
  }

  body{
    padding:16px;
  }
}

@media (max-width:480px){
  .card-logo{
    top:10px;
    right:12px;
    padding:6px 14px;
  }

  .card-logo img{
    height:38px;
  }

  .content{
    margin-top:60px;
  }
}

.qr-section{
  background:linear-gradient(145deg,var(--white),#f8fafc);
  border-radius:var(--radius-lg);
  padding:clamp(16px,4vw,32px);
  box-shadow:var(--shadow-md);
  text-align:center;
}

.qr-box{
  background:var(--white);
  border-radius:var(--radius-md);
  padding:clamp(8px,2vw,16px);
  box-shadow:var(--shadow-sm);
  width:100%;
  aspect-ratio:1/1;
  display:grid;
  place-items:center;
  cursor:pointer;
  transition:var(--transition);
  border:2px solid transparent;
}

.qr-box:hover{
  transform:scale(1.02);
  border-color:var(--accent-light);
  box-shadow:var(--shadow-md);
}

#qr,#qr>*{
  width:100%!important;
  height:100%!important;
}

.qr-caption{
  margin-top:16px;
  color:var(--muted);
  font-size:14px;
  display:flex;
  align-items:center;
  justify-content:center;
  gap:8px;
}

.qr-caption i{
  font-size:18px;
  color:var(--accent);
}

.text-section{
  display:flex;
  flex-direction:column;
  gap:24px;
}

.badge{
  background:var(--accent-soft);
  color:var(--accent);
  padding:8px 16px;
  border-radius:100px;
  font-size:14px;
  font-weight:600;
  display:inline-flex;
  align-items:center;
  gap:8px;
  width:fit-content;
}

.title{
  font-size:clamp(28px,5vw,42px);
  font-weight:800;
  line-height:1.2;
  color:var(--ink);
  margin:0;
}

.title .highlight{
  background:linear-gradient(135deg,var(--accent),var(--accent-light));
  -webkit-background-clip:text;
  -webkit-text-fill-color:transparent;
  background-clip:text;
}

.anonymous-box{
  background:var(--white);
  border-radius:var(--radius-md);
  padding:24px;
  box-shadow:var(--shadow-sm);
  border-left:4px solid var(--accent);
}

.anonymous-box h3{
  color:var(--ink);
  font-size:20px;
  font-weight:700;
  margin-bottom:12px;
  display:flex;
  align-items:center;
  gap:8px;
}

.anonymous-box p{
  color:var(--muted);
  margin-bottom:8px;
  font-size:15px;
}

.features{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(140px,1fr));
  gap:12px;
  margin-top:8px;
}

.feature{
  display:flex;
  align-items:center;
  gap:8px;
  color:var(--muted);
  font-size:14px;
  font-weight:500;
}

.feature span{
  width:20px;
  height:20px;
  border-radius:50%;
  background:var(--success-soft);
  color:var(--success);
  display:inline-flex;
  align-items:center;
  justify-content:center;
  font-size:14px;
}

.modal{
  position:fixed;
  inset:0;
  background:rgba(0,0,0,0.6);
  backdrop-filter:blur(4px);
  display:flex;
  align-items:center;
  justify-content:center;
  z-index:100;
  padding:20px;
  animation:fadeIn 0.3s ease;
}

@keyframes fadeIn{
  from{opacity:0;transform:scale(0.95)}
  to{opacity:1;transform:scale(1)}
}

.modal-box{
  background:var(--white);
  border-radius:var(--radius-lg);
  padding:32px;
  width:90%;
  max-width:440px;
  box-shadow:var(--shadow-lg);
  position:relative;
  overflow:hidden;
}

.modal-box::before{
  content:'';
  position:absolute;
  top:0;
  left:0;
  right:0;
  height:4px;
  background:linear-gradient(90deg,var(--accent),var(--accent-light));
}

.modal-box h2{
  font-size:28px;
  font-weight:700;
  margin-bottom:8px;
  background:linear-gradient(135deg,var(--ink),var(--accent));
  -webkit-background-clip:text;
  -webkit-text-fill-color:transparent;
  background-clip:text;
}

.modal-box p{
  color:var(--muted);
  font-size:15px;
  margin-bottom:24px;
}

.input-group{
  margin-bottom:20px;
}

.input-group label{
  display:block;
  font-size:14px;
  font-weight:600;
  color:var(--ink);
  margin-bottom:6px;
}

.input-group input{
  width:100%;
  height:52px;
  border-radius:var(--radius-sm);
  border:2px solid #e2e8f0;
  font-size:16px;
  padding:0 16px;
  outline:none;
  transition:var(--transition);
}

.input-group input:focus{
  border-color:var(--accent);
  box-shadow:0 0 0 4px rgba(37,99,235,0.1);
}

.input-group input::placeholder{
  color:#94a3b8;
}

.button{
  width:100%;
  height:52px;
  border:none;
  border-radius:var(--radius-sm);
  background:linear-gradient(135deg,var(--accent),var(--accent-light));
  color:white;
  font-weight:600;
  font-size:16px;
  cursor:pointer;
  transition:var(--transition);
  display:flex;
  align-items:center;
  justify-content:center;
  gap:8px;
}

.button:hover:not(:disabled){
  transform:translateY(-2px);
  box-shadow:var(--shadow-md);
}

.button:disabled{
  opacity:0.6;
  cursor:not-allowed;
  background:linear-gradient(135deg,#94a3b8,#64748b);
}

.msg{
  margin-top:16px;
  padding:12px;
  border-radius:var(--radius-sm);
  font-weight:500;
  font-size:14px;
  text-align:center;
}

.msg.err{
  background:var(--error-soft);
  color:var(--error);
}

.msg.ok{
  background:var(--success-soft);
  color:var(--success);
}

.info-note{
  font-size:12px;
  color:#94a3b8;
  text-align:center;
  margin-top:12px;
  display:flex;
  align-items:center;
  justify-content:center;
  gap:4px;
}
</style>
</head>
<body>

<main class="card">
  <div class="card-logo">
    <img src="./logo1.jpg" alt="VV Refeições">
  </div>

  <div class="content">
    <div class="qr-section">
      <div class="qr-box" id="qrBox">
        <div id="qr"></div>
      </div>
      <div class="qr-caption">
        <i>📱</i>
        <span>Clique no QR Code para escanear</span>
      </div>
    </div>

    <div class="text-section">
      <div class="badge">
        <span>🔒</span>
        <span>Pesquisa 100% anônima</span>
      </div>

      <h1 class="title">
        Sua opinião <span class="highlight">transforma</span> nossa experiência
      </h1>

      <div class="anonymous-box">
        <h3>
          <span>🎯</span>
          Nossa missão
        </h3>
        <p>
          Queremos tornar cada momento no refeitório ainda melhor para você!
          Esta pesquisa é totalmente anônima e tem como único objetivo entender
          suas necessidades e preferências.
        </p>

        <div class="features">
          <div class="feature"><span>✓</span> Anônimo</div>
          <div class="feature"><span>✓</span> Rápido</div>
          <div class="feature"><span>✓</span> Seguro</div>
          <div class="feature"><span>✓</span> Confidencial</div>
        </div>
      </div>

      <p style="color:var(--muted);font-size:14px;line-height:1.6;">
        Sua participação é fundamental para construirmos juntos
        um ambiente cada vez mais agradável e satisfatório para todos.
      </p>
    </div>
  </div>
</main>

<?php if ($scanMode && $solicitarValidacao): ?>
<div class="modal">
  <div class="modal-box">
    <h2>Identificação</h2>
    <p>Digite seu <?= htmlspecialchars($textoDocumento, ENT_QUOTES, 'UTF-8') ?> para acessar a pesquisa</p>

    <div class="input-group">
      <label for="doc"><?= ucfirst($textoDocumento) ?></label>
      <input
        id="doc"
        placeholder="<?= htmlspecialchars($placeholderDocumento, ENT_QUOTES, 'UTF-8') ?>"
        inputmode="numeric"
        autocomplete="off"
      >
    </div>

    <button class="button" id="btnEntrar" type="button">
      <span>🔓</span>
      <span>Acessar pesquisa</span>
    </button>

    <div class="info-note">
      <span>🔒</span>
      <span>Seus dados são protegidos e usados apenas para validação</span>
    </div>

    <div id="msg" class="msg"></div>
  </div>
</div>
<?php endif; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
const QR_URL              = <?= json_encode($scanUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
const DESTINO_FINAL       = <?= json_encode($destinoFinal, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
const SCAN_MODE           = <?= $scanMode ? 'true' : 'false' ?>;
const SOLICITAR_VALIDACAO = <?= $solicitarValidacao ? 'true' : 'false' ?>;
const TIPO_VALIDACAO      = <?= json_encode($tipoValidacao, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

function limpar(v){
  return String(v || '').replace(/\D/g, '');
}

function msg(texto, classe = ''){
  const el = document.getElementById('msg');
  if (!el) return;
  el.className = 'msg ' + classe;
  el.innerText = texto;
}

function setLoading(ativo){
  const btn = document.getElementById('btnEntrar');
  if (btn) {
    btn.disabled = ativo;
  }
}

function renderQr(){
  const qrEl = document.getElementById('qr');
  if (!qrEl) return;

  qrEl.innerHTML = '';

  const size = Math.max(180, Math.min(1024, qrEl.getBoundingClientRect().width || 300));

  if (typeof QRCode === 'function') {
    new QRCode(qrEl, {
      text: QR_URL,
      width: size,
      height: size
    });
  }
}

function irParaDestinoFinal(){
  window.location.href = DESTINO_FINAL;
}

function tipoDocumentoValido(doc){
  if (!doc) return false;

  if (TIPO_VALIDACAO === 'cpf') {
    return doc.length === 11;
  }

  if (TIPO_VALIDACAO === 'matricula') {
    return doc.length > 0;
  }

  return doc.length > 0;
}

function funcionarioValido(funcionario, doc){
  const matricula = limpar(funcionario?.matricula || '');
  const cpf = limpar(funcionario?.cpf || '');

  if (TIPO_VALIDACAO === 'cpf') {
    return cpf === doc;
  }

  if (TIPO_VALIDACAO === 'matricula') {
    return matricula === doc;
  }

  return matricula === doc || cpf === doc;
}

async function validar(){
  const input = document.getElementById('doc');
  const doc = limpar(input ? input.value : '');

  if (!doc) {
    msg('Por favor, informe o documento para validação', 'err');
    if (input) input.focus();
    return;
  }

  if (!tipoDocumentoValido(doc)) {
    if (TIPO_VALIDACAO === 'cpf') {
      msg('Informe um CPF válido com 11 dígitos', 'err');
    } else if (TIPO_VALIDACAO === 'matricula') {
      msg('Informe uma matrícula válida', 'err');
    } else {
      msg('Informe uma matrícula ou CPF válido', 'err');
    }

    if (input) input.focus();
    return;
  }

  msg('Validando...', 'ok');
  setLoading(true);

  try {
    const response = await fetch('get_funcionario.php', {
      method: 'GET',
      cache: 'no-store'
    });

    if (!response.ok) {
      throw new Error('Falha ao consultar a API');
    }

    const json = await response.json();

    if (!json || Number(json.status) !== 200 || !Array.isArray(json.data)) {
      throw new Error('Resposta inválida');
    }

    const funcionario = json.data.find(item => funcionarioValido(item, doc));

    if (!funcionario) {
      let textoErro = 'Funcionário não encontrado em nossa base';

      if (TIPO_VALIDACAO === 'cpf') {
        textoErro = 'CPF não encontrado em nossa base';
      } else if (TIPO_VALIDACAO === 'matricula') {
        textoErro = 'Matrícula não encontrada em nossa base';
      }

      msg(textoErro, 'err');
      setLoading(false);
      return;
    }

    msg('Acesso liberado! Redirecionando...', 'ok');

    setTimeout(() => {
      irParaDestinoFinal();
    }, 800);

  } catch (error) {
    console.error(error);
    msg('Erro na validação. Tente novamente.', 'err');
    setLoading(false);
  }
}

renderQr();

const qrBox = document.getElementById('qrBox');
if (qrBox) {
  qrBox.addEventListener('click', () => {
    if (SOLICITAR_VALIDACAO) {
      window.location.href = QR_URL;
      return;
    }

    irParaDestinoFinal();
  });
}

window.addEventListener('resize', () => {
  clearTimeout(window.__qrResizeTimer);
  window.__qrResizeTimer = setTimeout(renderQr, 120);
});

if (SCAN_MODE && !SOLICITAR_VALIDACAO) {
  irParaDestinoFinal();
}

if (SCAN_MODE && SOLICITAR_VALIDACAO) {
  const input = document.getElementById('doc');
  const btn = document.getElementById('btnEntrar');

  if (btn) {
    btn.addEventListener('click', validar);
  }

  if (input) {
    setTimeout(() => input.focus(), 100);

    input.addEventListener('keydown', function(e){
      if (e.key === 'Enter') {
        e.preventDefault();
        validar();
      }
    });
  }
}
</script>

</body>
</html>