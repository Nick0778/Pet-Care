<?php
// =====================================================================
// CADASTRO / EDIÇÃO DE PET (CREATE / UPDATE) - RF04 / RF05 / RN10
// Esta página atende três situações:
//  1) Passo 2 do cadastro do tutor: cria usuário + tutor + pet de uma vez
//  2) Tutor logado adicionando ou editando os próprios pets
//  3) Recepcionista/Administrador editando qualquer pet e os dados do tutor
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

$usuario = usuario_logado();
$cadastro = $_SESSION['cadastro'] ?? null;
$equipe = $usuario && in_array($usuario['perfil'], ['recepcionista', 'administrador'], true);
$erro = '';

if (!$usuario && !$cadastro) {
    redirecionar('cadastrar-tutor.php'); // RN01: primeiro os dados do tutor
}
if ($usuario && !$equipe && $usuario['perfil'] !== 'tutor') {
    exigir_perfil(['tutor', 'recepcionista', 'administrador']);
}

$painel = $usuario ? pagina_inicial($usuario['perfil']) . ($equipe ? ($usuario['perfil'] === 'administrador' ? '#page-pets' : '#gerenciar-pets') : '#meus-pets') : 'cadastrar-tutor.php';

// Pet sendo editado (se houver)
$pet = null;
if (!empty($_GET['id'])) {
    $pet = buscar_pet((int) $_GET['id']);
    if (!$pet || !$usuario || (!$equipe && (int) $pet['tutor_id'] !== (int) $usuario['tutor_id'])) {
        flash('Pet não encontrado.', 'erro');
        redirecionar($usuario ? $painel : 'login.php');
    }
}

// Tutor dono do pet
$tutor_id = $pet['tutor_id'] ?? ($equipe ? (int) ($_GET['tutor'] ?? $_POST['tutor_id'] ?? 0) : ($usuario['tutor_id'] ?? null));
$tutor = null;
if ($equipe && $tutor_id) {
    $consulta = db()->prepare('SELECT t.*, u.nome, u.email, u.telefone, u.id AS usuario_id FROM tutores t JOIN usuarios u ON u.id = t.usuario_id WHERE t.id = ?');
    $consulta->execute([$tutor_id]);
    $tutor = $consulta->fetch();
}

