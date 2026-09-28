const navItems = document.querySelectorAll(".nav-item");
const pages = document.querySelectorAll(".page");

navItems.forEach(item => {
    item.addEventListener("click", () => {
        const pageName = item.dataset.page;

        // Remove o estado ativo de todos os menus
        navItems.forEach(nav => nav.classList.remove("active"));

        // Ativa o item clicado
        item.classList.add("active");

        // Esconde todas as páginas
        pages.forEach(page => page.classList.remove("active-page"));

        // Mostra a página correspondente
        const target = document.getElementById(`page-${pageName}`);

        if (target) {
            target.classList.add("active-page");
        }
    });
});

// Pequenas interações visuais dos botões de escolha.
document.querySelectorAll(".choice").forEach(button => {
    button.addEventListener("click", () => {
        const group = button.parentElement;
        group.querySelectorAll(".choice").forEach(item => {
            item.classList.remove("selected");
        });

        button.classList.add("selected");
    });
});

// Seleção dos dias da agenda.
document.querySelectorAll(".day").forEach(day => {
    day.addEventListener("click", () => {
        document.querySelectorAll(".day").forEach(item => {
            item.classList.remove("selected");
        });

        day.classList.add("selected");
    });
});
