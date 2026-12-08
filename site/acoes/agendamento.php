<?php
// =====================================================================
// AÇÕES DE AGENDAMENTO: criar (CREATE), aprovar e cancelar (UPDATE)
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

exigir_post();
$usuario = exigir_perfil(['tutor', 'recepcionista', 'administrador']);
$acao = $_POST['acao'] ?? '';
$padrao = pagina_inicial($usuario['perfil']);

if ($acao === 'criar') {
    $erro = criar_agendamento($_POST, $usuario, $_FILES['encaminhamento'] ?? null);

    if ($erro) {
        flash($erro, 'erro');
        voltar($padrao);
    }

    flash($usuario['perfil'] === 'tutor'
        ? 'Solicitação enviada! Aguarde a confirmação da clínica por e-mail.'
        : 'Agendamento criado e confirmado.');
    voltar($padrao);
}

$id = (int) ($_POST['id'] ?? 0);

if ($acao === 'aprovar') {
    exigir_perfil(['recepcionista', 'administrador']);

    if (aprovar_agendamento($id)) {
        flash('Agendamento aprovado. O tutor foi notificado por e-mail.');
        voltar($padrao);
    }

    // Se o pedido chegou duas vezes (ex.: clique duplo), informa a situação real em vez de um erro
    $situacao = db()->prepare('SELECT status FROM agendamentos WHERE id = ?');
    $situacao->execute([$id]);
    $status = $situacao->fetchColumn();

    if ($status === 'confirmado') {
        flash('Este agendamento já está aprovado.');
    } elseif ($status === 'cancelado') {
        flash('Este agendamento foi cancelado e não pode mais ser aprovado.', 'erro');
    } else {
        flash('Agendamento não encontrado.', 'erro');
    }
    voltar($padrao);
}

if ($acao === 'cancelar') {
    $consulta = db()->prepare("SELECT a.*, p.tutor_id, p.nome AS pet_nome FROM agendamentos a
                               JOIN pets p ON p.id = a.pet_id
                               WHERE a.id = ? AND a.status IN ('pendente', 'confirmado')");
    $consulta->execute([$id]);
    $agendamento = $consulta->fetch();

    // O tutor só cancela os próprios agendamentos
    if (!$agendamento || ($usuario['perfil'] === 'tutor' && (int) $agendamento['tutor_id'] !== (int) $usuario['tutor_id'])) {
        flash('Agendamento não encontrado.', 'erro');
        voltar($padrao);
    }

    db()->prepare("UPDATE agendamentos SET status = 'cancelado' WHERE id = ?")->execute([$id]);

    // Avisa a outra parte pelo chat
    $resumo = SERVICOS[$agendamento['servico']] . ' de ' . $agendamento['pet_nome'] . ' em '
        . data_br($agendamento['data']) . ' às ' . hora($agendamento['horario']);

    if ($usuario['perfil'] === 'tutor') {
        enviar_mensagem($agendamento['tutor_id'], $usuario['id'], false, 'Cancelei o agendamento: ' . $resumo . '.');
    } else {
        enviar_mensagem($agendamento['tutor_id'], $usuario['id'], true, 'Seu agendamento foi cancelado pela clínica: ' . $resumo . '. Fale conosco para remarcar.');
    }

    flash('Agendamento cancelado.');
    voltar($padrao);
}

flash('Ação inválida.', 'erro');
voltar($padrao);
