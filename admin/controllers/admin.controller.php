<?php
/* ============================================================
   CONTROLADOR DEL PANEL ADMIN
   Auth (solo nick admin), dashboard y formularios de
   jugadores / torneos / personajes / regiones. No toca el flujo publico.
   ============================================================ */
class AdminController
{
    /* Solo el usuario admin entra al panel (el login publico ya redirige aqui). */
    public static function ctrEsAdmin()
    {
        return isset($_SESSION["usuario"]) && (string) $_SESSION["usuario"] === "admin";
    }

    public static function ctrExigirAdmin()
    {
        if (!self::ctrEsAdmin())
        {
            header("Location: ".AdminRuta::abs("login"));
            exit;
        }
    }

    /* Login propio de la plantilla SB Admin (mismo usuario/pass que la app). */
    public function ctrLogin()
    {
        if ($_SERVER["REQUEST_METHOD"] != "POST")
        {
            return "";
        }

        $error = "";
        $usuario = isset($_POST["usuario"]) ? trim((string) $_POST["usuario"]) : "";
        $password = isset($_POST["pass"]) ? (string) $_POST["pass"] : "";

        if ($usuario === "" || $password === "")
        {
            return "Escribe usuario y contraseña.";
        }
        if ($usuario !== "admin")
        {
            return "Este panel es solo para el administrador.";
        }

        $contador = UsuariosModel::mdlsacar_num_usuario($usuario, $password);
        if ($contador == 0)
        {
            return "Usuario o contraseña incorrectos.";
        }

        $id = UsuariosModel::mdlsacarIdUsu($usuario);
        $_SESSION["usuario"] = $usuario;
        $_SESSION["id"] = $id;
        header("Location: ".AdminRuta::abs("inicio"));
        exit;
    }

    /* ---------- Dashboard ---------- */

    public function ctrDatosDashboard()
    {
        $tempCtrl = new TemporadaController();
        return array(
            "jugadores" => AdminModel::mdlContarJugadoresHumanos(),
            "npc" => AdminModel::mdlContarNpc(),
            "torneos" => AdminModel::mdlContarTorneos(),
            "abiertos" => AdminModel::mdlContarTorneosAbiertos(),
            "partidas" => AdminModel::mdlContarPartidas(),
            "regiones" => AdminModel::mdlContarRegiones(),
            "temporada" => $tempCtrl->ctrTemporadaActual(),
            "porRegion" => AdminModel::mdlJugadoresPorRegion(),
            "ultimosTorneos" => AdminModel::mdlUltimosTorneos(8),
            "topJugadores" => AdminModel::mdlTopJugadores(8)
        );
    }

    /* ---------- Jugadores ---------- */

    public function ctrListarJugadores()
    {
        $buscar = isset($_GET["q"]) ? trim((string) $_GET["q"]) : "";
        if (strlen($buscar) > 80)
        {
            $buscar = substr($buscar, 0, 80);
        }
        return array(
            "buscar" => $buscar,
            "lista" => AdminModel::mdlListarJugadores($buscar)
        );
    }

