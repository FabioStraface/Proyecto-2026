(function() {
    /* Roster de la BD (inyectado en el modal). Si no hay pagina de reporte, array vacio. */
    var CHARACTERS = window.ROSTER_PERSONAJES || [];
    var rosterById = {};
    CHARACTERS.forEach(function(c) {
        rosterById[String(c.id)] = c;
    });

    var resultModal = document.getElementById("match-modal");
    var reportModal = document.getElementById("match-report-modal");
    /* Modal de aviso: no eres creador ni organizador. */
    var permModal = document.getElementById("tp-perm-modal");
    var permMsg = document.getElementById("tp-perm-msg");
    var MSG_REPORT = "No puedes reportar si no eres el creador o el organizador de este torneo.";
    var MSG_JUGAR = "No puedes usar Jugar si no eres el creador o el organizador de este torneo.";
    var reportForm = document.getElementById("match-report-form");
    var reportGames = document.getElementById("mm-report-games");
    var pickerModal = document.getElementById("char-picker-modal");
    var pickerGrid = document.getElementById("cp-grid");
    var pickerStats = document.getElementById("cp-stats");
    var pickerPick = document.getElementById("cp-pick");
    var pickerFor = document.getElementById("cp-for");
    var pickerTarget = null;
    var pickerPendingId = "";

    function characterIcon(id) {
        var found = rosterById[String(id)];
        return found ? found.emoji : "❔";
    }

    function characterName(id) {
        var found = rosterById[String(id)];
        return found ? found.nombre : "Elegir";
    }

    /* ============================================================
       PINTAR UN SLOT DE PERSONAJE
       Boton + hidden: el POST sigue usando gameN_p1_char / p2_char.
       ============================================================ */
    function pintarSlot(btn, id) {
        var hidden = btn ? btn.parentNode.querySelector(".mm-char-id") : null;
        var ico = btn ? btn.querySelector(".mm-char-ico") : null;
        var label = btn ? btn.querySelector(".mm-char-label") : null;
        var valor = id ? String(id) : "";

        if (hidden) {
            hidden.value = valor;
        }
        if (ico) {
            ico.textContent = valor ? characterIcon(valor) : "❔";
        }
        if (label) {
            label.textContent = valor ? characterName(valor) : "Elegir";
        }
        if (btn) {
            if (valor) {
                btn.classList.add("is-set");
            } else {
                btn.classList.remove("is-set");
            }
        }

        if (!reportModal || !btn) {
            return;
        }
        var faceKey = btn.getAttribute("data-face");
        reportModal.querySelectorAll('.mm-face[data-face="' + faceKey + '"]').forEach(function(face) {
            face.textContent = valor ? characterIcon(valor) : "❔";
        });
        if (btn.getAttribute("data-slot") === "p1") {
            var h1 = reportModal.querySelector('.mm-face[data-head="p1"]');
            if (h1) h1.textContent = valor ? characterIcon(valor) : "❔";
        }
        if (btn.getAttribute("data-slot") === "p2") {
            var h2 = reportModal.querySelector('.mm-face[data-head="p2"]');
            if (h2) h2.textContent = valor ? characterIcon(valor) : "❔";
        }
    }

    /* +/- fijos respecto a 50 (el default de la BD). No dependen del rival. */
    function barraStat(etiqueta, valor) {
        var yo = parseInt(valor, 10) || 0;
        var diff = yo - 50;
        var ancho = Math.max(0, Math.min(100, yo));
        var clase = "is-eq";
        var badge = "igual";
        if (diff > 0) {
            clase = "is-up";
            badge = "+" + diff + " ganas";
        } else if (diff < 0) {
            clase = "is-down";
            badge = diff + " pierdes";
        }

        return '<div class="cp-bar-row ' + clase + '"><span class="cp-bar-lab">' + etiqueta + '</span><span class="cp-bar-track"><span class="cp-bar-fill" style="width:' + ancho + '%"></span></span><span class="cp-bar-num">' + yo + '</span><span class="cp-bar-badge">' + badge + "</span></div>";
    }

    /* ============================================================
       TEXTO VS RIVAL
       Lista en que stats este personaje gana, pierde o empata.
       ============================================================ */
    function textoVsRival(charData, rival) {
        var stats = [
            { nom: "Fuerza", yo: charData.fuerza, el: rival.fuerza },
            { nom: "Agilidad", yo: charData.agilidad, el: rival.agilidad },
            { nom: "Inteligencia", yo: charData.inteligencia, el: rival.inteligencia }
        ];
        var gana = [];
        var pierde = [];
        var empate = [];
        stats.forEach(function(s) {
            if (s.yo > s.el) {
                gana.push(s.nom);
            } else if (s.yo < s.el) {
                pierde.push(s.nom);
            } else {
                empate.push(s.nom);
            }
        });

        var partes = [];
        if (gana.length) {
            partes.push("Este personaje gana en " + gana.join(", "));
        }
        if (pierde.length) {
            partes.push("pierdes en " + pierde.join(", "));
        }
        if (empate.length) {
            partes.push("empate en " + empate.join(", "));
        }

        var texto = partes.join("; ") + " contra " + rival.emoji + " " + rival.nombre + ".";
        var vsClase = "is-eq";
        if (gana.length && !pierde.length) {
            vsClase = "is-up";
        } else if (pierde.length && !gana.length) {
            vsClase = "is-down";
        }

        return { texto: texto, clase: vsClase };
    }

    function pintarStats(charData, rivalId) {
        if (!pickerStats) {
            return;
        }
        if (!charData) {
            pickerStats.innerHTML = '<p class="cp-stats-empty">Pulsa un personaje para ver sus estadísticas base.</p>';
            return;
        }

        var rival = rivalId ? rosterById[String(rivalId)] : null;
        var html = '<p class="cp-stats-name">' + charData.emoji + " " + charData.nombre + "</p>";
        html += '<div class="cp-bars">';
        html += barraStat("Fuerza", charData.fuerza);
        html += barraStat("Agilidad", charData.agilidad);
        html += barraStat("Inteligencia", charData.inteligencia);
        html += "</div>";

        if (rival) {
            var vs = textoVsRival(charData, rival);
            html += '<p class="cp-vs ' + vs.clase + '">' + vs.texto + "</p>";
        }

        pickerStats.innerHTML = html;
    }

    /* ============================================================
       GRID DEL ROSTER
       Se construye una sola vez. Luego solo se marca el elegido.
       ============================================================ */
    function montarRoster() {
        if (!pickerGrid || pickerGrid.childNodes.length) {
            return;
        }

        CHARACTERS.forEach(function(c) {
            var tile = document.createElement("button");
            tile.type = "button";
            tile.className = "cp-tile";
            tile.setAttribute("data-id", String(c.id));

            var emo = document.createElement("span");
            emo.className = "cp-emoji";
            emo.textContent = c.emoji;

            var nom = document.createElement("span");
            nom.className = "cp-name";
            nom.textContent = c.nombre;

            tile.appendChild(emo);
            tile.appendChild(nom);
            pickerGrid.appendChild(tile);
        });
    }

    function marcarTile(id) {
        if (!pickerGrid) {
            return;
        }
        pickerGrid.querySelectorAll(".cp-tile").forEach(function(tile) {
            if (tile.getAttribute("data-id") === String(id)) {
                tile.classList.add("is-on");
            } else {
                tile.classList.remove("is-on");
            }
        });
    }

    function rivalDelSlot(btn) {
        if (!btn || !btn.parentNode || !btn.parentNode.parentNode) {
            return "";
        }
        var game = btn.parentNode.parentNode;
        var otro = (btn.getAttribute("data-slot") === "p1") ? "p2" : "p1";
        var hidden = game.querySelector('.mm-char-id[data-slot="' + otro + '"]');
        return hidden ? hidden.value : "";
    }

    function abrirPicker(btn) {
        if (!pickerModal || !btn) {
            return;
        }
        pickerTarget = btn;
        pickerPendingId = "";
        if (pickerPick) {
            pickerPick.disabled = true;
        }
        if (pickerFor) {
            var nick = "";
            if (reportModal) {
                var sel = (btn.getAttribute("data-slot") === "p1") ? ".js-mr-p1" : ".js-mr-p2";
                var el = reportModal.querySelector(sel);
                nick = el ? el.textContent : "";
            }
            pickerFor.textContent = nick ? ("Personaje para " + nick) : "Selecciona personaje";
        }
        montarRoster();
        marcarTile("");
        pintarStats(null, "");
        pickerModal.hidden = false;
        pickerModal.classList.add("is-open");
    }

    function cerrarPicker() {
        if (!pickerModal) {
            return;
        }
        pickerModal.classList.remove("is-open");
        pickerModal.hidden = true;
        pickerTarget = null;
        pickerPendingId = "";
    }

    function renderReportGames() {
        if (!reportGames) return;
        var html = "";
        for (var i = 1; i <= 5; i++) {
            html +=
                '<div class="mm-game mm-game-report" data-game="' + i + '">' +
                '<div class="mm-side mm-side-l">' +
                '<button type="button" class="mm-char-btn" data-face="g' + i + '-p1" data-slot="p1">' +
                '<span class="mm-char-ico">❔</span><span class="mm-char-label">Elegir</span></button>' +
                '<input type="hidden" name="game' + i + '_p1_char" class="mm-char-id" data-slot="p1" value="">' +
                '<label class="mm-pick">' +
                '<input type="radio" name="game' + i + '" value="p1" required>' +
                '<span class="mm-face" data-face="g' + i + '-p1">❔</span>' +
                '<span class="js-mr-p1 mm-pick-name">Player 1</span>' +
                "</label>" +
                "</div>" +
                '<div class="mm-g-mid">Game ' + i + "</div>" +
                '<div class="mm-side mm-side-r">' +
                '<button type="button" class="mm-char-btn" data-face="g' + i + '-p2" data-slot="p2">' +
                '<span class="mm-char-ico">❔</span><span class="mm-char-label">Elegir</span></button>' +
                '<input type="hidden" name="game' + i + '_p2_char" class="mm-char-id" data-slot="p2" value="">' +
                '<label class="mm-pick">' +
                '<input type="radio" name="game' + i + '" value="p2">' +
                '<span class="mm-face" data-face="g' + i + '-p2">❔</span>' +
                '<span class="js-mr-p2 mm-pick-name">Player 2</span>' +
                "</label>" +
                "</div>" +
                "</div>";
        }
        reportGames.innerHTML = html;
    }

    function actualizarGames() {
        if (!reportGames) return;

        var victoriasP1 = 0;
        var victoriasP2 = 0;
        var permitirSiguiente = true;

        reportGames.querySelectorAll(".mm-game-report").forEach(function(game) {

            var radioP1 = game.querySelector('input[value="p1"]');
            var radioP2 = game.querySelector('input[value="p2"]');

            if (!permitirSiguiente || victoriasP1 === 3 || victoriasP2 === 3) {
                game.hidden = true;

                game.querySelectorAll("input, .mm-char-btn").forEach(function(campo) {
                    campo.disabled = true;
                    campo.required = false;
                });

                return;
            }

            game.hidden = false;

            game.querySelectorAll("input, .mm-char-btn").forEach(function(campo) {
                campo.disabled = false;
            });

            radioP1.required = true;

            if (radioP1.checked) {
                victoriasP1++;
            } else if (radioP2.checked) {
                victoriasP2++;
            } else {
                permitirSiguiente = false;
            }

        });

        copiarPersonajesHaciaGamesNuevos();
    }

    function copiarPersonajesHaciaGamesNuevos() {
        if (!reportGames) return;

        var ultimoP1 = "";
        var ultimoP2 = "";

        reportGames.querySelectorAll(".mm-game-report").forEach(function(game) {
            if (game.hidden) {
                return;
            }

            var btnP1 = game.querySelector('.mm-char-btn[data-slot="p1"]');
            var btnP2 = game.querySelector('.mm-char-btn[data-slot="p2"]');
            var hidP1 = game.querySelector('.mm-char-id[data-slot="p1"]');
            var hidP2 = game.querySelector('.mm-char-id[data-slot="p2"]');
            if (!hidP1 || !hidP2) {
                return;
            }

            if (!hidP1.value && ultimoP1) {
                pintarSlot(btnP1, ultimoP1);
            }
            if (!hidP2.value && ultimoP2) {
                pintarSlot(btnP2, ultimoP2);
            }

            if (hidP1.value) {
                ultimoP1 = hidP1.value;
            }
            if (hidP2.value) {
                ultimoP2 = hidP2.value;
            }
        });
    }

    function openOverlay(overlay) {
        if (!overlay) return;
        overlay.hidden = false;
        overlay.classList.add("is-open");
        document.body.style.overflow = "hidden";
    }

    function closeOverlay(overlay) {
        if (!overlay) return;
        overlay.classList.remove("is-open");
        overlay.hidden = true;
        document.body.style.overflow = "";
    }

    function closeAll() {
        cerrarPicker();
        closeOverlay(resultModal);
        closeOverlay(reportModal);
        closeOverlay(permModal);
    }

    /* Sin sesion: al login (y luego de vuelta). Con sesion y sin
       permiso: el modal de aviso. */
    function irALoginCuadro() {
        if (window.urlLoginCuadro) {
            window.location.href = window.urlLoginCuadro;
            return;
        }
        window.location.href = "login";
    }

    function bloquearCuadro(texto) {
        if (!window.estaLogueadoCuadro) {
            irALoginCuadro();
            return;
        }
        if (!permModal) {
            return;
        }
        if (permMsg) {
            permMsg.textContent = texto || MSG_REPORT;
        }
        closeOverlay(resultModal);
        closeOverlay(reportModal);
        openOverlay(permModal);
    }

    function fillNames(root, selector, value) {
        root.querySelectorAll(selector).forEach(function(el) {
            el.textContent = value;
        });
    }

    function fillSeed(root, selector, seed) {
        var el = root.querySelector(selector);
        if (!el) return;
        el.textContent = seed ? "#" + seed : "";
    }

    function parseResultGames(raw) {
        if (!raw) return [];
        return raw.split("|").map(function(item) {
            var bits = item.split("-");
            return {
                w: bits[0] || "p1",
                id1: String(bits[1] || ""),
                id2: String(bits[2] || ""),
                c1: characterIcon(String(bits[1] || "")),
                c2: characterIcon(String(bits[2] || ""))
            };
        }).filter(function(game) {
            return game.w === "p1" || game.w === "p2";
        });
    }

    var resultLinkActual = null;

    function renderResultGames(games) {
        var box = document.getElementById("mm-result-games");
        if (!box) return;

        var html = "";
        games.forEach(function(game, index) {
            var p1Win = game.w === "p1";
            html +=
                '<div class="mm-game">' +
                '<div class="mm-g-l">' +
                '<span class="mm-face">' + (game.c1 || "❔") + "</span>" +
                '<span class="mm-w' + (p1Win ? "" : " mm-hide") + '">W</span>' +
                '<span class="mm-arr' + (p1Win ? "" : " mm-hide") + '">&#9664;</span>' +
                "</div>" +
                '<div class="mm-g-mid">Game ' + (index + 1) + "</div>" +
                '<div class="mm-g-r">' +
                '<span class="mm-arr' + (p1Win ? " mm-hide" : "") + '">&#9654;</span>' +
                '<span class="mm-w' + (p1Win ? " mm-hide" : "") + '">W</span>' +
                '<span class="mm-face">' + (game.c2 || "❔") + "</span>" +
                "</div>" +
                "</div>";
        });
        box.innerHTML = html;
    }

    function openResult(link) {
        /* El marcador lo ve todo el mundo; editar/borrar solo gestion. */
        if (!resultModal) return;
        resultLinkActual = link;
        resultModal.querySelector(".mm-round").textContent = link.getAttribute("data-round") || "";
        fillNames(resultModal, ".js-mm-p1", link.getAttribute("data-p1") || "");
        fillNames(resultModal, ".js-mm-p2", link.getAttribute("data-p2") || "");
        fillSeed(resultModal, ".js-mm-seed1", link.getAttribute("data-seed1"));
        fillSeed(resultModal, ".js-mm-seed2", link.getAttribute("data-seed2"));

        var s1 = link.getAttribute("data-s1") || "0";
        var s2 = link.getAttribute("data-s2") || "0";
        resultModal.querySelector(".js-mm-s1").textContent = s1;
        resultModal.querySelector(".js-mm-s2").textContent = s2;

        var rec1 = resultModal.querySelector(".js-mm-rec1");
        var rec2 = resultModal.querySelector(".js-mm-rec2");
        if (rec1) rec1.textContent = link.getAttribute("data-rec1") || "";
        if (rec2) rec2.textContent = link.getAttribute("data-rec2") || "";

        var ico1 = resultModal.querySelector(".js-mm-ico1");
        var ico2 = resultModal.querySelector(".js-mm-ico2");
        if (ico1) ico1.textContent = link.getAttribute("data-ico1") || "❔";
        if (ico2) ico2.textContent = link.getAttribute("data-ico2") || "❔";

        renderResultGames(parseResultGames(link.getAttribute("data-games")));

        var actions = document.getElementById("mm-result-actions");
        var lockMsg = document.getElementById("mm-lock-msg");
        var btnDel = document.getElementById("mm-btn-del");
        var delForm = document.getElementById("mm-delete-form");
        var delRonda = document.getElementById("mm-del-ronda");
        var delPools = document.getElementById("mm-del-pools");
        var puede = !!window.puedeGestionarCuadro;
        var cerrado = !!window.torneoCerradoCuadro;
        if (actions) {
            actions.hidden = !puede;
        }
        if (lockMsg) {
            if (cerrado) {
                lockMsg.textContent = "Torneo finalizado: no se puede cambiar el jugador (tampoco Grand Final ni reset).";
                lockMsg.hidden = false;
            } else {
                lockMsg.textContent = "El jugador no se puede cambiar: ya hay un set posterior reportado.";
                lockMsg.hidden = link.getAttribute("data-lock-winner") !== "1";
            }
        }
        if (delRonda) {
            delRonda.value = link.getAttribute("data-ronda") || "";
        }
        if (delPools) {
            delPools.value = link.getAttribute("data-pools") || "0";
        }
        var puedeBorrar = !cerrado && link.getAttribute("data-can-delete") === "1";
        if (delForm) {
            delForm.hidden = cerrado;
        }
        if (btnDel) {
            btnDel.disabled = !puedeBorrar;
            btnDel.title = cerrado
                ? "El torneo está finalizado."
                : (puedeBorrar ? "" : "Borra primero el set posterior del cuadro.");
        }

        openOverlay(resultModal);
    }

    function prellenarReporteDesdeSet(link) {
        if (!reportGames) return;
        var games = parseResultGames(link.getAttribute("data-games"));
        games.forEach(function(game, index) {
            var caja = reportGames.querySelector('.mm-game-report[data-game="' + (index + 1) + '"]');
            if (!caja) return;
            var radio = caja.querySelector('input[value="' + game.w + '"]');
            if (radio) {
                radio.checked = true;
            }
            actualizarGames();
            var btn1 = caja.querySelector('.mm-char-btn[data-slot="p1"]');
            var btn2 = caja.querySelector('.mm-char-btn[data-slot="p2"]');
            if (btn1 && game.id1) {
                pintarSlot(btn1, game.id1);
            }
            if (btn2 && game.id2) {
                pintarSlot(btn2, game.id2);
            }
        });
        actualizarGames();
    }

    function setHidden(id, value) {
        var campo = document.getElementById(id);
        if (campo) campo.value = value || "";
    }

    function openReport(link) {

        /* Sin sesion -> login. Logueado sin permiso -> modal. */
        if (!window.puedeGestionarCuadro) {
            bloquearCuadro(MSG_REPORT);
            return;
        }

        if (!reportModal) return;
        cerrarPicker();
        reportModal.querySelector(".mm-round").textContent = link.getAttribute("data-round") || "";
        fillNames(reportModal, ".js-mr-p1", link.getAttribute("data-p1") || "");
        fillNames(reportModal, ".js-mr-p2", link.getAttribute("data-p2") || "");
        fillSeed(reportModal, ".js-mr-seed1", link.getAttribute("data-seed1"));
        fillSeed(reportModal, ".js-mr-seed2", link.getAttribute("data-seed2"));
        if (reportForm) reportForm.reset();
        setHidden("mr-editar-set", "");
        setHidden("mr-ronda-letra", link.getAttribute("data-ronda"));
        setHidden("mr-pools", link.getAttribute("data-pools"));
        setHidden("mr-jugador1", link.getAttribute("data-j1"));
        setHidden("mr-jugador2", link.getAttribute("data-j2"));
        setHidden("mr-seed1", link.getAttribute("data-seed1"));
        setHidden("mr-seed2", link.getAttribute("data-seed2"));
        actualizarGames();
        reportModal.querySelectorAll(".mm-face[data-face], .mm-face[data-head]").forEach(function(face) {
            face.textContent = "❔";
        });
        reportGames.querySelectorAll(".mm-char-btn").forEach(function(btn) {
            pintarSlot(btn, "");
        });
        preseleccionarPersonajes(link.getAttribute("data-char1"), link.getAttribute("data-char2"));
        openOverlay(reportModal);
    }

    function preseleccionarPersonajes(char1, char2) {
        if (!reportGames) return;

        var btnP1 = reportGames.querySelector('.mm-char-btn[data-slot="p1"]');
        var btnP2 = reportGames.querySelector('.mm-char-btn[data-slot="p2"]');
        if (btnP1 && char1) {
            pintarSlot(btnP1, char1);
        }
        if (btnP2 && char2) {
            pintarSlot(btnP2, char2);
        }
    }

    renderReportGames();
    montarRoster();

    if (reportGames) {
        reportGames.addEventListener("change", function(e) {
            if (e.target.matches('input[type="radio"]')) {
                actualizarGames();
            }
        });

        reportGames.addEventListener("click", function(e) {
            var btn = e.target.closest(".mm-char-btn");
            if (!btn || btn.disabled) {
                return;
            }
            e.preventDefault();
            e.stopPropagation();
            abrirPicker(btn);
        });

        actualizarGames();
    }

    if (pickerGrid) {
        pickerGrid.addEventListener("click", function(e) {
            var tile = e.target.closest(".cp-tile");
            if (!tile) {
                return;
            }
            pickerPendingId = tile.getAttribute("data-id") || "";
            marcarTile(pickerPendingId);
            pintarStats(rosterById[pickerPendingId], rivalDelSlot(pickerTarget));
            if (pickerPick) {
                pickerPick.disabled = !pickerPendingId;
            }
        });
    }

    if (pickerPick) {
        pickerPick.addEventListener("click", function() {
            if (!pickerTarget || !pickerPendingId) {
                return;
            }
            pintarSlot(pickerTarget, pickerPendingId);
            cerrarPicker();
        });
    }

    var cpClose = document.getElementById("cp-close");
    if (cpClose) {
        cpClose.addEventListener("click", cerrarPicker);
    }
    if (pickerModal) {
        pickerModal.addEventListener("click", function(e) {
            if (e.target === pickerModal) {
                cerrarPicker();
            }
        });
    }

    document.querySelectorAll(".js-match-modal").forEach(function(link) {
        link.addEventListener("click", function(e) {
            e.preventDefault();
            if (link.getAttribute("data-mode") === "report") {
                openReport(link);
            } else {
                openResult(link);
            }
        });
    });

    document.querySelectorAll(".js-mm-close").forEach(function(btn) {
        btn.addEventListener("click", closeAll);
    });

    /* ============================================================
       EDITAR / BORRAR (admin, creador u organizador)
       Editar rellena el reporte. Borrar solo si el torneo sigue
       abierto y no hay un set posterior en el cuadro.
       ============================================================ */
    var btnEdit = document.getElementById("mm-btn-edit");
    if (btnEdit) {
        btnEdit.addEventListener("click", function() {
            if (!window.puedeGestionarCuadro) {
                bloquearCuadro(MSG_REPORT);
                return;
            }
            if (!resultLinkActual) {
                return;
            }
            closeOverlay(resultModal);
            openReport(resultLinkActual);
            setHidden("mr-editar-set", "1");
            prellenarReporteDesdeSet(resultLinkActual);
        });
    }

    var delForm = document.getElementById("mm-delete-form");
    if (delForm) {
        delForm.addEventListener("submit", function(e) {
            if (!window.puedeGestionarCuadro) {
                e.preventDefault();
                bloquearCuadro(MSG_REPORT);
                return;
            }
            if (window.torneoCerradoCuadro) {
                e.preventDefault();
                window.alert("El torneo está finalizado: no se pueden borrar enfrentamientos.");
                return;
            }
            var btnDel = document.getElementById("mm-btn-del");
            if (btnDel && btnDel.disabled) {
                e.preventDefault();
                return;
            }
            if (!window.confirm("¿Borrar este set? Si hay un set posterior en el cuadro, borra primero ese.")) {
                e.preventDefault();
            }
        });
    }

    if (reportForm) {
        reportForm.addEventListener("submit", function(e) {
            var editando = document.getElementById("mr-editar-set");
            if (!editando || editando.value !== "1" || !resultLinkActual) {
                return;
            }
            var ganadorFijo = window.torneoCerradoCuadro
                || resultLinkActual.getAttribute("data-lock-winner") === "1";
            if (!ganadorFijo) {
                return;
            }
            var s1 = parseInt(resultLinkActual.getAttribute("data-s1") || "0", 10);
            var s2 = parseInt(resultLinkActual.getAttribute("data-s2") || "0", 10);
            var ganadorAntes = (s1 >= s2) ? "p1" : "p2";
            var v1 = 0;
            var v2 = 0;
            reportGames.querySelectorAll(".mm-game-report").forEach(function(game) {
                if (game.hidden) return;
                var r1 = game.querySelector('input[value="p1"]');
                var r2 = game.querySelector('input[value="p2"]');
                if (r1 && r1.checked) v1++;
                if (r2 && r2.checked) v2++;
            });
            var ganadorAhora = (v1 >= v2) ? "p1" : "p2";
            if (ganadorAhora !== ganadorAntes) {
                e.preventDefault();
                window.alert(window.torneoCerradoCuadro
                    ? "Torneo finalizado: no se puede cambiar ningún jugador."
                    : "El jugador del set no se puede cambiar porque ya hay un enfrentamiento posterior reportado.");
            }
        });
    }

    document.querySelectorAll(".js-tp-perm-close").forEach(function(btn) {
        btn.addEventListener("click", closeAll);
    });

    /* Jugar bloqueado: login si no hay sesion; si hay, el modal. */
    document.querySelectorAll(".js-tnav-jugar-bloqueo").forEach(function(btn) {
        btn.addEventListener("click", function(e) {
            e.preventDefault();
            bloquearCuadro(MSG_JUGAR);
        });
    });

    [resultModal, reportModal, permModal].forEach(function(overlay) {
        if (!overlay) return;
        overlay.addEventListener("click", function(e) {
            if (e.target === overlay) closeAll();
        });
    });

    document.addEventListener("keydown", function(e) {
        if (e.key !== "Escape") {
            return;
        }
        if (pickerModal && pickerModal.classList.contains("is-open")) {
            cerrarPicker();
            return;
        }
        closeAll();
    });

    if (reportForm) {
        reportForm.addEventListener("submit", function(e) {

            var victoriasP1 = 0;
            var victoriasP2 = 0;
            var faltanChars = false;

            reportGames.querySelectorAll(".mm-game-report").forEach(function(game) {
                if (game.hidden) {
                    return;
                }

                var ganador = game.querySelector('input[type="radio"]:checked');
                var c1 = game.querySelector('.mm-char-id[data-slot="p1"]');
                var c2 = game.querySelector('.mm-char-id[data-slot="p2"]');

                if (!c1 || !c1.value || !c2 || !c2.value) {
                    faltanChars = true;
                }

                if (ganador) {
                    if (ganador.value === "p1") {
                        victoriasP1++;
                    } else {
                        victoriasP2++;
                    }
                }

            });

            if (faltanChars) {
                e.preventDefault();
                alert("Elige el personaje de cada jugador en todos los games.");
                return;
            }

            if (victoriasP1 !== 3 && victoriasP2 !== 3) {
                e.preventDefault();
                alert("Debes completar el enfrentamiento hasta que un jugador consiga 3 victorias.");
                return;
            }
        });
    }

    /* ============================================================
       PARTICIPANTES: el buscador filtra el standing, 8 por pagina
       ============================================================ */
    var listaStand = document.getElementById("tp-stand-list");
    var buscadorPart = document.getElementById("tp-buscar");
    var pagerStand = document.getElementById("tp-pager-stand");
    var porPagina = 8;
    var paginaStand = 1;

    function nickPart(el) {
        return (el.getAttribute("data-nick") || "").toLowerCase();
    }

    function filtrarParticipantes() {
        if (!listaStand) {
            return;
        }

        var q = buscadorPart ? buscadorPart.value.toLowerCase().trim() : "";
        var filas = listaStand.querySelectorAll(".tp-stand-row");
        var visibles = [];
        var i;

        for (i = 0; i < filas.length; i++) {
            if (!q || nickPart(filas[i]).indexOf(q) !== -1) {
                visibles.push(filas[i]);
            }
            filas[i].classList.remove("is-on");
        }

        var totalPag = Math.max(1, Math.ceil(visibles.length / porPagina));
        if (paginaStand > totalPag) {
            paginaStand = totalPag;
        }

        var desde = (paginaStand - 1) * porPagina;
        var hasta = desde + porPagina;
        for (i = desde; i < hasta && i < visibles.length; i++) {
            visibles[i].classList.add("is-on");
        }

        pintarPager(totalPag);
    }

    function pintarPager(totalPag) {
        if (!pagerStand) {
            return;
        }

        pagerStand.innerHTML = "";
        if (totalPag <= 1) {
            return;
        }

        var n;
        for (n = 1; n <= totalPag; n++) {
            var btn = document.createElement("button");
            btn.type = "button";
            btn.className = "tp-page" + (n === paginaStand ? " is-on" : "");
            btn.textContent = n;
            btn.setAttribute("data-pag", n);
            pagerStand.appendChild(btn);
        }
    }

    if (listaStand) {
        filtrarParticipantes();

        if (buscadorPart) {
            buscadorPart.addEventListener("input", function() {
                paginaStand = 1;
                filtrarParticipantes();
            });
        }

        if (pagerStand) {
            pagerStand.addEventListener("click", function(e) {
                var btn = e.target.closest(".tp-page");
                if (!btn) {
                    return;
                }
                paginaStand = parseInt(btn.getAttribute("data-pag"), 10) || 1;
                filtrarParticipantes();
            });
        }
    }
})();

