(function () {
    /* ============================================================
       MODAL DE SETS DE UN JUGADOR
       Ficha del torneo (fila) y perfil (nicks del set).
       Plantilla: tr-pm-tpl-{torneo}-{jugador}
       ============================================================ */
    var overlay = document.getElementById("tr-player-modal");
    if (!overlay) {
        return;
    }

    var slot = document.getElementById("tr-pm-matches");
    var headNick = document.getElementById("tr-pm-head-nick");
    var headLink = document.getElementById("tr-pm-head-link");
    var headChar = document.getElementById("tr-pm-head-char");
    var eventEl = document.getElementById("tr-pm-event");
    var placeEl = document.getElementById("tr-pm-place");
    var wlEl = document.getElementById("tr-pm-wl");
    var seedEl = document.getElementById("tr-pm-seed");

    function abrir(origen) {
        var id = origen.getAttribute("data-tr-open");
        var torneo = origen.getAttribute("data-tr-torneo") || "";
        var tpl = document.getElementById("tr-pm-tpl-" + torneo + "-" + id);
        if (!tpl || !slot) {
            return;
        }

        slot.innerHTML = "";
        slot.appendChild(tpl.content.cloneNode(true));

        if (headNick) {
            headNick.textContent = origen.getAttribute("data-nick") || "Jugador";
        }
        if (headLink) {
            headLink.href = "perfil&id=" + id;
        }
        if (headChar) {
            headChar.textContent = origen.getAttribute("data-char") || "❔";
        }
        if (eventEl) {
            eventEl.textContent = origen.getAttribute("data-event") || "Torneo";
        }
        if (placeEl) {
            var field = origen.getAttribute("data-field") || "";
            var place = origen.getAttribute("data-place") || "—";
            placeEl.textContent = field ? place + " / " + field : place;
        }
        if (wlEl) {
            wlEl.textContent = origen.getAttribute("data-wl") || "";
        }
        if (seedEl) {
            seedEl.textContent = origen.getAttribute("data-seed") || "";
        }

        overlay.hidden = false;
        overlay.classList.add("is-open");
        document.body.style.overflow = "hidden";
    }

    function cerrar() {
        overlay.classList.remove("is-open");
        overlay.hidden = true;
        document.body.style.overflow = "";
    }

    document.querySelectorAll("[data-tr-open]").forEach(function (origen) {
        origen.addEventListener("click", function (ev) {
            ev.preventDefault();
            ev.stopPropagation();
            abrir(origen);
        });
        origen.addEventListener("keydown", function (ev) {
            if (ev.key === "Enter" || ev.key === " ") {
                ev.preventDefault();
                ev.stopPropagation();
                abrir(origen);
            }
        });
    });

    overlay.addEventListener("click", function (ev) {
        if (ev.target === overlay) {
            cerrar();
        }
    });

    overlay.querySelectorAll("[data-tr-close]").forEach(function (btn) {
        btn.addEventListener("click", function (ev) {
            ev.preventDefault();
            ev.stopPropagation();
            cerrar();
        });
    });

    document.addEventListener("keydown", function (ev) {
        if (ev.key === "Escape" && overlay.classList.contains("is-open")) {
            cerrar();
        }
    });
})();
