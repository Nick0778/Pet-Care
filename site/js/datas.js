// Mostra, abaixo de cada campo de data, a data escolhida escrita por extenso em português.
// O formato do campo <input type="date"> segue o idioma do navegador: em navegadores em inglês
// ele espera mês/dia/ano, e 07/01/2027 vira 1º de julho. O texto por extenso deixa claro
// qual data foi realmente escolhida antes de enviar o formulário.
document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll("input[type='date']").forEach((campo) => {
        const aviso = document.createElement("small");
        aviso.style.cssText = "display:block;margin-top:4px;font-size:12px;color:#7b439e;";
        campo.insertAdjacentElement("afterend", aviso);

        const atualizar = () => {
            if (!campo.value) {
                aviso.textContent = "";
                return;
            }
            // Meio-dia em UTC evita que o fuso horário mude o dia
            const data = new Date(campo.value + "T12:00:00Z");
            aviso.textContent = "📅 " + data.toLocaleDateString("pt-BR", {
                weekday: "long", day: "numeric", month: "long", year: "numeric", timeZone: "UTC",
            });
        };

        campo.addEventListener("input", atualizar);
        campo.addEventListener("change", atualizar);
        atualizar();
    });
});
