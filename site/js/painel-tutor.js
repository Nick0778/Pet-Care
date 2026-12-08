document.addEventListener("DOMContentLoaded", () => {
    const navTriggers = document.querySelectorAll("[data-target]");
    const menuButtons = document.querySelectorAll(".nav-btn[data-target]");
    const sections = document.querySelectorAll(".view-section");

    // Alterna a seção visível e o botão ativo da barra lateral
    function openSection(targetId) {
        const target = document.getElementById(targetId) ? targetId : "visao-geral";

        menuButtons.forEach((btn) => {
            btn.classList.toggle("active", btn.dataset.target === target);
        });

        sections.forEach((sec) => {
            sec.classList.toggle("active", sec.id === target);
        });
    }

    navTriggers.forEach((el) => {
        el.addEventListener("click", (e) => {
            if (el.tagName === "A" && el.getAttribute("href")?.startsWith("#")) {
                e.preventDefault();
            }
            openSection(el.dataset.target);
        });
    });

    // Permite abrir uma seção direto pelo link (ex.: painel-tutor.php#agendamentos),
    // usado quando a página volta de um formulário enviado
    openSection(location.hash.slice(1));
});