document.addEventListener("DOMContentLoaded", () => {
    const petRecords = document.querySelectorAll(".ficha-pet");
    const triggers = document.querySelectorAll("[data-abrir]");

    // Mostra a ficha do pet e, dentro dela, o painel escolhido
    // (nova consulta, consulta anterior ou vacinação)
    function openPanel(id) {
        let target = id ? document.getElementById(id) : null;

        // Sem alvo válido: abre a primeira ficha
        if (!target || !target.closest(".ficha-pet")) {
            target = petRecords[0];
        }

        const record = target.closest(".ficha-pet");
        const panels = record.querySelectorAll(".painel-consulta");

        // Se o alvo for a própria ficha, abre o primeiro painel (nova consulta)
        const panel = target.classList.contains("painel-consulta") ? target : panels[0];

        petRecords.forEach((r) => {
            r.classList.toggle("ativo", r === record);
        });

        panels.forEach((p) => {
            p.classList.toggle("ativo", p === panel);
        });

        // Destaca a data aberta no Histórico Clínico
        record.querySelectorAll(".lista-consultas [data-abrir]").forEach((link) => {
            link.classList.toggle("ativo", link.dataset.abrir === panel.id);
        });
    }

    triggers.forEach((el) => {
        el.addEventListener("click", (e) => {
            e.preventDefault();
            openPanel(el.dataset.abrir);
            // Atualiza o link da página sem rolar a tela (permite recarregar na mesma tela)
            history.replaceState(null, "", "#" + el.dataset.abrir);
        });
    });

    // Abre o pet/painel indicado no link (ex.: fichapet.php?pet=1#pet-1-vacinas ou fichapet.php?pet=1#pet-1-consulta-3)
    openPanel(location.hash.slice(1));
});
