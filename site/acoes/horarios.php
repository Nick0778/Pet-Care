<?php
// =====================================================================
// HORÁRIOS OCUPADOS DE UMA DATA (RN02 / RNF03)
// Usado pelos formulários de agendamento para bloquear horários já
// reservados assim que a data é escolhida. Retorna JSON.
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

header('Content-Type: application/json; charset=utf-8');

if (!usuario_logado()) {
    http_response_code(401);
    exit(json_encode(['erro' => 'Não autenticado']));
}

$data = $_GET['data'] ?? '';

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
    exit(json_encode(['ocupados' => []]));
}

$ocupados = horarios_ocupados($data);

// Horários de hoje que já passaram também ficam indisponíveis
if ($data === date('Y-m-d')) {
    foreach (HORARIOS as $horario) {
        if ($horario <= date('H:i')) {
            $ocupados[] = $horario;
        }
    }
}

echo json_encode(['ocupados' => array_values(array_unique($ocupados))]);