/* ============================================================
   TRANSICION JUGAR
   Al pulsar: overlay ya en la pagina (no espera al POST).
   Si recarga con anim=1 y ya se vio, no se repite.
   ============================================================ */
(function() {
    window.jaOmitirEsperaFin = false;

    function abrirCapa() {
        var capa = document.getElementById("jugar-anim");
        if (!capa) {
            return false;
        }
        var castillos = Math.random() < 0.5;
        capa.classList.add("is-open", castillos ? "is-castles" : "is-swords");
        return true;
    }

    document.querySelectorAll(".tnav-jugar-form").forEach(function(form) {
        form.addEventListener("submit", function() {
            try {
                sessionStorage.setItem("jaPlay", "1");
            } catch (err) {}
            abrirCapa();
        });
    });

    if (window.location.href.indexOf("anim=1") === -1) {
        return;
    }

    var yaVista = false;
    try {
        yaVista = sessionStorage.getItem("jaPlay") === "1";
        sessionStorage.removeItem("jaPlay");
    } catch (err) {}

    /* Ya se enseño al pulsar: el cuadro nuevo sale sin otra espera. */
    if (yaVista) {
        window.jaOmitirEsperaFin = true;
        return;
    }

    var capa = document.getElementById("jugar-anim");
    if (!capa) {
        return;
    }
    abrirCapa();
    window.setTimeout(function() {
        capa.classList.remove("is-open", "is-swords", "is-castles");
    }, 1200);
})();

