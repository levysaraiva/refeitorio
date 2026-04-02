<?php
declare(strict_types=1);
date_default_timezone_set('America/Manaus');

function onlyDigits(?string $value): string
{
    return preg_replace('/\D+/', '', (string)$value) ?? '';
}

$documento = onlyDigits($_GET['documento'] ?? $_POST['documento'] ?? '');

if ($documento === '') {
    header('Location: ./qrcode.php');
    exit;
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1, maximum-scale=1, user-scalable=yes">
<title>⚡ Pesquisa - Pam Plasticos da Amazonia</title>
<style>
  *{
    box-sizing:border-box;
    margin:0;
    padding:0;
    -webkit-tap-highlight-color:transparent;
    font-family:system-ui,-apple-system,'Segoe UI',Roboto,Arial,sans-serif;
  }

  html, body{
    width:100%;
    height:100%;
    overflow:hidden;
    background:#0b1220;
    color:#e2e8f0;
    font-size:30px;
    line-height:1.3;
  }

  body{
    display:flex;
    flex-direction:column;
  }

  .container{
    width:100%;
    height:100dvh;
    min-height:100dvh;
    max-height:100dvh;
    padding:8px;
    display:flex;
    flex-direction:column;
    gap:8px;
    background:#0b1220;
    overflow:hidden;
    position:relative;
  }

  .header{
    display:flex;
    flex-direction:column;
    gap:6px;
    flex:0 0 auto;
  }

  .header-top{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:8px;
  }

  h1{
    font-size:38px;
    font-weight:800;
    display:flex;
    align-items:center;
    gap:6px;
    color:#fff;
    min-width:0;
  }

  h1 span{
    font-size:44px;
    flex:0 0 auto;
  }

  .badge{
    background:#1a253f;
    border:2px solid #3e4c70;
    border-radius:40px;
    padding:5px 10px;
    font-size:26px;
    font-weight:700;
    color:#94a3b8;
    white-space:nowrap;
    flex:0 0 auto;
  }

  .date-card{
    background:#1a253f;
    border-radius:18px;
    padding:8px 12px;
    display:flex;
    align-items:center;
    gap:8px;
    border:2px solid #2d3a5a;
  }

  .date-icon{
    background:rgba(59,130,246,.15);
    color:#3b82f6;
    padding:6px 10px;
    border-radius:20px;
    font-weight:700;
    font-size:26px;
    flex:0 0 auto;
  }

  .date-text{
    font-size:26px;
    font-weight:600;
    min-width:0;
  }

  .refresh-btn {
    background:#1a253f;
    border:2px solid #3e4c70;
    border-radius:40px;
    padding:8px 16px;
    font-size:28px;
    font-weight:700;
    color:#3b82f6;
    cursor:pointer;
    display:flex;
    align-items:center;
    gap:8px;
    white-space:nowrap;
    touch-action:manipulation;
    transition:all 0.2s ease;
  }

  .refresh-btn:active {
    background:#2d3a5a;
    transform:scale(0.97);
  }

  .refresh-icon {
    font-size:32px;
  }

  .main-card{
    background:#0f172a;
    border:2px solid #2d3a5a;
    border-radius:20px;
    padding:10px;
    display:flex;
    flex-direction:column;
    flex:1 1 auto;
    min-height:0;
    width:100%;
    overflow:hidden;
    transition:filter .25s ease, opacity .25s ease;
  }

  .main-card.disabled-ui{
    filter:blur(2px);
    opacity:.25;
    pointer-events:none;
    user-select:none;
  }

  .scroll-content{
    flex:1 1 auto;
    min-height:0;
    overflow-y:auto;
    overflow-x:hidden;
    display:flex;
    flex-direction:column;
    gap:12px;
    padding-right:2px;
    scrollbar-width:thin;
  }

  .turnos-row,
  .refeicoes-row,
  .emojis-row{
    display:flex;
    align-items:stretch;
    gap:8px;
    overflow-x:auto;
    overflow-y:hidden;
    padding:4px 0 8px 0;
    scrollbar-width:thin;
    -webkit-overflow-scrolling:touch;
  }

  .turnos-row::-webkit-scrollbar,
  .refeicoes-row::-webkit-scrollbar,
  .emojis-row::-webkit-scrollbar{
    height:4px;
  }

  .turnos-row::-webkit-scrollbar-thumb,
  .refeicoes-row::-webkit-scrollbar-thumb,
  .emojis-row::-webkit-scrollbar-thumb{
    background:#3e4c70;
    border-radius:10px;
  }

  .section-title{
    font-size:34px;
    color:#94a3b8;
    margin-bottom:4px;
    font-weight:700;
    display:flex;
    align-items:center;
    gap:8px;
  }

  .section-title span{
    color:#22c55e;
    background:#22c55e20;
    padding:4px 10px;
    border-radius:30px;
    font-size:26px;
  }

  .btn-turno{
    background:#0b1220;
    border:2px solid #2d3a5a;
    border-radius:28px;
    padding:12px 18px;
    font-size:32px;
    font-weight:800;
    color:#e2e8f0;
    cursor:pointer;
    min-height:60px;
    min-width:140px;
    white-space:nowrap;
    touch-action:manipulation;
    flex-shrink:0;
  }

  .btn-turno:active{
    background:#1a253f;
    transform:scale(.97);
  }

  .btn-turno.active{
    background:rgba(59,130,246,.15);
    border-color:#3b82f6;
    border-width:3px;
  }

  .btn-turno:disabled{
    opacity:.4;
    cursor:not-allowed;
  }

  .ref-card{
    background:#0b1220;
    border:2px solid #2d3a5a;
    border-radius:20px;
    padding:12px 16px;
    cursor:default;
    min-width:180px;
    flex-shrink:0;
    display:flex;
    flex-direction:column;
    gap:6px;
  }

  .ref-card.auto-selected{
    background:rgba(59,130,246,.15);
    border-color:#3b82f6;
    border-width:3px;
  }

  .ref-name{
    font-size:36px;
    font-weight:800;
    white-space:nowrap;
  }

  .ref-time{
    background:#1a253f;
    border:2px solid #3e4c70;
    border-radius:20px;
    padding:5px 10px;
    font-size:28px;
    font-weight:600;
    color:#94a3b8;
    display:inline-block;
    width:fit-content;
  }

  .ref-status{
    font-size:26px;
    color:#22c55e;
    display:flex;
    align-items:center;
    gap:6px;
  }

  .emoji-option{
    background:#0b1220;
    border:2px solid #2d3a5a;
    border-radius:20px;
    padding:10px 18px;
    display:flex;
    align-items:center;
    gap:12px;
    cursor:pointer;
    min-height:65px;
    min-width:160px;
    flex-shrink:0;
    touch-action:manipulation;
  }

  .emoji-option:active{
    background:#1a253f;
    transform:scale(.97);
  }

  .emoji-option.active{
    background:rgba(59,130,246,.15);
    border-color:#3b82f6;
    border-width:3px;
  }

  .emoji-large{
    font-size:56px;
    line-height:1;
    flex:0 0 auto;
  }

  .emoji-label{
    font-size:32px;
    font-weight:700;
    color:#94a3b8;
    white-space:nowrap;
  }

  .status-box{
    background:#1a253f;
    border-radius:20px;
    padding:12px 16px;
    border-left:6px solid #94a3b8;
    font-size:30px;
    display:flex;
    align-items:center;
    gap:10px;
    min-height:60px;
    flex:0 0 auto;
    margin-top:2px;
  }

  .status-ok{
    border-left-color:#22c55e;
    background:rgba(34,197,94,.1);
    color:#22c55e;
  }

  .status-err{
    border-left-color:#ef4444;
    background:rgba(239,68,68,.1);
    color:#ef4444;
  }

  .status-warn{
    border-left-color:#f59e0b;
    background:rgba(245,158,11,.1);
    color:#f59e0b;
  }

  .feedback-icon{
    font-size:48px;
    flex:0 0 auto;
  }

  .overlay-lock{
    position:absolute;
    inset:0;
    z-index:50;
    display:none;
    align-items:center;
    justify-content:center;
    padding:16px;
    background:rgba(11,18,32,.85);
    backdrop-filter:blur(8px);
  }

  .overlay-lock.show{
    display:flex;
  }

  .countdown-card{
    width:min(100%, 500px);
    background:linear-gradient(180deg, #111b31 0%, #0f172a 100%);
    border:2px solid #33446b;
    border-radius:30px;
    padding:20px 18px;
    box-shadow:0 20px 50px rgba(0,0,0,.45);
    text-align:center;
  }

  .countdown-icon{
    font-size:60px;
    line-height:1;
    margin-bottom:8px;
  }

  .countdown-title{
    font-size:38px;
    font-weight:800;
    color:#fff;
    margin-bottom:6px;
  }

  .countdown-subtitle{
    font-size:28px;
    color:#94a3b8;
    margin-bottom:14px;
  }

  .next-meal-chip{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    padding:10px 18px;
    border-radius:999px;
    background:rgba(59,130,246,.15);
    border:1px solid rgba(59,130,246,.3);
    color:#93c5fd;
    font-weight:700;
    font-size:26px;
    margin-bottom:14px;
  }

  .countdown-timer{
    display:flex;
    justify-content:center;
    gap:10px;
    margin-bottom:14px;
    flex-wrap:wrap;
  }

  .time-box{
    min-width:85px;
    background:#0b1220;
    border:2px solid #2d3a5a;
    border-radius:20px;
    padding:10px 8px;
  }

  .time-num{
    font-size:56px;
    font-weight:900;
    color:#fff;
    line-height:1;
    margin-bottom:4px;
  }

  .time-label{
    font-size:24px;
    font-weight:700;
    color:#94a3b8;
    text-transform:uppercase;
    letter-spacing:.08em;
  }

  .countdown-info{
    font-size:26px;
    color:#cbd5e1;
    line-height:1.5;
  }

  @keyframes pulse-focus{
    0%{ box-shadow:0 0 0 0 rgba(59,130,246,.7); }
    70%{ box-shadow:0 0 0 12px rgba(59,130,246,0); }
    100%{ box-shadow:0 0 0 0 rgba(59,130,246,0); }
  }

  .action-focus{
    animation:pulse-focus 1.5s infinite;
    border-color:#3b82f6 !important;
    border-width:3px !important;
    z-index:2;
  }

  @media (max-width: 380px){
    .btn-turno{
      min-width:120px;
      font-size:28px;
      padding:10px 14px;
    }

    .ref-card{
      min-width:160px;
      padding:10px 12px;
    }

    .ref-name{
      font-size:30px;
    }

    .ref-time{
      font-size:24px;
    }

    .emoji-option{
      min-width:140px;
      padding:8px 14px;
    }

    .emoji-large{
      font-size:46px;
    }

    .emoji-label{
      font-size:28px;
    }

    .status-box{
      font-size:26px;
      padding:10px 14px;
    }

    .feedback-icon{
      font-size:40px;
    }

    .time-num{
      font-size:46px;
    }

    .refresh-btn {
      font-size:24px;
      padding:6px 12px;
    }

    .refresh-icon {
      font-size:28px;
    }
  }
</style>
</head>
<body>
<div class="container">

  <div class="header">
    <div class="header-top">
      <h1>
        <span>⚡</span>
        Pesquisa - Pam Plasticos da Amazonia
      </h1>
      <div style="display:flex; gap:8px; align-items:center;">
        <span class="badge" id="modeTag">⏰ Auto</span>
        <button class="refresh-btn" id="refreshBtn" title="Atualizar página">
          <span class="refresh-icon">🔄</span>
          <span>Atualizar</span>
        </button>
      </div>
    </div>

    <div class="date-card">
      <div class="date-icon">📅</div>
      <div class="date-text" id="todayTag"></div>
    </div>
  </div>

  <div class="main-card" id="mainCard">
    <div class="scroll-content">

      <div>
        <div class="section-title">1️⃣ Escolha seu turno</div>
        <div class="turnos-row" id="turnosBtns"></div>
      </div>

      <div>
        <div class="section-title">
          2️⃣ Refeição <span>selecionada</span>
        </div>
        <div class="refeicoes-row" id="refeicoesContainer"></div>
      </div>

      <div>
        <div class="section-title">3️⃣ Como estava?</div>
        <div class="emojis-row" id="opts">
          <div class="emoji-option" data-val="1">
            <span class="emoji-large">😖</span>
            <span class="emoji-label">Péssimo</span>
          </div>
          <div class="emoji-option" data-val="2">
            <span class="emoji-large">🙁</span>
            <span class="emoji-label">Ruim</span>
          </div>
          <div class="emoji-option" data-val="3">
            <span class="emoji-large">😐</span>
            <span class="emoji-label">Regular</span>
          </div>
          <div class="emoji-option" data-val="4">
            <span class="emoji-large">🙂</span>
            <span class="emoji-label">Bom</span>
          </div>
          <div class="emoji-option" data-val="5">
            <span class="emoji-large">🤩</span>
            <span class="emoji-label">Ótimo</span>
          </div>
        </div>
      </div>

      <div id="status" class="status-box">
        <span class="feedback-icon">👆</span>
        <span id="statusText">Escolha o turno</span>
      </div>
    </div>
  </div>

  <div class="overlay-lock" id="overlayLock">
    <div class="countdown-card">
      <div class="countdown-icon">⏳</div>
      <div class="countdown-title">Votação indisponível</div>
      <div class="countdown-subtitle">Aguarde o próximo horário</div>

      <div class="next-meal-chip" id="nextMealChip">Próxima refeição</div>

      <div class="countdown-timer">
        <div class="time-box">
          <div class="time-num" id="cdHours">00</div>
          <div class="time-label">Horas</div>
        </div>
        <div class="time-box">
          <div class="time-num" id="cdMinutes">00</div>
          <div class="time-label">Min</div>
        </div>
        <div class="time-box">
          <div class="time-num" id="cdSeconds">00</div>
          <div class="time-label">Seg</div>
        </div>
      </div>

      <div class="countdown-info" id="countdownInfo">
        Aguarde a abertura do próximo horário.
      </div>
    </div>
  </div>
</div>

<script>
// ===== CONFIGURAÇÕES =====
const TIME_BLOCK_ENABLED = true;
const SHOW_NEXT_MEAL_TIMER = true;
// =========================

function refreshPage() {
  window.location.reload();
}

const API_VOTAR = './votar.php';
const API_GET   = './get.php';
const QR_CODE_PAGE = './qrcode.php';
const DOCUMENTO = <?= json_encode($documento, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

if (!DOCUMENTO) {
  window.location.replace(QR_CODE_PAGE);
}

const TURNOS_ORDER = ['comercial','t1','t2','t3'];
const TURNOS_LABEL = {
  comercial:'👥 Comercial',
  t1:'1️⃣ 1º Turno',
  t2:'2️⃣ 2º Turno',
  t3:'3️⃣ 3º Turno'
};

const SCHEDULE = {
  comercial:[
    {id:'desjejum',nome:'🥐 Desjejum',inicio:'06:20',fim:'07:00'},
    {id:'almoco',  nome:'🍛 Almoço',  inicio:'10:00',fim:'13:30'},
    {id:'lanche1', nome:'☕ Lanche I',inicio:'16:00',fim:'17:15'}
  ],
  t1:[
    {id:'desjejum',nome:'🥐 Desjejum',inicio:'06:20',fim:'07:00'},
    {id:'almoco',  nome:'🍛 Almoço',  inicio:'10:00',fim:'13:30'},
    {id:'lanche1', nome:'☕ Lanche I',inicio:'15:00',fim:'15:15'}
  ],
  t2:[
    {id:'lanche1',nome:'☕ Lanche I',inicio:'14:20',fim:'15:00'},
    {id:'jantar', nome:'🍽️ Jantar',  inicio:'18:00',fim:'21:30'},
    {id:'lanche2',nome:'🌙 Lanche II',inicio:'23:00',fim:'23:15'}
  ],
  t3:[
    {id:'desjejum',nome:'🥐 Desjejum',inicio:'07:00',fim:'07:15'},
    {id:'lanche2',nome:'🌙 Lanche II',inicio:'22:20',fim:'23:00'},
    {id:'ceia',   nome:'🍜 Ceia',    inicio:'01:00',fim:'04:00'}
  ]
};

const ALL_MEALS = Object.entries(SCHEDULE).flatMap(([turno, refeicoes]) =>
  refeicoes.map(ref => ({ ...ref, turno }))
);

let selTurno = null;
let selMeal = null;
let selValor = null;
let lastAlreadyVoted = false;
let isSending = false;
let lockedBySchedule = false;

const statusDiv = document.getElementById('status');
const overlayLock = document.getElementById('overlayLock');
const mainCard = document.getElementById('mainCard');
const nextMealChip = document.getElementById('nextMealChip');
const countdownInfo = document.getElementById('countdownInfo');
const cdHours = document.getElementById('cdHours');
const cdMinutes = document.getElementById('cdMinutes');
const cdSeconds = document.getElementById('cdSeconds');

document.getElementById('refreshBtn').addEventListener('click', refreshPage);

const d = new Date();
document.getElementById('todayTag').innerHTML =
  `${d.toLocaleDateString('pt-BR', { weekday: 'short' }).toUpperCase()} ${d.toLocaleDateString('pt-BR')}`;

const toMin = hm => {
  const [h, m] = hm.split(':').map(Number);
  return h * 60 + m;
};

const nowMin = () => {
  const d = new Date();
  return d.getHours() * 60 + d.getMinutes();
};

function inRangeNow(startHM, endHM){
  const a = toMin(startHM);
  const b = toMin(endHM);
  const n = nowMin();
  return (a <= b) ? (n >= a && n <= b) : (n >= a || n <= b);
}

function turnoTemRefeicaoAberta(turno){
  return (SCHEDULE[turno] || []).some(ref => inRangeNow(ref.inicio, ref.fim));
}

function getRefeicaoAutomatica(turno){
  if (!turno) return null;
  return (SCHEDULE[turno] || []).find(ref => inRangeNow(ref.inicio, ref.fim)) || null;
}

function hasAnyMealOpen(){
  return ALL_MEALS.some(ref => inRangeNow(ref.inicio, ref.fim));
}

function nextOccurrenceDateTime(hm){
  const [h, m] = hm.split(':').map(Number);
  const now = new Date();
  const target = new Date(now);
  target.setHours(h, m, 0, 0);

  if (target <= now) {
    target.setDate(target.getDate() + 1);
  }

  return target;
}

function getNextMealGlobal(){
  const now = new Date();
  const candidates = ALL_MEALS.map(ref => ({
    ...ref,
    target: nextOccurrenceDateTime(ref.inicio)
  })).sort((a, b) => a.target - b.target);

  return candidates[0] || null;
}

function format2(n){
  return String(n).padStart(2, '0');
}

function updateLockState(){
  if (!TIME_BLOCK_ENABLED) {
    lockedBySchedule = false;
    overlayLock.classList.remove('show');
    mainCard.classList.remove('disabled-ui');
    return;
  }

  const openNow = hasAnyMealOpen();
  lockedBySchedule = !openNow;

  if (!lockedBySchedule) {
    overlayLock.classList.remove('show');
    mainCard.classList.remove('disabled-ui');
    return;
  }

  if (!SHOW_NEXT_MEAL_TIMER) {
    overlayLock.classList.remove('show');
    mainCard.classList.remove('disabled-ui');
    return;
  }

  const nextMeal = getNextMealGlobal();
  if (!nextMeal) return;

  const now = new Date();
  let diff = Math.max(0, nextMeal.target.getTime() - now.getTime());

  const hours = Math.floor(diff / 3600000);
  diff -= hours * 3600000;
  const minutes = Math.floor(diff / 60000);
  diff -= minutes * 60000;
  const seconds = Math.floor(diff / 1000);

  cdHours.textContent = format2(hours);
  cdMinutes.textContent = format2(minutes);
  cdSeconds.textContent = format2(seconds);

  nextMealChip.textContent = `${TURNOS_LABEL[nextMeal.turno]} • ${nextMeal.nome} às ${nextMeal.inicio}`;
  countdownInfo.textContent = `A votação será liberada automaticamente quando abrir o horário de ${nextMeal.nome}.`;

  overlayLock.classList.add('show');
  mainCard.classList.add('disabled-ui');

  if (!selTurno) {
    statusDiv.className = 'status-box status-warn';
    statusDiv.innerHTML = `<span class="feedback-icon">⏳</span><span>Fora do horário de votação</span>`;
  }
}

function buildTurnos(){
  const cont = document.getElementById('turnosBtns');
  cont.innerHTML = '';

  TURNOS_ORDER.forEach(turno => {
    const b = document.createElement('button');
    b.className = 'btn-turno';
    b.dataset.turno = turno;
    b.textContent = TURNOS_LABEL[turno];

    b.addEventListener('click', () => {
      if (b.disabled || isSending || lockedBySchedule) return;

      selTurno = turno;
      selMeal = getRefeicaoAutomatica(turno);
      selValor = null;
      lastAlreadyVoted = false;

      updateAll();

      if (selMeal) {
        fetchFeedback();
      }
    });

    cont.appendChild(b);
  });

  updateTurnosStatus();
}

function updateTurnosStatus(){
  document.querySelectorAll('#turnosBtns .btn-turno').forEach(btn => {
    const turno = btn.dataset.turno;

    if (!TIME_BLOCK_ENABLED) {
      btn.disabled = isSending;
    } else {
      btn.disabled = lockedBySchedule || !turnoTemRefeicaoAberta(turno) || isSending;
    }

    btn.classList.toggle('active', btn.dataset.turno === selTurno);
  });
}

function renderRefeicoesAutomaticas(){
  const container = document.getElementById('refeicoesContainer');
  container.innerHTML = '';

  if (!selTurno) {
    container.innerHTML = '<div style="color:#94a3b8;padding:12px;font-size:18px;">Selecione um turno</div>';
    return;
  }

  const refeicoes = SCHEDULE[selTurno] || [];

  refeicoes.forEach(ref => {
    const aberto = inRangeNow(ref.inicio, ref.fim);
    const isSelected = selMeal?.id === ref.id;

    const el = document.createElement('div');
    el.className = `ref-card${aberto && isSelected ? ' auto-selected' : ''}`;

    el.innerHTML = `
      <span class="ref-name">${ref.nome}</span>
      <span class="ref-time">${ref.inicio}–${ref.fim}</span>
      ${aberto
        ? '<span class="ref-status">✅ Disponível agora</span>'
        : '<span style="color:#ef4444;font-size:15px;">⏰ Fechado</span>'
      }
    `;

    container.appendChild(el);
  });

  setTimeout(() => {
    const selected = container.querySelector('.auto-selected');
    if (selected) {
      selected.scrollIntoView({ behavior:'smooth', inline:'center', block:'nearest' });
    }
  }, 100);
}

async function fetchFeedback(){
  if (!selTurno || !selMeal || lockedBySchedule || !DOCUMENTO) return;

  try {
    const url = new URL(API_GET, window.location.href);
    url.searchParams.set('turno', selTurno);
    url.searchParams.set('refeicao_id', selMeal.id);
    url.searchParams.set('documento', DOCUMENTO);

    const r = await fetch(url.toString(), { cache:'no-store' });
    const j = await r.json();

    if (j?.ok && j.scope === 'meal') {
      lastAlreadyVoted = !!j.already_voted;

      if (lastAlreadyVoted) {
        statusDiv.className = 'status-box status-err';
        statusDiv.innerHTML = `<span class="feedback-icon">⚠️</span><span>Você já votou nesta refeição</span>`;
      } else {
        statusDiv.className = 'status-box status-warn';
        statusDiv.innerHTML = `<span class="feedback-icon">3️⃣</span><span>Toque em um emoji para votar</span>`;
      }
    }
  } catch (e) {
    statusDiv.className = 'status-box status-warn';
    statusDiv.innerHTML = `<span class="feedback-icon">3️⃣</span><span>Toque em um emoji para votar</span>`;
  }
}

function highlightValor(){
  document.querySelectorAll('#opts .emoji-option').forEach(o => {
    o.classList.toggle('active', o.dataset.val === String(selValor));
  });
}

function updateUI(){
  updateLockState();
  updateTurnosStatus();
  renderRefeicoesAutomaticas();
  highlightValor();

  if (lockedBySchedule) {
    return;
  }

  if (!selTurno) {
    statusDiv.className = 'status-box';
    statusDiv.innerHTML = `<span class="feedback-icon">👆</span><span>Escolha o turno</span>`;
    return;
  }

  if (!selMeal) {
    statusDiv.className = 'status-box status-warn';
    statusDiv.innerHTML = `<span class="feedback-icon">⏰</span><span>Nenhuma refeição disponível</span>`;
    return;
  }

  if (TIME_BLOCK_ENABLED && !inRangeNow(selMeal.inicio, selMeal.fim)) {
    statusDiv.className = 'status-box status-warn';
    statusDiv.innerHTML = `<span class="feedback-icon">⏰</span><span>Refeição fechada</span>`;
    return;
  }

  if (lastAlreadyVoted) {
    statusDiv.className = 'status-box status-err';
    statusDiv.innerHTML = `<span class="feedback-icon">⚠️</span><span>Você já votou nesta refeição</span>`;
    return;
  }

  if (!selValor) {
    statusDiv.className = 'status-box status-warn';
    statusDiv.innerHTML = `<span class="feedback-icon">3️⃣</span><span>Toque em um emoji para votar</span>`;
  }

  updateFocus();
}

function updateFocus(){
  document.querySelectorAll('.action-focus').forEach(e => e.classList.remove('action-focus'));

  if (isSending || lockedBySchedule) return;

  if (!selTurno) {
    document.querySelectorAll('#turnosBtns .btn-turno:not(:disabled)').forEach(e => e.classList.add('action-focus'));
  } else if (!selValor && !lastAlreadyVoted && selMeal &&
             (TIME_BLOCK_ENABLED ? inRangeNow(selMeal.inicio, selMeal.fim) : true)) {
    document.querySelectorAll('#opts .emoji-option').forEach(e => e.classList.add('action-focus'));
  }
}

function updateAll(){
  updateUI();
}

async function enviarVoto(valor){
  if (isSending || !selTurno || !selMeal || lastAlreadyVoted || lockedBySchedule || !DOCUMENTO) return;

  if (TIME_BLOCK_ENABLED && !inRangeNow(selMeal.inicio, selMeal.fim)) {
    updateUI();
    return;
  }

  isSending = true;

  try {
    const resp = await fetch(API_VOTAR, {
      method:'POST',
      headers:{ 'Content-Type':'application/json' },
      body: JSON.stringify({
        documento: DOCUMENTO,
        turno: selTurno,
        refeicao_id: selMeal.id,
        nota: valor
      })
    });

    const data = await resp.json();
    const msg = data?.msg || '';
    const isDup = msg.toLowerCase().includes('ja votou') || msg.toLowerCase().includes('já votou') || data?.ok === false;

    if (resp.ok && !isDup) {
      statusDiv.className = 'status-box status-ok';
      statusDiv.innerHTML = `<span class="feedback-icon">🎉</span><span>${msg || 'Voto registrado!'}</span>`;
      setTimeout(() => window.location.reload(), 2000);
    } else {
      statusDiv.className = 'status-box status-err';
      statusDiv.innerHTML = `<span class="feedback-icon">⚠️</span><span>${msg || 'Você já votou'}</span>`;
      lastAlreadyVoted = true;
      setTimeout(() => window.location.reload(), 2000);
    }
  } catch (e) {
    statusDiv.className = 'status-box status-err';
    statusDiv.innerHTML = `<span class="feedback-icon">📡</span><span>Sem conexão</span>`;
  } finally {
    isSending = false;
    updateUI();
  }
}

document.querySelectorAll('#opts .emoji-option').forEach(opt => {
  opt.addEventListener('click', async () => {
    if (isSending || !selTurno || !selMeal || lastAlreadyVoted || lockedBySchedule || !DOCUMENTO) return;

    const valor = Number(opt.dataset.val);
    selValor = valor;
    highlightValor();
    updateUI();
    await enviarVoto(valor);
  });
});

setInterval(() => {
  if (TIME_BLOCK_ENABLED) {
    if (lockedBySchedule !== !hasAnyMealOpen()) {
      if (hasAnyMealOpen()) {
        selTurno = null;
        selMeal = null;
        selValor = null;
        lastAlreadyVoted = false;
      }
    }

    if (selTurno && !turnoTemRefeicaoAberta(selTurno)) {
      selTurno = null;
      selMeal = null;
      selValor = null;
      lastAlreadyVoted = false;
    } else if (selTurno && !lockedBySchedule) {
      const novaRef = getRefeicaoAutomatica(selTurno);
      if (novaRef && (!selMeal || novaRef.id !== selMeal.id)) {
        selMeal = novaRef;
        selValor = null;
        lastAlreadyVoted = false;
        updateAll();
        fetchFeedback();
        return;
      }
    }
  }

  updateAll();
}, 1000);

buildTurnos();
updateAll();
</script>
</body>
</html>