<?php
// =====================================================================
// PAINEL DO ADMINISTRADOR
// Gestão de usuários (CRUD completo - RF02) e, por herança (RF03),
// todas as funções da Recepcionista e do Veterinário.
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

$usuario = exigir_perfil(['administrador']);
$nome = $usuario['nome'];
$hoje = date('Y-m-d');

// 1. Usuários (READ com busca e filtro por perfil)
$busca = trim($_GET['q'] ?? '');
$filtro_perfil = isset(PERFIS[$_GET['perfil'] ?? '']) ? $_GET['perfil'] : '';
$sql = 'SELECT * FROM usuarios WHERE (nome LIKE ? OR email LIKE ?)';
$parametros = ['%' . $busca . '%', '%' . $busca . '%'];
if ($filtro_perfil) {
    $sql .= ' AND perfil = ?';
    $parametros[] = $filtro_perfil;
}
$consulta = db()->prepare($sql . ' ORDER BY nome');
$consulta->execute($parametros);
$usuarios = $consulta->fetchAll();
$cores_perfil = ['tutor' => 'blue', 'veterinario' => 'purple', 'recepcionista' => 'pink', 'administrador' => 'purple'];

// 2 a 5. Funções da recepção
$pendentes = listar_agendamentos(['status' => 'pendente']);
$inicio_semana = date('Y-m-d', strtotime($hoje . ' -' . ((date('w') + 6) % 7) . ' days')); // segunda-feira
$dias_semana = [];
for ($i = 0; $i < 7; $i++) {
    $dias_semana[] = date('Y-m-d', strtotime($inicio_semana . " +$i days"));
}
$nomes_dias = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'];
$dia_agenda = in_array($_GET['dia'] ?? '', $dias_semana, true) ? $_GET['dia'] : $hoje;
$agenda_dia_escolhido = listar_agendamentos(['status' => 'confirmado', 'data' => $dia_agenda]);
$tutores = listar_tutores();
$pets = listar_pets();