/* ============================================================
   MODAL TORNEO FINALIZADO
   Si hay #tf-fin-modal (sesion de cierre H/X), se abre al cargar.
   Si tambien hay anim=1 (boton Jugar), espera a las espadas.
   ============================================================ */
(function() {
    var modal = document.getElementById("tf-fin-modal");
    if (!modal) {
        return;
    }

    function abrirFin() {
        modal.removeAttribute("hidden");
        modal.classList.add("is-open");
        document.body.style.overflow = "hidden";
    }

    function cerrarFin() {
        modal.classList.remove("is-open");
        modal.setAttribute("hidden", "hidden");
        document.body.style.overflow = "";
    }

    modal.querySelectorAll(".js-tf-fin-cerrar").forEach(function(btn) {
        btn.addEventListener("click", cerrarFin);
    });
    modal.addEventListener("click", function(e) {
        if (e.target === modal) {
            cerrarFin();
        }
    });
    document.addEventListener("keydown", function(e) {
        if (e.key === "Escape" && modal.classList.contains("is-open")) {
            cerrarFin();
        }
    });

    var espera = 80;
    if (window.location.href.indexOf("anim=1") !== -1 && !window.jaOmitirEsperaFin) {
        espera = 1300;
    }
    window.setTimeout(abrirFin, espera);
})();
