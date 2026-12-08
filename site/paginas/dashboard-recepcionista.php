<?php
// =====================================================================
// PAINEL DA RECEPCIONISTA (o Administrador também acessa - RF03)
// Solicitações pendentes (RF09), agenda, novo agendamento,
// gerenciamento de pets/tutores (RF05) e chat (RF08)
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

$usuario = exigir_perfil(['recepcionista', 'administrador']);
$nome = $usuario['nome'];
$hoje = date('Y-m-d');

$pendentes = listar_agendamentos(['status' => 'pendente']);
$confirmados = listar_agendamentos(['status' => 'confirmado', 'de' => $hoje]);

// Semana atual (domingo a sábado) para a faixa do calendário
$inicio_semana = date('Y-m-d', strtotime($hoje . ' -' . date('w') . ' days'));
$dias_semana = [];
for ($i = 0; $i < 7; $i++) {
    $dias_semana[] = date('Y-m-d', strtotime($inicio_semana . " +$i days"));
}
$nomes_dias = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
$eventos_semana = listar_agendamentos(['status' => 'confirmado', 'de' => $dias_semana[0], 'ate' => $dias_semana[6]]);

$busca = trim($_GET['q'] ?? '');
$pets = listar_pets($busca);
$tutores = listar_tutores();

// Chat: conversa selecionada (ou a mais recente)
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
    <title>Dashboard - PetCare Recepcionista</title>
    <link rel="stylesheet" href="../css/dashboard-recepcionista.css">
    <link rel="icon" type="image/png" href="../images/logopet.png">
  <!-- Calendário em português (dd/mm/aaaa) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
  <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/pt.js"></script>
  <script src="../js/datas.js"></script>