// 6 a 8. Funções do veterinário
$agenda_hoje = listar_agendamentos(['status' => 'confirmado', 'data' => $hoje]);
$pet_prontuario = buscar_pet((int) ($_GET['pet'] ?? ($pets[0]['id'] ?? 0)));
$registros = [];
if ($pet_prontuario) {
    $consulta = db()->prepare('SELECT r.*, u.nome AS veterinario FROM prontuarios r LEFT JOIN usuarios u ON u.id = r.veterinario_id
                               WHERE r.pet_id = ? ORDER BY r.data_atendimento DESC, r.id DESC');
    $consulta->execute([$pet_prontuario['id']]);
    $registros = $consulta->fetchAll();
}
$vacinas_recentes = db()->query('SELECT v.*, p.nome AS pet_nome FROM vacinas v JOIN pets p ON p.id = v.pet_id
                                 ORDER BY v.data_aplicacao DESC, v.id DESC LIMIT 5')->fetchAll();
$meses = ['JAN', 'FEV', 'MAR', 'ABR', 'MAI', 'JUN', 'JUL', 'AGO', 'SET', 'OUT', 'NOV', 'DEZ'];

// 9. Chat
$conversas = listar_conversas();
$tutor_chat = (int) ($_GET['tutor'] ?? ($conversas[0]['id'] ?? 0));
$mensagens = $tutor_chat ? listar_mensagens($tutor_chat) : [];
$info_tutor = null;
foreach ($tutores as $t) {
    if ((int) $t['id'] === $tutor_chat) {
        $info_tutor = $t;
    }
}
$pets_tutor = $info_tutor ? listar_pets('', $tutor_chat) : [];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PetCare - Sistema Administrativo</title>
    <link rel="stylesheet" href="../css/adminCSS.css">
	<link rel="icon" type="image/png" href="../images/logopet.png">
  <!-- Calendário em português (dd/mm/aaaa) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
  <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/pt.js"></script>
  <script src="../js/datas.js"></script>
</head>
<body>
    <?php mostrar_flash(); ?>

    <div class="app">

        <!-- BARRA SUPERIOR -->
        <header class="topbar">
            <a style="text-decoration: none" href="../primeirapagina.html" class="brand">
                <img src="../images/logo.png" class="logo" alt="Logo">
                <span>PetCare</span>
            </a>

            <div class="top-user">
                <div>
                    <strong><?= e($nome) ?></strong>
                    <small>Administrador(a)</small>
                </div>
                <a href="../acoes/logout.php" class="logout">Sair</a>
            </div>
        </header>

        <div class="layout">

            <!-- MENU LATERAL (Ajustado com a 2ª imagem) -->
            <aside class="sidebar">
                <div class="clinic">
                    <span class="greeting">Olá,</span>
                    <strong><?= e($nome) ?>!</strong>
                    <span>Administrador(a)</span>
                    <small class="sync-status">Sincronizado: <?= date('H:i:s') ?></small>
                </div>

                <nav>
                    <!-- Seção: GESTÃO -->
                    <div class="nav-section">
                        <div class="nav-label">GESTÃO</div>
                        <ul class="nav-list">
                            <li>
                                <button class="nav-item active" data-page="page-usuarios">
                                    <span class="icon"><img src="../images/pet-menu.png" alt="Usuários"></span>
                                    <span class="label">Usuários</span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <!-- Seção: ATENDIMENTO -->
                    <div class="nav-section">
                        <div class="nav-label">ATENDIMENTO</div>
                        <ul class="nav-list">
                            <li>
                                <button class="nav-item" data-page="page-solicitacoes">
                                    <span class="icon"><img src="../images/ampulheta.png" alt="Solicitações"></span>
                                    <span class="label">Solicitações</span>
                                    <span class="badge"><?= count($pendentes) ?></span>
                                </button>
                            </li>
                            <li>
                                <button class="nav-item" data-page="page-agenda-semanal">
                                    <span class="icon"><img src="../images/calendario.png" alt="Agenda"></span>
                                    <span class="label">Agenda</span>
                                </button>
                            </li>
                            <li>
                                <button class="nav-item" data-page="page-novo-agendamento">
                                    <span class="icon"><img src="../images/prancheta.webp" alt="Agendamento"></span>
                                    <span class="label">Novo Agendamento</span>
                                </button>
                            </li>
                            <li>
                                <button class="nav-item" data-page="page-pets">
                                    <span class="icon"><img src="../images/casa-cachorro.png" alt="Pets e Tutores"></span>
                                    <span class="label">Pets e Tutores</span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <!-- Seção: CLÍNICO -->
                    <div class="nav-section">
                        <div class="nav-label">CLÍNICO</div>
                        <ul class="nav-list">
                            <li>
                                <button class="nav-item" data-page="page-agenda-dia">
                                    <span class="icon"><img src="../images/exame.png" alt="Agenda do dia"></span>
                                    <span class="label">Agenda do Dia</span>
                                </button>
                            </li>
                            <li>
                                <button class="nav-item" data-page="page-prontuarios">
                                    <span class="icon"><img src="../images/prancheta.webp" alt="Prontuários"></span>
                                    <span class="label">Prontuários</span>
                                </button>
                            </li>
                            <li>
                                <button class="nav-item" data-page="page-vacinacao">
                                    <span class="icon"><img src="../images/vacina.png" alt="Vacinação"></span>
                                    <span class="label">Vacinação</span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <!-- Seção: COMUNICAÇÃO -->
                    <div class="nav-section">
                        <div class="nav-label">COMUNICAÇÃO</div>
                        <ul class="nav-list">
                            <li>
                                <button class="nav-item" data-page="page-chat">
                                    <a class="icon"><img src="../images/balao.png" alt="Chat"></a>
                                    <span class="label">Chat</span>
                                </button>
                            </li>
                        </ul>
                    </div>
                </nav>
            </aside>

            <!-- CONTEÚDO DA PÁGINA -->
            <main class="content">

                <!-- 1. USUÁRIOS -->
                <section class="page active-page" id="page-usuarios">
                    <div class="page-head">
                        <div>
                            <h1>Gerenciar Usuários</h1>
                            <p>Gerencie os usuários cadastrados no sistema.</p>
                        </div>
                        <a href="admin-usuario.php" class="primary-btn">+ Novo Usuário</a>
                    </div>

                    <!-- Busca e filtro enviados por GET -->
                    <form class="filters" action="admin.php#page-usuarios" method="get">
                        <input type="text" name="q" placeholder="Buscar por nome ou e-mail" value="<?= e($busca) ?>">
                        <button class="filter <?= $filtro_perfil === '' ? 'active' : '' ?>" name="perfil" value="">Todos</button>
                        <button class="filter <?= $filtro_perfil === 'tutor' ? 'active' : '' ?>" name="perfil" value="tutor">Tutores</button>
                        <button class="filter <?= $filtro_perfil === 'veterinario' ? 'active' : '' ?>" name="perfil" value="veterinario">Veterinários</button>
                        <button class="filter <?= $filtro_perfil === 'recepcionista' ? 'active' : '' ?>" name="perfil" value="recepcionista">Recepcionistas</button>
                        <button class="filter <?= $filtro_perfil === 'administrador' ? 'active' : '' ?>" name="perfil" value="administrador">Administradores</button>
                    </form>

                    <div class="card table-card">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>E-mail</th>
                                    <th>Função</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!$usuarios): ?>
                                    <tr><td colspan="5">Nenhum usuário encontrado.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($usuarios as $u): ?>
                                <tr>
                                    <td><?= e($u['nome']) ?></td>
                                    <td><?= e($u['email']) ?></td>
                                    <td><span class="tag <?= $cores_perfil[$u['perfil']] ?>"><?= PERFIS[$u['perfil']] ?></span></td>
                                    <td><span class="status <?= $u['ativo'] ? 'ok' : 'off' ?>"><?= $u['ativo'] ? 'Ativo' : 'Inativo' ?></span></td>
                                    <td>
                                        <a href="admin-edit.php?id=<?= (int) $u['id'] ?>">Editar  </a>
                                        <?php if ((int) $u['id'] !== (int) $usuario['id']): ?>
                                        <form action="../acoes/usuario.php" method="post" style="display:inline" onsubmit="return confirm('Excluir o usuário <?= e($u['nome']) ?>? Esta ação não pode ser desfeita.');">
                                            <input type="hidden" name="acao" value="excluir">
                                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                            <button class="action danger">Excluir</button>
                                        </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- 2. SOLICITAÇÕES -->
<section class="page" id="page-solicitacoes">
    <div class="page-head">
        <div class="title-with-pill">
            <h1>Solicitações Pendentes</h1>
            <span class="pending-pill"><?= count($pendentes) ?> pendente(s)</span>
        </div>
    </div>

    <div class="request-list">
        <?php if (!$pendentes): ?>
            <p>Nenhuma solicitação aguardando aprovação.</p>
        <?php endif; ?>
        <?php foreach ($pendentes as $a): ?>
        <div class="request card">
            <div class="avatar-box">
                <span class="icon"><?= $a['servico'] === 'exame' ? '📋' : ($a['servico'] === 'consulta' ? '🩺' : '🐾') ?></span>
            </div>
            <div class="request-info">
                <h3 class="service-title"><?= e(SERVICOS[$a['servico']]) ?></h3>
                <p><strong>Pet:</strong> <?= e($a['pet_nome']) ?> <span>(<?= ESPECIES[$a['especie']] ?> - <?= e($a['raca']) ?>)</span></p>
                <p><strong>Tutor:</strong> <?= e($a['tutor_nome']) ?> · <?= e($a['tutor_telefone']) ?></p>
                <p><strong>Data:</strong> <?= data_br($a['data']) ?> às <?= hora($a['horario']) ?> · <?= e($a['unidade']) ?></p>
                <?php if ($a['observacoes']): ?>
                    <p class="obs">"<?= e($a['observacoes']) ?>"</p>
                <?php endif; ?>
                <?php if ($a['encaminhamento']): ?>
                    <a href="../acoes/arquivo.php?id=<?= (int) $a['id'] ?>" target="_blank" class="attachment-link">Ver anexo: encaminhamento médico</a>
                <?php endif; ?>
            </div>
            <div class="request-actions">
                <form action="../acoes/agendamento.php" method="post">
                    <input type="hidden" name="acao" value="aprovar">
                    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                    <input type="hidden" name="voltar" value="admin.php#page-solicitacoes">
                    <button class="approve-btn">Aprovar</button>
                </form>
                <form action="../acoes/agendamento.php" method="post" onsubmit="return confirm('Cancelar esta solicitação?');">
                    <input type="hidden" name="acao" value="cancelar">
                    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                    <input type="hidden" name="voltar" value="admin.php#page-solicitacoes">
                    <button class="cancel-btn">Cancelar</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

                <!-- 3. AGENDA SEMANAL -->
                <section class="page" id="page-agenda-semanal">
                    <div class="page-head">
                        <div>
                            <h1>Agenda Semanal</h1>
                            <p>Visualize os agendamentos da semana.</p>
                        </div>
                    </div>

                    <!-- Cada dia da semana atual reabre a página filtrando aquele dia -->
                    <form class="week" action="admin.php#page-agenda-semanal" method="get">
                        <?php foreach ($dias_semana as $i => $dia): ?>
                        <button class="day <?= $dia === $dia_agenda ? 'selected' : '' ?>" name="dia" value="<?= $dia ?>"><b><?= $nomes_dias[$i] ?></b><span><?= date('d', strtotime($dia)) ?></span></button>
                        <?php endforeach; ?>
                    </form>

                    <div class="section-title">Confirmados <span><?= count($agenda_dia_escolhido) ?></span></div>
                    <div class="appointments">
                        <?php if (!$agenda_dia_escolhido): ?>
                            <p>Nenhum agendamento confirmado em <?= data_br($dia_agenda) ?>.</p>
                        <?php endif; ?>
                        <?php foreach ($agenda_dia_escolhido as $a): ?>
                        <div class="appointment card">
                            <b><?= hora($a['horario']) ?></b>
                            <span><?= e($a['pet_nome']) ?> — <?= e($a['raca']) ?> (<?= e($a['tutor_nome']) ?>)</span>
                            <small><?= e(SERVICOS[$a['servico']]) ?></small>
                            <form action="../acoes/agendamento.php" method="post" onsubmit="return confirm('Cancelar este agendamento?');">
                                <input type="hidden" name="acao" value="cancelar">
                                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                <input type="hidden" name="voltar" value="admin.php?dia=<?= $dia_agenda ?>#page-agenda-semanal">
                                <button>Cancelar</button>
                            </form>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- 4. NOVO AGENDAMENTO -->
<section class="page" id="page-novo-agendamento">
    <form class="form-card card" action="../acoes/agendamento.php" method="post" enctype="multipart/form-data">
        <input type="hidden" name="acao" value="criar">
        <input type="hidden" name="voltar" value="admin.php#page-agenda-semanal">
        <input type="hidden" name="servico" value="consulta">

        <!-- Ao escolher o tutor, a lista de pets mostra apenas os pets dele -->
        <label for="tutor-select">Tutor *</label>
        <select id="tutor-select" required onchange="document.querySelectorAll('#pet-select option[data-tutor]').forEach(o => { o.hidden = o.dataset.tutor !== this.value; }); document.getElementById('pet-select').value = '';">
            <option value="">Selecione o tutor</option>
            <?php foreach ($tutores as $t): ?>
                <option value="<?= (int) $t['id'] ?>"><?= e($t['nome']) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="pet-select">Pet *</label>
        <select id="pet-select" name="pet_id" required>
            <option value="">Selecione o pet</option>
            <?php foreach ($pets as $p): ?>
                <option value="<?= (int) $p['id'] ?>" data-tutor="<?= (int) $p['tutor_id'] ?>" hidden><?= e($p['nome']) ?> (<?= ESPECIES[$p['especie']] ?>)</option>
            <?php endforeach; ?>
        </select>

        <label>Tipo de serviço *</label>
        <div class="choice-grid">
            <button type="button" class="choice selected" data-valor="consulta">
                <span class="choice-icon">🩺</span>
                <span class="choice-label">Consulta</span>
            </button>
            <button type="button" class="choice" data-valor="exame">
                <span class="choice-icon">📋</span>
                <span class="choice-label">Exame</span>
            </button>
            <button type="button" class="choice" data-valor="banho_tosa">
                <span class="choice-icon">🐾</span>
                <span class="choice-label">Banho/Tosa</span>
            </button>
        </div>

        <!-- Encaminhamento médico obrigatório para exames (RF07 / RN05 / RNF04) -->
        <div class="campo-encaminhamento">
            <label for="encaminhamento-input">Encaminhamento médico * (PDF, JPG ou PNG)</label>
            <input type="file" id="encaminhamento-input" name="encaminhamento" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
        </div>

        <div class="two-col">
            <div>
                <label for="data-input">Data *</label>
                <input type="date" id="data-input" name="data" min="<?= $hoje ?>" required>
            </div>
            <div>
                <label for="horario-select">Horário *</label>
                <select id="horario-select" name="horario" required>
                    <option value="">Selecione</option>
                    <?php foreach (HORARIOS as $h): ?>
                        <option value="<?= $h ?>"><?= $h ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <label for="unidade-select">Unidade *</label>
        <select id="unidade-select" name="unidade">
            <?php foreach (UNIDADES as $un): ?>
                <option><?= e($un) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="obs-textarea">Observações</label>
        <textarea id="obs-textarea" name="observacoes" placeholder="Informações adicionais..."></textarea>

        <button type="submit" class="confirm-btn">Confirmar Agendamento</button>
    </form>
</section>

                <!-- 5. PETS -->
                <section class="page" id="page-pets">
                    <div class="page-head">
                        <div>
                            <h1>Pets e Tutores</h1>
                            <p>Cadastre, edite e remova pets e os dados dos tutores.</p>
                        </div>
                        <a href="cadastrar-pet.php" class="primary-btn">+ Novo Pet</a>
                    </div>

                    <div class="pets-list">
							<?php foreach ($pets as $p): ?>
							<div class="pet-card card">
								<div class="pet-avatar">
									<img src="../images/<?= $p['especie'] === 'gato' ? 'gato' : 'cachorro' ?>.png" alt="<?= ESPECIES[$p['especie']] ?>" class="pet-img">
								</div>
								<div class="pet-info">
									<h3><?= e($p['nome']) ?></h3>
									<p class="pet-breed"><?= e($p['raca']) ?> · <?= idade($p['data_nascimento']) ?></p>
									<p class="pet-tutor">Tutor: <?= e($p['tutor_nome']) ?> · <?= e($p['tutor_telefone']) ?></p>
								</div>
								<a href="cadastrar-pet.php?id=<?= (int) $p['id'] ?>" class="edit-btn" style="text-decoration:none;">Editar</a>
								<form action="../acoes/pet.php" method="post" onsubmit="return confirm('Excluir <?= e($p['nome']) ?>? O histórico do pet também será apagado.');">
									<input type="hidden" name="acao" value="excluir">
									<input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
									<input type="hidden" name="voltar" value="admin.php#page-pets">
									<button type="submit" class="action danger">Excluir</button>
								</form>
							</div>
							<?php endforeach; ?>
						</div>
                </section>

                <!-- 6. AGENDA DO DIA -->
                <section class="page" id="page-agenda-dia">
                    <div class="page-head">
                        <div>
                            <h1>Agenda do Dia</h1>
                            <p>Atendimentos programados para hoje.</p>
                        </div>
                        <span class="date-now"><?= data_br($hoje) ?></span>
                    </div>

                    <?php if (!$agenda_hoje): ?>
                    <div class="empty-day card">
                        <div class="empty-icon">—</div>
                        <strong>Nenhum atendimento hoje.</strong>
                        <span>Não existem agendamentos para esta data.</span>
                    </div>
                    <?php else: ?>
                    <div class="appointments">
                        <?php foreach ($agenda_hoje as $a): ?>
                        <div class="appointment card">
                            <b><?= hora($a['horario']) ?></b>
                            <span><?= e($a['pet_nome']) ?> (Tutor: <?= e($a['tutor_nome']) ?>)</span>
                            <small><?= e(SERVICOS[$a['servico']]) ?></small>
                            <a href="fichapet.php?pet=<?= (int) $a['pet_id'] ?>">Abrir ficha</a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </section>

                <!-- 7. PRONTUÁRIOS -->
                <!-- PRONTUÁRIOS -->
<section class="page" id="page-prontuarios">
    <div class="records-header">
        <div>
            <h1>Prontuários</h1>
            <p class="subtitle">Consulte o histórico clínico dos pets.</p>
        </div>
        <?php if ($pet_prontuario): ?>
        <a href="fichapet.php?pet=<?= (int) $pet_prontuario['id'] ?>" class="add-record-btn" style="text-decoration:none;">+ Novo Registro</a>
        <?php endif; ?>
    </div>

    <!-- Barra de Filtro de Pet (reabre a página com o pet escolhido) -->
    <form class="filter-card card" action="admin.php#page-prontuarios" method="get">
        <label for="pet-filter-select">Selecionar pet</label>
        <select id="pet-filter-select" name="pet" onchange="this.form.submit()">
            <?php foreach ($pets as $p): ?>
                <option value="<?= (int) $p['id'] ?>" <?= $pet_prontuario && (int) $p['id'] === (int) $pet_prontuario['id'] ? 'selected' : '' ?>><?= e($p['nome']) ?> (<?= ESPECIES[$p['especie']] ?> - <?= e($p['raca']) ?>)</option>
            <?php endforeach; ?>
        </select>
    </form>

    <?php if ($pet_prontuario): ?>
    <!-- Informações do Pet Selecionado -->
    <div class="pet-profile-card card">
        <div class="pet-avatar-large">
            <img src="../images/<?= $pet_prontuario['especie'] === 'gato' ? 'gato' : 'cachorro' ?>.png" alt="<?= ESPECIES[$pet_prontuario['especie']] ?>" class="pet-img">
        </div>
        <div class="pet-details-info">
            <div class="pet-title">
                <h2><?= e($pet_prontuario['nome']) ?></h2>
                <span class="pet-tag"><?= ESPECIES[$pet_prontuario['especie']] ?> · <?= e($pet_prontuario['raca']) ?></span>
            </div>
            <p><strong>Tutor:</strong> <?= e($pet_prontuario['tutor_nome']) ?> · <?= e($pet_prontuario['tutor_telefone']) ?></p>
            <p><strong>Idade / Sexo:</strong> <?= idade($pet_prontuario['data_nascimento']) ?> · <?= $pet_prontuario['sexo'] === 'femea' ? 'Fêmea' : ($pet_prontuario['sexo'] === 'macho' ? 'Macho' : 'Não informado') ?></p>
        </div>
    </div>
    <?php endif; ?>

    <!-- Histórico de Prontuários -->
    <div class="records-timeline">
        <h3 class="timeline-title">Histórico de Atendimentos</h3>

        <?php if (!$registros): ?>
            <p>Nenhum registro clínico para este pet.</p>
        <?php endif; ?>
        <?php foreach ($registros as $r): ?>
        <div class="record-card card">
            <div class="record-date-badge">
                <span class="day"><?= date('d', strtotime($r['data_atendimento'])) ?></span>
                <span class="month"><?= $meses[date('n', strtotime($r['data_atendimento'])) - 1] ?>/<?= date('y', strtotime($r['data_atendimento'])) ?></span>
            </div>
            <div class="record-content">
                <div class="record-top">
                    <h3>Consulta <?= $r['tipo'] === 'revisao' ? 'de Revisão' : 'Normal' ?><?= $r['diagnostico'] ? ' · ' . e($r['diagnostico']) : '' ?></h3>
                    <span class="vet-badge"><?= e($r['veterinario'] ?? 'Veterinário') ?></span>
                </div>
                <p class="record-text">
                    <?= e($r['sintomas']) ?>
                    <?php if ($r['tratamento']): ?><br><strong>Tratamento:</strong> <?= e($r['tratamento']) ?><?php endif; ?>
                </p>
                <div class="record-meta">
                    <?php if ($r['peso']): ?><span><strong>Peso:</strong> <?= e((float) $r['peso']) ?> kg</span><?php endif; ?>
                    <?php if ($r['exames']): ?><span><strong>Exames:</strong> <?= e($r['exames']) ?></span><?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

                <!-- 8. VACINAÇÃO -->
<section class="page" id="page-vacinacao">
    <div class="vaccine-header">
        <h1>Registrar Vacinação</h1>
        <p class="subtitle">Registre, acompanhe e mantenha atualizadas as vacinas dos pets.</p>
    </div>

    <!-- Banner de Alerta -->
    <div class="alert-banner">
        <span class="alert-icon">⚠️</span>
        <span>As informações devem ser preenchidas corretamente antes de salvar.</span>
    </div>

    <div class="vaccine-grid">
        <!-- FORMULÁRIO (ESQUERDA) -->
        <form class="vaccine-form-card card" action="../acoes/vacina.php" method="post">
            <input type="hidden" name="voltar" value="admin.php#page-vacinacao">

            <div class="form-group">
                <label for="vac-pet">Pet *</label>
                <select id="vac-pet" name="pet_id" required>
                    <option value="">Selecione o pet</option>
                    <?php foreach ($pets as $p): ?>
                        <option value="<?= (int) $p['id'] ?>"><?= e($p['nome']) ?> (Tutor: <?= e($p['tutor_nome']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="vac-nome">Nome da vacina *</label>
                <select id="vac-nome" name="tipo" required>
                    <option value="">Selecione a vacina</option>
                    <option value="V10 (Polivalente)">V10 (Polivalente)</option>
                    <option value="V4 (Polivalente)">V4 (Polivalente)</option>
                    <option value="Antirrábica">Antirrábica</option>
                </select>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="vac-data">Data da aplicação</label>
                    <input type="date" id="vac-data" name="data_aplicacao" max="<?= $hoje ?>" value="<?= $hoje ?>" required>
                </div>
                <div class="form-group">
                    <label for="vac-reforco">Próxima dose</label>
                    <input type="date" id="vac-reforco" name="data_retorno">
                </div>
            </div>

            <div class="form-group">
                <label for="vac-obs">Observações</label>
                <textarea id="vac-obs" name="observacoes" placeholder="Reações, lote, fabricante..."></textarea>
            </div>

            <button type="submit" class="register-vac-btn">Registrar Vacinação</button>
        </form>

        <!-- LISTA DE VACINAS RECENTES (DIREITA) -->
        <div class="vaccine-recent-column">
            <h2>Vacinas recentes</h2>

            <div class="recent-list">
                <?php if (!$vacinas_recentes): ?>
                    <p>Nenhuma vacina registrada.</p>
                <?php endif; ?>
                <?php foreach ($vacinas_recentes as $v): ?>
                <div class="vaccine-card card">
                    <h3><?= e($v['tipo']) ?></h3>
                    <p class="vac-details"><?= e($v['pet_nome']) ?> · <?= data_br($v['data_aplicacao']) ?></p>
                    <p class="vac-reforco">Reforço: <?= $v['data_retorno'] ? data_br($v['data_retorno']) : 'não previsto' ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

                <!-- 9. CHAT -->
                <!-- CHAT / FALAR COM TUTOR -->
<section class="page" id="page-chat">
    <div class="chat-header-title">
        <h1>Falar com Tutor</h1>
    </div>

    <div class="chat-layout">
        <!-- ÁREA PRINCIPAL DO CHAT -->
        <div class="chat-main-card">
            <!-- Cabeçalho do Tutor Ativo -->
            <div class="chat-user-header">
                <div class="avatar-circle"><?= $info_tutor ? e(iniciais($info_tutor['nome'])) : '?' ?></div>
                <div class="user-info">
                    <span class="user-name"><?= $info_tutor ? e($info_tutor['nome']) : 'Selecione um tutor' ?></span>
                    <!-- Troca de conversa -->
                    <form action="admin.php#page-chat" method="get">
                        <select name="tutor" onchange="this.form.submit()" aria-label="Conversa">
                            <option value="">Trocar conversa...</option>
                            <?php foreach ($tutores as $t): ?>
                                <option value="<?= (int) $t['id'] ?>" <?= (int) $t['id'] === $tutor_chat ? 'selected' : '' ?>><?= e($t['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
            </div>

            <!-- Corpo das Mensagens: enviadas pela clínica (roxa) e recebidas do tutor (branca) -->
            <div class="chat-messages">
                <?php if (!$mensagens): ?>
                    <p>Nenhuma mensagem nesta conversa.</p>
                <?php endif; ?>
                <?php foreach ($mensagens as $m): ?>
                <div class="message <?= $m['da_clinica'] ? 'sent' : 'received' ?>">
                    <p class="msg-text"><?= nl2br(e($m['texto'])) ?></p>
                    <span class="msg-time"><?= date('d/m H:i', strtotime($m['enviado_em'])) ?></span>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Input de Envio de Mensagem -->
            <form class="chat-input-area" action="../acoes/chat.php" method="post">
                <input type="hidden" name="tutor_id" value="<?= $tutor_chat ?>">
                <input type="hidden" name="voltar" value="admin.php?tutor=<?= $tutor_chat ?>#page-chat">
                <input type="text" name="texto" placeholder="Escreva sua mensagem" class="chat-input" required <?= $tutor_chat ? '' : 'disabled' ?> />
                <button class="send-btn">Enviar</button>
            </form>
        </div>

        <!-- PAINEL LATERAL DIREITO -->
        <div class="chat-sidebar-right">
            <!-- Respostas Rápidas -->
            <div class="side-card">
                <h3>Respostas rápidas</h3>
                <div class="quick-replies">
                    <button class="chip-btn">Confirmar horário</button>
                    <button class="chip-btn">Avisar que finalizou</button>
                    <button class="chip-btn">Enviar valores</button>
                    <button class="chip-btn">Solicitar carteira</button>
                </div>
            </div>

            <!-- Informações do Tutor -->
            <div class="side-card">
                <h3>Informações do Tutor</h3>
                <?php if ($info_tutor): ?>
                <div class="tutor-details">
                    <p><strong>Tutor:</strong> <?= e($info_tutor['nome']) ?></p>
                    <p><strong>Telefone:</strong> <?= e($info_tutor['telefone']) ?></p>
                    <?php foreach ($pets_tutor as $p): ?>
                        <p><strong>Pet:</strong> <?= e($p['nome']) ?> <span>(<?= ESPECIES[$p['especie']] ?> - <?= e($p['raca']) ?>)</span></p>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

            </main>
        </div>
    </div>

    <script src="../js/admin.js"></script>
    <script src="../js/agendamento.js"></script>
</body>
</html>