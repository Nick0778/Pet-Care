<?php
// =====================================================================
// ATUALIZAÇÃO DO PRONTUÁRIO - Veterinário e Administrador
// Todo registro dispara o lembrete ao tutor
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

exigir_post();
$usuario = exigir_perfil(['veterinario', 'administrador']);
$pet = buscar_pet((int) ($_POST['pet_id'] ?? 0));

if (!$pet) {
    flash('Selecione um pet válido.', 'erro');
    voltar('agendadodia.php#prontuarios');
}

$data = $_POST['data_atendimento'] ?? '';
$peso = $_POST['peso'] ?? '';
$tipo = ($_POST['tipo'] ?? '') === 'revisao' ? 'revisao' : 'normal';
$sintomas = trim($_POST['sintomas'] ?? '');
$diagnostico = trim($_POST['diagnostico'] ?? '');
$exames = trim($_POST['exames'] ?? '');
$tratamento = trim($_POST['tratamento'] ?? '');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) || $data > date('Y-m-d')) {
    flash('Informe uma data de atendimento válida (não pode ser futura).', 'erro');
    voltar('fichapet.php?pet=' . $pet['id']);
}
if ($peso !== '' && (!is_numeric($peso) || $peso <= 0 || $peso > 200)) {
    flash('Informe um peso válido em kg.', 'erro');
    voltar('fichapet.php?pet=' . $pet['id']);
}
if ($sintomas === '' && $diagnostico === '') {
    flash('Preencha ao menos os sintomas ou o diagnóstico.', 'erro');
    voltar('fichapet.php?pet=' . $pet['id']);
}

db()->prepare('INSERT INTO prontuarios (pet_id, veterinario_id, data_atendimento, peso, tipo, sintomas, diagnostico, exames, tratamento)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
    ->execute([$pet['id'], $usuario['id'], $data, $peso === '' ? null : $peso, $tipo,
        $sintomas ?: null, $diagnostico ?: null, $exames ?: null, $tratamento ?: null]);

// Mantém o peso do pet atualizado e, na primeira consulta, completa sexo e pelagem
if ($peso !== '') {
    db()->prepare('UPDATE pets SET peso = ? WHERE id = ?')->execute([$peso, $pet['id']]);
}
if (in_array($_POST['sexo'] ?? '', ['macho', 'femea'], true)) {
    db()->prepare('UPDATE pets SET sexo = ? WHERE id = ?')->execute([$_POST['sexo'], $pet['id']]);
}
if (trim($_POST['pelagem'] ?? '') !== '') {
    db()->prepare('UPDATE pets SET pelagem = ? WHERE id = ?')->execute([trim($_POST['pelagem']), $pet['id']]);
}

// Lembrete automático ao tutor (RN04)
$lembrete = 'O prontuário de ' . $pet['nome'] . ' foi atualizado após o atendimento de ' . data_br($data) . '.';
if ($exames !== '') {
    $lembrete .= ' Exames solicitados: ' . $exames . '.';
}
$lembrete .= ' Lembre-se de agendar o retorno e os próximos exames pelo painel do tutor.';
notificar_tutor($pet['tutor_id'], 'lembrete', 'Lembrete de retorno - PetCare', $lembrete);

flash('Prontuário salvo e lembrete enviado ao tutor.');
redirecionar('../paginas/fichapet.php?pet=' . $pet['id']);
