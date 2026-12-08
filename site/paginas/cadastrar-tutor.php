<?php
// =====================================================================
// CADASTRO DO TUTOR - PASSO 1 (RN01 / RN09 / RF04)
// Os dados ficam guardados na sessão até o passo 2 (dados do pet),
// onde a conta é criada de fato.
// =====================================================================
require_once __DIR__ . '/../includes/funcoes.php';

$dados = $_SESSION['cadastro'] ?? [];
$erro = '';
$data_maxima = date('Y-m-d', strtotime('-18 years'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = [
        'nome'       => trim($_POST['name'] ?? ''),
        'email'      => trim($_POST['email'] ?? ''),
        'cpf'        => trim($_POST['cpf'] ?? ''),
        'nascimento' => $_POST['nascimento'] ?? '',
        'telefone'   => trim($_POST['telefone'] ?? ''),
        'endereco'   => trim($_POST['endereco'] ?? ''),
    ];
    $cpf_numeros = preg_replace('/\D/', '', $dados['cpf']);

    $email_existe = db()->prepare('SELECT id FROM usuarios WHERE email = ?');
    $email_existe->execute([$dados['email']]);
    $cpf_existe = db()->prepare('SELECT id FROM tutores WHERE cpf = ?');
    $cpf_formatado = strlen($cpf_numeros) === 11 ? vsprintf('%s%s%s.%s%s%s.%s%s%s-%s%s', str_split($cpf_numeros)) : '';
    $cpf_existe->execute([$cpf_formatado]);

    if ($dados['nome'] === '' || $dados['telefone'] === '' || $dados['endereco'] === '') {
        $erro = 'Preencha todos os campos obrigatórios.';
    } elseif (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe um e-mail válido.';
    } elseif ($email_existe->fetch()) {
        $erro = 'Já existe uma conta com este e-mail.';
    } elseif ($cpf_formatado === '') {
        $erro = 'Informe um CPF com 11 dígitos.';
    } elseif ($cpf_existe->fetch()) {
        $erro = 'Já existe uma conta com este CPF.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dados['nascimento']) || $dados['nascimento'] > $data_maxima) {
        $erro = 'O cadastro só pode ser feito por maiores de 18 anos.'; // RN09
    } elseif (strlen($_POST['senha'] ?? '') < 6) {
        $erro = 'A senha deve ter pelo menos 6 caracteres.';
    } elseif ($_POST['senha'] !== ($_POST['confirmar-senha'] ?? '')) {
        $erro = 'As senhas não conferem.';
    } elseif (empty($_POST['termos'])) {
        $erro = 'É necessário aceitar os termos de uso.';
    } else {
        $dados['cpf'] = $cpf_formatado;
        $dados['senha'] = password_hash($_POST['senha'], PASSWORD_DEFAULT); // RNF02
        $_SESSION['cadastro'] = $dados;
        redirecionar('cadastrar-pet.php');
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Cadastrar Tutor</title>
        <!--Puxando o CSS `cadastrar-tutor.css` para essa página-->
        <link rel="stylesheet" href="../css/cadastrar-tutor.css">
        <link rel="icon" type="image/png" href="../images/logopet.png">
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
                <a href="login.php" class="nav-login">Entrar</a>
                <a href="cadastrar-tutor.php" class="nav-btn-cadastrar">Cadastrar</a>
            </div>
        </nav>

        <!--Indicador de passos-->
        <div class="step-indicator">
            <div class="step">1</div>
            <div class="step-line step-line-light"></div>
            <div class="step step-outline">2</div>
        </div>

        <div class="container">
            <div class="header">
                <h1>Seus dados</h1>
                <p>Preencha seus dados para criar a conta.</p>
            </div>
            <form action="cadastrar-tutor.php" method="post">
                <?php if ($erro): ?>
                    <p style="color:#b42318;background:#fdecec;padding:10px 12px;border-radius:8px;margin-bottom:16px;"><?= e($erro) ?></p>
                <?php endif; ?>

                <!-- Linha: Nome -->
                <div class="form-group">
                    <label for="nome">Nome completo *</label>
                    <input type="text" id="nome" name="name" placeholder="Seu nome completo" value="<?= e($dados['nome'] ?? '') ?>" required>
                </div>

                <!-- Linha: E-mail -->
                <div class="form-group">
                    <label for="email">E-mail *</label>
                    <input type="email" id="email" name="email" placeholder="seu@email.com" value="<?= e($dados['email'] ?? '') ?>" required>
                </div>

                <!--Linha dupla: CPF e Data de Nascimento-->
                <div class="form-row">
                    <!--Linha: CPF-->
                    <div class="form-group">
                        <label for="cpf">CPF *</label>
                        <input type="text" id="cpf" name="cpf" placeholder="000.000.000-00" maxlength="14" value="<?= e($dados['cpf'] ?? '') ?>" required>
                    </div>
                    <!--Linha: Data de Nascimento (somente maiores de 18 anos - RN09)-->
                    <div class="form-group">
                        <label for="nascimento">Data de Nascimento *</label>
                        <input type="date" id="nascimento" name="nascimento" placeholder="dd/mm/aaaa" max="<?= $data_maxima ?>" value="<?= e($dados['nascimento'] ?? '') ?>" required>
                    </div>
                </div>

                <!--Linha: Telefone-->
                <div class="form-group">
                    <label for="telefone">Telefone *</label>
                    <input type="tel" id="telefone" name="telefone" placeholder="(11) 99999-9999" value="<?= e($dados['telefone'] ?? '') ?>" required>
                </div>

                <!--Linha: Endereço-->
                <div class="form-group">
                    <label for="endereco">Endereço *</label>
                    <input type="text" id="endereco" name="endereco" placeholder="Rua, número, bairro - Cidade, UF" value="<?= e($dados['endereco'] ?? '') ?>" required>
                </div>

                <!--Linha dupla: Senha e Confirmar senha-->
                <div class="form-row">
                    <!--Linha: Senha-->
                    <div class="form-group">
                        <label for="senha">Senha *</label>
                        <input type="password" id="senha" name="senha" placeholder="••••••••" required>
                    </div>
                    <!--Linha: Confirmar senha-->
                    <div class="form-group">
                        <label for="confirmar-senha">Confirmar senha *</label>
                        <input type="password" id="confirmar-senha" name="confirmar-senha" placeholder="••••••••" required>
                    </div>
                </div>

                <div class="checkbox">
                    <input type="checkbox" id="termos" name="termos" required>
                    <label for="termos">Li e aceito os <a href="termos.html" target="_blank">termos de uso</a> *</label>
                </div>

                <!--Botão de Submissão-->
                <button type="submit" class="btn-submit">Próximo: Dados do Pet</button>

                <!--Link de Login-->
                <div class="login-link">
                    Já tem conta? <a href="login.php">Entrar</a>
                </div>
            </form>
        </div>

        <script src="../js/datas.js"></script>
        <script>
            // Guarda um rascunho do cadastro enquanto o usuário digita, para os dados não se
            // perderem ao abrir os termos de uso e voltar. Fica só na aba atual (sessionStorage)
            // e as senhas nunca são guardadas.
            (() => {
                const chave = "petcare-cadastro-tutor";
                const form = document.querySelector("form[action='cadastrar-tutor.php']");
                const campos = ["name", "email", "cpf", "nascimento", "telefone", "endereco"]
                    .map((nome) => form.elements[nome]);
                const rascunho = JSON.parse(sessionStorage.getItem(chave) || "{}");

                // Só preenche o que veio vazio (o servidor tem prioridade ao reexibir o formulário)
                campos.forEach((campo) => {
                    if (!campo.value && rascunho[campo.name]) {
                        campo.value = rascunho[campo.name];
                        campo.dispatchEvent(new Event("change"));
                    }
                });

                form.addEventListener("input", () => {
                    const dados = {};
                    campos.forEach((campo) => { dados[campo.name] = campo.value; });
                    sessionStorage.setItem(chave, JSON.stringify(dados));
                });

                form.addEventListener("submit", () => sessionStorage.removeItem(chave));
            })();
        </script>
    </body>
</html>
