(function () {
    function sharpen(img) {
        if (!img.naturalWidth || !img.clientWidth) {
            return;
        }

        // Échelle appliquée par « contain », en pixels de l'écran (la densité des écrans haute définition compte)
        var scale = Math.min(img.clientWidth / img.naturalWidth, img.clientHeight / img.naturalHeight)
            * (window.devicePixelRatio || 1);
        img.classList.toggle("is-pixelated", scale > 1);
    }

    function fallback(img) {
        var src = img.getAttribute("data-fallback-src");
        var iconClass = img.getAttribute("data-fallback-class");

        img.classList.remove("file-thumb", "is-pixelated");

        if (src) {
            img.removeAttribute("data-fallback-src");
            img.src = src;
        } else if (iconClass) {
            var icon = document.createElement("i");
            icon.className = "file-icon file-icon-fallback " + iconClass;
            img.replaceWith(icon);
        }
    }

    // Vidéo : réponse 202 = image en préparation → nouvel essai ; autre réponse = abandon (icône)
    function retryVideo(img) {
        var tries = parseInt(img.getAttribute("data-retries") || "0", 10);
        var base = img.getAttribute("data-base-src") || img.getAttribute("src");

        img.setAttribute("data-base-src", base);

        if (tries >= 30) {
            fallback(img);
            return;
        }

        fetch(base, { cache: "no-store" }).then(function (response) {
            if (response.status !== 202) {
                // Prête entre-temps (200) : on recharge l'image ; sinon (404…) : icône classique
                response.ok ? (img.src = base + "&r=" + (tries + 1)) : fallback(img);
                return;
            }

            img.setAttribute("data-retries", String(tries + 1));
            setTimeout(function () {
                if (img.isConnected) {
                    img.src = base + "&r=" + (tries + 1);
                }
            }, 3000);
        }).catch(function () {
            fallback(img);
        });
    }

    function failed(img) {
        img.hasAttribute("data-video-thumb") ? retryVideo(img) : fallback(img);
    }

    // Les événements « load » et « error » ne remontent pas : on les écoute en phase de capture
    document.addEventListener("load", function (event) {
        if (event.target.classList && event.target.classList.contains("file-thumb")) {
            // Image de film : jamais « pixelisée » (c'est une photo, pas un pictogramme)
            event.target.hasAttribute("data-video-thumb") ? event.target.classList.remove("is-pixelated") : sharpen(event.target);
        }
    }, true);

    document.addEventListener("error", function (event) {
        if (event.target.classList && event.target.classList.contains("file-thumb")) {
            failed(event.target);
        }
    }, true);

    // Images déjà chargées (ou en erreur) avant l'exécution de ce script
    document.querySelectorAll("img.file-thumb").forEach(function (img) {
        if (img.complete) {
            img.naturalWidth ? (img.hasAttribute("data-video-thumb") || sharpen(img)) : failed(img);
        }
    });
})();
