<?php
function conectarBanco() {
    $serverName = "10.30.0.190";
    $database = "DADOSADV";
    $username = "ijadmin";
    $password = "ijadmin";

    $conn = odbc_connect("Driver={SQL Server};Server=$serverName;Database=$database;", $username, $password);

    if (!$conn) {
        die("Erro na conexão: " . odbc_errormsg());
    }

    return $conn;
}
?>
