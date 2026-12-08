<?php
// =====================================================================
// CHAT ENTRE TUTOR E CLÍNICA (RF08): enviar mensagem
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

exigir_post();
$usuario = exigir_perfil(['tutor', 'recepcionista', 'veterinario', 'administrador']);
$texto = trim($_POST['texto'] ?? '');
$padrao = pagina_inicial($usuario['perfil']);

if ($texto === '') {
    flash('Escreva uma mensagem antes de enviar.', 'erro');
    voltar($padrao);
}

if ($usuario['perfil'] === 'tutor') {
    // O tutor sempre escreve na própria conversa
    enviar_mensagem($usuario['tutor_id'], $usuario['id'], false, $texto);
} else {
    $tutor_id = (int) ($_POST['tutor_id'] ?? 0);
    $existe = db()->prepare('SELECT id FROM tutores WHERE id = ?');
    $existe->execute([$tutor_id]);

    if (!$existe->fetch()) {
        flash('Selecione um tutor para conversar.', 'erro');
        voltar($padrao);
    }

    enviar_mensagem($tutor_id, $usuario['id'], true, $texto);
}

voltar($padrao);
