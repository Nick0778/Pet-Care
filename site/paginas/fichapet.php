<?php
// =====================================================================
// FICHA DO PET / PRONTUÁRIO (RF11 / RF12)
// Acesso restrito a Veterinário e Administrador (RN07)
// A ficha é montada a partir do banco para o pet informado em ?pet=ID
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

$usuario = exigir_perfil(['veterinario', 'administrador']);
$pet = buscar_pet((int) ($_GET['pet'] ?? 0));

if (!$pet) {
    flash('Pet não encontrado.', 'erro');
    redirecionar('agendadodia.php#prontuarios');
}

$consulta = db()->prepare('SELECT * FROM prontuarios WHERE pet_id = ? ORDER BY data_atendimento DESC, id DESC');
$consulta->execute([$pet['id']]);
$consultas = $consulta->fetchAll();

$consulta = db()->prepare('SELECT * FROM vacinas WHERE pet_id = ? ORDER BY data_aplicacao DESC, id DESC');
$consulta->execute([$pet['id']]);
$vacinas = $consulta->fetchAll();

$id = 'pet-' . $pet['id']; // prefixo dos ids usados pelo fichapet.js
$sexos = ['macho' => 'Macho', 'femea' => 'Fêmea'];
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
  <meta charset="UTF-8">

  <link rel = "stylesheet" href="../css/style-fichaspt.css">

  <!---- TÍTULO DA ABA DO NAVEGADOR ---->
  <title>PetCare - Ficha Pet</title>

   <!---- ÍCONE DA ABA DO NAVEGADOR ---->
   <link rel="icon" type="image/png" href="../images/logopet.png">
  <!-- Calendário em português (dd/mm/aaaa) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
  <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/pt.js"></script>
  <script src="../js/datas.js"></script>
</head>

<body>
  <?php mostrar_flash(); ?>

  <!---- CABEÇALHO DA PÁGINA ---->

<header class="barra-navegacao">

    <div class="logo">
      <a href="agendadodia.php" class="btn-logo">
        <img src="../images/logopet.png" alt="Logo PetCare">
        <span>PetCare Veterinário</span>
      </a>
    </div>

   <div class="navegacao-voltar">
    <a href="agendadodia.php#prontuarios" class="btn-voltar">
      <span> ← Voltar</span>
    </a>
  </div>

    <div class="barrapdireita-topo">
      <div class="info-usuario">
        <span class="nome-dr"><?= e($usuario['nome']) ?></span>
      </div>
      <a href="../acoes/logout.php" class="btn-sair">Sair</a>
    </div>
  </header>

<main class="fichas">

<!---- FICHA: <?= e($pet['nome']) ?> ---->

