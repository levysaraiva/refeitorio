<?php
/**
 * Conexão ODBC resiliente para SQL Server
 * - Tenta múltiplos drivers (18, 17, 13, SQL Server)
 * - Retorna recurso ODBC ou envia JSON de erro detalhado
 */
function json_fail(string $msg, string $detail = '', int $code = 500) {
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
    }
    http_response_code($code);
    echo json_encode(["ok"=>false, "erro"=>$msg, "detalhe"=>$detail], JSON_UNESCAPED_UNICODE);
    exit;
}

function conectarBanco(&$driverUsado = null) {
    $serverName = "10.30.0.192";
    $database   = "AUTOMACAO_FABRICA";
    $username   = "ijadmin";
    $password   = "ijadmin";

    // Ordem dos drivers (mais novos primeiro)
    $drivers = [
        '{ODBC Driver 18 for SQL Server}',
        '{ODBC Driver 17 for SQL Server}',
        '{ODBC Driver 13 for SQL Server}',
        '{SQL Server}', // geralmente Windows
    ];

    $ultimoErro = '';
    foreach ($drivers as $drv) {
        // TrustServerCertificate e Encrypt ajudam em ambientes sem CA configurada
        $cs = "Driver=$drv;Server=$serverName;Database=$database;TrustServerCertificate=Yes;Encrypt=No;";
        $conn = @odbc_connect($cs, $username, $password);
        if ($conn) { $driverUsado = $drv; return $conn; }
        $ultimoErro = @odbc_errormsg() ?: $ultimoErro;
    }
    json_fail('Falha na conexão ODBC com SQL Server', $ultimoErro, 500);
}
