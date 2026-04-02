<?php
/**
 * get.php — Endpoint de leitura para o front (index.html)
 * Cenários suportados:
 *   1) (padrão)  /get.php
 *      -> Consolidação do dia (por turno e por refeição)
 *   2)           /get.php?turno=t1
 *      -> Distribuição 1..5 do turno no dia
 *   3)           /get.php?turno=t1&refeicao_id=lanche1[&device_id=...]
 *      -> Distribuição 1..5 da refeição do turno no dia
 *         + feedback por dispositivo:
 *            - "Você já votou!" se existe voto hoje do device
 *            - "Voto Registrado" se ainda não existe
 */

require_once __DIR__ . '/conn.php';

date_default_timezone_set('America/Manaus');

/* ------------------------ Util / HTTP ------------------------ */
function http_json($data, int $code = 200){
  header('Content-Type: application/json; charset=utf-8');
  header('Access-Control-Allow-Origin: *');
  header('Access-Control-Allow-Methods: GET, OPTIONS');
  header('Access-Control-Allow-Headers: Content-Type');
  if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
  http_response_code($code);
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
  exit;
}
function http_bad($msg, $extra = [], $code = 400){
  http_json(array_merge(["ok"=>false, "erro"=>$msg], $extra), $code);
}
function map_zero_1_5(){ return ["1"=>0,"2"=>0,"3"=>0,"4"=>0,"5"=>0]; }

/* ---------------------- Entrada e saneamento ---------------------- */
$date       = isset($_GET['date']) ? trim($_GET['date']) : '';
$turno      = isset($_GET['turno']) ? strtolower(trim($_GET['turno'])) : '';
$refeicaoId = isset($_GET['refeicao_id']) ? strtolower(trim($_GET['refeicao_id'])) : '';
$deviceIdIn = isset($_GET['device_id']) ? trim($_GET['device_id']) : '';

if ($date === '') {
  $date = (new DateTime('now'))->format('Y-m-d');
} else {
  $d = DateTime::createFromFormat('Y-m-d', $date);
  if (!$d) http_bad("date inválida (use YYYY-MM-DD)");
  $date = $d->format('Y-m-d');
}

$TURNOS = ['comercial'=>1,'t1'=>1,'t2'=>1,'t3'=>1];
$MEALS  = ['desjejum'=>1,'almoco'=>1,'lanche1'=>1,'jantar'=>1,'lanche2'=>1,'ceia'=>1];

if ($turno !== '' && !isset($TURNOS[$turno]))      http_bad("turno inválido");
if ($refeicaoId !== '' && !isset($MEALS[$refeicaoId])) http_bad("refeicao_id inválido");

/* ---------------------- Device ID (igual ao votar.php) ---------------------- */
function current_device_id(){
  // Se vier pela query (?device_id=...), usar (útil em testes).
  global $deviceIdIn;
  if ($deviceIdIn !== '') return $deviceIdIn;

  $ipHeader = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
  $firstIp  = trim(explode(',', $ipHeader)[0]);
  return $firstIp; // mesma estratégia do votar.php (padrão atual)
}

/* ---------------------- Conexão ---------------------- */
$driverUsado = null;
$conn = conectarBanco($driverUsado);

/* ---------------------- Rotas lógicas ---------------------- */
/**
 * 3) Escopo refeição do turno
 *    + feedback por device
 */
if ($turno !== '' && $refeicaoId !== '') {
  $dist = map_zero_1_5();
  $sql  = "SELECT nota, COUNT(*) AS c
           FROM dbo.IS_REFEITORIO
           WHERE data_ref = ? AND turno = ? AND refeicao_id = ?
           GROUP BY nota";
  $st = @odbc_prepare($conn, $sql);
  if (!$st || !@odbc_execute($st, [$date, $turno, $refeicaoId])) {
    http_bad("Falha na consulta", ["detalhe"=>@odbc_errormsg($conn)], 500);
  }
  while (@odbc_fetch_row($st)) {
    $n = (string)@odbc_result($st, 'nota');
    $c = (int)@odbc_result($st, 'c');
    if (isset($dist[$n])) $dist[$n] = $c;
  }
  $total = array_sum($dist);

  // --- Feedback por device (verifica duplicidade no dia) ---
  $devId = current_device_id();
  $already = false;
  if ($devId !== '') {
    $sqlC = "SELECT TOP 1 1
             FROM dbo.IS_REFEITORIO
             WHERE data_ref = ? AND turno = ? AND refeicao_id = ? AND device_id = ?";
    $stC = @odbc_prepare($conn, $sqlC);
    if ($stC && @odbc_execute($stC, [$date, $turno, $refeicaoId, $devId])) {
      $already = @odbc_fetch_row($stC) ? true : false;
    } else {
      // não quebra a resposta por falha pontual; apenas informa diagnóstico
      // (front ainda recebe dist/total normalmente)
      $diag = @odbc_errormsg($conn);
    }
  }
  $feedback = $already ? "Você já votou!" : "Voto Registrado";

  $out = [
    "ok"          => true,
    "scope"       => "meal",
    "date"        => $date,
    "turno"       => $turno,
    "refeicao_id" => $refeicaoId,
    "dist"        => $dist,
    "total"       => $total,
    "already_voted" => $already,
    "feedback"      => $feedback,
    "driver"      => $driverUsado, // útil para diagnóstico
  ];
  if (isset($diag)) $out["diag_device_check"] = $diag;

  http_json($out);
}