    public function ctrGuardarJugador()
    {
        if ($_SERVER["REQUEST_METHOD"] != "POST" || !isset($_POST["guardar_jugador"]))
        {
            return "";
        }

        $id = isset($_POST["id"]) ? (int) $_POST["id"] : 0;
        $usuario = isset($_POST["usuario"]) ? trim((string) $_POST["usuario"]) : "";
        $nombre = isset($_POST["nombre"]) ? trim((string) $_POST["nombre"]) : "";
        $apellidos = isset($_POST["apellidos"]) ? trim((string) $_POST["apellidos"]) : "";
        $idRegion = isset($_POST["id_region"]) ? (int) $_POST["id_region"] : 0;
        $puntuacion = isset($_POST["puntuacion"]) ? (int) $_POST["puntuacion"] : 0;
        $organizador = isset($_POST["organizador"]) ? (int) $_POST["organizador"] : 0;
        $password = isset($_POST["password"]) ? (string) $_POST["password"] : "";
        $password2 = isset($_POST["password2"]) ? (string) $_POST["password2"] : "";

        if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $usuario))
        {
            return "El usuario debe tener entre 3 y 30 caracteres (letras, números o _).";
        }
        if (stripos($usuario, "NPC") === 0)
        {
            return "Ese nombre de usuario no está permitido.";
        }
        if (!preg_match("/^[\\p{L}\\p{N} .'\\-]{1,80}$/u", $nombre))
        {
            return "El nombre no es válido.";
        }
        if (!preg_match("/^[\\p{L}\\p{N} .'\\-]{1,80}$/u", $apellidos))
        {
            return "Los apellidos no son válidos.";
        }
        if ($puntuacion < 0 || $puntuacion > 99999)
        {
            return "La puntuación debe estar entre 0 y 99999.";
        }

        $regionesOk = array();
        foreach (RegionModel::mdlSacarRegiones("region") as $reg)
        {
            $regionesOk[(int) $reg["id"]] = true;
        }
        if (!isset($regionesOk[$idRegion]))
        {
            return "Elige una región válida.";
        }

        if ($id > 0)
        {
            $actual = AdminModel::mdlSacarJugador($id);
            if (!$actual)
            {
                return "No se ha encontrado el jugador.";
            }
            if ((string) $actual["usuario"] === "admin" && $usuario !== "admin")
            {
                return "No se puede cambiar el nick del administrador.";
            }
            if ($usuario === "admin" && (string) $actual["usuario"] !== "admin")
            {
                return "Ese nombre de usuario no está permitido.";
            }
            if (UsuariosModel::mdlNickOcupado($usuario, $id))
            {
                return "Ese usuario ya está en uso.";
            }

            $passGuardar = "";
            if ($password !== "" || $password2 !== "")
            {
                if (strlen($password) < 4 || strlen($password) > 150)
                {
                    return "La contraseña debe tener entre 4 y 150 caracteres.";
                }
                if ($password !== $password2)
                {
                    return "Las contraseñas no coinciden.";
                }
                $passGuardar = $password;
            }

            /* 0 = no organiza; si no, tiene que ser un torneo que exista. */
            if ($organizador < 0)
            {
                return "El torneo de organizador no es válido.";
            }
            if ($organizador > 0 && !AdminModel::mdlSacarTorneo($organizador))
            {
                return "Elige un torneo de la lista o ninguno.";
            }

            $ok = AdminModel::mdlActualizarJugador($id, $usuario, $nombre, $apellidos, $idRegion, $puntuacion, $organizador, $passGuardar);
            if (!$ok)
            {
                return "No se han podido guardar los cambios.";
            }
            if ((int) $_SESSION["id"] === $id)
            {
                $_SESSION["usuario"] = $usuario;
            }
            unset($_SESSION["admin_err"]);
            Funciones::avisoOk("Se ha editado el jugador.", "editar");
            header("Location: ".AdminRuta::abs("jugadores"));
            exit;
        }

        if (strtolower($usuario) === "admin")
        {
            return "Ese nombre de usuario no está permitido.";
        }
        if (UsuariosModel::mdlExisteUsuario($usuario))
        {
            return "Ese usuario ya está en uso.";
        }
        if (strlen($password) < 4 || strlen($password) > 150)
        {
            return "La contraseña debe tener entre 4 y 150 caracteres.";
        }
        if ($password !== $password2)
        {
            return "Las contraseñas no coinciden.";
        }

        $ok = AdminModel::mdlCrearJugador($usuario, $password, $nombre, $apellidos, $idRegion, $puntuacion);
        if (!$ok)
        {
            return "No se ha podido crear el jugador.";
        }
        Funciones::avisoOk("Se ha creado el jugador.", "crear");
        header("Location: ".AdminRuta::abs("jugadores"));
        exit;
    }

    /* ---------- Torneos ---------- */

    public function ctrGuardarTorneo()
    {
        if ($_SERVER["REQUEST_METHOD"] != "POST" || !isset($_POST["guardar_torneo"]))
        {
            return "";
        }

        $id = isset($_POST["id"]) ? (int) $_POST["id"] : 0;
        $nombre = isset($_POST["nombre"]) ? trim((string) $_POST["nombre"]) : "";
        $descripcion = isset($_POST["descripcion"]) ? trim((string) $_POST["descripcion"]) : "";
        $fechaInicio = isset($_POST["fecha_inicio"]) ? trim((string) $_POST["fecha_inicio"]) : "";
        $fechaFin = isset($_POST["fecha_fin"]) ? trim((string) $_POST["fecha_fin"]) : "";
        $maxEntrant = isset($_POST["max_entrant"]) ? (int) $_POST["max_entrant"] : 0;
        $idRegion = isset($_POST["id_region"]) ? (int) $_POST["id_region"] : 0;
        $estado = isset($_POST["estado"]) ? 1 : 0;
        /* Acepta 5,00 o 5.00. Es la cuota de inscripcion. */
        $precioRaw = isset($_POST["precio"]) ? str_replace(",", ".", trim((string) $_POST["precio"])) : "";
        $precio = is_numeric($precioRaw) ? round((float) $precioRaw, 2) : 0;

        if (strlen($nombre) < 3 || strlen($nombre) > 150)
        {
            return "El nombre del torneo debe tener entre 3 y 150 caracteres.";
        }
        if ($descripcion === "" || strlen($descripcion) > 4000)
        {
            return "Escribe una descripción (máximo 4000 caracteres).";
        }
        if ($maxEntrant !== 32 && $maxEntrant !== 64)
        {
            return "El cuadro solo puede ser de 32 o 64.";
        }
        if ($precio < 5 || $precio > 20)
        {
            return "El precio debe estar entre 5,00 € y 20,00 €.";
        }

        $marcaInicio = strtotime(str_replace("T", " ", $fechaInicio));
        $marcaFin = strtotime(str_replace("T", " ", $fechaFin));
        if ($marcaInicio === false || $marcaFin === false)
        {
            return "Las fechas no son válidas.";
        }
        /* Admin: el inicio puede ser cualquier fecha (pasado, hoy o futuro).
           El fin tiene que ser posterior al inicio: no se acaba antes de empezar. */
        if ($marcaFin <= $marcaInicio)
        {
            return "La fecha de fin tiene que ser posterior a la de inicio.";
        }

        $regionesOk = array();
        foreach (RegionModel::mdlSacarRegiones("region") as $reg)
        {
            $regionesOk[(int) $reg["id"]] = true;
        }
        if (!isset($regionesOk[$idRegion]))
        {
            return "Elige una región válida.";
        }

        $inicioSql = date("Y-m-d H:i:s", $marcaInicio);
        $finSql = date("Y-m-d H:i:s", $marcaFin);

        /* Imagen opcional. Alta sin archivo -> default. Edicion sin archivo -> se conserva. */
        $errorImg = "";
        $archivoImg = isset($_FILES["img"]) ? $_FILES["img"] : null;
        $img = TorneoModel::mdlGuardarImgTorneo($archivoImg, $errorImg);
        if ($errorImg !== "")
        {
            return $errorImg;
        }

        if ($id > 0)
        {
            $actual = AdminModel::mdlSacarTorneo($id);
            if (!$actual)
            {
                return "No se ha encontrado el torneo.";
            }
            $ok = AdminModel::mdlActualizarTorneo($id, $nombre, $descripcion, $inicioSql, $finSql, $maxEntrant, $idRegion, $estado, $img, $precio);
            if (!$ok)
            {
                return "No se han podido guardar los cambios.";
            }
            /* Si el admin marca el torneo cerrado, mismo cierre de organizadores. */
            if ($estado === 1)
            {
                TorneoModel::mdlLimpiarOrganizadoresTorneo($id);
            }
            Funciones::avisoOk("Se ha editado el torneo.", "editar");
            header("Location: ".AdminRuta::abs("torneos"));
            exit;
        }

        $idUsuario = isset($_SESSION["id"]) ? (int) $_SESSION["id"] : 1;
        $idRanking = AdminModel::mdlPrimerIdRanking();
        $ok = AdminModel::mdlCrearTorneo($nombre, $descripcion, $inicioSql, $finSql, $maxEntrant, $idRegion, $idUsuario, $idRanking, $img, $precio);
        if (!$ok)
        {
            return "No se ha podido crear el torneo.";
        }
        Funciones::avisoOk("Se ha creado el torneo.", "crear");
        header("Location: ".AdminRuta::abs("torneos"));
        exit;
    }

    /* ---------- Regiones ---------- */

    public function ctrGuardarRegion()
    {
        if ($_SERVER["REQUEST_METHOD"] != "POST")
        {
            return "";
        }

        /* El borrado lo trata ctrBorrarRegion; aqui no se valida el nombre. */
        if (isset($_POST["borrar_region"]))
        {
            return "";
        }

        $localidad = isset($_POST["localidad"]) ? trim((string) $_POST["localidad"]) : "";
        if (!preg_match("/^[\\p{L}\\p{N} .'\\-]{2,150}$/u", $localidad))
        {
            return "El nombre de la región no es válido.";
        }

        if (isset($_POST["crear_region"]))
        {
            $ok = AdminModel::mdlCrearRegion($localidad);
            if (!$ok)
            {
                return "No se ha podido crear la región.";
            }
            Funciones::avisoOk("Se ha creado la región.", "crear");
            header("Location: ".AdminRuta::abs("regiones"));
            exit;
        }

        if (isset($_POST["renombrar_region"]))
        {
            $id = isset($_POST["id"]) ? (int) $_POST["id"] : 0;
            if ($id < 1)
            {
                return "Región no válida.";
            }
            $ok = AdminModel::mdlRenombrarRegion($id, $localidad);
            if (!$ok)
            {
                return "No se ha podido guardar el nombre.";
            }
            Funciones::avisoOk("Se ha editado la región.", "editar");
            header("Location: ".AdminRuta::abs("regiones"));
            exit;
        }

        return "";
    }

    /* ---------- Borrados (siempre con modal de confirmacion en la vista) ---------- */

    /* Lista para data-items del modal (separador ||). */
    public static function ctrAttrLista($lineas)
    {
        return implode("||", $lineas);
    }

    /* Rango de la temporada de hoy (fin exclusivo). */
    public function ctrRangoTemporadaActual()
    {
        $tempCtrl = new TemporadaController();
        $actual = $tempCtrl->ctrTemporadaActual();

        return array(
            "numero" => $actual,
            "inicio" => $tempCtrl->ctrFechaInicioTemporada($actual),
            "fin" => $tempCtrl->ctrFechaFinTemporada($actual)
        );
    }

    /* Texto del modal al borrar un torneo (que se pierde). */
    public function ctrAvisoBorrarTorneo($torneo)
    {
        $id = (int) $torneo["id_torneo"];
        $nombre = (string) $torneo["nombre"];
        $inscritos = isset($torneo["inscritos"]) ? (int) $torneo["inscritos"] : TorneoModel::mdlContarInscritos($id);
        $partidas = isset($torneo["partidas"]) ? (int) $torneo["partidas"] : TorneoModel::mdlContarPartidasTorneo($id);
        $npcs = TorneoModel::mdlNicksNpcHuerfanosDelTorneo($id);
        $lineas = array();
        $lineas[] = "El torneo «".$nombre."» (ficha, calendario y listados).";
        $lineas[] = $inscritos." inscripción(es).";
        $lineas[] = $partidas." partida(s) del cuadro.";
        $lineas[] = "El historial de ese evento en los perfiles.";
        $lineas[] = "El ranking de temporadas ya cerradas no se recalcula.";
        if (count($npcs) > 0)
        {
            $lineas[] = "Se borrarán también estas cuentas NPC (era su último torneo): ".implode(", ", $npcs).".";
        }

        return array(
            "titulo" => "¿Borrar el torneo «".$nombre."»?",
            "intro" => "Si aceptas se perderá exactamente esto:",
            "items" => $lineas
        );
    }

    /* Texto del modal al borrar un jugador (baja, NPC o borrado). */
    public function ctrAvisoBorrarJugador($jugador)
    {
        $id = (int) $jugador["id"];
        $nick = (string) $jugador["usuario"];
        $inscripciones = AdminModel::mdlInscripcionesJugador($id);
        $enCurso = array();
        $pendientes = array();
        foreach ($inscripciones as $ins)
        {
            if (AdminModel::mdlTorneoEnCurso($ins))
            {
                $enCurso[] = (string) $ins["nombre"];
            }
            else if (AdminModel::mdlTorneoSinIniciar($ins))
            {
                $pendientes[] = (string) $ins["nombre"];
            }
        }
        if (count($enCurso) > 0)
        {
            return array(
                "puede" => false,
                "titulo" => "",
                "intro" => "",
                "items" => array()
            );
        }

        $lineas = array();
        $lineas[] = "El acceso a la cuenta «".$nick."» (ya no podrá iniciar sesión).";
        if (count($pendientes) > 0)
        {
            $lineas[] = "La inscripción en torneos que aún no empiezan: ".implode(", ", $pendientes).".";
        }
        $quedaComoNpc = AdminModel::mdlJugadorTieneHistorial($id);
        if ($quedaComoNpc)
        {
            $lineas[] = "No se borra del todo: el nick pasa a NPC para no romper cuadros, partidas ni ranking ya jugados.";
            $lineas[] = "Deja de salir en el listado de jugadores humanos.";
        }
        else
        {
            $lineas[] = "La ficha del jugador (no tiene partidas, ranking ni torneos asociados).";
        }
        $lineas[] = "Esta acción no se puede deshacer.";

        return array(
            "puede" => true,
            "titulo" => $quedaComoNpc ? "¿Sustituir a «".$nick."» por un NPC?" : "¿Borrar al jugador «".$nick."»?",
            "intro" => "Si aceptas ocurrirá exactamente esto:",
            "items" => $lineas
        );
    }

    public function ctrBorrarJugador()
    {
        if ($_SERVER["REQUEST_METHOD"] != "POST" || !isset($_POST["borrar_jugador"]))
        {
            return;
        }

        $id = isset($_POST["id"]) ? (int) $_POST["id"] : 0;
        $jugador = AdminModel::mdlSacarJugador($id);
        if (!$jugador)
        {
            unset($_SESSION["admin_ok"]);
            $_SESSION["admin_err"] = "No se ha encontrado el jugador.";
            header("Location: ".AdminRuta::abs("jugadores"));
            exit;
        }
        if ((string) $jugador["usuario"] === "admin")
        {
            unset($_SESSION["admin_ok"]);
            $_SESSION["admin_err"] = "El administrador no se puede borrar.";
            header("Location: ".AdminRuta::abs("jugadores"));
            exit;
        }
        if (strtolower((string) $jugador["apellidos"]) === "npc")
        {
            unset($_SESSION["admin_ok"]);
            $_SESSION["admin_err"] = "Ese jugador ya es un NPC de sustitución.";
            header("Location: ".AdminRuta::abs("jugadores"));
            exit;
        }

        /* Inscrito ahora mismo (torneo abierto y ya empezado): no se borra.
           Historial cerrado no bloquea. Torneos con fecha futura: se da de baja. */
        $inscripciones = AdminModel::mdlInscripcionesJugador($id);
        $enCurso = array();
        $pendientes = array();
        foreach ($inscripciones as $ins)
        {
            if (AdminModel::mdlTorneoEnCurso($ins))
            {
                $enCurso[] = $ins;
            }
            else if (AdminModel::mdlTorneoSinIniciar($ins))
            {
                $pendientes[] = $ins;
            }
        }
        if (count($enCurso) > 0)
        {
            unset($_SESSION["admin_ok"]);
            $nomIni = (string) $enCurso[0]["nombre"];
            if (count($enCurso) === 1)
            {
                $_SESSION["admin_err"] = "No se puede borrar porque está inscrito en el torneo «".$nomIni."», que ya ha comenzado.";
            }
            else
            {
                $_SESSION["admin_err"] = "No se puede borrar porque está inscrito en un torneo ya iniciado.";
            }
            header("Location: ".AdminRuta::abs("jugadores"));
            exit;
        }

        /* Torneos que aun no empiezan: se le quita la inscripcion (y el rol). */
        if (count($pendientes) > 0)
        {
            require_once(__DIR__."/../../controllers/torneos.controller.php");
            $torneoCtrl = new TorneoController();
            foreach ($pendientes as $ins)
            {
                $idTorneoBaja = (int) $ins["id_torneo"];
                if (!AdminModel::mdlQuitarDeTorneoSinIniciar($idTorneoBaja, $id))
                {
                    unset($_SESSION["admin_ok"]);
                    $_SESSION["admin_err"] = "No se ha podido quitar la inscripción del torneo «".$ins["nombre"]."».";
                    header("Location: ".AdminRuta::abs("jugadores"));
                    exit;
                }
                $torneoCtrl->ctrRehacerSeedPorPuntos($idTorneoBaja);
            }
        }

        /* Si tiene partidas/ranking u otros usos: se convierte en NPC
           (mismo id y nick, apellidos = npc). Puntos y rivales no se tocan.
           Si no tiene nada asociado, se borra la fila. */
        $usos = AdminModel::mdlUsosJugador($id);
        if (count($usos) > 0)
        {
            if (!AdminModel::mdlConvertirEnNpc($id))
            {
                unset($_SESSION["admin_ok"]);
                $_SESSION["admin_err"] = "No se ha podido sustituir al jugador por un NPC.";
                header("Location: ".AdminRuta::abs("jugadores"));
                exit;
            }
            Funciones::avisoOk("Se ha editado el jugador (sustituido por un NPC: ".$jugador["usuario"].").", "editar");
            header("Location: ".AdminRuta::abs("jugadores"));
            exit;
        }

        if (!AdminModel::mdlBorrarJugador($id))
        {
            unset($_SESSION["admin_ok"]);
            $_SESSION["admin_err"] = "No se ha podido borrar el jugador.";
            header("Location: ".AdminRuta::abs("jugadores"));
            exit;
        }

        Funciones::avisoOk("Se ha borrado el jugador.", "borrar");
        header("Location: ".AdminRuta::abs("jugadores"));
        exit;
    }

    public function ctrBorrarTorneo()
    {
        if ($_SERVER["REQUEST_METHOD"] != "POST" || !isset($_POST["borrar_torneo"]))
        {
            return;
        }

        $id = isset($_POST["id"]) ? (int) $_POST["id"] : 0;
        $torneo = AdminModel::mdlSacarTorneo($id);
        if (!$torneo)
        {
            unset($_SESSION["admin_ok"]);
            $_SESSION["admin_err"] = "No se ha encontrado el torneo.";
            header("Location: ".AdminRuta::abs("torneos"));
            exit;
        }

        $rango = $this->ctrRangoTemporadaActual();
        $inscritos = TorneoModel::mdlContarInscritos($id);
        $puede = TorneoModel::mdlPuedeBorrarTorneo($torneo, $inscritos, $rango["inicio"], $rango["fin"]);
        if (!$puede["ok"])
        {
            unset($_SESSION["admin_ok"]);
            $_SESSION["admin_err"] = $puede["motivo"];
            header("Location: ".AdminRuta::abs("torneos"));
            exit;
        }

        if (!AdminModel::mdlBorrarTorneo($id))
        {
            unset($_SESSION["admin_ok"]);
            $_SESSION["admin_err"] = "No se ha podido borrar el torneo (puede tener datos bloqueados).";
            header("Location: ".AdminRuta::abs("torneos"));
            exit;
        }

        Funciones::avisoOk("Se ha borrado el torneo.", "borrar");
        header("Location: ".AdminRuta::abs("torneos"));
        exit;
    }

    public function ctrBorrarRegion()
    {
        if ($_SERVER["REQUEST_METHOD"] != "POST" || !isset($_POST["borrar_region"]))
        {
            return;
        }

        $id = isset($_POST["id"]) ? (int) $_POST["id"] : 0;
        $region = AdminModel::mdlSacarRegion($id);
        if (!$region)
        {
            unset($_SESSION["admin_ok"]);
            $_SESSION["admin_err"] = "No se ha encontrado la región.";
            header("Location: ".AdminRuta::abs("regiones"));
            exit;
        }

        $usos = AdminModel::mdlUsosRegion($id);
        if ($usos["jugadores"] > 0 || $usos["torneos"] > 0)
        {
            unset($_SESSION["admin_ok"]);
            $_SESSION["admin_err"] = "No se puede borrar ".$region["localidad"].": tiene jugadores o torneos asociados.";
            header("Location: ".AdminRuta::abs("regiones"));
            exit;
        }

        if (!AdminModel::mdlBorrarRegion($id))
        {
            unset($_SESSION["admin_ok"]);
            $_SESSION["admin_err"] = "No se ha podido borrar la región.";
            header("Location: ".AdminRuta::abs("regiones"));
            exit;
        }

        Funciones::avisoOk("Se ha borrado la región.", "borrar");
        header("Location: ".AdminRuta::abs("regiones"));
        exit;
    }

    /* ---------- Personajes ---------- */

    /* Stats del roster: 0 a 100, como en la tabla personaje. */
    private static function adminStatPersonaje($valor)
    {
        if ($valor === null || $valor === "")
        {
            return null;
        }
        $n = (int) $valor;
        if ($n < 0 || $n > 100)
        {
            return false;
        }
        return $n;
    }

    public function ctrGuardarPersonaje()
    {
        if ($_SERVER["REQUEST_METHOD"] != "POST")
        {
            return "";
        }
        if (isset($_POST["borrar_personaje"]))
        {
            return "";
        }
        if (!isset($_POST["crear_personaje"]) && !isset($_POST["guardar_personaje"]))
        {
            return "";
        }

        $nombre = isset($_POST["nombre"]) ? trim((string) $_POST["nombre"]) : "";
        $emoji = isset($_POST["emoji"]) ? trim((string) $_POST["emoji"]) : "";
        $fuerza = self::adminStatPersonaje(isset($_POST["fuerza"]) ? $_POST["fuerza"] : "");
        $agilidad = self::adminStatPersonaje(isset($_POST["agilidad"]) ? $_POST["agilidad"] : "");
        $inteligencia = self::adminStatPersonaje(isset($_POST["inteligencia"]) ? $_POST["inteligencia"] : "");

        if (!preg_match("/^[\\p{L}\\p{N} .'\\-]{2,150}$/u", $nombre))
        {
            return "El nombre del personaje no es válido.";
        }
        $lenEmoji = function_exists("mb_strlen") ? mb_strlen($emoji, "UTF-8") : strlen($emoji);
        if ($emoji === "" || $lenEmoji > 10)
        {
            return "El emoji es obligatorio (máximo 10 caracteres).";
        }
        if ($fuerza === false || $agilidad === false || $inteligencia === false)
        {
            return "Fuerza, agilidad e inteligencia van de 0 a 100.";
        }
        if ($fuerza === null || $agilidad === null || $inteligencia === null)
        {
            return "Completa las tres estadísticas.";
        }

        if (isset($_POST["crear_personaje"]))
        {
            if (AdminModel::mdlNombrePersonajeOcupado($nombre, 0))
            {
                return "Ya hay un personaje con ese nombre.";
            }
            $ok = AdminModel::mdlCrearPersonaje($nombre, $emoji, $fuerza, $agilidad, $inteligencia);
            if (!$ok)
            {
                return "No se ha podido crear el personaje.";
            }
            Funciones::avisoOk("Se ha creado el personaje.", "crear");
            header("Location: ".AdminRuta::abs("personajes"));
            exit;
        }

        $id = isset($_POST["id"]) ? (int) $_POST["id"] : 0;
        if ($id < 1 || !AdminModel::mdlSacarPersonaje($id))
        {
            return "No se ha encontrado el personaje.";
        }
        if (AdminModel::mdlNombrePersonajeOcupado($nombre, $id))
        {
            return "Ya hay un personaje con ese nombre.";
        }
        $ok = AdminModel::mdlActualizarPersonaje($id, $nombre, $emoji, $fuerza, $agilidad, $inteligencia);
        if (!$ok)
        {
            return "No se han podido guardar los cambios.";
        }
        Funciones::avisoOk("Se ha editado el personaje.", "editar");
        header("Location: ".AdminRuta::abs("personajes"));
        exit;
    }

    public function ctrBorrarPersonaje()
    {
        if ($_SERVER["REQUEST_METHOD"] != "POST" || !isset($_POST["borrar_personaje"]))
        {
            return;
        }

        $id = isset($_POST["id"]) ? (int) $_POST["id"] : 0;
        $pj = AdminModel::mdlSacarPersonaje($id);
        if (!$pj)
        {
            unset($_SESSION["admin_ok"]);
            $_SESSION["admin_err"] = "No se ha encontrado el personaje.";
            header("Location: ".AdminRuta::abs("personajes"));
            exit;
        }

        $usos = AdminModel::mdlUsosPersonaje($id);
        if ($usos > 0)
        {
            unset($_SESSION["admin_ok"]);
            $_SESSION["admin_err"] = "No se puede borrar ".$pj["nombre"].": está usado en partidas.";
            header("Location: ".AdminRuta::abs("personajes"));
            exit;
        }

        if (!AdminModel::mdlBorrarPersonaje($id))
        {
            unset($_SESSION["admin_ok"]);
            $_SESSION["admin_err"] = "No se ha podido borrar el personaje.";
            header("Location: ".AdminRuta::abs("personajes"));
            exit;
        }

        Funciones::avisoOk("Se ha borrado el personaje.", "borrar");
        header("Location: ".AdminRuta::abs("personajes"));
        exit;
    }

    /* ---------- Temporadas ---------- */

    public function ctrDatosTemporadas()
    {
        $tempCtrl = new TemporadaController();
        $actual = $tempCtrl->ctrTemporadaActual();
        $cerradas = $tempCtrl->ctrSacarTemporadasCerradas();
        $mapaCerradas = array();
        foreach ($cerradas as $n)
        {
            $mapaCerradas[(int) $n] = true;
        }

        $lista = array();
        for ($t = 1; $t <= $actual; $t++)
        {
            $desde = $tempCtrl->ctrFechaInicioTemporada($t);
            $hasta = $tempCtrl->ctrFechaFinTemporada($t);
            $lista[] = array(
                "numero" => $t,
                "desde" => $desde,
                "hasta" => $hasta,
                "cerrada" => isset($mapaCerradas[$t]),
                "esActual" => ($t === $actual),
                "torneos" => AdminModel::mdlTorneosPorTemporadaFechas($desde, $hasta)
            );
        }

        return array(
            "actual" => $actual,
            "lista" => $lista
        );
    }
}
