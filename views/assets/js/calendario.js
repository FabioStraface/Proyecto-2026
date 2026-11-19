(function () {
    /* Modal de mes/anio del calendario. Limites: T1 (ene 2025) — mes actual. */
    var cfg = window.calMesCfg;
    var overlay = document.getElementById("cal-mes-modal");
    var btnAbrir = document.getElementById("cal-abrir-mes");
    var selAnio = document.getElementById("cal-sel-anio");
    var selMes = document.getElementById("cal-sel-mes");
    var btnIr = document.getElementById("cal-ir-mes");
    if (!cfg || !overlay || !btnAbrir || !selAnio || !selMes || !btnIr) {
        return;
    }

    function mesMin(anio) {
        return (anio === cfg.minAnio) ? cfg.minMes : 1;
    }

    function mesMax(anio) {
        return (anio === cfg.maxAnio) ? cfg.maxMes : 12;
    }

    function rellenarAnios() {
        var html = "";
        var a;
        for (a = cfg.minAnio; a <= cfg.maxAnio; a++) {
            html += '<option value="' + a + '">' + a + "</option>";
        }
        selAnio.innerHTML = html;
    }

    function rellenarMeses() {
        var anio = parseInt(selAnio.value, 10);
        var desde = mesMin(anio);
        var hasta = mesMax(anio);
        var actual = parseInt(selMes.value, 10) || cfg.mes;
        var html = "";
        var m;
        for (m = desde; m <= hasta; m++) {
            html += '<option value="' + m + '">' + cfg.nombres[m] + "</option>";
        }
        selMes.innerHTML = html;
        if (actual < desde) {
            actual = desde;
        }
        if (actual > hasta) {
            actual = hasta;
        }
        selMes.value = String(actual);
    }

    function abrir() {
        selAnio.value = String(cfg.anio);
        rellenarMeses();
        selMes.value = String(cfg.mes);
        overlay.classList.add("is-open");
        overlay.setAttribute("aria-hidden", "false");
        selAnio.focus();
    }

    function cerrar() {
        overlay.classList.remove("is-open");
        overlay.setAttribute("aria-hidden", "true");
        btnAbrir.focus();
    }

    function ir() {
        var anio = parseInt(selAnio.value, 10);
        var mes = parseInt(selMes.value, 10);
        var u = "calendario/" + anio + "/" + mes;
        if (cfg.region > 0) {
            u += "/region/" + cfg.region;
        }
        window.location.href = u;
    }

    rellenarAnios();
    rellenarMeses();

    btnAbrir.addEventListener("click", abrir);
    selAnio.addEventListener("change", rellenarMeses);
    btnIr.addEventListener("click", ir);
    overlay.addEventListener("click", function (ev) {
        if (ev.target === overlay) {
            cerrar();
        }
    });
    overlay.querySelectorAll("[data-cal-cerrar]").forEach(function (btn) {
        btn.addEventListener("click", cerrar);
    });
    document.addEventListener("keydown", function (ev) {
        if (ev.key === "Escape" && overlay.classList.contains("is-open")) {
            cerrar();
        }
    });
})();