/**
 * 2) Escopo turno
 */
if ($turno !== '' && $refeicaoId === '') {
  $dist = map_zero_1_5();
  $sql  = "SELECT nota, COUNT(*) AS c
           FROM dbo.IS_REFEITORIO
           WHERE data_ref = ? AND turno = ?
           GROUP BY nota";
  $st = @odbc_prepare($conn, $sql);
  if (!$st || !@odbc_execute($st, [$date, $turno])) {
    http_bad("Falha na consulta", ["detalhe"=>@odbc_errormsg($conn)], 500);
  }
  while (@odbc_fetch_row($st)) {
    $n = (string)@odbc_result($st, 'nota');
    $c = (int)@odbc_result($st, 'c');
    if (isset($dist[$n])) $dist[$n] = $c;
  }
  $total = array_sum($dist);
  http_json([
    "ok"     => true,
    "scope"  => "turno",
    "date"   => $date,
    "turno"  => $turno,
    "dist"   => $dist,
    "total"  => $total,
    "driver" => $driverUsado,
  ]);
}

/**
 * 1) Escopo dia inteiro — consolidação por turno e por refeição
 */
$votos_turno = [];
foreach (array_keys($TURNOS) as $t) $votos_turno[$t] = map_zero_1_5();

$votos_refeicoes = [
  "comercial" => ["desjejum"=>map_zero_1_5(), "almoco"=>map_zero_1_5(), "lanche1"=>map_zero_1_5()],
  "t1"        => ["desjejum"=>map_zero_1_5(), "almoco"=>map_zero_1_5(), "lanche1"=>map_zero_1_5()],
  "t2"        => ["lanche1"=>map_zero_1_5(), "jantar"=>map_zero_1_5(), "lanche2"=>map_zero_1_5()],
  "t3"        => ["desjejum"=>map_zero_1_5(), "lanche2"=>map_zero_1_5(), "ceia"=>map_zero_1_5()],
];

/* Por turno */
$sql1 = "SELECT turno, nota, COUNT(*) AS c
         FROM dbo.IS_REFEITORIO
         WHERE data_ref = ?
         GROUP BY turno, nota";
$st1 = @odbc_prepare($conn, $sql1);
if (!$st1 || !@odbc_execute($st1, [$date])) {
  http_bad("Falha na consulta (turno)", ["detalhe"=>@odbc_errormsg($conn)], 500);
}
while (@odbc_fetch_row($st1)) {
  $t = strtolower(@odbc_result($st1, 'turno'));
  $n = (string)@odbc_result($st1, 'nota');
  $c = (int)@odbc_result($st1, 'c');
  if (isset($votos_turno[$t][$n])) $votos_turno[$t][$n] = $c;
}

/* Por refeição */
$sql2 = "SELECT turno, refeicao_id, nota, COUNT(*) AS c
         FROM dbo.IS_REFEITORIO
         WHERE data_ref = ?
         GROUP BY turno, refeicao_id, nota";
$st2 = @odbc_prepare($conn, $sql2);
if (!$st2 || !@odbc_execute($st2, [$date])) {
  http_bad("Falha na consulta (refeição)", ["detalhe"=>@odbc_errormsg($conn)], 500);
}
while (@odbc_fetch_row($st2)) {
  $t = strtolower(@odbc_result($st2, 'turno'));
  $r = strtolower(@odbc_result($st2, 'refeicao_id'));
  $n = (string)@odbc_result($st2, 'nota');
  $c = (int)@odbc_result($st2, 'c');
  if (isset($votos_refeicoes[$t][$r][$n])) $votos_refeicoes[$t][$r][$n] = $c;
}

/* Total do dia */
$totalDia = 0;
foreach ($votos_turno as $map) $totalDia += array_sum($map);

http_json([
  "ok"               => true,
  "scope"            => "day",
  "date"             => $date,
  "votos_turno"      => $votos_turno,
  "votos_refeicoes"  => $votos_refeicoes,
  "total"            => $totalDia,
  "driver"           => $driverUsado,
]);
