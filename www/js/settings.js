(function () {
    var dialog = document.getElementById('settings-dialog');
    var opener = document.querySelector('[data-settings-open]');
    if (!dialog || !opener || typeof dialog.showModal !== 'function') {
        return;
    }

    var status = dialog.querySelector('.settings-status');
    var busy = false;

    function setStatus(message, isError) {
        status.textContent = message;
        status.classList.toggle('is-error', !!isError);
    }

    opener.addEventListener('click', function () {
        setStatus('', false);
        dialog.showModal();
    });

    // Croix
    dialog.querySelector('[data-settings-close]').addEventListener('click', function () {
        dialog.close();
    });

    // Clic à l'extérieur : le fond (::backdrop) renvoie le clic sur la balise <dialog> elle-même
    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) {
            dialog.close();
        }
    });
    // La touche Échap est gérée nativement par <dialog>.

    /*
     * Deux listes de choix indépendantes : les couleurs (thème) et la structure. Chacune envoie son choix au serveur,
     * puis remplace la feuille de variables correspondante : la page change sans rechargement.
     */
    var kinds = {
        theme: {
            field: 'theme',
            action: function () { return dialog.getAttribute('data-action'); },
            styleTag: document.getElementById('theme-style'),
            saved: 'Couleurs enregistrées.',
            failed: 'Impossible d\'enregistrer les couleurs.'
        },
        structure: {
            field: 'structure',
            action: function () { return dialog.getAttribute('data-structure-action'); },
            styleTag: document.getElementById('structure-style'),
            saved: 'Structure enregistrée.',
            failed: 'Impossible d\'enregistrer la structure.',
            // Attributs de <html> (ex. data-sidebar) renvoyés par le serveur
            apply: function (data) {
                Object.keys(data.attributes || {}).forEach(function (name) {
                    document.documentElement.setAttribute(name, data.attributes[name]);
                });
            }
        }
    };

    dialog.querySelectorAll('.theme-list').forEach(function (list) {
        var kind = kinds[list.getAttribute('data-kind')];
        if (!kind) {
            return;
        }

        function markSelected(id) {
            list.querySelectorAll('.theme-option').forEach(function (option) {
                var selected = option.getAttribute('data-' + kind.field) === id;
                option.classList.toggle('is-selected', selected);
                option.setAttribute('aria-checked', selected ? 'true' : 'false');
            });
        }

        list.addEventListener('click', function (event) {
            var option = event.target.closest('.theme-option');
            if (!option || busy || option.classList.contains('is-selected')) {
                return;
            }

            busy = true;
            list.classList.add('is-busy');
            setStatus('', false);

            var body = new URLSearchParams();
            body.set('csrf_token', dialog.getAttribute('data-csrf'));
            body.set(kind.field, option.getAttribute('data-' + kind.field));

            fetch(kind.action(), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' },
                body: body
            })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data };
                    });
                })
                .then(function (result) {
                    if (!result.ok || !result.data.ok) {
                        throw new Error(result.data.error || 'Erreur inconnue.');
                    }
                    if (kind.styleTag) {
                        kind.styleTag.textContent = result.data.css;
                    }
                    if (kind.apply) {
                        kind.apply(result.data);
                    }
                    markSelected(result.data[kind.field]);
                    setStatus(kind.saved, false);
                })
                .catch(function (error) {
                    setStatus(error.message || kind.failed, true);
                })
                .finally(function () {
                    busy = false;
                    list.classList.remove('is-busy');
                });
        });
    });
})();
