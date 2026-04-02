<?php
require_once __DIR__ . '/conn.php';

/* Helpers HTTP/JSON */
function json_ok($data = [], int $code = 200){
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function json_err(string $msg, string $detalhe = '', int $code = 500){
    json_ok(["ok"=>false, "erro"=>$msg, "detalhe"=>$detalhe], $code);
}

/* --- Detecta erro de duplicidade (SQL Server) --- */
function is_duplicate_error(?string $state, string $errMsg): bool {
    // SQLSTATE 23000 = violação de constraint (inclui UNIQUE)
    if ($state && strtoupper(substr($state, 0, 5)) === '23000') return true;
    // Mensagens típicas do SQL Server: 2601 ou 2627
    $errMsgUp = strtoupper($errMsg);
    return (strpos($errMsgUp, '2601') !== false) ||
           (strpos($errMsgUp, '2627') !== false) ||
           (strpos($errMsgUp, 'UNIQUE') !== false && strpos($errMsgUp, 'DUPLICATE') !== false);
}

/* Conexão */
$driver = null;
$conn = conectarBanco($driver);

/* Entrada */
$input = $_POST;
if (empty($input)) {
  $raw = file_get_contents('php://input');
  if ($raw) { $input = json_decode($raw, true) ?: []; }
}

$turno       = strtolower(trim($input['turno']       ?? ''));
$refeicao_id = strtolower(trim($input['refeicao_id'] ?? ''));
$nota        = (int)($input['nota'] ?? 0);
$data_ref    = trim($input['data_ref'] ?? '');  // opcional

/* Validações mínimas */
if ($turno === '')          json_err("Campo 'turno' é obrigatório", '', 400);
if ($refeicao_id === '')    json_err("Campo 'refeicao_id' é obrigatório", '', 400);
if ($nota < 1 || $nota > 5) json_err("Nota fora do intervalo (1..5)", '', 400);

if ($data_ref === '') { $data_ref = (new DateTime('now'))->format('Y-m-d'); }
else {
  $d = DateTime::createFromFormat('Y-m-d', $data_ref);
  if (!$d) json_err("data_ref inválida (YYYY-MM-DD)", '', 400);
  $data_ref = $d->format('Y-m-d');
}

/* Identificador do dispositivo (para possível UNIQUE: data_ref+turno+refeicao_id+device_id) */
function client_ip() {
  if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
    return trim($parts[0]);
  }
  return $_SERVER['REMOTE_ADDR'] ?? '';
}
$client_ip  = client_ip();
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$device_id  = substr(hash('sha256', $client_ip.'|'.$user_agent), 0, 64);

/* INSERT */
$sql = "INSERT INTO dbo.IS_REFEITORIO
        (data_ref, turno, refeicao_id, nota, device_id, client_ip, user_agent)
        VALUES (?,?,?,?,?,?,?)";
$stmt = @odbc_prepare($conn, $sql);
if (!$stmt) json_err("Erro ao preparar comando", @odbc_errormsg($conn), 500);

$params = [$data_ref, $turno, $refeicao_id, $nota, $device_id, $client_ip, $user_agent];
$ok = @odbc_execute($stmt, $params);

if (!$ok) {
    $state = @odbc_error($conn);
    $err   = @odbc_errormsg($conn);

    // Se for duplicidade → responder "Voce ja Votou"
    if (is_duplicate_error($state, $err)) {
        // 200 com ok=false para facilitar UI; ajuste para 409 se preferir semântica HTTP estrita
        json_ok([
            "ok"       => false,
            "msg"      => "Voce ja Votou",
            "data_ref" => $data_ref,
            "driver"   => $driver
        ], 200);
    }

    // Outros erros
    json_err("Falha ao inserir", "SQLSTATE=$state; $err", 500);
}

/* SCOPE_IDENTITY (opcional) */
$id = null;
if ($rid = @odbc_exec($conn, "SELECT CAST(SCOPE_IDENTITY() AS BIGINT) AS id")) {
  if (@odbc_fetch_row($rid)) $id = @odbc_result($rid,'id');
}

/* Sucesso → "Voto Registrado" */
json_ok([
    "ok"       => true,
    "msg"      => "Voto Registrado",
    "id"       => $id,
    "data_ref" => $data_ref,
    "driver"   => $driver
], 200);
