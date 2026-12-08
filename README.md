# Pet-Care

### Projeto de website/system desenvolvido para atividade de 2CAW e 2REQ da FAETERJ-Rio.

### Feito por:
- Nicholas Dias
- Rafael Miranda
- Ana Beatriz Ramos
- Maria Eduarda Pereira
- Vinicius Borges


## Sobre o sistema

Sistema web da **Clínica Veterinária PetCare** (cães e gatos) feito em **PHP + MySQL/MariaDB**, com HTML e CSS próprios. Substitui o controle em cadernos por um sistema centralizado de agendamentos, prontuários e vacinação, com acesso separado por perfil: **Tutor**, **Recepcionista**, **Veterinário** e **Administrador**.

## Como rodar (XAMPP)

1. Copie a pasta do projeto para a pasta do servidor (no XAMPP: `C:\xampp\htdocs\Pet-Care`).
2. Inicie o **Apache** e o **MySQL** no painel do XAMPP.
3. Abra o **phpMyAdmin** (`http://localhost/phpmyadmin`), vá em **Importar** e envie o arquivo [`database/petcare.sql`](database/petcare.sql). O script apaga e recria o banco `petcare` com tabelas e dados de demonstração.
4. Se o seu MySQL tiver usuário/senha diferentes de `root` / vazio, ajuste [`site/includes/conexao.php`](site/includes/conexao.php).
5. Acesse `http://localhost/Pet-Care/site/`.

### Contas de demonstração (senha `123456`)

| Perfil | E-mail |
| --- | --- |
| Administrador | admin@petcare.com |
| Recepcionista | recepcao@petcare.com |
| Veterinário | vet@petcare.com |
| Tutor | tutor@petcare.com |

Na tela de login, os botões de demonstração preenchem esses dados automaticamente.

## Estrutura de pastas

```
database/petcare.sql      Script de criação do banco + dados de demonstração
site/
  primeirapagina.html     Página inicial pública
  index.php               Redireciona para a página inicial
  includes/
    conexao.php           Conexão PDO com o banco
    funcoes.php           Funções compartilhadas (login, permissões, agendamento, notificações)
  acoes/                  Recebem os formulários (POST) e voltam para a página de origem
    agendamento.php       Criar / aprovar / cancelar agendamento
    pet.php               Excluir pet
    usuario.php           Excluir usuário
    prontuario.php        Registrar consulta no prontuário (+ lembrete ao tutor)
    vacina.php            Registrar vacinação (+ lembrete ao tutor)
    chat.php              Enviar mensagem no chat
    horarios.php          Horários ocupados de uma data (JSON)
    arquivo.php           Abre o encaminhamento médico com controle de acesso
    logout.php            Sair
  paginas/                Telas do sistema (.php)
  uploads/                Encaminhamentos enviados (acesso direto bloqueado)
  css/ js/ images/
```