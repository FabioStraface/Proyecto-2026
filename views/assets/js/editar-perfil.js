(function () {
    /* Validacion del formulario de editar perfil (cliente). El servidor vuelve a comprobar. */
    var form = document.getElementById("pf-edit-form");
    if (!form) {
        return;
    }

    var nickRe = /^[A-Za-z0-9_]{3,30}$/;
    var nomRe = /^[\u00C0-\u024Fa-zA-Z0-9 .'\-]{1,80}$/;
    var tiposOk = { "image/jpeg": 1, "image/png": 1, "image/gif": 1, "image/webp": 1 };
    var maxBytes = 2 * 1024 * 1024;

    function campo(id) {
        return form.querySelector("#" + id);
    }

    function setErr(nombre, msg) {
        var el = form.querySelector('[data-err="' + nombre + '"]');
        var inp = campo(nombre);
        if (!el) {
            return;
        }
        if (msg) {
            el.hidden = false;
            el.textContent = msg;
            if (inp) {
                inp.classList.add("is-bad");
            }
        } else {
            el.hidden = true;
            el.textContent = "";
            if (inp) {
                inp.classList.remove("is-bad");
            }
        }
    }

    function validar() {
        var ok = true;
        var usuario = (campo("usuario").value || "").trim();
        var nombre = (campo("nombre").value || "").trim();
        var apellidos = (campo("apellidos").value || "").trim();
        var region = campo("id_region").value;
        var pass = campo("password").value || "";
        var pass2 = campo("password2").value || "";
        var foto = campo("foto");

        setErr("usuario", "");
        setErr("nombre", "");
        setErr("apellidos", "");
        setErr("id_region", "");
        setErr("password", "");
        setErr("password2", "");
        setErr("foto", "");

        if (!nickRe.test(usuario)) {
            setErr("usuario", "El usuario debe tener entre 3 y 30 caracteres (letras, números o _).");
            ok = false;
        } else if (usuario.toUpperCase().indexOf("NPC") === 0) {
            setErr("usuario", "Ese nombre de usuario no está permitido.");
            ok = false;
        }

        if (!nomRe.test(nombre)) {
            setErr("nombre", "El nombre debe tener entre 1 y 80 caracteres (letras, números o espacios).");
            ok = false;
        }
        if (!nomRe.test(apellidos)) {
            setErr("apellidos", "Los apellidos deben tener entre 1 y 80 caracteres (letras, números o espacios).");
            ok = false;
        }
        if (!region) {
            setErr("id_region", "Elige una región.");
            ok = false;
        }

        if (pass !== "" || pass2 !== "") {
            if (pass.length < 4 || pass.length > 150) {
                setErr("password", "La contraseña debe tener entre 4 y 150 caracteres.");
                ok = false;
            }
            if (pass !== pass2) {
                setErr("password2", "Las contraseñas no coinciden.");
                ok = false;
            }
        }

        if (foto && foto.files && foto.files[0]) {
            var f = foto.files[0];
            if (f.size > maxBytes) {
                setErr("foto", "La imagen no puede superar 2 MB.");
                ok = false;
            } else if (f.type && !tiposOk[f.type]) {
                setErr("foto", "Usa una imagen JPG, PNG, GIF o WEBP.");
                ok = false;
            }
        }

        return ok;
    }

    form.addEventListener("submit", function (ev) {
        if (!validar()) {
            ev.preventDefault();
        }
    });

    var fotoInp = campo("foto");
    var preview = document.getElementById("pf-edit-preview");
    if (fotoInp && preview) {
        fotoInp.addEventListener("change", function () {
            var f = fotoInp.files && fotoInp.files[0];
            if (!f) {
                return;
            }
            if (f.type && !tiposOk[f.type]) {
                setErr("foto", "Usa una imagen JPG, PNG, GIF o WEBP.");
                return;
            }
            if (f.size > maxBytes) {
                setErr("foto", "La imagen no puede superar 2 MB.");
                return;
            }
            setErr("foto", "");
            preview.src = URL.createObjectURL(f);
        });
    }
})();