$valores = $pet ?: ['nome' => '', 'especie' => 'cao', 'raca' => '', 'data_nascimento' => '', 'peso' => '', 'pelagem' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valores = [
        'nome'            => trim($_POST['name-pet'] ?? ''),
        'especie'         => $_POST['especie'] ?? '',
        'raca'            => trim($_POST['raca-pet'] ?? ''),
        'data_nascimento' => $_POST['nascimento-pet'] ?? '',
        'peso'            => $_POST['peso-pet'] ?? '',
        'pelagem'         => trim($_POST['cor/pelagem-pet'] ?? ''),
    ];

    if ($valores['nome'] === '' || $valores['raca'] === '' || $valores['pelagem'] === '') {
        $erro = 'Preencha todos os campos obrigatórios.';
    } elseif (!isset(ESPECIES[$valores['especie']])) {
        $erro = 'A PetCare atende somente cães e gatos.'; // RN10
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $valores['data_nascimento']) || $valores['data_nascimento'] > date('Y-m-d')) {
        $erro = 'Informe uma data de nascimento válida.';
    } elseif (!is_numeric($valores['peso']) || $valores['peso'] <= 0 || $valores['peso'] > 200) {
        $erro = 'Informe um peso válido em kg.';
    } elseif ($equipe && !$tutor) {
        $erro = 'Selecione o tutor do pet.';
    }

    // Dados do tutor editados pela recepção (RF05)
    if (!$erro && $equipe && isset($_POST['tutor-nome'])) {
        $email_tutor = trim($_POST['tutor-email'] ?? '');
        $repetido = db()->prepare('SELECT id FROM usuarios WHERE email = ? AND id <> ?');
        $repetido->execute([$email_tutor, $tutor['usuario_id']]);

        if (trim($_POST['tutor-nome']) === '' || !filter_var($email_tutor, FILTER_VALIDATE_EMAIL)) {
            $erro = 'Informe o nome e um e-mail válido para o tutor.';
        } elseif ($repetido->fetch()) {
            $erro = 'Já existe outro usuário com este e-mail.';
        }
    }

    if (!$erro) {
        $pdo = db();
        $pdo->beginTransaction();

        // 1) Fim do cadastro: cria o usuário e o tutor antes do pet
        if (!$usuario) {
            $repetido = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
            $repetido->execute([$cadastro['email']]);
            if ($repetido->fetch()) {
                $pdo->rollBack();
                unset($_SESSION['cadastro']);
                flash('Já existe uma conta com este e-mail. Faça login.', 'erro');
                redirecionar('login.php');
            }

            $pdo->prepare("INSERT INTO usuarios (nome, email, senha, telefone, perfil) VALUES (?, ?, ?, ?, 'tutor')")
                ->execute([$cadastro['nome'], $cadastro['email'], $cadastro['senha'], $cadastro['telefone']]);
            $novo_usuario = (int) $pdo->lastInsertId();

            $pdo->prepare('INSERT INTO tutores (usuario_id, cpf, data_nascimento, endereco) VALUES (?, ?, ?, ?)')
                ->execute([$novo_usuario, $cadastro['cpf'], $cadastro['nascimento'], $cadastro['endereco']]);
            $tutor_id = (int) $pdo->lastInsertId();
        }

        $campos = [$valores['nome'], $valores['especie'], $valores['raca'], $valores['data_nascimento'], $valores['peso'], $valores['pelagem']];

        if ($pet) {
            $pdo->prepare('UPDATE pets SET nome = ?, especie = ?, raca = ?, data_nascimento = ?, peso = ?, pelagem = ? WHERE id = ?')
                ->execute(array_merge($campos, [$pet['id']]));
        } else {
            $pdo->prepare('INSERT INTO pets (nome, especie, raca, data_nascimento, peso, pelagem, tutor_id) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute(array_merge($campos, [$tutor_id]));
        }

        if ($equipe && isset($_POST['tutor-nome'])) {
            $pdo->prepare('UPDATE usuarios SET nome = ?, email = ?, telefone = ? WHERE id = ?')
                ->execute([trim($_POST['tutor-nome']), trim($_POST['tutor-email']), trim($_POST['tutor-telefone'] ?? ''), $tutor['usuario_id']]);
            $pdo->prepare('UPDATE tutores SET endereco = ? WHERE id = ?')
                ->execute([trim($_POST['tutor-endereco'] ?? ''), $tutor_id]);
        }

        $pdo->commit();

        if (!$usuario) {
            // Conta criada: já entra logado no painel do tutor
            unset($_SESSION['cadastro']);
            session_regenerate_id(true);
            $_SESSION['usuario'] = ['id' => $novo_usuario, 'nome' => $cadastro['nome'], 'perfil' => 'tutor', 'tutor_id' => $tutor_id];
            flash('Conta criada com sucesso! Bem-vindo(a) à PetCare.');
            redirecionar('painel-tutor.php');
        }

        flash($pet ? 'Dados atualizados com sucesso.' : 'Pet cadastrado com sucesso.');
        redirecionar($painel);
    }
}

$tutores = $equipe && !$tutor ? listar_tutores() : [];
?>
<!DOCTYPE html>
<html lang="pt-BR">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Cadastrar Pet</title>
        <!--Puxando o CSS `cadastrar-pet.css` para essa página-->
        <link rel="stylesheet" href="../css/cadastrar-pet.css">
        <link rel="icon" type="image/png" href="../images/logopet.png">
      <!-- Calendário em português (dd/mm/aaaa) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
  <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/pt.js"></script>
  <script src="../js/datas.js"></script>
