<?php
// =====================================================================
// REGISTRO DE VACINAÇÃO - Veterinário e Administrador
// Todo registro dispara o lembrete de reforço ao tutor (RN04 / RF13)
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

exigir_post();
$usuario = exigir_perfil(['veterinario', 'administrador']);
$padrao = $usuario['perfil'] === 'administrador' ? 'admin.php#page-vacinacao' : 'agendadodia.php#vacinacao';
$pet = buscar_pet((int) ($_POST['pet_id'] ?? 0));

$tipo = trim($_POST['tipo'] ?? '');
$aplicacao = $_POST['data_aplicacao'] ?? '';
$retorno = $_POST['data_retorno'] ?? '';

if (!$pet || $tipo === '') {
    flash('Selecione o pet e informe a vacina.', 'erro');
    voltar($padrao);
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $aplicacao) || $aplicacao > date('Y-m-d')) {
    flash('Informe uma data de aplicação válida (não pode ser futura).', 'erro');
    voltar($padrao);
}
if ($retorno !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $retorno) || $retorno <= $aplicacao)) {
    flash('A data da próxima dose deve ser posterior à aplicação.', 'erro');
    voltar($padrao);
}

$responsavel = trim($_POST['responsavel'] ?? '') ?: $usuario['nome'];

db()->prepare('INSERT INTO vacinas (pet_id, veterinario_id, tipo, fabricante, lote, data_aplicacao, data_retorno, responsavel, observacoes)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
    ->execute([$pet['id'], $usuario['id'], $tipo, trim($_POST['fabricante'] ?? '') ?: null, trim($_POST['lote'] ?? '') ?: null,
        $aplicacao, $retorno ?: null, $responsavel, trim($_POST['observacoes'] ?? '') ?: null]);

// Lembrete automático de reforço vacinal (RN04)
$lembrete = 'A vacina ' . $tipo . ' foi aplicada em ' . $pet['nome'] . ' no dia ' . data_br($aplicacao) . '.';
$lembrete .= $retorno !== ''
    ? ' O reforço está previsto para ' . data_br($retorno) . '. Agende pelo painel do tutor.'
    : ' Não há reforço previsto para esta vacina.';
notificar_tutor($pet['tutor_id'], 'lembrete', 'Lembrete de vacinação - PetCare', $lembrete);

flash('Vacinação registrada e lembrete enviado ao tutor.');
voltar($padrao);
