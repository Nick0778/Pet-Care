# Pet-Care

### Projeto de website/system desenvolvido para atividade de 2CAW e 2REQ da FAETERJ-Rio.

### Feito por:
- Nicholas Dias
- Rafael Miranda
- Ana Beatriz Ramos
- Maria Eduarda Pereira
- Vinicius Borges

[Arquivo CSS template de cores](site/css/cadastrar-pet.css)

---

## Sobre o sistema

Sistema web da **Clínica Veterinária PetCare** (cães e gatos) feito em **PHP + MySQL/MariaDB**, com HTML e CSS próprios. Substitui o controle em cadernos por um sistema centralizado de agendamentos, prontuários e vacinação, com acesso separado por perfil: **Tutor**, **Recepcionista**, **Veterinário** e **Administrador**.

## Como rodar (XAMPP, WAMP ou Laragon)

1. Copie a pasta do projeto para a pasta do servidor (no XAMPP: `C:\xampp\htdocs\Pet-Care`).
2. Inicie o **Apache** e o **MySQL** no painel do XAMPP.
3. Abra o **phpMyAdmin** (`http://localhost/phpmyadmin`), vá em **Importar** e envie o arquivo [`database/petcare.sql`](database/petcare.sql). O script apaga e recria o banco `petcare` com tabelas e dados de demonstração.
4. Se o seu MySQL tiver usuário/senha diferentes de `root` / vazio, ajuste [`site/includes/conexao.php`](site/includes/conexao.php).
5. Acesse `http://localhost/Pet-Care/site/`.

> Para o InfinityFree: importe o `.sql` pelo phpMyAdmin do painel (remova as linhas `DROP DATABASE`, `CREATE DATABASE` e `USE`, pois lá o banco já é criado pelo painel) e coloque os dados de conexão do painel em `conexao.php`.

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

## Banco de dados

| Tabela | Conteúdo | Relacionamentos |
| --- | --- | --- |
| `usuarios` | Todos os usuários e o perfil de acesso (senha com `password_hash`) | — |
| `tutores` | CPF, nascimento e endereço do tutor | 1:1 com `usuarios` |
| `pets` | Cães e gatos | N:1 com `tutores` |
| `agendamentos` | Consulta, exame, banho/tosa ou vacinação, com status | N:1 com `pets` e `usuarios` (quem criou) |
| `prontuarios` | Registros clínicos | N:1 com `pets` e `usuarios` (veterinário) |
| `vacinas` | Vacinas aplicadas e data de reforço | N:1 com `pets` e `usuarios` (veterinário) |
| `mensagens` | Chat entre tutor e clínica | N:1 com `tutores` e `usuarios` |
| `notificacoes` | E-mails de confirmação e lembretes | N:1 com `tutores` |

## CRUD

| Módulo | Create | Read | Update | Delete |
| --- | --- | --- | --- | --- |
| **Usuários** (Administrador) | `admin-usuario.php` | `admin.php` (busca e filtro por perfil) | `admin-edit.php` (inclui inativar e trocar senha) | botão Excluir em `admin.php` |
| **Pets e tutores** | `cadastrar-tutor.php` → `cadastrar-pet.php` | painel do tutor, recepção e admin | `cadastrar-pet.php?id=` | botão Excluir |
| **Agendamentos** | painel do tutor / recepção / admin | listas de pendentes, agenda e agendamentos | aprovar ou cancelar | (cancelamento mantém o histórico) |
| **Prontuários e vacinas** | ficha do pet, primeira consulta, vacinação | ficha do pet e prontuários do admin | — | — |

## Requisitos atendidos

| Requisito | Onde |
| --- | --- |
| RF01 / RN07 – acesso por perfil | `exigir_perfil()` em todas as páginas; prontuários só para veterinário e administrador |
| RF02 – gestão de usuários | `admin.php`, `admin-usuario.php`, `admin-edit.php`, `acoes/usuario.php` |
| RF03 – herança do administrador | admin acessa o próprio painel e as telas da recepção e do veterinário |
| RF04 / RN01 – cadastro antes de agendar | cadastro em 2 passos; o agendamento exige login |
| RF05 – editar tutores e pets | `cadastrar-pet.php` (recepção edita também os dados do tutor) |
| RF06 / RN02 / RNF03 – calendário com horários disponíveis | horários ocupados são bloqueados ao escolher a data e conferidos no servidor (sem duplo agendamento) |
| RF07 / RN05 / RNF04 – encaminhamento para exames | upload obrigatório, só PDF/JPG/PNG, até 5 MB |
| RF08 – chat | aberto automaticamente ao enviar a solicitação |
| RF09 / RN08 – aprovar ou cancelar pendentes | seção Pendentes / Solicitações |
| RF10 / RN03 – e-mail de confirmação | enviado ao aprovar (registrado em `notificacoes` e no chat) |
| RF11 / RF12 – agenda do dia e prontuário | `agendadodia.php`, `fichapet.php`, `primeiraconsulta.php` |
| RF13 / RN04 – lembretes | todo prontuário ou vacina registrado gera lembrete ao tutor |
| RN06 – sem pagamentos | nenhuma tela processa pagamento |
| RN09 – maiores de 18 anos | validado no cadastro |
| RN10 – só cães e gatos | validado no cadastro do pet e no banco (`ENUM`) |
| RNF01 – responsividade | CSS das telas do tutor com media queries |
| RNF02 – segurança | senhas com `password_hash`, consultas preparadas (PDO), saída escapada, uploads protegidos |

> **E-mails:** o sistema usa a função `mail()` do PHP. Em ambiente local (XAMPP) normalmente não há servidor de e-mail configurado; nesse caso o envio fica registrado na tabela `notificacoes` (coluna `enviado = 0`) e a mensagem aparece no chat do tutor, então o fluxo pode ser demonstrado mesmo sem SMTP.
