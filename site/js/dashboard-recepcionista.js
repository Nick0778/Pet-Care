document.addEventListener("DOMContentLoaded", () => {
    const navButtons = document.querySelectorAll(".nav-btn[data-target]");
    const sections = document.querySelectorAll(".view-section");

    // Alterna a seção visível e o botão ativo da barra lateral
    function openSection(targetId) {
        const target = document.getElementById(targetId) ? targetId : "pendentes";

        navButtons.forEach((btn) => {
            btn.classList.toggle("active", btn.dataset.target === target);
        });

        sections.forEach((sec) => {
            sec.classList.toggle("active", sec.id === target);
        });
    }

    navButtons.forEach((btn) => {
        btn.addEventListener("click", () => {
            openSection(btn.dataset.target);
        });
    });

    // Permite abrir uma seção direto pelo link (ex.: dashboard-recepcionista.php#agenda),
    // usado quando a página volta de um formulário enviado
    openSection(location.hash.slice(1));
});