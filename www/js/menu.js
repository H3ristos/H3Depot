/*
 * Menu latéral en « burger » (tablette et téléphone, ≤ 1024 px).
 * - ouverture : bouton burger ; fermeture : croix, voile, touche Échap, lien du menu, glissement vers le bord du menu (gauche, ou droite si le menu est à droite)
 * - focus : piégé dans le menu tant qu'il est ouvert, rendu au bouton burger à la fermeture
 * - le reste de la page est rendu inerte (clavier et lecteurs d'écran) pendant l'ouverture
 * Sans JavaScript (classe « js » absente), le menu reste affiché au-dessus du contenu comme avant.
 */
(function () {
    "use strict";

    var BREAKPOINT = "(max-width: 1024px)";
    var root = document.documentElement;

    function init() {
        var sidebar = document.getElementById("sidebar");
        var burger = document.querySelector("[data-menu-open]");
        var backdrop = document.querySelector(".sidebar-backdrop");
        if (!sidebar || !burger || !backdrop) {
            return;
        }

        var mq = window.matchMedia(BREAKPOINT);
        var background = document.querySelectorAll(".header, .content");
        var isOpen = false;
        var touchStartX = null;
        var touchStartY = null;

        function focusables() {
            return Array.prototype.filter.call(
                sidebar.querySelectorAll("a[href], button:not([disabled])"),
                function (el) { return el.offsetParent !== null; }
            );
        }

        function setBackgroundInert(value) {
            Array.prototype.forEach.call(background, function (el) {
                if (value) {
                    el.setAttribute("inert", "");
                } else {
                    el.removeAttribute("inert");
                }
            });
        }

        function open() {
            if (isOpen || !mq.matches) {
                return;
            }
            isOpen = true;
            backdrop.hidden = false;
            // Force le calcul de style pour que la transition du voile démarre
            void backdrop.offsetWidth;
            sidebar.classList.add("is-open");
            backdrop.classList.add("is-visible");
            root.classList.add("menu-open");
            burger.setAttribute("aria-expanded", "true");
            setBackgroundInert(true);

            var items = focusables();
            var active = sidebar.querySelector(".sidebar-item.is-active");
            (active || items[0] || sidebar).focus({ preventScroll: true });
        }

        function close(returnFocus) {
            if (!isOpen) {
                return;
            }
            isOpen = false;
            sidebar.classList.remove("is-open");
            backdrop.classList.remove("is-visible");
            root.classList.remove("menu-open");
            burger.setAttribute("aria-expanded", "false");
            setBackgroundInert(false);

            setTimeout(function () {
                if (!isOpen) {
                    backdrop.hidden = true;
                }
            }, 260);

            if (returnFocus !== false) {
                burger.focus({ preventScroll: true });
            }
        }

        burger.addEventListener("click", function () {
            if (isOpen) { close(); } else { open(); }
        });

        document.addEventListener("click", function (event) {
            if (!isOpen) {
                return;
            }
            if (event.target.closest("[data-menu-close]")) {
                close();
            } else if (event.target.closest(".sidebar-item")) {
                close(false);
            }
        });

        document.addEventListener("keydown", function (event) {
            if (!isOpen) {
                return;
            }
            if (event.key === "Escape") {
                close();
                return;
            }
            if (event.key === "Tab") {
                var items = focusables();
                if (items.length === 0) {
                    return;
                }
                var first = items[0];
                var last = items[items.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });

        // Glissement vers la gauche sur le menu : fermeture
        sidebar.addEventListener("touchstart", function (event) {
            var touch = event.touches[0];
            touchStartX = touch.clientX;
            touchStartY = touch.clientY;
        }, { passive: true });

        sidebar.addEventListener("touchend", function (event) {
            if (touchStartX === null) {
                return;
            }
            var touch = event.changedTouches[0];
            var dx = touch.clientX - touchStartX;
            var dy = touch.clientY - touchStartY;
            touchStartX = null;
            var toRight = document.documentElement.getAttribute("data-sidebar") === "right";
            if ((toRight ? dx > 60 : dx < -60) && Math.abs(dx) > Math.abs(dy) * 1.5) {
                close();
            }
        }, { passive: true });

        // Retour à une largeur « ordinateur » : le menu redevient fixe
        function onBreakpointChange() {
            if (!mq.matches) {
                close(false);
            }
        }
        if (typeof mq.addEventListener === "function") {
            mq.addEventListener("change", onBreakpointChange);
        } else if (typeof mq.addListener === "function") {
            mq.addListener(onBreakpointChange);
        }

        // Retour arrière du navigateur (page restaurée du cache) : menu fermé
        window.addEventListener("pageshow", function () {
            close(false);
        });
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();