<!---- CONTAINER PRINCIPAL ---->
<section class="ficha-pet card-mae" id="<?= $id ?>">

  <!---- PARTE ESQUERDA ---->
  <div class="parteesq">

    <!------ DADOS BÁSICOS (TOPO) ----->
    <div class="card-topoesq">
      <div class="dados-basicos">
        <h3 class="nome"><?= e($pet['nome']) ?></h3>
        <p class="tutor">Tutor: <?= e($pet['tutor_nome']) ?> · <?= e($pet['tutor_telefone']) ?></p>
      </div>

      <div class="caracteristicas">
        <div class="item-caracteristicas">
          <label class="especie">ESPÉCIE:</label>
          <span class="item-especie"><?= ESPECIES[$pet['especie']] ?></span>

          <label class="sexo">SEXO:</label>
          <span class="item-sexo"><?= $sexos[$pet['sexo']] ?? 'Não informado' ?></span>

          <label class="raca">RAÇA:</label>
          <span class="item-raca"><?= e($pet['raca']) ?></span>

          <label class="pelagem">PELAGEM:</label>
          <span class="item-pelagem"><?= e($pet['pelagem']) ?></span>

          <label class="idade">IDADE:</label>
          <span class="item-idade"><?= idade($pet['data_nascimento']) ?></span>

          <label class="nasc">NASC.:</label>
          <span class="item-nasc"><?= data_br($pet['data_nascimento']) ?></span>
        </div>
      </div>
    </div>

    <!------- HISTÓRICO CLÍNICO ------->
    <div class="card-meioesq">
      <div class="historico-clinico">
        <span class="titulo-historico">Histórico Clínico</span>

        <div class="lista-consultas">
          <?php if (!$consultas): ?>
            <span>Nenhuma consulta registrada.</span>
          <?php endif; ?>
          <?php foreach ($consultas as $c): ?>
            <a href="#<?= $id ?>-consulta-<?= (int) $c['id'] ?>" data-abrir="<?= $id ?>-consulta-<?= (int) $c['id'] ?>"><span><?= date('d.m.y', strtotime($c['data_atendimento'])) ?></span></a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!------- VACINAS TOMADAS (BAIXO) ------->
    <div class="card-baixoesq">
      <div class="vacinas-tomadas">
        <span class="titulo-historico">Vacinas Tomadas</span>

        <div class="lista-vacinas">
          <?php if (!$vacinas): ?>
            <div class="item-vacina"><span class="nome-vacina">Nenhuma vacina registrada.</span></div>
          <?php endif; ?>
          <?php foreach ($vacinas as $v): ?>
          <div class="item-vacina">
            <span class="nome-vacina">- <?= e($v['tipo']) ?></span>
          </div>
          <?php endforeach; ?>
        </div>

        <!---- BOTÃO PARA A PÁGINA DE VACINAÇÃO ---->
        <div class="box-btn-detalhes">
          <a href="#<?= $id ?>-vacinas" data-abrir="<?= $id ?>-vacinas" class="btn-ver-detalhes">Ver Detalhes →</a>
        </div>
      </div>
    </div>

  </div>

  <!----- PARTE DIREITA ------>
  <div class="partedir">

    <!----- CORPO PRONTUÁRIO (NOVA CONSULTA) ------>
    <!-- Ao salvar, o tutor recebe o lembrete automático (RN04) -->
    <div class="card-form painel-consulta ativo" id="<?= $id ?>-nova-consulta">
      <span class="titulo-historico">Quadro Clínico</span>

      <form action="../acoes/prontuario.php" method="post">
        <div class="campo-form">
          <label for="<?= $id ?>-data-atend">Data do Atendimento</label>
          <input type="date" id="<?= $id ?>-data-atend" name="data_atendimento" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
        </div>

        <div class="campo-form">
          <label for="<?= $id ?>-peso">Peso(kg)</label>
          <input type="number" id="<?= $id ?>-peso" name="peso" step="0.01" min="0.01" placeholder="<?= e((float) $pet['peso']) ?>">
        </div>

        <div class="tipo-consulta">
          <label for="<?= $id ?>-tipo-consulta">Tipo da Consulta</label>
          <select id="<?= $id ?>-tipo-consulta" name="tipo">
            <option value="normal">Normal</option>
            <option value="revisao">Revisão</option>
          </select>
        </div>

        <div class="campo-form">
          <label for="<?= $id ?>-sintomas">Motivo da Consulta / Sintomas</label>
          <textarea id="<?= $id ?>-sintomas" name="sintomas" rows="2" placeholder="Ex: Vômitos, apatia, etc..."></textarea>
        </div>

        <div class="campo-form">
          <label for="<?= $id ?>-diagnostico">Diagnóstico Médico (Presuntivo/Definitivo)</label>
          <textarea id="<?= $id ?>-diagnostico" name="diagnostico" rows="4" placeholder="Descrição do diagnóstico médico..."></textarea>
        </div>

        <div class="campo-form">
          <label for="<?= $id ?>-exames-solicitados">Exames Solicitados</label>
          <textarea id="<?= $id ?>-exames-solicitados" name="exames" rows="2" placeholder="Ex: Hemograma, Raio-X, Urina, etc..."></textarea>
        </div>

        <div class="campo-form">
          <label for="<?= $id ?>-tratamento">Tratamento Prescrito</label>
          <textarea id="<?= $id ?>-tratamento" name="tratamento" rows="4" placeholder="Medicamentos, doses, exames solicitados..."></textarea>
        </div>

        <!----- SALVAR PRONTUÁRIO ------>
        <div class="rodape-formulario">
          <button type="submit" class="btn-salvarpront">Salvar</button>
        </div>

        <!-- Fica no fim do formulário para não alterar o layout por posição (nth-child) -->
        <input type="hidden" name="pet_id" value="<?= (int) $pet['id'] ?>">
      </form>

    </div>

    <!----- CONSULTAS ANTERIORES (exibidas ao clicar no Histórico Clínico) ------>
    <?php foreach ($consultas as $c): ?>

    <!----- CONSULTA <?= date('d.m.y', strtotime($c['data_atendimento'])) ?> ------>
    <div class="card-form painel-consulta registro-consulta" id="<?= $id ?>-consulta-<?= (int) $c['id'] ?>">
      <span class="titulo-historico">Quadro Clínico</span>

      <form>
        <div class="campo-form">
          <label>Data do Atendimento</label>
          <span class="item-data-atend"><?= data_br($c['data_atendimento']) ?></span>
        </div>

        <div class="campo-form">
          <label>Peso(kg)</label>
          <span class="item-peso"><?= $c['peso'] ? number_format($c['peso'], 2, ',', '') . 'kg' : '-' ?></span>
        </div>

        <div class="tipo-consulta">
          <label>Tipo da Consulta</label>
          <span class="item-tipo-consulta"><?= $c['tipo'] === 'revisao' ? 'Revisão' : 'Normal' ?></span>
        </div>

        <div class="campo-form">
          <label>Motivo da Consulta / Sintomas</label>
          <span class="item-sintomas"><?= nl2br(e($c['sintomas'] ?? '-')) ?></span>
        </div>

        <div class="campo-form">
          <label>Diagnóstico Médico (Presuntivo/Definitivo)</label>
          <span class="item-diagnostico"><?= nl2br(e($c['diagnostico'] ?? '-')) ?></span>
        </div>

        <div class="campo-form">
          <label>Exames Solicitados</label>
          <span class="item-exames-solic"><?= nl2br(e($c['exames'] ?? 'Nenhum.')) ?></span>
        </div>

        <div class="campo-form">
          <label>Tratamento Prescrito</label>
          <span class="item-tratamento"><?= nl2br(e($c['tratamento'] ?? '-')) ?></span>
        </div>

        <div class="rodape-formulario">
          <button type="button" class="btn-salvarpront" data-abrir="<?= $id ?>-nova-consulta">+ Nova Consulta</button>
        </div>
      </form>
    </div>
    <?php endforeach; ?>

  <!----- VACINAÇÃO (exibida ao clicar em "Ver Detalhes") ------>
  <!----- CORPO VACINAÇÃO ------>
  <div class="card-form-geral painel-consulta" id="<?= $id ?>-vacinas">

    <span class="titulo-historico">Vacinação</span>

    <?php if (!$vacinas): ?>
      <p>Nenhuma vacina registrada. Registre em <a href="agendadodia.php#vacinacao">Vacinação</a>.</p>
    <?php endif; ?>

    <?php foreach ($vacinas as $v): ?>
    <!------- CARD: <?= e($v['tipo']) ?> ------->
    <div class="card-form">
      <form>
        <div class="card-vac">
          <label>Data da Aplicação</label>
          <span class="item-data-atend"><?= data_br($v['data_aplicacao']) ?></span>
        </div>

        <div class="card-vac">
          <label>Data de Retorno</label>
          <span class="data-retorno"><?= $v['data_retorno'] ? data_br($v['data_retorno']) : '-' ?></span>
        </div>

        <div class="card-vac">
          <label>Tipo Vacina</label>
          <span class="tipovacina"><?= e($v['tipo']) ?></span>
        </div>

        <div class="card-vac">
          <label>Fabricante</label>
          <span class="fabricante"><?= e($v['fabricante'] ?? '-') ?></span>
        </div>

        <div class="card-vac">
          <label>Lote</label>
          <span class="lote"><?= e($v['lote'] ?? '-') ?></span>
        </div>

        <div class="card-vac">
          <label>Veterinário Responsável</label>
          <span class="responsavel"><?= e($v['responsavel'] ?? '-') ?></span>
        </div>

        <div class="card-vac">
          <label>Observações</label>
          <span class="observacao"><?= e($v['observacoes'] ?? 'Nenhuma.') ?></span>
        </div>
      </form>
    </div>
    <?php endforeach; ?>

    <div class="rodape-formulario">
      <button type="button" class="btn-salvarpront" data-abrir="<?= $id ?>-nova-consulta">+ Nova Consulta</button>
    </div>

  </div>
  </div>
</section>

</main>

  <script src="../js/fichapet.js"></script>
</body>
</html>
