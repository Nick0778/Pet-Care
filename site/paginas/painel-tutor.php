<?php
// =====================================================================
// PAINEL DO TUTOR: pets, novo agendamento, agendamentos e chat
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

$usuario = exigir_perfil(['tutor']);
$nome = $usuario['nome'];
$pets = listar_pets('', $usuario['tutor_id']);
$agendamentos = listar_agendamentos(['tutor_id' => $usuario['tutor_id']], 'a.data DESC, a.horario DESC');
$mensagens = listar_mensagens($usuario['tutor_id']);
$hoje = date('Y-m-d');

// Separa os agendamentos em "Próximos" e "Anteriores"
$proximos = [];
$anteriores = [];
foreach ($agendamentos as $a) {
    if ($a['data'] >= $hoje && in_array($a['status'], ['pendente', 'confirmado'], true)) {
        array_unshift($proximos, $a); // o mais próximo primeiro
    } else {
        $anteriores[] = $a;
    }
}
$proximo_cuidado = $proximos[0] ?? null;

$badges = ['pendente' => 'pending', 'confirmado' => 'confirmed', 'concluido' => 'done', 'cancelado' => 'canceled'];
$descricoes = ['consulta' => 'Avaliação geral', 'exame' => 'Laboratório e imagem', 'banho_tosa' => 'Higiene e estética', 'vacina' => 'Reforço e novas doses'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../images/logo.png">
    <title>Painel do Tutor | PetCare</title>
    <link rel="stylesheet" href="../css/painel-tutor.css">
  <!-- Calendário em português (dd/mm/aaaa) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
  <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/pt.js"></script>
  <script src="../js/datas.js"></script>
</head>
<body>
<?php mostrar_flash(); ?>
<div class="layout-wrapper">

    <!-- Barra lateral-->
    <aside class="sidebar">
        <a href="../primeirapagina.html" class="logo">
            <span class="logo-icon"><img src="../images/logo.png" alt="PetCare"></span>
            <span class="logo-name">PetCare</span>
        </a>

        <div class="user-card">
            <div class="avatar"><?= e(iniciais($nome)) ?></div>
            <div>
                <div class="label">Área do tutor</div>
                <div class="name"><?= e($nome) ?></div>
            </div>
        </div>

        <nav class="nav-menu" aria-label="Navegação do painel">
            <button type="button" class="nav-btn active" data-target="visao-geral">
                <span class="icon"><img src="../images/casa-cachorro.png" alt=""></span>
                Visão geral
            </button>
            <button type="button" class="nav-btn" data-target="meus-pets">
                <span class="icon"><img src="../images/pet-menu.png" alt=""></span>
                Meus pets
            </button>
            <button type="button" class="nav-btn" data-target="novo-agendamento">
                <span class="icon"><img src="../images/calendario.png" alt=""></span>
                Novo agendamento
            </button>
            <button type="button" class="nav-btn" data-target="agendamentos">
                <span class="icon"><img src="../images/prancheta.webp" alt=""></span>
                Agendamentos
            </button>
            <button type="button" class="nav-btn" data-target="falar-com-clinica">
                <span class="icon"><img src="../images/balao.png" alt=""></span>
                Falar com a clínica
            </button>
        </nav>

        <div class="help-box">
            <div class="icon-circle">?</div>
            <h4>Precisa de ajuda?</h4>
            <p>Nossa equipe está pronta para cuidar de você e do seu pet.</p>
            <a href="#falar-com-clinica" class="link" data-target="falar-com-clinica">Falar com a clínica ›</a>
        </div>
    </aside>

    <main class="main-content">
        <!-- Seção: Visão geral -->
        <section id="visao-geral" class="view-section active">
            <header class="section-header">
                <div>
                    <div class="greeting-tag">Olá, <?= e($nome) ?></div>
                    <h1>Como estão seus companheiros?</h1>
                    <p>Tudo o que você precisa para cuidar deles, em um só lugar.</p>
                </div>
                <div class="session-box">
                    <div class="who"><?= e($nome) ?></div>
                    <div class="role">Tutor</div>
                    <a href="../acoes/logout.php" class="logout">Sair</a>
                </div>
            </header>

            <div class="top-grid">
                <div class="care-card">
                    <div class="eyebrow">📅 PRÓXIMO CUIDADO</div>
                    <?php if ($proximo_cuidado): ?>
                    <div class="care-content">
                        <div class="care-icon"><img src="../images/<?= ICONES_SERVICO[$proximo_cuidado['servico']] ?>" alt="Ícone do serviço"></div>
                        <div>
                            <div class="type"><?= e(SERVICOS[$proximo_cuidado['servico']]) ?></div>
                            <div class="who"><?= e($proximo_cuidado['pet_nome']) ?></div>
                        </div>
                    </div>
                    <div class="care-footer">
                        <div class="date"><img src="../images/relogio-pata.png" alt="Relógio"> <?= data_br($proximo_cuidado['data']) ?> · <?= hora($proximo_cuidado['horario']) ?></div>
                        <a href="#agendamentos" class="btn-white" data-target="agendamentos">Ver detalhes</a>
                    </div>
                    <?php else: ?>
                    <div class="care-content">
                        <div class="care-icon"><img src="../images/calendario.png" alt="Calendário"></div>
                        <div>
                            <div class="type">Nenhum cuidado agendado</div>
                            <div class="who">Que tal marcar uma consulta?</div>
                        </div>
                    </div>
                    <div class="care-footer">
                        <div class="date"></div>
                        <a href="#novo-agendamento" class="btn-white" data-target="novo-agendamento">Agendar</a>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="family-card">
                    <div class="head">
                        <div>
                            <div class="eyebrow">MINHA FAMÍLIA</div>
                            <div class="count"><?= count($pets) ?> pet<?= count($pets) === 1 ? '' : 's' ?></div>
                        </div>
                        <a href="cadastrar-pet.php" class="add-btn">+</a>
                    </div>
                    <div class="pet-icons">
                        <?php foreach ($pets as $p): ?>
                        <div class="pet-chip"><img src="../images/<?= $p['especie'] === 'gato' ? 'gato' : 'cachorro' ?>.png" alt="<?= e($p['nome']) ?>" title="<?= e($p['nome']) ?>"></div>
                        <?php endforeach; ?>
                    </div>
                    <a href="#meus-pets" class="see-more" data-target="meus-pets">Ver perfis e histórico ›</a>
                </div>
            </div>

            <h2 class="section-title">O que você precisa hoje?</h2>
            <p class="section-sub">Atalhos pensados para a sua rotina.</p>

            <div class="shortcut-grid">
                <div class="shortcut">
                    <div class="s-icon"><img src="../images/estetoscopio.png" alt="Ícone de estetoscópio"></div>
                    <a href="#novo-agendamento" class="s-title" data-target="novo-agendamento">Agendar consulta</a>
                    <div class="s-sub">Cuidado clínico</div>
                </div>
                <div class="shortcut">
                    <div class="s-icon"><img src="../images/exame.png" alt="Exames"></div>
                    <a href="#novo-agendamento" class="s-title" data-target="novo-agendamento">Solicitar exame</a>
                    <div class="s-sub">Com encaminhamento</div>
                </div>
                <div class="shortcut">
                    <div class="s-icon"><img src="../images/tosa.png" alt="Tosa"></div>
                    <a href="#novo-agendamento" class="s-title" data-target="novo-agendamento">Banho e tosa</a>
                    <div class="s-sub">Higiene e bem-estar</div>
                </div>
                <div class="shortcut">
                    <div class="s-icon"><img src="../images/balao.png" alt="Chat"></div>
                    <a href="#falar-com-clinica" class="s-title" data-target="falar-com-clinica">Tirar uma dúvida</a>
                    <div class="s-sub">Fale com a equipe</div>
                </div>
            </div>
        </section>

        <!-- Seção: Meus pets -->
        <section id="meus-pets" class="view-section">
            <header class="section-header">
                <div>
                    <div class="greeting-tag">Sua família PetCare</div>
                    <h1>Meus pets</h1>
                    <p>Perfis, cuidados e informações importantes.</p>
                </div>
                <div class="top-actions">
                    <div class="session-box">
                        <div class="who"><?= e($nome) ?></div>
                        <div class="role">Tutor</div>
                        <a href="../acoes/logout.php" class="logout">Sair</a>
                    </div>
                    <a class="btn-primary" href="cadastrar-pet.php">+ Adicionar pet</a>
                </div>
            </header>

            <div class="pet-grid">
                <?php foreach ($pets as $p): ?>
                <article class="pet-card">
                    <div class="pet-head">
                        <div class="pet-avatar"><img src="../images/<?= $p['especie'] === 'gato' ? 'gato' : 'cachorro' ?>.png" alt="Foto ilustrativa de <?= e($p['nome']) ?>"></div>
                        <div class="pet-id">
                            <h2 class="pet-name"><?= e($p['nome']) ?></h2>
                            <p class="pet-breed"><?= e($p['raca']) ?></p>
                        </div>
                        <a class="icon-btn" href="cadastrar-pet.php?id=<?= (int) $p['id'] ?>" aria-label="Editar <?= e($p['nome']) ?>" style="text-decoration:none;">&#9998;</a>
                    </div>
                    <div class="pet-stats">
                        <div class="stat"><span class="s-label">Nascimento</span><span class="s-value"><?= date('Y', strtotime($p['data_nascimento'])) ?></span></div>
                        <div class="stat"><span class="s-label">Peso</span><span class="s-value"><?= e((float) $p['peso']) ?> kg</span></div>
                        <div class="stat"><span class="s-label">Pelagem</span><span class="s-value"><?= e($p['pelagem']) ?></span></div>
                    </div>
                    <div class="pet-foot">
                        <div class="counts">
                            <span><?= (int) $p['total_vacinas'] ?> vacina(s)</span>
                            <span><?= (int) $p['total_registros'] ?> registro(s)</span>
                        </div>
                        <a href="#novo-agendamento" data-target="novo-agendamento">Agendar</a>
                    </div>
                </article>
                <?php endforeach; ?>

                <a class="pet-card add-new" href="cadastrar-pet.php">
                    <div>
                        <strong>Adicionar pet</strong>
                        Cadastre outro pet da família
                    </div>
                </a>
            </div>
        </section>

        <!-- Seção: Novo agendamento -->
        <section id="novo-agendamento" class="view-section">
            <header class="section-header">
                <div>
                    <div class="greeting-tag">Cuidado com quem você ama</div>
                    <h1>Novo agendamento</h1>
                    <p>Escolha o pet, o serviço e o melhor horário.</p>
                </div>
                <div class="session-box">
                    <div class="who"><?= e($nome) ?></div>
                    <div class="role">Tutor</div>
                    <a href="../acoes/logout.php" class="logout">Sair</a>
                </div>
            </header>

            <div class="form-layout">
                <?php if (!$pets): ?>
                <div class="panel">
                    <p>Cadastre um pet antes de agendar um serviço.</p>
                    <div class="form-actions"><a class="btn-primary" href="cadastrar-pet.php">+ Adicionar pet</a></div>
                </div>
                <?php else: ?>
                <form class="panel" action="../acoes/agendamento.php" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="acao" value="criar">
                    <input type="hidden" name="voltar" value="painel-tutor.php#agendamentos">

                    <fieldset>
                        <legend>1. Qual pet será atendido?</legend>
                        <div class="option-grid">
                            <?php foreach ($pets as $i => $p): ?>
                            <label class="option">
                                <input type="radio" name="pet_id" value="<?= (int) $p['id'] ?>" <?= $i === 0 ? 'checked' : '' ?>>
                                <span class="box"><img src="../images/<?= $p['especie'] === 'gato' ? 'gato' : 'cachorro' ?>.png" alt=""><?= e($p['nome']) ?><small><?= e($p['raca']) ?></small></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>2. Qual serviço você precisa?</legend>
                        <div class="option-grid">
                            <label class="option">
                                <input type="radio" name="servico" value="consulta" checked>
                                <span class="box"><img src="../images/estetoscopio.png" alt="">Consulta<small>Avaliação geral</small></span>
                            </label>
                            <label class="option">
                                <input type="radio" name="servico" value="exame">
                                <span class="box"><img src="../images/exame.png" alt="">Exame<small>Laboratório e imagem</small></span>
                            </label>
                            <label class="option">
                                <input type="radio" name="servico" value="banho_tosa">
                                <span class="box"><img src="../images/tosa.png" alt="">Banho e tosa<small>Higiene e estética</small></span>
                            </label>
                            <label class="option">
                                <input type="radio" name="servico" value="vacina">
                                <span class="box"><img src="../images/casa-cachorro.png" alt="">Vacinação<small>Reforço e novas doses</small></span>
                            </label>
                        </div>

                        <!-- Encaminhamento médico obrigatório para exames (RF07 / RN05 / RNF04) -->
                        <div class="field campo-encaminhamento" style="margin-top:14px;">
                            <label for="encaminhamento">Encaminhamento médico * (PDF, JPG ou PNG)</label>
                            <input type="file" id="encaminhamento" name="encaminhamento" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend>3. Quando você prefere?</legend>
                        <div class="field-row">
                            <div class="field">
                                <label for="data">Data</label>
                                <input type="date" id="data" name="data" min="<?= $hoje ?>" required>
                            </div>
                            <div class="field">
                                <label for="unidade">Unidade</label>
                                <select id="unidade" name="unidade">
                                    <option>PetCare Madureira</option>
                                    <option>PetCare Centro</option>
                                </select>
                            </div>
                        </div>
                        <!-- Os horários já reservados são bloqueados ao escolher a data (RN02) -->
                        <div class="field">
                            <span class="label-text">Horário disponível</span>
                            <div class="time-grid" data-horarios>
                                <?php foreach (HORARIOS as $h): ?>
                                <label class="option chip"><input type="radio" name="horario" value="<?= $h ?>" required><span class="box"><?= $h ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </fieldset>

                    <div class="field">
                        <label for="obs">Observações (opcional)</label>
                        <textarea id="obs" name="observacoes" placeholder="Conte o que está acontecendo ou o que a equipe precisa saber."></textarea>
                    </div>

                    <div class="form-actions">
                        <a class="btn-outline" href="#agendamentos" data-target="agendamentos">Cancelar</a>
                        <button type="submit" class="btn-primary">Confirmar agendamento</button>
                    </div>
                </form>
                <?php endif; ?>

                <aside class="summary-card">
                    <h3>Como funciona</h3>
                    <ul>
                        <li>Escolha o pet e o serviço.</li>
                        <li>Selecione a data e o horário que ficam melhores para você.</li>
                        <li>A equipe confirma o agendamento por mensagem.</li>
                    </ul>
                    <p>É possível remarcar ou cancelar a qualquer momento em Agendamentos.</p>
                </aside>
            </div>
        </section>

        <!-- Seção: Agendamentos -->
        <section id="agendamentos" class="view-section">
            <header class="section-header">
                <div>
                    <div class="greeting-tag">Acompanhe os cuidados</div>
                    <h1>Agendamentos</h1>
                    <p>Consultas, exames e serviços dos seus pets.</p>
                </div>
                <div class="top-actions">
                    <div class="session-box">
                        <div class="who"><?= e($nome) ?></div>
                        <div class="role">Tutor</div>
                        <a href="../acoes/logout.php" class="logout">Sair</a>
                    </div>
                    <a class="btn-primary" href="#novo-agendamento" data-target="novo-agendamento">+ Novo agendamento</a>
                </div>
            </header>

            <input class="tab-input" type="radio" name="aba" id="aba-proximos" checked>
            <input class="tab-input" type="radio" name="aba" id="aba-anteriores">

            <div class="tabs">
                <label for="aba-proximos">Próximos</label>
                <label for="aba-anteriores">Anteriores</label>
            </div>

            <div class="appt-list" id="proximos">
                <?php if (!$proximos): ?>
                    <p class="a-sub">Nenhum agendamento futuro.</p>
                <?php endif; ?>
                <?php foreach ($proximos as $a): ?>
                <article class="appt">
                    <div class="appt-icon"><img src="../images/<?= ICONES_SERVICO[$a['servico']] ?>" alt=""></div>
                    <div>
                        <h3 class="a-title"><?= e(SERVICOS[$a['servico']]) ?></h3>
                        <p class="a-sub"><?= e($a['pet_nome']) ?> · <?= e($a['unidade']) ?></p>
                        <span class="badge <?= $badges[$a['status']] ?>"><?= STATUS_AGENDAMENTO[$a['status']] ?></span>
                    </div>
                    <div class="a-date"><?= data_br($a['data']) ?><small><?= hora($a['horario']) ?></small></div>
                    <div class="appt-actions">
                        <a class="btn-outline" href="#novo-agendamento" data-target="novo-agendamento">Remarcar</a>
                        <form action="../acoes/agendamento.php" method="post" onsubmit="return confirm('Cancelar este agendamento?');">
                            <input type="hidden" name="acao" value="cancelar">
                            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                            <input type="hidden" name="voltar" value="painel-tutor.php#agendamentos">
                            <button type="submit" class="btn-outline btn-danger">Cancelar</button>
                        </form>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>

            <div class="appt-list" id="anteriores">
                <?php if (!$anteriores): ?>
                    <p class="a-sub">Nenhum agendamento anterior.</p>
                <?php endif; ?>
                <?php foreach ($anteriores as $a): ?>
                <?php $status = $a['status'] === 'confirmado' ? 'concluido' : $a['status']; // confirmado com data passada = já realizado ?>
                <article class="appt">
                    <div class="appt-icon"><img src="../images/<?= ICONES_SERVICO[$a['servico']] ?>" alt=""></div>
                    <div>
                        <h3 class="a-title"><?= e(SERVICOS[$a['servico']]) ?></h3>
                        <p class="a-sub"><?= e($a['pet_nome']) ?> · <?= e($a['unidade']) ?></p>
                        <span class="badge <?= $badges[$status] ?>"><?= $a['status'] === 'pendente' ? 'Não confirmado' : STATUS_AGENDAMENTO[$status] ?></span>
                    </div>
                    <div class="a-date"><?= data_br($a['data']) ?><small><?= hora($a['horario']) ?></small></div>
                    <div class="appt-actions">
                        <a class="btn-outline" href="#novo-agendamento" data-target="novo-agendamento">Agendar novamente</a>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Seção: Falar com a clínica -->
        <section id="falar-com-clinica" class="view-section">
            <header class="section-header">
                <div>
                    <div class="greeting-tag">Estamos por aqui</div>
                    <h1>Falar com a clínica</h1>
                    <p>Tire dúvidas e combine detalhes com a nossa equipe.</p>
                </div>
                <div class="session-box">
                    <div class="who"><?= e($nome) ?></div>
                    <div class="role">Tutor</div>
                    <a href="../acoes/logout.php" class="logout">Sair</a>
                </div>
            </header>

            <div class="chat-layout">
                <div class="chat-box">
                    <div class="chat-head">
                        <img src="../images/logo.png" alt="">
                        <div>
                            <div class="c-name">Equipe PetCare</div>
                            <div class="c-status">Online agora</div>
                        </div>
                    </div>

                    <!-- Mensagens da clínica (in) e do tutor (out) -->
                    <div class="messages">
                        <?php if (!$mensagens): ?>
                            <div class="msg in">Olá! Como podemos ajudar você e seus pets hoje?</div>
                        <?php endif; ?>
                        <?php foreach ($mensagens as $m): ?>
                            <div class="msg <?= $m['da_clinica'] ? 'in' : 'out' ?>"><?= nl2br(e($m['texto'])) ?><small><?= date('d/m H:i', strtotime($m['enviado_em'])) ?></small></div>
                        <?php endforeach; ?>
                    </div>

                    <form class="chat-form" action="../acoes/chat.php" method="post">
                        <input type="hidden" name="voltar" value="painel-tutor.php#falar-com-clinica">
                        <input type="text" name="texto" placeholder="Escreva sua mensagem" aria-label="Mensagem" required>
                        <button class="btn-primary" type="submit">Enviar</button>
                    </form>
                </div>

                <div class="info-stack">
                    <div class="info-card">
                        <h3>Respostas rápidas</h3>
                        <div class="quick-replies">
                            <button type="button">Remarcar consulta</button>
                            <button type="button">Resultado de exame</button>
                            <button type="button">Carteira de vacinação</button>
                            <button type="button">Valores dos serviços</button>
                        </div>
                    </div>
                    <div class="info-card">
                        <h3>Horário de atendimento</h3>
                        <ul>
                            <li><strong>Segunda a sexta:</strong> 8h às 18h</li>
                            <li><strong>Sábado:</strong> 8h às 13h</li>
                            <li><strong>Urgências:</strong> ligue para a clínica</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>

<script src="../js/painel-tutor.js"></script>
<script src="../js/agendamento.js"></script>
</body>
</html>