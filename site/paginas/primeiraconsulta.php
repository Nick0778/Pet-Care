<?php
// =====================================================================
// PRIMEIRA CONSULTA: abre o prontuário de um pet (RF12)
// Também completa sexo, peso e pelagem do pet.
// Acesso restrito a Veterinário e Administrador (RN07)
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

$usuario = exigir_perfil(['veterinario', 'administrador']);
$pets = listar_pets();
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
  <meta charset="UTF-8">

  <link rel = "stylesheet" href="../css/style-primeiraconsulta.css"> 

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

<!---- CONTAINER PRINCIPAL ---->
  <main class="card-mae">
	 
 <!----- CORPO PRONTUÁRIO ------>

     <div class= "card-form">
            
       <span class="titulo-historico">Quadro Clínico</span>

     <!-- Ao salvar, o tutor recebe o lembrete automático (RN04) -->
     <form action="../acoes/prontuario.php" method="post">
        <input type="hidden" name="voltar" value="primeiraconsulta.php">

        <!-- O pet (e o tutor) vêm do cadastro feito pela recepção ou pelo próprio tutor -->
        <div class="campo-form" style="grid-column: 1 / -1;">
          <label for="nomepet">Pet e Tutor</label>
          <select id="nomepet" name="pet_id" required>
            <option value="">Selecione o pet...</option>
            <?php foreach ($pets as $p): ?>
              <option value="<?= (int) $p['id'] ?>"><?= e($p['nome']) ?> (<?= ESPECIES[$p['especie']] ?>) - Tutor: <?= e($p['tutor_nome']) ?></option>
            <?php endforeach; ?>
          </select>
         </div>

     <div class="campo-form">
       <div class="sexo">
          <label for="sexo">Sexo</label>
          <select id="sexo" name="sexo">
            <option value="macho">Macho</option>
            <option value="femea">Fêmea</option>
          </select>
       </div>
     </div>

       <div class="campo-form">
          <label for="peso">Peso(kg)</label>
          <input type="number" id="peso" name="peso" step="0.01" min="0.01" placeholder="Ex: 4.53">
       </div>

       <div class="campo-form">
          <label for="pelagem">Pelagem/Cor</label>
          <input type="text" id="pelagem" name="pelagem" placeholder="Ex: Marrom...">
       </div>

       <div class="campo-form">
          <label for="data-atend">Data do Atendimento</label>
          <input type="date" id="data-atend" name="data_atendimento" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
        </div>

       <div class="campo-form">
        <div class="tipo-consulta">
          <label for="tipo-consulta">Tipo da Consulta</label>
          <select id="tipo-consulta" name="tipo">
            <option value="normal">Normal</option>
            <option value="revisao">Revisão</option>
          </select>
        </div>
       </div>

       <div class="campo-form">
          <label for="sintomas">Motivo da Consulta / Sintomas</label>
            <textarea id="sintomas" name="sintomas" rows="2" placeholder="Ex: Vômitos, apatia, etc..."></textarea>
        </div>

        <div class="campo-form">
           <label for="diagnostico">Diagnóstico Médico (Presuntivo/Definitivo)</label>
               <textarea id="diagnostico" name="diagnostico" rows="4" placeholder="Descrição do diagnóstico médico..."></textarea>
        </div>

        <div class="campo-form">
          <label for="exames-solicitados">Exames Solicitados</label>
            <textarea id="exames-solicitados" name="exames" rows="2" placeholder="Ex: Hemograma, Raio-X, Urina, etc..."></textarea>
        </div>

         <div class="campo-form">
            <label for="tratamento">Tratamento Prescrito</label>
                <textarea id="tratamento" name="tratamento" rows="4" placeholder="Medicamentos, doses, exames solicitados..."></textarea>
              </div>

 <!----- SALVAR PRONTUÁRIO ------>

         <div class="rodape-formulario">
            <button type="submit" class="btn-salvarpront">Salvar</button>
         </div>

       </form>

     </div>
   </div>
  </main>
 </body>
</html>
