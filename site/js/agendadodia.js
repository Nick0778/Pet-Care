document.addEventListener("DOMContentLoaded", () => {
    const menuButtons = document.querySelectorAll(".menu-lateralesq [data-target]");
    const sections = document.querySelectorAll(".secao-vet");

    // Alterna a seção visível e o botão ativo da barra lateral
    function openSection(targetId) {
        const target = document.getElementById(targetId) ? targetId : "agenda-dia";

        menuButtons.forEach((btn) => {
            const isActive = btn.dataset.target === target;
            btn.classList.toggle("botoes-select-menu", isActive);
            btn.classList.toggle("botoes-menu", !isActive);
        });

        sections.forEach((sec) => {
            sec.classList.toggle("ativa", sec.id === target);
        });
    }

    menuButtons.forEach((btn) => {
        btn.addEventListener("click", () => {
            openSection(btn.dataset.target);
        });
    });

    // Permite abrir uma seção direto pelo link (ex.: agendadodia.html#prontuarios)
    openSection(location.hash.slice(1));
});