</head>
    <body>
        <?php mostrar_flash(); ?>

        <!--MENU DE NAVEGAÇÃO SUPERIOR (FUTURAMENTE, MOVER PARA UM ARQUIVO `.html` SEPARADO PARA ORGANIZAR MELHOR)-->
        <nav class="navbar">
            <!-- Logótipo à esquerda -->
            <a style="text-decoration: none" href="../primeirapagina.html" class="nav-logo">
                <!-- Substitua 'images/logo.png' pelo caminho e nome correto da sua imagem -->
                <img src="../images/logo.png" alt="Logótipo PetCare">
                <span class="logo-text">PetCare</span>
            </a>

            <!-- Botões à direita -->
            <div class="nav-auth">
                <?php if ($usuario): ?>
                    <a href="<?= e($painel) ?>" class="nav-login">Voltar ao painel</a>
                    <a href="../acoes/logout.php" class="nav-btn-cadastrar">Sair</a>
                <?php else: ?>
                    <a href="login.php" class="nav-login">Entrar</a>
                    <a href="cadastrar-tutor.php" class="nav-btn-cadastrar">Cadastrar</a>
                <?php endif; ?>
            </div>
        </nav>

        <?php if (!$usuario): ?>
        <!--Indicador de passos (passo 1 concluído)-->
        <div class="step-indicator">
            <div class="step">1</div>
            <div class="step-line"></div>
            <div class="step">2</div>
        </div>
        <?php endif; ?>

        <div class="container">
            <div class="header">
                <h1><?= $pet ? 'Editar ' . e($pet['nome']) : 'Dados do pet' ?></h1>
                <p>Adicione as informações do seu pet (cão ou gato).</p>
            </div>
            <form action="cadastrar-pet.php<?= $pet ? '?id=' . (int) $pet['id'] : '' ?>" method="post">
                <?php if ($erro): ?>
                    <p style="color:#b42318;background:#fdecec;padding:10px 12px;border-radius:8px;margin-bottom:16px;"><?= e($erro) ?></p>
                <?php endif; ?>

                <?php if ($equipe && !$tutor): ?>
                <!--Linha: Tutor (quando a recepção cadastra um pet)-->
                <div class="form-group">
                    <label for="tutor_id">Tutor *</label>
                    <select id="tutor_id" name="tutor_id" required style="width:100%;padding:12px;border-radius:8px;border:1px solid #e2d9eb;">
                        <option value="">Selecione o tutor</option>
                        <?php foreach ($tutores as $t): ?>
                            <option value="<?= $t['id'] ?>"><?= e($t['nome']) ?> · <?= e($t['telefone']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php elseif ($equipe): ?>
                <input type="hidden" name="tutor_id" value="<?= (int) $tutor['id'] ?>">
                <?php endif; ?>

                <!-- Linha: Nome do pet -->
                <div class="form-group">
                    <label for="nome-pet">Nome do pet *</label>
                    <input type="text" id="nome-pet" name="name-pet" placeholder="Ex.: Bolinha" value="<?= e($valores['nome']) ?>" required>
                </div>

                <!--Linha: Seleção de Espécie (somente cães e gatos - RN10)-->
                <div class="form-group">
                    <label>Espécie *</label>
                    <div class="species-options">
                        <label>
                            <input type="radio" name="especie" value="cao" <?= $valores['especie'] !== 'gato' ? 'checked' : '' ?>>
                            <span class="species-card">
                            <img src="../images/cachorro.png" alt="Ícone Cão">
                            Cão
                            </span>
                        </label>
                        <label>
                            <input type="radio" name="especie" value="gato" <?= $valores['especie'] === 'gato' ? 'checked' : '' ?>>
                            <span class="species-card">
                            <img src="../images/gato.png" alt="Ícone Gato">
                            Gato
                            </span>
                        </label>
                    </div>
                </div>

                <!--Linha: Raça-->
                <div class="form-group">
                    <label for="raca-pet">Raça *</label>
                    <input type="text" id="raca-pet" name="raca-pet" placeholder="Golden Retriever" value="<?= e($valores['raca']) ?>" required>
                </div>

                <!--Linha dupla: Data de Nascimento e Peso-->
                <div class="form-row">
                    <!--Linha: Data de Nascimento-->
                    <div class="form-group">
                        <label for="nascimento-pet">Data de Nascimento *</label>
                        <input type="date" id="nascimento-pet" name="nascimento-pet" placeholder="dd/mm/aaaa" max="<?= date('Y-m-d') ?>" value="<?= e($valores['data_nascimento']) ?>" required>
                    </div>
                    <!--Linha: Peso (kg)-->
                    <div class="form-group">
                        <label for="peso-pet">Peso (kg) *</label>
                        <input type="number" id="peso-pet" name="peso-pet" placeholder="Ex.: 4.5" step="0.01" min="0.01" value="<?= e($valores['peso']) ?>" required>
                    </div>
                </div>

                <!--Linha: Cor/Pelagem-->
                <div class="form-group">
                    <label for="cor/pelagem-pet">Cor / Pelagem *</label>
                    <input type="text" id="cor/pelagem-pet" name="cor/pelagem-pet" placeholder="Ex.: Amarelo, Branco e preto" value="<?= e($valores['pelagem']) ?>" required>
                </div>

                <?php if ($equipe && $tutor): ?>
                <!--Dados do tutor (edição feita pela recepção - RF05)-->
                <div class="header" style="margin-top:24px;">
                    <h1>Dados do tutor</h1>
                </div>
                <div class="form-group">
                    <label for="tutor-nome">Nome completo *</label>
                    <input type="text" id="tutor-nome" name="tutor-nome" value="<?= e($_POST['tutor-nome'] ?? $tutor['nome']) ?>" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="tutor-email">E-mail *</label>
                        <input type="email" id="tutor-email" name="tutor-email" value="<?= e($_POST['tutor-email'] ?? $tutor['email']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="tutor-telefone">Telefone</label>
                        <input type="tel" id="tutor-telefone" name="tutor-telefone" value="<?= e($_POST['tutor-telefone'] ?? $tutor['telefone']) ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="tutor-endereco">Endereço</label>
                    <input type="text" id="tutor-endereco" name="tutor-endereco" value="<?= e($_POST['tutor-endereco'] ?? $tutor['endereco']) ?>">
                </div>
                <?php endif; ?>

                <!--Botões Voltar/Criar conta-->
                <div class="btn-group">
                    <!--<button type="button" class="btn btn-outline">Voltar</button>-->
                    <a href="<?= e($painel) ?>" class="btn btn-outline">Voltar</a>
                    <button type="submit" class="btn btn-submit"><?= $usuario ? 'Salvar' : 'Criar conta' ?></button>
                </div>

                <?php if (!$usuario): ?>
                <!--Link de Login-->
                <div class="login-link">
                    Já tem conta? <a href="login.php">Entrar</a>
                </div>
                <?php endif; ?>
            </form>

            <?php if ($pet): ?>
            <!--Exclusão do pet (DELETE)-->
            <form action="../acoes/pet.php" method="post" onsubmit="return confirm('Excluir <?= e($pet['nome']) ?>? O histórico do pet também será apagado.');" style="margin-top:12px;text-align:center;">
                <input type="hidden" name="acao" value="excluir">
                <input type="hidden" name="id" value="<?= (int) $pet['id'] ?>">
                <input type="hidden" name="voltar" value="<?= e($painel) ?>">
                <button type="submit" style="background:none;border:none;color:#b42318;cursor:pointer;font-weight:600;">Excluir este pet</button>
            </form>
            <?php endif; ?>
        </div>
    </body>
</html>
