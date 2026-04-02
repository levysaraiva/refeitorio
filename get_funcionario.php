<?php
// ============================================================================
// get.php — API JSON (Funcionários ativos Protheus)
// Retorna: matricula, nome, cpf, data_demissao
// ============================================================================

declare(strict_types=1);
date_default_timezone_set('America/Manaus');

include_once('db.php'); // precisa expor conectarBanco()

if (!defined('LOG_PATH')) {
    define('LOG_PATH', __DIR__ . '/logs/debug.log');
}

/** Log simples */
function logmsg(string $m): void
{
    $dir = dirname(LOG_PATH);
    if (@is_dir($dir) && @is_writable($dir)) {
        @file_put_contents(LOG_PATH, '[' . date('Y-m-d H:i:s') . "] $m\n", FILE_APPEND);
    }
}

/** Resposta JSON padrão */
function sendJson(int $status, string $message, $data = null): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        [
            'status'  => $status,
            'message' => $message,
            'data'    => $data
        ],
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );
    exit;
}

/** SQL da consulta */
function buildSql(): string
{
    return "
        SELECT
            RA_MAT     AS MATRICULA,
            RA_NOME    AS NOME,
            RA_CIC     AS CPF,
            RA_DEMISSA AS DATA_DEMISSA
        FROM SRA050
        WHERE
            D_E_L_E_T_ = ''
            AND (RA_DEMISSA = '' OR RA_DEMISSA IS NULL)
        ORDER BY RA_NOME ASC
    ";
}

/** Executa consulta */
function obterDados(): array
{
    logmsg("Consulta funcionários ativos");

    $cn = conectarBanco();

    if (!$cn) {
        $err = 'Erro ao conectar ao banco.';
        logmsg($err);

        return [
            'success' => false,
            'data'    => [],
            'error'   => $err
        ];
    }

    $sql = buildSql();

    try {

        $rs = @odbc_exec($cn, $sql);

        if (!$rs) {
            throw new Exception('Erro na consulta: ' . odbc_errormsg($cn));
        }

        $rows = [];

        while ($r = odbc_fetch_array($rs)) {

            $row = [];

            foreach ($r as $k => $v) {

                if (is_string($v)) {
                    $v = trim($v);
                }

                $row[strtoupper($k)] = $v;
            }

            $rows[] = [
                'matricula'      => $row['MATRICULA'] ?? '',
                'nome'           => $row['NOME'] ?? '',
                'cpf'            => $row['CPF'] ?? '',
               
            ];
        }

        logmsg('Registros: ' . count($rows));

        return [
            'success' => true,
            'data'    => $rows,
            'error'   => null
        ];

    } catch (Exception $e) {

        logmsg('EXC: ' . $e->getMessage());

        return [
            'success' => false,
            'data'    => [],
            'error'   => $e->getMessage()
        ];

    } finally {

        @odbc_close($cn);

    }
}

// ------------------------------ Controller ------------------------------

$res = obterDados();

if ($res['success']) {
    sendJson(200, 'OK', $res['data']);
}

sendJson(500, 'Erro: ' . $res['error'], null);