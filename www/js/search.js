// Recherche, depuis n'importe quelle page :
//  - dès qu'on tape (après un court délai), le contenu est remplacé par les résultats ;
//  - sur la page de recherche, la liste est mise à jour sans recharger la page (le champ garde le focus) ;
//  - si la barre est vidée, retour à la page d'accueil par défaut (adresse sans paramètre) ;
//  - Entrée lance la recherche tout de suite, sans attendre le délai.
(function () {
    var input = document.querySelector(".header-search-input");
    if (!input) {
        return;
    }

    var onSearchPage = /[?&]page=search(&|$)/.test(location.search);
    // Délai avant la recherche, en ms (0 = aucun) : SEARCH_TYPING_DELAY (config/cache.php), transmis par data-delay
    var holder = input.closest(".header-search");
    var delay = Math.max(0, parseInt(holder ? holder.getAttribute("data-delay") : "0", 10) || 0);
    var DRAFT_KEY = "depot.search.draft";
    var timer = null;
    var controller = null;
    var last = input.value;

    function isEmpty() {
        return input.value.trim() === "";
    }

    function address(partial) {
        return "?page=search&q=" + encodeURIComponent(input.value) + (partial ? "&partial=1" : "");
    }

    // Texte tapé pendant le changement de page : la page de recherche le reprend à son arrivée
    function rememberDraft() {
        try {
            sessionStorage.setItem(DRAFT_KEY, JSON.stringify({ value: input.value, time: Date.now() }));
        } catch (error) { /* stockage indisponible : sans conséquence */ }
    }

    function takeDraft() {
        try {
            var draft = JSON.parse(sessionStorage.getItem(DRAFT_KEY) || "null");
            sessionStorage.removeItem(DRAFT_KEY);
            return draft && Date.now() - draft.time < 5000 ? draft.value : null;
        } catch (error) {
            return null;
        }
    }

    function update() {
        var box = document.getElementById("search-results");
        var query = input.value;

        if (isEmpty()) {
            location.assign(location.pathname); // barre vide : page d'accueil par défaut, sans paramètre
            return;
        }

        if (query === last) {
            return;
        }
        last = query;

        if (!box || !window.fetch) {
            location.replace(address(false));
            return;
        }

        if (controller) {
            controller.abort(); // une frappe plus récente remplace la requête en cours
        }
        controller = window.AbortController ? new AbortController() : null;
        box.classList.add("is-loading");

        fetch(address(true), { credentials: "same-origin", signal: controller ? controller.signal : undefined })
            .then(function (response) {
                return response.ok ? response.text() : Promise.reject(new Error("http"));
            })
            .then(function (html) {
                box.innerHTML = html;
                box.classList.remove("is-loading");
                history.replaceState(null, "", address(false));
                document.querySelectorAll('main input[type="hidden"][name="q"]').forEach(function (field) {
                    field.value = query; // les réglages d'affichage ramènent sur cette recherche
                });
            })
            .catch(function (error) {
                if (error && error.name === "AbortError") {
                    return;
                }
                location.replace(address(false));
            });
    }

    function run() {
        if (onSearchPage) {
            update();
        } else if (!isEmpty()) {
            location.assign(address(false)); // autre page : on passe aux résultats (retour possible avec Précédent)
        }
    }

    input.addEventListener("input", function () {
        clearTimeout(timer);

        if (!onSearchPage) {
            rememberDraft();
        }

        if (delay > 0) {
            timer = setTimeout(run, delay); // chaque touche relance le décompte
        } else {
            run();
        }
    });

    input.addEventListener("keydown", function (event) {
        if (event.key !== "Enter" || event.isComposing) {
            return;
        }

        event.preventDefault();
        clearTimeout(timer);
        run(); // tout de suite
    });

    if (onSearchPage) {
        var draft = takeDraft();
        if (draft !== null && draft !== input.value) {
            input.value = draft; // frappes arrivées pendant le chargement de cette page
            update();
        }

        input.focus();
        input.setSelectionRange(input.value.length, input.value.length);
    }
})();
