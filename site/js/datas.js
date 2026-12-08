// =====================================================================
// CAMPOS DE DATA NO PADRÃO BRASILEIRO (dd/mm/aaaa)
// O <input type="date"> nativo segue o idioma do navegador (em inglês
// aparece mm/dd/yyyy). Aqui trocamos o calendário pelo flatpickr em
// português: o usuário vê dd/mm/aaaa e o formulário continua enviando
// aaaa-mm-dd para o PHP, sem mudar nada no back-end.
// =====================================================================
document.addEventListener("DOMContentLoaded", () => {
    if (typeof flatpickr === "undefined") return; // sem CDN, mantém o campo nativo

    document.querySelectorAll('input[type="date"]').forEach((campo) => {
        const placeholder = campo.getAttribute("placeholder") || "dd/mm/aaaa";

        flatpickr(campo, {
            locale: "pt",
            dateFormat: "Y-m-d",   // valor enviado ao servidor
            altInput: true,
            altFormat: "d/m/Y",    // valor exibido ao usuário
            allowInput: true,
            disableMobile: true,
            minDate: campo.min || null,
            maxDate: campo.max || null,
            onReady: (_datas, _texto, instancia) => {
                const visivel = instancia.altInput;
                visivel.classList.add("campo-data");
                visivel.placeholder = placeholder;
                if (campo.id) {
                    // mantém o <label for="..."> funcionando
                    visivel.id = campo.id;
                    campo.removeAttribute("id");
                }
                if (campo.required) visivel.required = true;
            },
        });
    });
});
