<?php
// =====================================================================
// CONEXÃO COM O BANCO DE DADOS (PDO)
// =====================================================================

define('DB_HOST', 'localhost');
define('DB_NOME', 'petcare');
define('DB_USUARIO', 'root');
define('DB_SENHA', '');

date_default_timezone_set('America/Sao_Paulo');

// Retorna sempre a mesma conexão durante a requisição
function db()
{
    static $pdo = null;

    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NOME . ';charset=utf8mb4',
                DB_USUARIO,
                DB_SENHA,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $erro) {
            exit('Erro ao conectar ao banco de dados. Verifique o arquivo includes/conexao.php '
                . 'e se o script database/petcare.sql foi importado.');
        }
    }

    return $pdo;
}
