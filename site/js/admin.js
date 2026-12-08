document.addEventListener("DOMContentLoaded", () => {
    const navItems = document.querySelectorAll(".nav-item");
    const pages = document.querySelectorAll(".page");

    // Navegação entre seções
    navItems.forEach(item => {
        item.addEventListener("click", () => {
            const pageId = item.dataset.page; // Já pega 'page-usuarios', 'page-solicitacoes', etc.

            // Remove o estado ativo de todos os menus
            navItems.forEach(nav => nav.classList.remove("active"));

            // Ativa o item clicado
            item.classList.add("active");

            // Esconde todas as páginas
            pages.forEach(page => page.classList.remove("active-page"));

            // Busca a página pelo ID correto
            const target = document.getElementById(pageId);

            if (target) {
                target.classList.add("active-page");
            } else {
                console.warn(`Página não encontrada para o ID: ${pageId}`);
            }
        });
    });

    // Permite abrir uma seção direto pelo link (ex.: admin.php#page-solicitacoes),
    // usado quando a página volta de um formulário enviado
    const itemInicial = Array.from(navItems).find(item => item.dataset.page === location.hash.slice(1));
    if (itemInicial) {
        itemInicial.click();
    }

    // Interação visual dos botões de escolha (Consulta, Exame, Vacinação)
    document.querySelectorAll(".choice").forEach(button => {
        button.addEventListener("click", () => {
            const group = button.parentElement;
            group.querySelectorAll(".choice").forEach(item => {
                item.classList.remove("selected");
            });

            button.classList.add("selected");
        });
    });

    // Seleção dos dias da semana na Agenda Semanal
    document.querySelectorAll(".day").forEach(day => {
        day.addEventListener("click", () => {
            document.querySelectorAll(".day").forEach(item => {
                item.classList.remove("selected");
            });

            day.classList.add("selected");
        });
    });
});