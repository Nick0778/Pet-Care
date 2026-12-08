<?php
// =====================================================================
// EXCLUSÃO DE PET (DELETE)
// O cadastro e a edição ficam em paginas/cadastrar-pet.php
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

exigir_post();
$usuario = exigir_perfil(['tutor', 'recepcionista', 'administrador']);
$padrao = pagina_inicial($usuario['perfil']);
$pet = buscar_pet((int) ($_POST['id'] ?? 0));

if (($_POST['acao'] ?? '') !== 'excluir' || !$pet
    || ($usuario['perfil'] === 'tutor' && (int) $pet['tutor_id'] !== (int) $usuario['tutor_id'])) {
    flash('Pet não encontrado.', 'erro');
    voltar($padrao);
}

// Agendamentos, prontuários e vacinas do pet são removidos em cascata (ON DELETE CASCADE)
db()->prepare('DELETE FROM pets WHERE id = ?')->execute([$pet['id']]);

flash($pet['nome'] . ' foi removido do cadastro.');
voltar($padrao);