</head>
<body>
    <?php mostrar_flash(); ?>

    <!-- Barra superior da página com logo e botão de sair -->
    <header class="topbar">
        <a href="../primeirapagina.html" class="topbar-logo">
            <img src="../images/logo.png" alt="PetCare Logo" class="topbar-logo-img">
        </a>

        <div class="topbar-user">
            <div class="user-info-top">
                <span class="user-name"><?= e($nome) ?></span>
                <span class="user-role"><?= PERFIS[$usuario['perfil']] ?></span>
            </div>
            <?php if ($usuario['perfil'] === 'administrador'): ?>
                <a href="admin.php" class="btn-sair">Painel admin</a>
            <?php endif; ?>
            <a href="../acoes/logout.php" class="btn-sair">Sair</a>
        </div>
    </header>

    <div class="app-container">

        <!-- Barra lateral única da página -->
        <aside class="sidebar">
            <div class="sidebar-profile">
                <p class="greeting">Olá,</p>
                <p class="sidebar-name"><?= e($nome) ?>!</p>
                <p class="sidebar-role"><?= PERFIS[$usuario['perfil']] ?></p>
            </div>

            <nav class="sidebar-nav" aria-label="Navegação da recepcionista">
                <button type="button" class="nav-btn active" data-target="pendentes">
                    <img src="../images/relogio-pata.png" alt="" class="nav-icon-img">
                    <span class="nav-text">Pendentes</span>
                    <span class="badge"><?= count($pendentes) ?></span>
                </button>
                <button type="button" class="nav-btn" data-target="agenda">
                    <img src="../images/calendario.png" alt="" class="nav-icon-img">
                    <span class="nav-text">Agenda</span>
                </button>
                <button type="button" class="nav-btn" data-target="novo-agendamento">
                    <img src="../images/prancheta.webp" alt="" class="nav-icon-img">
                    <span class="nav-text">Novo Agendamento</span>
                </button>
                <button type="button" class="nav-btn" data-target="gerenciar-pets">
                    <img src="../images/pet-menu.png" alt="" class="nav-icon-img">
                    <span class="nav-text">Gerenciar Pets</span>
                </button>
                <button type="button" class="nav-btn" data-target="chat">
                    <img src="../images/balao.png" alt="" class="nav-icon-img">
                    <span class="nav-text">Chat</span>
                </button>
            </nav>
        </aside>

        <main class="main-content">

            <!-- Seção: Solicitações Pendentes -->
            <section id="pendentes" class="view-section active">
                <div class="content-header">
                    <h1>Solicitações Pendentes</h1>
                    <span class="badge-status"><?= count($pendentes) ?> pendente(s)</span>
                </div>

                <div class="requests-list">
                    <?php if (!$pendentes): ?>
                        <p class="subtitle">Nenhuma solicitação aguardando aprovação.</p>
                    <?php endif; ?>
                    <?php foreach ($pendentes as $a): ?>
                    <div class="request-card">
                        <div class="card-icon">
                            <img src="../images/<?= ICONES_SERVICO[$a['servico']] ?>" alt="Ícone <?= e(SERVICOS[$a['servico']]) ?>">
                        </div>
                        <div class="card-details">
                            <h2><?= e(SERVICOS[$a['servico']]) ?></h2>
                            <p><strong>Pet:</strong> <?= e($a['pet_nome']) ?> <span class="sub-info">(<?= ESPECIES[$a['especie']] ?> - <?= e($a['raca']) ?>)</span></p>
                            <p><strong>Tutor:</strong> <?= e($a['tutor_nome']) ?> · <span class="sub-info"><?= e($a['tutor_telefone']) ?></span></p>
                            <p><strong>Data:</strong> <?= data_br($a['data']) ?> às <?= hora($a['horario']) ?> · <?= e($a['unidade']) ?></p>
                            <?php if ($a['observacoes']): ?>
                                <p class="note">"<?= e($a['observacoes']) ?>"</p>
                            <?php endif; ?>
                            <?php if ($a['encaminhamento']): ?>
                                <a href="../acoes/arquivo.php?id=<?= (int) $a['id'] ?>" target="_blank" class="attachment-link">Ver anexo: encaminhamento médico</a>
                            <?php endif; ?>
                        </div>
                        <div class="card-actions">
                            <form action="../acoes/agendamento.php" method="post">
                                <input type="hidden" name="acao" value="aprovar">
                                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                <input type="hidden" name="voltar" value="dashboard-recepcionista.php#pendentes">
                                <button type="submit" class="btn-approve">Aprovar</button>
                            </form>
                            <form action="../acoes/agendamento.php" method="post" onsubmit="return confirm('Cancelar esta solicitação?');">
                                <input type="hidden" name="acao" value="cancelar">
                                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                <input type="hidden" name="voltar" value="dashboard-recepcionista.php#pendentes">
                                <button type="submit" class="btn-cancel">Cancelar</button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Seção: Agenda Semanal -->
            <section id="agenda" class="view-section">
                <div class="agenda-header">
                    <h1>Agenda Semanal</h1>
                    <p class="subtitle">Semana de <?= data_br($dias_semana[0]) ?> a <?= data_br($dias_semana[6]) ?></p>
                </div>

                <div class="calendar-strip">
                    <?php foreach ($dias_semana as $i => $dia): ?>
                    <div class="day-card <?= $dia === $hoje ? 'active' : '' ?>">
                        <span class="day-name"><?= $nomes_dias[$i] ?></span>
                        <span class="day-number"><?= date('d', strtotime($dia)) ?></span>
                        <?php foreach ($eventos_semana as $ev): ?>
                            <?php if ($ev['data'] === $dia): ?>
                            <div class="day-event">
                                <span><?= hora($ev['horario']) ?></span>
                                <span><?= e($ev['pet_nome']) ?> <img src="../images/<?= ICONES_SERVICO[$ev['servico']] ?>" alt="<?= e(SERVICOS[$ev['servico']]) ?>" class="tiny-icon"></span>
                            </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <?php endforeach; ?>
                </div>

                <h2 class="list-title">Todos os confirmados</h2>

                <div class="appointment-list">
                    <?php if (!$confirmados): ?>
                        <p class="subtitle">Nenhum agendamento confirmado a partir de hoje.</p>
                    <?php endif; ?>
                    <?php foreach ($confirmados as $a): ?>
                    <div class="appointment-card">
                        <img src="../images/<?= ICONES_SERVICO[$a['servico']] ?>" alt="<?= e(SERVICOS[$a['servico']]) ?>" class="appt-icon">
                        <div class="appt-details">
                            <p class="appt-title"><strong><?= e($a['pet_nome']) ?></strong> — <?= e(SERVICOS[$a['servico']]) ?></p>
                            <p class="appt-subtitle"><?= e($a['tutor_nome']) ?> · <?= data_br($a['data']) ?> às <?= hora($a['horario']) ?></p>
                        </div>
                        <form action="../acoes/agendamento.php" method="post" onsubmit="return confirm('Cancelar este agendamento?');">
                            <input type="hidden" name="acao" value="cancelar">
                            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                            <input type="hidden" name="voltar" value="dashboard-recepcionista.php#agenda">
                            <button type="submit" class="btn-cancel-outline">Cancelar</button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Seção: Novo Agendamento -->
            <section id="novo-agendamento" class="view-section">
                <div class="content-header">
                    <h1>Novo Agendamento</h1>
                </div>

                <div class="form-card-container">
                    <form action="../acoes/agendamento.php" method="post" enctype="multipart/form-data" class="agendamento-form">
                        <input type="hidden" name="acao" value="criar">
                        <input type="hidden" name="voltar" value="dashboard-recepcionista.php#agenda">

                        <!-- Ao escolher o tutor, a lista de pets mostra apenas os pets dele -->
                        <div class="form-group">
                            <label for="select-tutor">Tutor *</label>
                            <select id="select-tutor" required onchange="document.querySelectorAll('#select-pet option[data-tutor]').forEach(o => { o.hidden = o.dataset.tutor !== this.value; }); document.getElementById('select-pet').value = '';">
                                <option value="" disabled selected>Selecione o tutor</option>
                                <?php foreach ($tutores as $t): ?>
                                    <option value="<?= (int) $t['id'] ?>"><?= e($t['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="select-pet">Pet *</label>
                            <select id="select-pet" name="pet_id" required>
                                <option value="" disabled selected>Selecione o pet</option>
                                <?php foreach (listar_pets() as $p): ?>
                                    <option value="<?= (int) $p['id'] ?>" data-tutor="<?= (int) $p['tutor_id'] ?>" hidden><?= e($p['nome']) ?> (<?= ESPECIES[$p['especie']] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Tipo de serviço *</label>
                            <div class="service-options">
                                <label>
                                    <input type="radio" name="servico" value="consulta" checked>
                                    <div class="service-card">
                                        <img src="../images/estetoscopio.png" alt="Consulta">
                                        <span>Consulta</span>
                                    </div>
                                </label>
                                <label>
                                    <input type="radio" name="servico" value="exame">
                                    <div class="service-card">
                                        <img src="../images/exame.png" alt="Exame">
                                        <span>Exame</span>
                                    </div>
                                </label>
                                <label>
                                    <input type="radio" name="servico" value="banho_tosa">
                                    <div class="service-card">
                                        <img src="../images/tosa.png" alt="Banho/Tosa">
                                        <span>Banho/Tosa</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Encaminhamento médico obrigatório para exames (RF07 / RN05 / RNF04) -->
                        <div class="form-group campo-encaminhamento">
                            <label for="input-encaminhamento">Encaminhamento médico * (PDF, JPG ou PNG)</label>
                            <input type="file" id="input-encaminhamento" name="encaminhamento" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="input-data">Data *</label>
                                <input type="date" id="input-data" name="data" min="<?= $hoje ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="select-horario">Horário *</label>
                                <select id="select-horario" name="horario" required>
                                    <option value="" disabled selected>Selecione</option>
                                    <?php foreach (HORARIOS as $h): ?>
                                        <option value="<?= $h ?>"><?= $h ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="select-unidade">Unidade *</label>
                            <select id="select-unidade" name="unidade">
                                <?php foreach (UNIDADES as $un): ?>
                                    <option><?= e($un) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="input-obs">Observações</label>
                            <textarea id="input-obs" name="observacoes" rows="3" placeholder="Informações adicionais..."></textarea>
                        </div>

                        <button type="submit" class="btn-submit-full">Confirmar Agendamento</button>
                    </form>
                </div>
            </section>

            <!-- Seção: Gerenciar Pets e Tutores -->
            <section id="gerenciar-pets" class="view-section">
                <div class="content-header">
                    <h1>Gerenciar Pets e Tutores</h1>
                </div>

                <!-- Busca enviada por GET (a página reabre nesta seção) -->
                <form class="search-container" action="dashboard-recepcionista.php#gerenciar-pets" method="get" style="display:flex;gap:10px;">
                    <input type="text" name="q" class="search-input" placeholder="Buscar por nome do pet ou tutor..." value="<?= e($busca) ?>">
                    <a href="cadastrar-pet.php" class="btn-primary" style="white-space:nowrap;text-decoration:none;">+ Novo pet</a>
                </form>

                <div class="pets-list">
                    <?php if (!$pets): ?>
                        <p class="subtitle">Nenhum pet encontrado.</p>
                    <?php endif; ?>
                    <?php foreach ($pets as $p): ?>
                    <div class="pet-list-card">
                        <img src="../images/<?= $p['especie'] === 'gato' ? 'gato' : 'cachorro' ?>.png" alt="<?= ESPECIES[$p['especie']] ?>" class="pet-avatar">
                        <div class="pet-info">
                            <h3><?= e($p['nome']) ?></h3>
                            <p class="pet-desc"><?= e($p['raca']) ?> - <?= e((float) $p['peso']) ?> kg - <?= e($p['pelagem']) ?></p>
                            <p class="tutor-desc"><strong>Tutor:</strong> <?= e($p['tutor_nome']) ?> - <?= e($p['tutor_telefone']) ?> - <?= e($p['tutor_email']) ?></p>
                        </div>
                        <a href="cadastrar-pet.php?id=<?= (int) $p['id'] ?>" class="btn-edit-outline" style="text-decoration:none;">Editar</a>
                        <form action="../acoes/pet.php" method="post" onsubmit="return confirm('Excluir <?= e($p['nome']) ?>? O histórico do pet também será apagado.');">
                            <input type="hidden" name="acao" value="excluir">
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <input type="hidden" name="voltar" value="dashboard-recepcionista.php#gerenciar-pets">
                            <button type="submit" class="btn-cancel-outline">Excluir</button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Seção: Chat com Tutor -->
            <section id="chat" class="view-section">
                <div class="content-header">
                    <h1>Falar com Tutor</h1>
                </div>

                <div class="chat-layout">
                    <div class="chat-box">
                        <div class="chat-head">
                            <div class="chat-tutor-icon"><?= $info_tutor ? e(iniciais($info_tutor['nome'])) : '?' ?></div>
                            <div>
                                <div class="c-name"><?= $info_tutor ? e($info_tutor['nome']) : 'Selecione um tutor' ?></div>
                                <!-- Troca de conversa -->
                                <form action="dashboard-recepcionista.php#chat" method="get">
                                    <select name="tutor" onchange="this.form.submit()" aria-label="Conversa">
                                        <option value="">Trocar conversa...</option>
                                        <?php foreach ($tutores as $t): ?>
                                            <option value="<?= (int) $t['id'] ?>" <?= (int) $t['id'] === $tutor_chat ? 'selected' : '' ?>><?= e($t['nome']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </div>
                        </div>

                        <!-- Mensagens da clínica (out) e do tutor (in) -->
                        <div class="messages">
                            <?php if (!$mensagens): ?>
                                <p class="sub-info">Nenhuma mensagem nesta conversa.</p>
                            <?php endif; ?>
                            <?php foreach ($mensagens as $m): ?>
                                <div class="msg <?= $m['da_clinica'] ? 'out' : 'in' ?>"><?= nl2br(e($m['texto'])) ?><small><?= date('d/m H:i', strtotime($m['enviado_em'])) ?></small></div>
                            <?php endforeach; ?>
                        </div>

                        <form class="chat-form" action="../acoes/chat.php" method="post">
                            <input type="hidden" name="tutor_id" value="<?= $tutor_chat ?>">
                            <input type="hidden" name="voltar" value="dashboard-recepcionista.php?tutor=<?= $tutor_chat ?>#chat">
                            <input type="text" name="texto" placeholder="Escreva sua mensagem" aria-label="Mensagem" required <?= $tutor_chat ? '' : 'disabled' ?>>
                            <button class="btn-primary" type="submit">Enviar</button>
                        </form>
                    </div>

                    <div class="info-stack">
                        <div class="info-card">
                            <h3>Respostas rápidas</h3>
                            <div class="quick-replies">
                                <button type="button">Confirmar horário</button>
                                <button type="button">Avisar que finalizou</button>
                                <button type="button">Enviar valores</button>
                                <button type="button">Solicitar carteira</button>
                            </div>
                        </div>
                        <div class="info-card">
                            <h3>Informações do Tutor</h3>
                            <?php if ($info_tutor): ?>
                            <ul>
                                <li><strong>Tutor:</strong> <?= e($info_tutor['nome']) ?></li>
                                <li><strong>Telefone:</strong> <?= e($info_tutor['telefone']) ?></li>
                                <?php foreach ($pets_tutor as $p): ?>
                                    <li><strong>Pet:</strong> <?= e($p['nome']) ?> (<?= ESPECIES[$p['especie']] ?> - <?= e($p['raca']) ?>)</li>
                                <?php endforeach; ?>
                            </ul>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>

        </main>
    </div>

    <script src="../js/dashboard-recepcionista.js"></script>
    <script src="../js/agendamento.js"></script>
</body>
</html>