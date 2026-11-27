(function () {
    /* ============================================================
       PESTAÑAS DE PAGO
       Solo cambia el metodo (tarjeta / PayPal).
       El cobro lo hace el servidor con el proveedor.
       ============================================================ */
    var form = document.getElementById("bt-pago-form");
    if (!form) {
        return;
    }

    var hidden = document.getElementById("bt_pago_metodo");
    var tabs = form.querySelectorAll(".bt-pago-tab");
    var paneles = form.querySelectorAll(".bt-pago-panel");

    function mostrar(metodo) {
        if (metodo !== "tarjeta" && metodo !== "paypal") {
            metodo = "paypal";
        }
        if (hidden) {
            hidden.value = metodo;
        }
        tabs.forEach(function (tab) {
            var on = tab.getAttribute("data-pago") === metodo;
            tab.classList.toggle("is-on", on);
            tab.setAttribute("aria-selected", on ? "true" : "false");
        });
        paneles.forEach(function (panel) {
            var on = panel.getAttribute("data-pago-panel") === metodo;
            if (on) {
                panel.removeAttribute("hidden");
            } else {
                panel.setAttribute("hidden", "hidden");
            }
        });
    }

    tabs.forEach(function (tab) {
        tab.addEventListener("click", function () {
            mostrar(tab.getAttribute("data-pago") || "paypal");
        });
    });

    mostrar(hidden ? hidden.value : "paypal");
})();
