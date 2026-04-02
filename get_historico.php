<?php
/**
 * get_historico.php — Endpoint de histórico para o dashboard
 * Retorna dados históricos de uma refeição específica por período
 * 
 * Parâmetros GET:
 *   - turno (obrigatório): comercial, t1, t2, t3
 *   - refeicao (obrigatório): desjejum, almoco, lanche1, jantar, lanche2, ceia
 *   - dias (opcional): número de dias para retornar (padrão = 7)
 * 
 * Exemplo: get_historico.php?turno=comercial&refeicao=almoco&dias=7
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

function map_zero_1_5(){ 
  return ["1"=>0, "2"=>0, "3"=>0, "4"=>0, "5"=>0]; 
}

/* ---------------------- Validação dos parâmetros ---------------------- */
$turno      = isset($_GET['turno']) ? strtolower(trim($_GET['turno'])) : '';
$refeicao   = isset($_GET['refeicao']) ? strtolower(trim($_GET['refeicao'])) : '';
$dias       = isset($_GET['dias']) ? intval($_GET['dias']) : 7;

$TURNOS_VALIDOS = ['comercial', 't1', 't2', 't3'];
$REFEICOES_VALIDAS = ['desjejum', 'almoco', 'lanche1', 'jantar', 'lanche2', 'ceia'];

// Validar turno
if ($turno === '' || !in_array($turno, $TURNOS_VALIDOS)) {
  http_bad("turno inválido ou não informado. Valores válidos: " . implode(', ', $TURNOS_VALIDOS));
}

// Validar refeição
if ($refeicao === '' || !in_array($refeicao, $REFEICOES_VALIDAS)) {
  http_bad("refeicao inválida ou não informada. Valores válidos: " . implode(', ', $REFEICOES_VALIDAS));
}

// Validar dias (entre 1 e 365)
if ($dias < 1 || $dias > 365) {
  http_bad("dias deve estar entre 1 e 365");
}

/* ---------------------- Conexão com o banco ---------------------- */
$driverUsado = null;
$conn = conectarBanco($driverUsado);

/* ---------------------- Calcular período ---------------------- */
$dataFim = date('Y-m-d');
$dataInicio = date('Y-m-d', strtotime("-$dias days"));

/* ---------------------- Consulta principal ---------------------- */
// SQL para buscar votos agrupados por data e nota
$sql = "SELECT 
            data_ref,
            nota,
            COUNT(*) as quantidade
        FROM [AUTOMACAO_FABRICA].[dbo].[IS_REFEITORIO]
        WHERE turno = ? 
            AND refeicao_id = ?
            AND data_ref BETWEEN ? AND ?
        GROUP BY data_ref, nota
        ORDER BY data_ref DESC, nota";

$stmt = @odbc_prepare($conn, $sql);
if (!$stmt || !@odbc_execute($stmt, [$turno, $refeicao, $dataInicio, $dataFim])) {
  http_bad("Falha na consulta", ["detalhe" => @odbc_errormsg($conn)], 500);
}

/* ---------------------- Processar resultados ---------------------- */
$dadosPorData = [];

while (@odbc_fetch_row($stmt)) {
  $data = @odbc_result($stmt, 'data_ref');
  $nota = (string)@odbc_result($stmt, 'nota');
  $quantidade = (int)@odbc_result($stmt, 'quantidade');
  
  if (!isset($dadosPorData[$data])) {
    $dadosPorData[$data] = [
      'data' => $data,
      'detalhes' => map_zero_1_5(),
      'total' => 0
    ];
  }
  
  $dadosPorData[$data]['detalhes'][$nota] = $quantidade;
  $dadosPorData[$data]['total'] += $quantidade;
}

/* ---------------------- Calcular métricas por dia ---------------------- */
$resultado = [];

foreach ($dadosPorData as $data => $info) {
  $detalhes = $info['detalhes'];
  $total = $info['total'];
  
  if ($total == 0) continue; // Pular dias sem votos
  
  // Calcular média
  $somaNotas = 0;
  foreach ($detalhes as $nota => $qtd) {
    $somaNotas += (int)$nota * $qtd;
  }
  $media = $somaNotas / $total;
  
  // Calcular % positivas (notas 4 e 5)
  $positivas = (($detalhes['4'] + $detalhes['5']) / $total) * 100;
  
  // Calcular NPS
  $promotores = $detalhes['5']; // nota 5
  $detratores = $detalhes['1'] + $detalhes['2'] + $detalhes['3']; // notas 1,2,3
  $nps = (($promotores - $detratores) / $total) * 100;
  
  $resultado[] = [
    'data' => $data,
    'total' => $total,
    'media' => round($media, 2),
    'positivas' => round($positivas),
    'nps' => round($nps),
    'detalhes' => $detalhes
  ];
}

// Ordenar por data decrescente (mais recente primeiro)
usort($resultado, function($a, $b) {
  return strcmp($b['data'], $a['data']);
});

/* ---------------------- Retornar resposta ---------------------- */
http_json([
  'ok' => true,
  'turno' => $turno,
  'refeicao' => $refeicao,
  'dias' => $dias,
  'data_inicio' => $dataInicio,
  'data_fim' => $dataFim,
  'dados' => $resultado,
  'driver' => $driverUsado
]);
?>