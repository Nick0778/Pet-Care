<?php
// =====================================================================
// EXCLUSÃO DE USUÁRIO (DELETE) - exclusivo do Administrador (RF02)
// O cadastro fica em admin-usuario.php e a edição em admin-edit.php
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

exigir_post();
$usuario = exigir_perfil(['administrador']);
$id = (int) ($_POST['id'] ?? 0);

if (($_POST['acao'] ?? '') !== 'excluir') {
    flash('Ação inválida.', 'erro');
    voltar('admin.php');
}

if ($id === (int) $usuario['id']) {
    flash('Você não pode excluir o próprio usuário.', 'erro');
    voltar('admin.php');
}

// Se for tutor, os dados de tutor, pets e histórico são removidos em cascata
$excluir = db()->prepare('DELETE FROM usuarios WHERE id = ?');
$excluir->execute([$id]);

flash($excluir->rowCount() ? 'Usuário excluído.' : 'Usuário não encontrado.', $excluir->rowCount() ? 'ok' : 'erro');
voltar('admin.php');
