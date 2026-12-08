// Comportamentos compartilhados pelos formulários de agendamento
// (painel do tutor, painel da recepcionista e painel do administrador)
document.addEventListener("DOMContentLoaded", () => {

    document.querySelectorAll("form").forEach((form) => {
        const campoData = form.querySelector("input[name='data']");
        const campoArquivo = form.querySelector(".campo-encaminhamento");

        // Bloqueia os horários já reservados na data escolhida (RN02 / RNF03)
        if (campoData) {
            campoData.addEventListener("change", async () => {
                const opcoes = form.querySelectorAll("input[name='horario'], select[name='horario'] option[value]:not([value=''])");
                opcoes.forEach((op) => { op.disabled = false; });

                if (!campoData.value) return;

                try {
                    const resposta = await fetch("../acoes/horarios.php?data=" + encodeURIComponent(campoData.value));
                    const { ocupados = [] } = await resposta.json();

                    opcoes.forEach((op) => {
                        op.disabled = ocupados.includes(op.value);
                        if (op.disabled && (op.checked || op.selected)) {
                            op.checked = false;
                            op.selected = false;
                        }
                    });

                    if (ocupados.length >= opcoes.length) {
                        alert("Não há horários disponíveis nesta data. Escolha outro dia.");
                    }
                } catch (erro) {
                    console.warn("Não foi possível consultar os horários disponíveis.", erro);
                }
            });
        }

        // Mostra o upload do encaminhamento somente para exames (RF07)
        if (campoArquivo) {
            const inputArquivo = campoArquivo.querySelector("input[type='file']");

            const atualizar = () => {
                const servico = form.querySelector("input[name='servico']:checked, input[type='hidden'][name='servico']");
                const exame = servico && servico.value === "exame";
                campoArquivo.style.display = exame ? "" : "none";
                inputArquivo.required = exame;
            };

            form.querySelectorAll("input[name='servico']").forEach((op) => op.addEventListener("change", atualizar));
            form.addEventListener("servico-alterado", atualizar);
            atualizar();
        }

        // Botões de serviço do painel do administrador (.choice) preenchem um campo oculto
        form.querySelectorAll(".choice[data-valor]").forEach((botao) => {
            botao.addEventListener("click", () => {
                form.querySelector("input[type='hidden'][name='servico']").value = botao.dataset.valor;
                form.dispatchEvent(new Event("servico-alterado"));
            });
        });
    });

    // Respostas rápidas do chat preenchem o campo de mensagem
    document.querySelectorAll(".quick-replies button").forEach((botao) => {
        botao.addEventListener("click", () => {
            const campo = document.querySelector("input[name='texto']");
            if (campo) {
                campo.value = botao.textContent.trim();
                campo.focus();
            }
        });
    });

    // Mantém o chat rolado até a última mensagem
    document.querySelectorAll(".messages, .chat-messages").forEach((caixa) => {
        caixa.scrollTop = caixa.scrollHeight;
    });

    // Evita envio duplicado (ex.: clique duplo em "Aprovar" ou "Confirmar agendamento"):
    // depois do primeiro envio, os botões do formulário ficam desativados.
    // Só vale para formulários POST e roda depois que o envio já foi montado,
    // para não perder o valor do botão clicado.
    document.addEventListener("submit", (evento) => {
        const form = evento.target;
        if (evento.defaultPrevented || form.method.toLowerCase() !== "post") return;

        setTimeout(() => {
            form.querySelectorAll("button, input[type='submit']").forEach((botao) => {
                botao.disabled = true;
            });
        }, 0);
    });
});
