<?php
// =====================================================================
// DOWNLOAD DO ENCAMINHAMENTO MÉDICO
// A pasta /uploads é bloqueada para acesso direto: o arquivo só é
// entregue para a equipe da clínica ou para o tutor dono do pet.
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

$usuario = exigir_perfil(['tutor', 'recepcionista', 'veterinario', 'administrador']);
$id = (int) ($_GET['id'] ?? 0);

$consulta = db()->prepare('SELECT a.encaminhamento, p.tutor_id FROM agendamentos a JOIN pets p ON p.id = a.pet_id WHERE a.id = ?');
$consulta->execute([$id]);
$agendamento = $consulta->fetch();

if (!$agendamento || !$agendamento['encaminhamento']
    || ($usuario['perfil'] === 'tutor' && (int) $agendamento['tutor_id'] !== (int) $usuario['tutor_id'])) {
    http_response_code(404);
    exit('Arquivo não encontrado.');
}

$caminho = __DIR__ . '/../uploads/' . basename($agendamento['encaminhamento']);

if (!is_file($caminho)) {
    http_response_code(404);
    exit('Arquivo não encontrado.');
}

$tipos = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
$extensao = strtolower(pathinfo($caminho, PATHINFO_EXTENSION));

header('Content-Type: ' . ($tipos[$extensao] ?? 'application/octet-stream'));
header('Content-Disposition: inline; filename="encaminhamento-' . $id . '.' . $extensao . '"');
header('Content-Length: ' . filesize($caminho));
readfile($caminho);
