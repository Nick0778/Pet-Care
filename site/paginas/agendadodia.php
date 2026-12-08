<?php
// =====================================================================
// PAINEL DO VETERINÁRIO (o Administrador também acessa - RF03)
// Agenda do dia (RF11), prontuários (RF11 / RF12) e vacinação
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

$usuario = exigir_perfil(['veterinario', 'administrador']);
$nome = $usuario['nome'];

// Data exibida na agenda (hoje por padrão)
$data = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['data'] ?? '') ? $_GET['data'] : date('Y-m-d');
$agenda = [];
foreach (listar_agendamentos(['status' => 'confirmado', 'data' => $data]) as $a) {
    $agenda[hora($a['horario'])][] = $a;
}

$dias = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];
$meses = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
$timestamp = strtotime($data);
$data_extenso = $dias[date('w', $timestamp)] . ', ' . date('d', $timestamp) . ' de ' . $meses[date('n', $timestamp) - 1] . ' de ' . date('Y', $timestamp);

$busca = trim($_GET['q'] ?? '');
$pets = listar_pets($busca);
$todos_pets = $busca === '' ? $pets : listar_pets();
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
  <meta charset="UTF-8">

  <link rel = "stylesheet" href="../css/style-agendadodia.css">

  <!---- TÍTULO DA ABA DO NAVEGADOR ---->
  <title>PetCare - Veterinário</title>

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
        <img src="../images/logopet.png">
        <span>PetCare Verterinário</span>
      </a>
    </div>


    <div class="barrapdireita-topo">
      <div class="info-usuario">
        <span class="nome-dr"><?= e($nome) ?></span>
      </div>
      <?php if ($usuario['perfil'] === 'administrador'): ?>
        <a href="admin.php" class="btn-sair">Painel admin</a>
      <?php endif; ?>
      <a href="../acoes/logout.php" class="btn-sair">Sair</a>
    </div>
  </header>

<!---- PRINCIPAL ---->

  <div class="card-mae">


    <!---- BARRA LATERAL ESQUERDA ---->

    <aside class="barra-lateralesq">

      <div class="topo-lateralesq">
        <h3><?= e($nome) ?></h3>
        <p class="cargo"><?= $usuario['perfil'] === 'administrador' ? 'Administrador(a)' : 'Veterinário(a)' ?></p>
      </div>

      <hr class="linha-divisor">

      <nav class="menu-lateralesq">

        <button type="button" class="botoes-select-menu" data-target="agenda-dia">
          <span class="bnt-agendadodia"></span> Agenda do Dia
        </button>

        <button type="button" class="botoes-menu" data-target="prontuarios">
          <span class="bnt-prontuarios"></span> Prontuários
        </button>

        <button type="button" class="botoes-menu" data-target="vacinacao">
          <span class="bnt-vacinacao"></span> Vacinação
        </button>

      </nav>
    </aside>

<!---- FOCO PRINCIPAL ---->

<main class="area-conteudo">

  <!---- SEÇÃO: AGENDA DO DIA ---->

  <section id="agenda-dia" class="secao-vet parte-direita ativa">

    <!----- CABEÇALHO DA AGENDA ----->

  <div class="cabecalho-agenda">

        <div class="info-data">
            <h2>Agenda do Dia</h2>
            <span class="data-destaque"><?= $data_extenso ?></span>
        </div>

        <!-- Escolha de outra data -->
        <form action="agendadodia.php" method="get">
            <input type="date" name="data" value="<?= e($data) ?>" onchange="this.form.submit()" aria-label="Escolher data">
        </form>
  </div>

    <!---- GRADE DE HORÁRIOS DA AGENDA (somente agendamentos confirmados) ----->
    <div class="grade-horarios">

        <?php foreach (HORARIOS as $h): ?>
        <!-- BLOCO <?= $h ?> -->
        <div class="linha-horario">
            <div class="coluna-hora"><?= $h ?></div>
            <div class="coluna-evento">
                <?php foreach ($agenda[$h] ?? [] as $a): ?>
                <!-- Acesso prévio ao prontuário do pet agendado (RF11) -->
                <a href="fichapet.php?pet=<?= (int) $a['pet_id'] ?>" class="card-agendamento" style="text-decoration:none;color:inherit;margin-bottom:6px;">
                    <span class="tipo-servico"><?= e(SERVICOS[$a['servico']]) ?></span>
                    <span class="nome-cliente"><?= e($a['pet_nome']) ?> (Tutor: <?= e($a['tutor_nome']) ?>)</span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>

    </div>

  </section>

  <!---- SEÇÃO: PRONTUÁRIOS ---->

    <section id="prontuarios" class="secao-vet principal-foco">


      <!---- TOPO DA FOCO ---->

	<div class="cabecalho-conteudo">
        <h1>Prontuários</h1>

	<a href="primeiraconsulta.php" class="btn-novo">+ Novo</a>
	</div>

	<!---- BUSCA (enviada por GET, reabre nesta seção) ---->
	<form class="campo-pesquisavet" action="agendadodia.php#prontuarios" method="get">
        <input type="text" name="q" placeholder="🔍 Buscar pet ou tutor" value="<?= e($busca) ?>">
        </form>


