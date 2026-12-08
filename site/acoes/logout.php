<?php
// Encerra a sessão do usuário e volta para a página inicial
require_once __DIR__ . '/../includes/funcoes.php';

$_SESSION = [];
session_destroy();

redirecionar('../primeirapagina.html');
