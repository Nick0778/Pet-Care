<?php
// =====================================================================
// FUNÇÕES COMPARTILHADAS DO SISTEMA PETCARE
// Incluído no topo de todas as páginas PHP e de todas as ações.
// =====================================================================

require_once __DIR__ . '/conexao.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Horários oferecidos no calendário de agendamento (RN02)
const HORARIOS = ['08:00', '09:00', '10:00', '11:00', '13:30', '14:30', '15:30', '16:30'];

const SERVICOS = [
    'consulta'   => 'Consulta Médica',
    'exame'      => 'Exame Laboratorial',
    'banho_tosa' => 'Banho e Tosa',
    'vacina'     => 'Vacinação',
];

const ICONES_SERVICO = [
    'consulta'   => 'estetoscopio.png',
    'exame'      => 'exame.png',
    'banho_tosa' => 'tosa.png',
    'vacina'     => 'vacina.png',
];

const STATUS_AGENDAMENTO = [
    'pendente'   => 'Aguardando confirmação',
    'confirmado' => 'Confirmado',
    'cancelado'  => 'Cancelado',
    'concluido'  => 'Concluído',
];

const PERFIS = [
    'tutor'         => 'Tutor',
    'recepcionista' => 'Recepcionista',
    'veterinario'   => 'Veterinário',
    'administrador' => 'Administrador',
];

const ESPECIES = ['cao' => 'Cão', 'gato' => 'Gato'];

const UNIDADES = ['PetCare Madureira', 'PetCare Centro'];

// ---------------------------------------------------------------------
// UTILITÁRIOS
// ---------------------------------------------------------------------

