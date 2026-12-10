(function () {
    var menu = document.getElementById("context-menu");
    var toast = document.getElementById("context-toast");
    if (!menu || !toast) {
        return;
    }

    // La liste peut être remplacée (recherche pendant la frappe) : on la cherche à chaque besoin
    function explorerElement() {
        return document.querySelector(".explorer");
    }

    // Placés dans <body> : la position « fixed » ne dépend alors d'aucun conteneur
    document.body.appendChild(menu);
    document.body.appendChild(toast);

    function rightClickDownload() {
        var explorer = explorerElement();
        return !!explorer && explorer.getAttribute("data-right-click-download") === "1";
    }
    var current = null;
    var toastTimer = null;

    // Actions connues : libellé, icône et groupe (un séparateur sépare les groupes)
    var ACTIONS = {
        open:      { label: "Ouvrir", icon: "fa-folder-open", group: 1 },
        preview:   { label: "Prévisualiser", icon: "fa-eye", group: 1 },
        new_tab:   { label: "Ouvrir dans un nouvel onglet", icon: "fa-arrow-up-right-from-square", group: 1 },
        download:  { label: "Télécharger", icon: "fa-download", group: 2 },
        copy_name: { label: "Copier le nom", icon: "fa-copy", group: 3 },
        copy_path: { label: "Copier le chemin", icon: "fa-route", group: 3 },
        copy_link: { label: "Copier le lien", icon: "fa-link", group: 3 },
        copy_download_link:     { label: "Copier le lien de téléchargement", icon: "fa-clock", group: 4 },
        copy_download_link_raw: { label: "Copier le lien de téléchargement brut", icon: "fa-file-arrow-down", group: 4 }
    };

    function showToast(message) {
        toast.textContent = message;
        toast.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            toast.hidden = true;
        }, 2800);
    }

    function copyText(text, message) {
        function fallback() {
            var area = document.createElement("textarea");
            area.value = text;
            area.setAttribute("readonly", "");
            area.style.position = "fixed";
            area.style.opacity = "0";
            document.body.appendChild(area);
            area.select();
            var ok = false;
            try {
                ok = document.execCommand("copy");
            } catch (error) {
                ok = false;
            }
            area.remove();
            if (ok) {
                showToast(message || "Copié dans le presse-papiers");
            } else {
                window.prompt("Copiez le lien (Ctrl+C) :", text); // dernier recours si le navigateur refuse la copie
            }
        }

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(function () {
                showToast(message || "Copié dans le presse-papiers");
            }, fallback);
        } else {
            fallback();
        }
    }

    function startDownload(item) {
        var link = document.createElement("a");
        link.href = item.getAttribute("data-download-url");
        link.download = "";
        document.body.appendChild(link);
        link.click();
        link.remove();
    }

    // Lien court temporaire : créé par le serveur (jeton CSRF), puis copié
    function copyShortLink(item) {
        var explorer = explorerElement();
        var body = new URLSearchParams();
        body.set("csrf_token", explorer.getAttribute("data-csrf"));
        body.set("disk", item.getAttribute("data-disk") || explorer.getAttribute("data-disk"));
        body.set("path", item.getAttribute("data-path"));

        fetch(explorer.getAttribute("data-share-url"), {
            method: "POST",
            credentials: "same-origin",
            headers: { "Accept": "application/json" },
            body: body
        })
            .then(function (response) {
                return response.json().then(function (data) {
                    return { ok: response.ok, data: data };
                });
            })
            .then(function (result) {
                if (!result.ok || !result.data.ok) {
                    throw new Error(result.data.error || "Erreur inconnue.");
                }
                copyText(new URL(result.data.url, window.location.href).href,
                    "Lien copié (valable " + result.data.ttl + ", jusqu'au " + result.data.expires + ")");
            })
            .catch(function (error) {
                showToast(error.message || "Création du lien impossible");
            });
    }

    function runAction(action, item) {
        var url = item.getAttribute("data-url");

        if (action === "open" || action === "preview") {
            if (item.classList.contains("is-folder")) {
                window.location.href = url;
            } else {
                window.open(url, "_blank", "noopener");
            }
        } else if (action === "new_tab") {
            window.open(url, "_blank", "noopener");
        } else if (action === "download") {
            startDownload(item);
        } else if (action === "copy_name") {
            copyText(item.getAttribute("data-name"));
        } else if (action === "copy_path") {
            copyText(item.getAttribute("data-path"));
        } else if (action === "copy_download_link") {
            copyShortLink(item);
        } else if (action === "copy_download_link_raw") {
            copyText(new URL(item.getAttribute("data-download-url"), window.location.href).href);
        } else if (action === "copy_link") {
            copyText(new URL(url, window.location.href).href);
        }
    }

    function hideMenu() {
        menu.hidden = true;
        while (menu.firstChild) {
            menu.removeChild(menu.firstChild);
        }
        if (current) {
            current.classList.remove("is-context");
            current = null;
        }
    }

    function showMenu(item, x, y) {
        hideMenu();

        var lastGroup = 0;
        item.getAttribute("data-actions").split(" ").forEach(function (name) {
            var info = ACTIONS[name];
            if (!info) {
                return;
            }

            if (lastGroup !== 0 && info.group !== lastGroup) {
                var separator = document.createElement("div");
                separator.className = "context-separator";
                separator.setAttribute("role", "separator");
                menu.appendChild(separator);
            }
            lastGroup = info.group;

            var button = document.createElement("button");
            button.type = "button";
            button.className = "context-item";
            button.setAttribute("role", "menuitem");
            button.setAttribute("data-action", name);

            var icon = document.createElement("i");
            icon.className = "fa-solid " + info.icon;
            var label = document.createElement("span");
            label.textContent = info.label;

            button.appendChild(icon);
            button.appendChild(label);
            menu.appendChild(button);
        });

        current = item;
        item.classList.add("is-context");
        menu.hidden = false;

        // À l'endroit du clic, en restant entièrement visible dans la fenêtre
        var left = Math.min(x, window.innerWidth - menu.offsetWidth - 4);
        var top = Math.min(y, window.innerHeight - menu.offsetHeight - 4);
        menu.style.left = Math.max(4, left) + "px";
        menu.style.top = Math.max(4, top) + "px";
    }

    // Clic droit : menu sur un dossier ou un fichier, menu du navigateur ailleurs
    document.addEventListener("contextmenu", function (event) {
        if (menu.contains(event.target)) {
            event.preventDefault();
            return;
        }

        var item = event.target.closest(".explorer .file-item");
        if (!item || !item.getAttribute("data-actions")) {
            hideMenu();
            return;
        }

        event.preventDefault();

        if (rightClickDownload() && item.hasAttribute("data-download-url")) {
            hideMenu();
            startDownload(item);
            return;
        }

        var x = event.clientX;
        var y = event.clientY;
        if (x === 0 && y === 0) { // touche « menu » du clavier : sous l'élément
            var rect = item.getBoundingClientRect();
            x = rect.left + 20;
            y = rect.bottom;
        }
        showMenu(item, x, y);
    });

    // Choix d'une option
    menu.addEventListener("click", function (event) {
        var button = event.target.closest(".context-item");
        if (!button) {
            return;
        }

        var item = current;
        var action = button.getAttribute("data-action");
        hideMenu();
        if (item) {
            runAction(action, item);
        }
    });

    // Fermeture : clic ailleurs, Échap, défilement, redimensionnement
    document.addEventListener("click", function (event) {
        if (!menu.contains(event.target)) {
            hideMenu();
        }
    });

    document.addEventListener("keydown", function (event) {
        if (menu.hidden) {
            return;
        }

        if (event.key === "Escape") {
            var item = current;
            hideMenu();
            if (item) {
                item.focus();
            }
            return;
        }

        var buttons = Array.prototype.slice.call(menu.querySelectorAll(".context-item"));
        var index = buttons.indexOf(document.activeElement);

        if (event.key === "ArrowDown") {
            event.preventDefault();
            buttons[(index + 1) % buttons.length].focus();
        } else if (event.key === "ArrowUp") {
            event.preventDefault();
            buttons[index <= 0 ? buttons.length - 1 : index - 1].focus();
        }
    });

    window.addEventListener("scroll", hideMenu, true);
    window.addEventListener("resize", hideMenu);
    window.addEventListener("blur", hideMenu);
})();
