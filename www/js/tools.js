// Barre d'outils : menus déroulants et cases à cocher (page/template/tools.php)
(function () {
    function closeMenus(except) {
        document.querySelectorAll(".tools-menu[open]").forEach(function (menu) {
            if (menu !== except) {
                menu.removeAttribute("open");
            }
        });
    }

    document.addEventListener("click", function (event) {
        closeMenus(event.target.closest(".tools-menu"));
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeMenus(null);
        }
    });

    // Cases à cocher : l'enregistrement part dès que la case change (sans JavaScript : bouton « Appliquer »)
    document.addEventListener("change", function (event) {
        var field = event.target;

        if (field && field.matches && field.matches("input[data-autosubmit]") && field.form) {
            field.form.submit();
        }
    });
})();