// Escapa texto antes de exibir no HTML (evita XSS)
function e($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function redirecionar($destino)
{
    header('Location: ' . $destino);
    exit;
}

// Volta para a página indicada no campo "voltar" do formulário (usado pelas ações)
function voltar($padrao)
{
    $voltar = $_POST['voltar'] ?? $_GET['voltar'] ?? '';

    // Só aceita páginas internas da pasta /paginas (ex.: "admin.php#page-pets")
    if (!preg_match('/^[a-z0-9\-]+\.php([?#][a-zA-Z0-9=&#_\-]*)?$/', $voltar)) {
        $voltar = $padrao;
    }

    redirecionar('../paginas/' . $voltar);
}

// Mensagens de aviso exibidas após um redirecionamento
function flash($mensagem, $tipo = 'ok')
{
    $_SESSION['flash'] = ['mensagem' => $mensagem, 'tipo' => $tipo];
}

function mostrar_flash()
{
    if (empty($_SESSION['flash'])) {
        return;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    $cor = $flash['tipo'] === 'erro' ? '#b42318;background:#fdecec;border-color:#f5c2c0' : '#1f7a4a;background:#e7f6ee;border-color:#b7e4c9';

    echo '<div onclick="this.remove()" title="Clique para fechar" style="position:fixed;top:16px;left:50%;'
        . 'transform:translateX(-50%);z-index:9999;max-width:90%;padding:12px 20px;border:1px solid;'
        . 'border-radius:10px;font:600 14px \'Segoe UI\',sans-serif;box-shadow:0 8px 24px rgba(0,0,0,.12);'
        . 'cursor:pointer;color:' . $cor . '">' . e($flash['mensagem']) . '</div>';
}

function data_br($data)
{
    return $data ? date('d/m/Y', strtotime($data)) : '-';
}

function hora($horario)
{
    return substr((string) $horario, 0, 5);
}

// Idade aproximada a partir da data de nascimento ("5 anos", "7 meses")
function idade($nascimento)
{
    $diferenca = (new DateTime($nascimento))->diff(new DateTime());

    if ($diferenca->y > 0) {
        return $diferenca->y . ($diferenca->y === 1 ? ' ano' : ' anos');
    }

    return $diferenca->m . ($diferenca->m === 1 ? ' mês' : ' meses');
}

// Iniciais para os avatares (ex.: "Ana Paula" -> "AP")
function iniciais($nome)
{
    $partes = preg_split('/\s+/', trim($nome));
    $letras = mb_substr($partes[0], 0, 1) . (count($partes) > 1 ? mb_substr(end($partes), 0, 1) : '');

    return mb_strtoupper($letras);
}

// ---------------------------------------------------------------------
// LOGIN E PERMISSÕES (RF01 / RF03)
// ---------------------------------------------------------------------

// Confere o usuário da sessão no banco a cada requisição. Assim, se a conta foi
// excluída, inativada ou o banco foi recriado, a sessão antiga é encerrada em vez
// de causar erros, e mudanças de nome ou perfil valem imediatamente.
function usuario_logado()
{
    static $conferido = false;

    if (empty($_SESSION['usuario'])) {
        return null;
    }

    if (!$conferido) {
        $conferido = true;
        $consulta = db()->prepare('SELECT u.id, u.nome, u.perfil, u.ativo, t.id AS tutor_id
                                   FROM usuarios u LEFT JOIN tutores t ON t.usuario_id = u.id WHERE u.id = ?');
        $consulta->execute([$_SESSION['usuario']['id']]);
        $atual = $consulta->fetch();

        if (!$atual || !$atual['ativo'] || ($atual['perfil'] === 'tutor' && !$atual['tutor_id'])) {
            unset($_SESSION['usuario']);
            flash('Sua sessão expirou ou a conta não está mais disponível. Faça login novamente.', 'erro');
            return null;
        }

        $_SESSION['usuario'] = [
            'id'       => $atual['id'],
            'nome'     => $atual['nome'],
            'perfil'   => $atual['perfil'],
            'tutor_id' => $atual['tutor_id'],
        ];
    }

    return $_SESSION['usuario'];
}

// Bloqueia a página para quem não tem um dos perfis informados.
// O Administrador herda Recepcionista e Veterinário (RF03), por isso
// as páginas desses perfis também listam 'administrador'.
function exigir_perfil(array $perfis)
{
    $usuario = usuario_logado();

    if (!$usuario) {
        flash('Faça login para continuar.', 'erro');
        redirecionar(basename(dirname($_SERVER['SCRIPT_NAME'])) === 'acoes' ? '../paginas/login.php' : 'login.php');
    }

    if (!in_array($usuario['perfil'], $perfis, true)) {
        http_response_code(403);
        exit('Acesso negado para o seu perfil. <a href="../acoes/logout.php">Sair</a>');
    }

    return $usuario;
}

// Página inicial de cada perfil após o login
function pagina_inicial($perfil)
{
    $paginas = [
        'tutor'         => 'painel-tutor.php',
        'recepcionista' => 'dashboard-recepcionista.php',
        'veterinario'   => 'agendadodia.php',
        'administrador' => 'admin.php',
    ];

    return $paginas[$perfil] ?? 'login.php';
}

// Somente requisições POST nas ações que alteram dados
function exigir_post()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Método não permitido.');
    }
}

// ---------------------------------------------------------------------
// CONSULTAS REUTILIZADAS EM VÁRIAS PÁGINAS
// ---------------------------------------------------------------------

// Pets com os dados do tutor (filtro opcional por nome do pet ou tutor)
function listar_pets($busca = '', $tutor_id = null)
{
    $sql = 'SELECT p.*, t.id AS tutor_id, u.nome AS tutor_nome, u.telefone AS tutor_telefone, u.email AS tutor_email,
                   (SELECT COUNT(*) FROM vacinas v WHERE v.pet_id = p.id) AS total_vacinas,
                   (SELECT COUNT(*) FROM prontuarios r WHERE r.pet_id = p.id) AS total_registros
            FROM pets p
            JOIN tutores t ON t.id = p.tutor_id
            JOIN usuarios u ON u.id = t.usuario_id
            WHERE (p.nome LIKE :busca1 OR u.nome LIKE :busca2)';
    $parametros = ['busca1' => '%' . $busca . '%', 'busca2' => '%' . $busca . '%'];

    if ($tutor_id) {
        $sql .= ' AND p.tutor_id = :tutor';
        $parametros['tutor'] = $tutor_id;
    }

    $consulta = db()->prepare($sql . ' ORDER BY p.nome');
    $consulta->execute($parametros);

    return $consulta->fetchAll();
}

function listar_tutores()
{
    return db()->query("SELECT t.id, u.nome, u.telefone FROM tutores t JOIN usuarios u ON u.id = t.usuario_id
                        WHERE u.perfil = 'tutor' ORDER BY u.nome")->fetchAll();
}

// Agendamentos com pet e tutor. $filtros: status, data, de, ate, tutor_id
function listar_agendamentos(array $filtros = [], $ordem = 'a.data, a.horario')
{
    $sql = 'SELECT a.*, p.nome AS pet_nome, p.especie, p.raca, t.id AS tutor_id,
                   u.nome AS tutor_nome, u.telefone AS tutor_telefone
            FROM agendamentos a
            JOIN pets p ON p.id = a.pet_id
            JOIN tutores t ON t.id = p.tutor_id
            JOIN usuarios u ON u.id = t.usuario_id
            WHERE 1 = 1';
    $parametros = [];

    if (!empty($filtros['status'])) {
        $sql .= ' AND a.status = :status';
        $parametros['status'] = $filtros['status'];
    }
    if (!empty($filtros['data'])) {
        $sql .= ' AND a.data = :data';
        $parametros['data'] = $filtros['data'];
    }
    if (!empty($filtros['de'])) {
        $sql .= ' AND a.data >= :de';
        $parametros['de'] = $filtros['de'];
    }
    if (!empty($filtros['ate'])) {
        $sql .= ' AND a.data <= :ate';
        $parametros['ate'] = $filtros['ate'];
    }
    if (!empty($filtros['tutor_id'])) {
        $sql .= ' AND t.id = :tutor';
        $parametros['tutor'] = $filtros['tutor_id'];
    }

    $consulta = db()->prepare($sql . ' ORDER BY ' . $ordem);
    $consulta->execute($parametros);

    return $consulta->fetchAll();
}

function buscar_pet($pet_id)
{
    $pets = db()->prepare('SELECT p.*, u.nome AS tutor_nome, u.telefone AS tutor_telefone, u.email AS tutor_email
                           FROM pets p JOIN tutores t ON t.id = p.tutor_id JOIN usuarios u ON u.id = t.usuario_id
                           WHERE p.id = ?');
    $pets->execute([$pet_id]);

    return $pets->fetch();
}

// Mensagens do chat de um tutor, em ordem cronológica
function listar_mensagens($tutor_id)
{
    $mensagens = db()->prepare('SELECT * FROM mensagens WHERE tutor_id = ? ORDER BY enviado_em, id');
    $mensagens->execute([$tutor_id]);

    return $mensagens->fetchAll();
}

// Tutores que já possuem conversa, a mais recente primeiro
function listar_conversas()
{
    return db()->query('SELECT t.id, u.nome, u.telefone, MAX(m.enviado_em) AS ultima
                        FROM mensagens m JOIN tutores t ON t.id = m.tutor_id JOIN usuarios u ON u.id = t.usuario_id
                        GROUP BY t.id, u.nome, u.telefone ORDER BY ultima DESC')->fetchAll();
}

// ---------------------------------------------------------------------
// AGENDAMENTOS (RF06, RF07, RN02, RN05, RN08)
// ---------------------------------------------------------------------

// Horários já reservados em uma data (pendentes e confirmados bloqueiam o horário)
function horarios_ocupados($data)
{
    // Domingo a clínica está fechada: todos os horários ficam indisponíveis
    if (date('w', strtotime($data)) === '0') {
        return HORARIOS;
    }

    $consulta = db()->prepare("SELECT TIME_FORMAT(horario, '%H:%i') FROM agendamentos
                               WHERE data = ? AND status IN ('pendente', 'confirmado')");
    $consulta->execute([$data]);

    return $consulta->fetchAll(PDO::FETCH_COLUMN);
}

// Salva o encaminhamento médico enviado (somente PDF, JPG e PNG - RNF04)
// Retorna [nome_do_arquivo, mensagem_de_erro]
function salvar_encaminhamento($arquivo)
{
    if (empty($arquivo) || $arquivo['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, 'Para exames é obrigatório enviar o encaminhamento médico (PDF, JPG ou PNG).'];
    }
    if ($arquivo['error'] !== UPLOAD_ERR_OK || $arquivo['size'] > 5 * 1024 * 1024) {
        return [null, 'Não foi possível enviar o arquivo. O tamanho máximo é 5 MB.'];
    }

    $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
    $permitidos = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];

    if (!isset($permitidos[$extensao])) {
        return [null, 'Formato inválido. Envie o encaminhamento em PDF, JPG ou PNG.'];
    }
    if (function_exists('mime_content_type') && mime_content_type($arquivo['tmp_name']) !== $permitidos[$extensao]) {
        return [null, 'O conteúdo do arquivo não corresponde a um PDF, JPG ou PNG.'];
    }

    // Nome aleatório para o arquivo não poder ser adivinhado (RNF02)
    $nome = bin2hex(random_bytes(12)) . '.' . $extensao;

    if (!move_uploaded_file($arquivo['tmp_name'], __DIR__ . '/../uploads/' . $nome)) {
        return [null, 'Não foi possível salvar o arquivo no servidor.'];
    }

    return [$nome, null];
}

// Cria um agendamento. Retorna uma mensagem de erro ou null se deu certo.
// Pedidos do tutor ficam "pendente" (RN08); os feitos pela equipe já nascem confirmados.
function criar_agendamento(array $dados, array $usuario, $arquivo = null)
{
    $pet_id = (int) ($dados['pet_id'] ?? 0);
    $servico = $dados['servico'] ?? '';
    $data = $dados['data'] ?? '';
    $horario = $dados['horario'] ?? '';
    $unidade = in_array($dados['unidade'] ?? '', UNIDADES, true) ? $dados['unidade'] : UNIDADES[0];
    $observacoes = trim($dados['observacoes'] ?? '');

    $pet = buscar_pet($pet_id);

    if (!$pet) {
        return 'Selecione um pet válido.';
    }
    // O tutor só pode agendar para os próprios pets (RN01)
    if ($usuario['perfil'] === 'tutor' && (int) $pet['tutor_id'] !== (int) $usuario['tutor_id']) {
        return 'Este pet não pertence à sua conta.';
    }
    if (!isset(SERVICOS[$servico])) {
        return 'Selecione um tipo de serviço válido.';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) || $data < date('Y-m-d')) {
        return 'Escolha uma data a partir de hoje.';
    }
    if (date('w', strtotime($data)) === '0') {
        return 'A clínica não abre aos domingos. Escolha outro dia.';
    }
    if (!in_array($horario, HORARIOS, true)) {
        return 'Selecione um horário disponível.';
    }
    if ($data === date('Y-m-d') && $horario <= date('H:i')) {
        return 'Este horário de hoje já passou. Escolha outro.';
    }
    // Evita o duplo agendamento (RN02 / RNF03)
    if (in_array($horario, horarios_ocupados($data), true)) {
        return 'Este horário não está mais disponível. Escolha outro horário.';
    }

    $encaminhamento = null;
    if ($servico === 'exame') {
        [$encaminhamento, $erro] = salvar_encaminhamento($arquivo);
        if ($erro) {
            return $erro;
        }
    }

    $equipe = $usuario['perfil'] !== 'tutor';
    $status = $equipe ? 'confirmado' : 'pendente';

    db()->prepare('INSERT INTO agendamentos (pet_id, servico, data, horario, unidade, observacoes, encaminhamento, status, criado_por)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$pet_id, $servico, $data, $horario, $unidade, $observacoes ?: null, $encaminhamento, $status, $usuario['id']]);

    $resumo = SERVICOS[$servico] . ' de ' . $pet['nome'] . ' em ' . data_br($data) . ' às ' . $horario . ' (' . $unidade . ')';

    if ($equipe) {
        notificar_tutor($pet['tutor_id'], 'confirmacao', 'Agendamento confirmado - PetCare', 'Seu agendamento foi confirmado: ' . $resumo . '.');
    } else {
        // Abre automaticamente o canal de chat com a clínica (RF08)
        enviar_mensagem($pet['tutor_id'], null, true, 'Recebemos sua solicitação: ' . $resumo
            . '. Ela será analisada pela nossa equipe e você receberá a confirmação por e-mail. Fique à vontade para tirar dúvidas por aqui!');
    }

    return null;
}

// Aprova um pedido pendente e envia o e-mail de confirmação (RF09 / RF10 / RN03)
function aprovar_agendamento($id)
{
    $agendamento = db()->prepare("SELECT a.*, p.nome AS pet_nome, p.tutor_id FROM agendamentos a
                                  JOIN pets p ON p.id = a.pet_id WHERE a.id = ? AND a.status = 'pendente'");
    $agendamento->execute([$id]);
    $agendamento = $agendamento->fetch();

    if (!$agendamento) {
        return false;
    }

    db()->prepare("UPDATE agendamentos SET status = 'confirmado' WHERE id = ?")->execute([$id]);

    notificar_tutor($agendamento['tutor_id'], 'confirmacao', 'Agendamento confirmado - PetCare',
        'Seu agendamento foi confirmado: ' . SERVICOS[$agendamento['servico']] . ' de ' . $agendamento['pet_nome']
        . ' em ' . data_br($agendamento['data']) . ' às ' . hora($agendamento['horario']) . ' (' . $agendamento['unidade'] . ').');

    return true;
}

// ---------------------------------------------------------------------
// CHAT E NOTIFICAÇÕES
// ---------------------------------------------------------------------

function enviar_mensagem($tutor_id, $remetente_id, $da_clinica, $texto)
{
    db()->prepare('INSERT INTO mensagens (tutor_id, remetente_id, da_clinica, texto) VALUES (?, ?, ?, ?)')
        ->execute([$tutor_id, $remetente_id, $da_clinica ? 1 : 0, $texto]);
}

// Envia um e-mail ao tutor, registra a notificação e copia o aviso no chat.
function notificar_tutor($tutor_id, $tipo, $assunto, $mensagem)
{
    $tutor = db()->prepare('SELECT u.nome, u.email FROM tutores t JOIN usuarios u ON u.id = t.usuario_id WHERE t.id = ?');
    $tutor->execute([$tutor_id]);
    $tutor = $tutor->fetch();

    if (!$tutor) {
        return;
    }

    $corpo = 'Olá, ' . $tutor['nome'] . "!\n\n" . $mensagem . "\n\nEquipe PetCare";
    $cabecalhos = "From: PetCare <nao-responda@petcare.com>\r\nContent-Type: text/plain; charset=UTF-8";
    $enviado = @mail($tutor['email'], $assunto, $corpo, $cabecalhos);

    db()->prepare('INSERT INTO notificacoes (tutor_id, tipo, assunto, mensagem, enviado) VALUES (?, ?, ?, ?, ?)')
        ->execute([$tutor_id, $tipo, $assunto, $mensagem, $enviado ? 1 : 0]);

    enviar_mensagem($tutor_id, null, true, ($tipo === 'lembrete' ? '🔔 Lembrete: ' : '✅ ') . $mensagem);
}