<!---- LISTA DE PRONTUÁRIOS ---->

      <div class="lista-prontuarios">

        <?php if (!$pets): ?>
          <p>Nenhum pet encontrado.</p>
        <?php endif; ?>

        <?php foreach ($pets as $p): ?>
        <!---- CARD: <?= e($p['nome']) ?> ---->
        <div class="card-prontuario">
          <div class="info-pet">

              <a href= "fichapet.php?pet=<?= (int) $p['id'] ?>" class="dados-pet">
		 <span class="bnt-nomepet"></span> <?= e($p['nome']) ?>
	      </a>

              <div class= "previa-pet">
                 <p> <?= ESPECIES[$p['especie']] ?>  -  Nasc. <?= data_br($p['data_nascimento']) ?></p>
                 <p>Tutor: <?= e($p['tutor_nome']) ?></p>
	      </div>
            </div>
         </div>
        <?php endforeach; ?>

      </div>
    </section>

  <!---- SEÇÃO: VACINAÇÃO ---->

    <section id="vacinacao" class="secao-vet">

 <!----- CORPO PRONTUÁRIO ------>

     <div class= "card-form">

       <span class="titulo-historico">Vacinação</span>

     <!-- O registro dispara o lembrete de reforço ao tutor (RN04) -->
     <form action="../acoes/vacina.php" method="post">
        <input type="hidden" name="voltar" value="agendadodia.php#vacinacao">

        <div class="campo-form">

          <div class="campo-pesquisavet">
             <label for="lista-pets">Pet e Tutor</label>
             <select id="lista-pets" name="pet_id" required>
                <option value="">🔍 Selecione o pet</option>
                <?php foreach ($todos_pets as $p): ?>
                  <option value="<?= (int) $p['id'] ?>"><?= e($p['nome']) ?> - Tutor: <?= e($p['tutor_nome']) ?></option>
                <?php endforeach; ?>
             </select>
            </div>
         </div>

        <div class="campo-form">
          <label for="tipovacina">Tipo da Vacina</label>
          <input type="text" id="tipovacina" name="tipo" placeholder="Ex: Antirrábica..." required>
        </div>

	<div class="campo-form">
          <label for="fabricantevacina">Fabricante</label>
          <input type="text" id="fabricantevacina" name="fabricante" placeholder="Ex: Zoetis...">
        </div>


       <div class="campo-form">
          <label for="lote">Lote</label>
          <input type="text" id="lote" name="lote" placeholder="Insira o lote...">
        </div>

       <div class="campo-form">
          <label for="data-aplicacao">Data de Aplicação</label>
          <input type="date" id="data-aplicacao" name="data_aplicacao" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
        </div>

       <div class="campo-form">
          <label for="data-retorno">Data de Retorno</label>
          <input type="date" id="data-retorno" name="data_retorno">
        </div>

       <div class="campo-form">
          <label for="responsavel">Veterinário Responsável</label>
          <input type="text" id="responsavel" name="responsavel" placeholder="Insira o nome do veterinário responsável..." value="<?= e($nome) ?>">
        </div>

       <div class="campo-form">
          <label for="observacao">Observações</label>
          <textarea id="observacao" name="observacoes" rows="4" placeholder="Insira as observações..."></textarea>
       </div>

 <!----- SALVAR PRONTUÁRIO ------>

         <div class="rodape-formulario">
            <button type="submit" class="btn-salvarpront">Salvar</button>
         </div>

       </form>

     </div>
    </section>

</main>

  </div>

  <script src="../js/agendadodia.js"></script>
</body>
</html>
