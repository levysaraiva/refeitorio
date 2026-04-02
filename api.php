<?php
require_once __DIR__ . '/conn.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Diagnóstico de Datas</title>
    <style>
        body { background: #0b1220; color: #e2e8f0; font-family: monospace; padding: 20px; }
        pre { background: #0f172a; padding: 15px; border-radius: 8px; }
        .data { color: #22c55e; }
        .erro { color: #ef4444; }
    </style>
</head>
<body>
    <h1>🔍 Diagnóstico de Datas no Banco</h1>
    
    <?php
    $conn = conectarBanco($driver);
    
    // 1. Todas as datas distintas
    echo "<h2>📅 Datas com registros:</h2>";
    $sql = "SELECT DISTINCT data_ref FROM [AUTOMACAO_FABRICA].[dbo].[IS_REFEITORIO] ORDER BY data_ref DESC";
    $stmt = odbc_prepare($conn, $sql);
    odbc_execute($stmt);
    
    echo "<pre>";
    while (odbc_fetch_row($stmt)) {
        $data = odbc_result($stmt, 'data_ref');
        echo "   - <span class='data'>$data</span>\n";
    }
    echo "</pre>";
    
    // 2. Total por data
    echo "<h2>📊 Total de votos por data:</h2>";
    $sql = "SELECT data_ref, COUNT(*) as total FROM [AUTOMACAO_FABRICA].[dbo].[IS_REFEITORIO] GROUP BY data_ref ORDER BY data_ref DESC";
    $stmt = odbc_prepare($conn, $sql);
    odbc_execute($stmt);
    
    echo "<pre>";
    while (odbc_fetch_row($stmt)) {
        $data = odbc_result($stmt, 'data_ref');
        $total = odbc_result($stmt, 'total');
        echo "   - $data: <strong>$total votos</strong>\n";
    }
    echo "</pre>";
    
    // 3. Teste específico para comercial/almoco
    echo "<h2>🍽️  Dados para comercial/almoco:</h2>";
    $sql = "SELECT data_ref, COUNT(*) as total, AVG(nota) as media 
            FROM [AUTOMACAO_FABRICA].[dbo].[IS_REFEITORIO] 
            WHERE turno = 'comercial' AND refeicao_id = 'almoco'
            GROUP BY data_ref 
            ORDER BY data_ref DESC";
    $stmt = odbc_prepare($conn, $sql);
    odbc_execute($stmt);
    
    echo "<pre>";
    while (odbc_fetch_row($stmt)) {
        $data = odbc_result($stmt, 'data_ref');
        $total = odbc_result($stmt, 'total');
        $media = round(odbc_result($stmt, 'media'), 2);
        echo "   - $data: $total votos (média $media)\n";
    }
    echo "</pre>";
    
    // 4. Verificar datas entre 12 e 13
    echo "<h2>🔎 Registros entre 2026-03-12 e 2026-03-13:</h2>";
    $sql = "SELECT data_ref, COUNT(*) as total 
            FROM [AUTOMACAO_FABRICA].[dbo].[IS_REFEITORIO] 
            WHERE data_ref BETWEEN '2026-03-12' AND '2026-03-13'
            GROUP BY data_ref 
            ORDER BY data_ref DESC";
    $stmt = odbc_prepare($conn, $sql);
    odbc_execute($stmt);
    
    echo "<pre>";
    $temDados = false;
    while (odbc_fetch_row($stmt)) {
        $temDados = true;
        $data = odbc_result($stmt, 'data_ref');
        $total = odbc_result($stmt, 'total');
        echo "   - $data: $total votos\n";
    }
    if (!$temDados) {
        echo "   <span class='erro'>❌ Nenhum registro entre 12 e 13/03/2026</span>\n";
    }
    echo "</pre>";
    ?>
</body>
</html>