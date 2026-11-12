(function () {
    /* Tabs de uso de personaje (temporada / historico) */
    var tabs = document.querySelectorAll("[data-pf-uso]");
    var i;
    for (i = 0; i < tabs.length; i++) {
        tabs[i].addEventListener("click", function () {
            var clave = this.getAttribute("data-pf-uso");
            var t;
            for (t = 0; t < tabs.length; t++) {
                tabs[t].classList.toggle("is-on", tabs[t].getAttribute("data-pf-uso") === clave);
            }
            var paneles = document.querySelectorAll("[data-pf-panel]");
            var p;
            for (p = 0; p < paneles.length; p++) {
                if (paneles[p].getAttribute("data-pf-panel") === clave) {
                    paneles[p].removeAttribute("hidden");
                } else {
                    paneles[p].setAttribute("hidden", "hidden");
                }
            }
        });
    }

    /* Abrir / cerrar sets de un torneo */
    var botones = document.querySelectorAll("[data-pf-ev]");
    for (i = 0; i < botones.length; i++) {
        botones[i].addEventListener("click", function () {
            var id = this.getAttribute("data-pf-ev");
            var caja = document.querySelector("[data-pf-sets=\"" + id + "\"]");
            if (!caja) {
                return;
            }
            if (caja.hasAttribute("hidden")) {
                caja.removeAttribute("hidden");
                this.classList.add("is-open");
                if (this.parentNode) { this.parentNode.classList.add("is-open"); }
            } else {
                caja.setAttribute("hidden", "hidden");
                this.classList.remove("is-open");
                if (this.parentNode) { this.parentNode.classList.remove("is-open"); }
            }
        });
    }
})();
