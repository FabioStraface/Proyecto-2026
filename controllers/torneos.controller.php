<?php
  
class TorneoController{

    /* Ultimos torneos de /torneos/ultimos y del sidebar: 3 por fecha_inicio. */
    public function ctrMostrarTorneoRecientesLimit($limit)
    {
        $tabla = "torneo";
        $respuesta = TorneoModel::mdlMostrarTorneoRecientesLimit($tabla, $limit);

        return $respuesta;
    }

    /* Proximos eventos para la portada. */
    public function ctrProximosTorneos($limit)
    {
        return TorneoModel::mdlProximosTorneos($limit);
    }

    /* Numeros reales del circuito (sin NPC). */
    public function ctrCifrasCircuito()
    {
        return TorneoModel::mdlCifrasCircuito();
    }

    public function ctrSacarTorneo($id)
    {
        $tabla = "torneo";
        $campo = "id_torneo";
        $respuesta = TorneoModel::mdlSacarTorneo($tabla,$campo,$id);
        return $respuesta;
    }

    public function ctrSacarTotalAsistentes($id)
    {
        $tabla = "torneo_jugador";
        $campo = "id_torneos";
        $total = TorneoModel::Total_registros($tabla, $campo, $id);
        return $total;
    }

    //Creo mi propio array orientado a objetos
    public $MiSeed = [];

    public function ctrSacarSeeding($id)
    {
        $tabla = "torneo_jugador";
        $campo = "id_torneos";
        $this->MiSeed = array();

        //Saco los datos del torneo especifico
        $torneo = TorneoModel::mdlSacarTorneo("torneo","id_torneo",$id);
        //Saco Todos los jugadores y seed del torneo especifico registrado en el id del torneo
        $registrosSeed = TorneoModel::mdlSacarRegistrosDelTorneoEspecifico($tabla,$campo,$id); 
        //Saco el total de asistentes segun los jugadores registrados en el id del torneo
        $totalAsistentes = TorneoModel::Total_registros($tabla, $campo, $id);


        if (count($registrosSeed) == $torneo['max_entrant']) 
        {
            // Aqui lo que voy a hacer es guardar los enfrentamientos de forma todos sumen lo mismo que en este caso si son 32
            // Serian 33 por que por ejemplo el seed 1 iria contra el 32, el 2 iria contra el 31
            $NumeroMagico = $totalAsistentes + 1;
            $cont = 0;
            $numeromaximotorneo = (int) $torneo['max_entrant'];
            $MaxCont = count($registrosSeed) / 2;
            foreach ($registrosSeed as $key => $seed) 
            {
                if ($cont == $MaxCont) {
                    break;
                }
                $SegundoSeed = $NumeroMagico - $seed['seed'];
                /* El rival se busca EN ESTE torneo (no en otro con la misma seed) */
                $jugador = TorneoModel::mdlSacarSeedTorneo($tabla, $campo, $SegundoSeed, $id);

                if ($seed['seed'] > $SegundoSeed) 
                {
                    //Añado los datos de los seeds
                    $this->MiSeed[] = 
                    ["idJugadorSeedAlto" => $seed['id_jugador'],
                    "SeedAlto" => $seed['seed'], 
                    "idJugadorSeedBajo" => $jugador['id_jugador'], 
                    "SeedBajo" => $jugador['seed']];
                }
                else 
                {
                    //Añado los datos de los seeds
                    $this->MiSeed[] = 
                    ["idJugadorSeedAlto" => $jugador['id_jugador'],
                    "SeedAlto" => $jugador['seed'], 
                    "idJugadorSeedBajo" => $seed['id_jugador'], 
                    "SeedBajo" => $seed['seed']];
                }

                $cont++;
            }
        }
        else
        {
            if (count($registrosSeed) % 2 == 0) 
            {
                $respuesta = "esta bien pero no tanto";
            }
            else 
            {
                $respuesta = "estamos jodidos";
            }
        }

        return $this->MiSeed;
    }

    public function ctrSacarSeedDelTorneo($seed, $id)
    {
        $tabla = "torneo_jugador";
        $campo = "id_torneos";
        $respuesta = TorneoModel::mdlSacarSeedTorneo($tabla,$campo,$seed,$id);
        return $respuesta;
    }

    /* Saco la fila de seeding de un jugador concreto en este torneo */
    public function ctrSacarSeedDelJugador($idJugador, $id)
    {
        $tabla = "torneo_jugador";
        $respuesta = TorneoModel::mdlSacarSeedJugador($tabla, $idJugador, $id);
        return $respuesta;
    }

    /* ============================================================
       MARCAR EL TORNEO COMO FINALIZADO
       estado true = ya hay campeon y no se siguen jugando sets.
       ============================================================ */
    public function ctrCerrarTorneo($idTorneo)
    {
        return TorneoModel::mdlCerrarTorneo("torneo", $idTorneo);
    }

    /* ============================================================
       LISTA DE INSCRITOS (seed, nick y puntos)
       Sirve para Participantes y Posicionamiento.
       ============================================================ */
    public function ctrSacarInscritosTorneo($idTorneo)
    {
        return TorneoModel::mdlSacarInscritosConPuntos($idTorneo);
    }

    /* ============================================================
       ¿ESTE ID ES UN NPC?
       Los NPC se llaman NPC1, NPC2...
       ============================================================ */
    public function ctrEsNpc($idJugador)
    {
        $jugador = UsuariosModel::mdlSacarUsu("jugador", $idJugador);
        if (!$jugador || empty($jugador['usuario'])) 
        {
            return false;
        }

        return (strpos($jugador['usuario'], "NPC") === 0);
    }

    /* ============================================================
       RELLENAR PLAZAS VACIAS CON NPC SI EL TORNEO YA EMPEZO
       Si faltan inscritos respecto a max_entrant, meto NPC1..N.
       Luego rehago el seed: mas puntos = seed mas baja.
       ============================================================ */
    public function ctrRellenarConNpc($idTorneo)
    {
        $torneo = $this->ctrSacarTorneo($idTorneo);
        if (!$torneo) 
        {
            return;
        }

        /* Si aun no empieza o ya esta cerrado, no meto NPC. */
        if (strtotime($torneo['fecha_inicio']) > time() || !empty($torneo['estado'])) 
        {
            return;
        }

        $max = (int) $torneo['max_entrant'];
        $inscritos = TorneoModel::mdlSacarRegistrosDelTorneoEspecifico("torneo_jugador", "id_torneos", $idTorneo);
        $faltan = $max - count($inscritos);
        if ($faltan <= 0) 
        {
            return;
        }

        $n = 1;
        while ($faltan > 0) 
        {
            $nick = "NPC".$n;
            $ctrlTemp = new TemporadaController();
            $filaNpc = UsuariosModel::mdlSacarUsuPorNick($nick, $ctrlTemp->ctrTemporadaActual());
            if (!$filaNpc) 
            {
                $idNpc = UsuariosModel::mdlCrearNpc($nick);
            }
            else 
            {
                $idNpc = $filaNpc['id'];
            }

            $yaEsta = TorneoModel::mdlSacarSeedJugador("torneo_jugador", $idNpc, $idTorneo);
            if ($yaEsta) 
            {
                $n++;
                continue;
            }

            /* Seed temporal; luego se reordena por puntos */
            TorneoModel::mdlInscribirJugador($idTorneo, $idNpc, $max);
            $faltan--;
            $n++;
        }

        /* Seed 1 = mas puntuacion (los NPC a 0 se van al final) */
        $this->ctrRehacerSeedPorPuntos($idTorneo);
    }

    /* ============================================================
       TORNEO TODAVIA NO HA EMPEZADO
       fecha_inicio en el futuro: no hay cuadro, se puede apuntar.
       ============================================================ */
    public function ctrTorneoSinIniciar($torneo)
    {
        if (!$torneo || empty($torneo['fecha_inicio']))
        {
            return false;
        }

        return (strtotime($torneo['fecha_inicio']) > time());
    }

    /* ============================================================
       REHACER SEEDS POR PUNTOS
       Seed 1 = mas puntuacion. Empate: id mas bajo primero.
       ============================================================ */
    public function ctrRehacerSeedPorPuntos($idTorneo)
    {
        $conPuntos = TorneoModel::mdlSacarInscritosConPuntos($idTorneo);
        usort($conPuntos, function($a, $b) {
            if ((int) $a['pts'] == (int) $b['pts'])
            {
                return ((int) $a['id_jugador'] < (int) $b['id_jugador']) ? -1 : 1;
            }
            return ((int) $a['pts'] > (int) $b['pts']) ? -1 : 1;
        });

        $seed = 1;
        foreach ($conPuntos as $fila)
        {
            TorneoModel::mdlActualizarSeed($idTorneo, $fila['id_jugador'], $seed);
            $seed++;
        }
    }

    /* ============================================================
       ¿PUEDE INSCRIBIRSE ESTE JUGADOR?
       Mismas reglas que el alta: sesion, no iniciado, plaza, no duplicado.
       ============================================================ */
    public function ctrPuedeInscribirse($idTorneo)
    {
        if (!isset($_SESSION['id']))
        {
            return "login";
        }

        $idTorneo = (int) $idTorneo;
        $idJugador = (int) $_SESSION['id'];
        $torneo = $this->ctrSacarTorneo($idTorneo);
        if (!$torneo)
        {
            return "error";
        }
        if (!$this->ctrTorneoSinIniciar($torneo))
        {
            return "iniciado";
        }
        if ($this->ctrSacarSeedDelJugador($idJugador, $idTorneo))
        {
            return "ya";
        }

        $max = isset($torneo['max_entrant']) ? (int) $torneo['max_entrant'] : 0;
        $total = (int) $this->ctrSacarTotalAsistentes($idTorneo);
        if ($max > 0 && $total >= $max)
        {
            return "lleno";
        }

        return "ok";
    }

    /* ============================================================
       INSCRIPCION PUBLICA (JUGADOR LOGUEADO)
       Solo si el torneo no ha empezado, hay plaza y no esta ya.
       Devuelve un codigo para el mensaje de la vista.
       ============================================================ */
    public function ctrInscribirJugadorLogueado($idTorneo)
    {
        $idTorneo = (int) $idTorneo;
        $puede = $this->ctrPuedeInscribirse($idTorneo);
        if ($puede !== "ok")
        {
            return $puede;
        }

        $idJugador = (int) $_SESSION['id'];
        $torneo = $this->ctrSacarTorneo($idTorneo);
        $max = isset($torneo['max_entrant']) ? (int) $torneo['max_entrant'] : 0;
        $total = (int) $this->ctrSacarTotalAsistentes($idTorneo);

        /* Seed temporal; luego se reordena por puntuacion. */
        $seedTmp = ($max > 0) ? $max : ($total + 1);
        TorneoModel::mdlInscribirJugador($idTorneo, $idJugador, $seedTmp);
        $this->ctrRehacerSeedPorPuntos($idTorneo);

        return "ok";
    }

    /* ============================================================
       CALENDARIO MENSUAL
       Rejilla lun-dom. Cada torneo es una barra del dia de inicio
       al de fin, en el color de su region. Una sola consulta.
       ============================================================ */
    public function ctrCalendarioMes($anio, $mes, $idRegion = 0)
    {
        $lim = $this->calLimitarMes((int) $anio, (int) $mes);
        $anio = $lim["anio"];
        $mes = $lim["mes"];

        $nombresMes = array(1 => "enero", 2 => "febrero", 3 => "marzo", 4 => "abril", 5 => "mayo", 6 => "junio", 7 => "julio", 8 => "agosto", 9 => "septiembre", 10 => "octubre", 11 => "noviembre", 12 => "diciembre");

        $inicioMes = new DateTime(sprintf("%04d-%02d-01", $anio, $mes));
        $finMes = clone $inicioMes;
        $finMes->modify("last day of this month");
        $grid = $this->calExtremosSemana($inicioMes, $finMes);
        $idRegion = $this->calRegionFiltro($idRegion);
        $armado = $this->calArmarRejilla($grid["ini"], $grid["fin"], $idRegion, $mes, "", "");

        $prev = clone $inicioMes;
        $prev->modify("-1 month");
        $next = clone $inicioMes;
        $next->modify("+1 month");

        $esMesHoy = ($anio == $lim["maxAnio"] && $mes == $lim["maxMes"]);
        $puedePrev = ($anio > $lim["minAnio"] || ($anio == $lim["minAnio"] && $mes > $lim["minMes"]));
        /* La flecha derecha sigue a meses futuros; el modal se queda en el mes actual. */
        $puedeNext = ($anio < $lim["topeNavAnio"] || ($anio == $lim["topeNavAnio"] && $mes < $lim["topeNavMes"]));

        return array_merge($armado, array(
            "anio" => $anio,
            "mes" => $mes,
            "titulo" => $nombresMes[$mes]." de ".$anio,
            "nombresMes" => $nombresMes,
            "prevAnio" => (int) $prev->format("Y"),
            "prevMes" => (int) $prev->format("n"),
            "nextAnio" => (int) $next->format("Y"),
            "nextMes" => (int) $next->format("n"),
            "idRegion" => $idRegion,
            "esMesHoy" => $esMesHoy,
            "puedePrev" => $puedePrev,
            "puedeNext" => $puedeNext,
            "minAnio" => $lim["minAnio"],
            "minMes" => $lim["minMes"],
            "maxAnio" => $lim["maxAnio"],
            "maxMes" => $lim["maxMes"]
        ));
    }

    /* Recorta anio/mes a [T1 = ene 2025, dic 2035].
       maxAnio/maxMes = mes de hoy (modal). La flecha > puede ir mas alla. */
    private function calLimitarMes($anio, $mes)
    {
        $minAnio = (int) substr(TemporadaController::FECHA_INICIO_T1, 0, 4);
        $minMes = (int) substr(TemporadaController::FECHA_INICIO_T1, 5, 2);
        $maxAnio = (int) date("Y");
        $maxMes = (int) date("n");
        $topeNavAnio = 2035;
        $topeNavMes = 12;
        if ($mes < 1 || $mes > 12 || $anio < $minAnio)
        {
            $anio = $minAnio;
            $mes = $minMes;
        }
        elseif ($anio > $topeNavAnio || ($anio == $topeNavAnio && $mes > $topeNavMes))
        {
            $anio = $topeNavAnio;
            $mes = $topeNavMes;
        }
        elseif ($anio == $minAnio && $mes < $minMes)
        {
            $mes = $minMes;
        }

        return array(
            "anio" => $anio,
            "mes" => $mes,
            "minAnio" => $minAnio,
            "minMes" => $minMes,
            "maxAnio" => $maxAnio,
            "maxMes" => $maxMes,
            "topeNavAnio" => $topeNavAnio,
            "topeNavMes" => $topeNavMes
        );
    }

    /* Lunes del inicio y domingo del fin (rejilla completa). */
    private function calExtremosSemana($inicio, $fin)
    {
        $gridIni = clone $inicio;
        $dowIni = (int) $gridIni->format("N");
        if ($dowIni > 1)
        {
            $gridIni->modify("-".($dowIni - 1)." days");
        }
        $gridFin = clone $fin;
        $dowFin = (int) $gridFin->format("N");
        if ($dowFin < 7)
        {
            $gridFin->modify("+".(7 - $dowFin)." days");
        }

        return array("ini" => $gridIni, "fin" => $gridFin);
    }

    /* Solo ids reales de region; el resto = sin filtro. */
    private function calRegionFiltro($idRegion)
    {
        $idRegion = (int) $idRegion;
        $paleta = (new RegionController())->ctrPaletaRegiones();
        if (isset($paleta[$idRegion]))
        {
            return $idRegion;
        }

        return 0;
    }

    /* Semanas + barras. $mesFiltro 0 = rango libre (vista T1). */
    private function calArmarRejilla($gridIni, $gridFin, $idRegion, $mesFiltro, $rangoIni, $rangoFin)
    {
        $filas = TorneoModel::mdlSacarTorneosEnRango($gridIni->format("Y-m-d"), $gridFin->format("Y-m-d"), $idRegion);

        $regiones = new RegionController();
        $eventos = array();
        foreach ($filas as $fila)
        {
            $color = $regiones->ctrColorRegion($fila["id_region"]);
            $eventos[] = array(
                "id" => (int) $fila["id_torneo"],
                "nombre" => $fila["nombre"],
                "ini" => substr($fila["fecha_inicio"], 0, 10),
                "fin" => substr($fila["fecha_fin"], 0, 10),
                "id_region" => (int) $fila["id_region"],
                "localidad" => $fila["localidad"],
                "fondo" => $color["fondo"],
                "tinta" => $color["tinta"]
            );
        }

        $hoy = date("Y-m-d");
        $semanas = array();
        $cursor = clone $gridIni;
        while ($cursor <= $gridFin)
        {
            $weekStart = clone $cursor;
            $weekEnd = clone $cursor;
            $weekEnd->modify("+6 days");
            $dias = array();
            $diaPtr = clone $weekStart;
            for ($i = 0; $i < 7; $i++)
            {
                $ymd = $diaPtr->format("Y-m-d");
                if ($mesFiltro > 0)
                {
                    $enRango = ((int) $diaPtr->format("n") == $mesFiltro);
                }
                else
                {
                    $enRango = ($ymd >= $rangoIni && $ymd <= $rangoFin);
                }
                $dias[] = array(
                    "num" => (int) $diaPtr->format("j"),
                    "ymd" => $ymd,
                    "enMes" => $enRango,
                    "esHoy" => ($ymd == $hoy),
                    "finde" => ($i >= 5)
                );
                $diaPtr->modify("+1 day");
            }

            $ws = $weekStart->format("Y-m-d");
            $we = $weekEnd->format("Y-m-d");
            $calles = array();
            foreach ($eventos as $ev)
            {
                if ($ev["fin"] < $ws || $ev["ini"] > $we)
                {
                    continue;
                }
                $clipIni = ($ev["ini"] > $ws) ? $ev["ini"] : $ws;
                $clipFin = ($ev["fin"] < $we) ? $ev["fin"] : $we;
                $colA = $this->calDiasEntre($ws, $clipIni) + 1;
                $colB = $this->calDiasEntre($ws, $clipFin) + 2;
                $puesto = false;
                foreach ($calles as $k => $calle)
                {
                    if ($this->calCabeEnCalle($calle, $colA, $colB))
                    {
                        $calles[$k][] = array("ev" => $ev, "colA" => $colA, "colB" => $colB);
                        $puesto = true;
                        break;
                    }
                }
                if (!$puesto)
                {
                    $calles[] = array(array("ev" => $ev, "colA" => $colA, "colB" => $colB));
                }
            }

            $semanas[] = array("dias" => $dias, "calles" => $calles);
            $cursor->modify("+7 days");
        }

        return array("semanas" => $semanas);
    }

    /* Dias enteros entre dos Y-m-d (a <= b). */
    private function calDiasEntre($a, $b)
    {
        $da = new DateTime($a);
        $db = new DateTime($b);

        return (int) $da->diff($db)->format("%a");
    }

    /* True si [colA, colB) no pisa nada de esa calle. */
    private function calCabeEnCalle($calle, $colA, $colB)
    {
        foreach ($calle as $trozo)
        {
            if (!($colB <= $trozo["colA"] || $colA >= $trozo["colB"]))
            {
                return false;
            }
        }

        return true;
    }

    /* ============================================================
       PERMISO DEL CUADRO (REPORTAR / JUGAR / EDITAR / BORRAR)
       Logueado y: nick admin, creador (id_usuario del torneo)
       u organizador en torneo_organizador.
       ============================================================ */
    public static function ctrPuedeGestionarCuadro($idTorneo)
    {
        if (!isset($_SESSION["id"]))
        {
            return false;
        }

        $idTorneo = (int) $idTorneo;
        $idSesion = (int) $_SESSION["id"];
        if ($idTorneo <= 0 || $idSesion <= 0)
        {
            return false;
        }

        /* Admin del sitio: mismos botones que creador y organizador. */
        if (isset($_SESSION["usuario"]) && (string) $_SESSION["usuario"] === "admin")
        {
            return true;
        }

        $torneo = TorneoModel::mdlSacarTorneo("torneo", "id_torneo", $idTorneo);
        if (!$torneo)
        {
            return false;
        }

        /* Creador: el jugador ligado al alta del torneo en admin. */
        if ((int) $torneo["id_usuario"] === $idSesion)
        {
            return true;
        }

        /* Organizador: fila en torneo_organizador (varios torneos, un jugador). */
        return UsuariosModel::mdlEsOrganizadorTorneo($idSesion, $idTorneo);
    }

    /* Nick admin de la sesion (panel y web publica). */
    public static function ctrEsAdminSesion()
    {
        return isset($_SESSION["usuario"]) && (string) $_SESSION["usuario"] === "admin";
    }

    /* Creador o admin: rol de organizador y (si no ha empezado) baja de inscritos. */
    public static function ctrPuedeGestionarAsistentes($idTorneo)
    {
        return self::ctrEsCreadorTorneo($idTorneo) || self::ctrEsAdminSesion();
    }

    /* estado = 1: ya hay campeon (Grand Final o reset). */
    public static function ctrTorneoEstaCerrado($idTorneo)
    {
        $torneo = TorneoModel::mdlSacarTorneo("torneo", "id_torneo", (int) $idTorneo);
        return $torneo && !empty($torneo["estado"]);
    }

    /* ============================================================
       MIS TORNEOS
       Los que el logueado dio de alta (id_usuario).
       ============================================================ */
    public function ctrSacarMisTorneos($idUsuario)
    {
        return TorneoModel::mdlSacarTorneosDeCreador($idUsuario);
    }

    /* ============================================================
       HACER / QUITAR ORGANIZADOR
       Creador del torneo o admin. El rol va en torneo_organizador.
       ============================================================ */
    public function ctrCambiarOrganizador($idTorneo, $idJugador, $accion)
    {
        $idTorneo = (int) $idTorneo;
        $idJugador = (int) $idJugador;
        if (!self::ctrPuedeGestionarAsistentes($idTorneo))
        {
            return "sin permiso";
        }

        $torneo = $this->ctrSacarTorneo($idTorneo);
        if (!$torneo || !empty($torneo["estado"]))
        {
            return "cerrado";
        }
        if ($this->ctrEsNpc($idJugador))
        {
            return "npc";
        }
        /* El que dio de alta el torneo ya reporta: no se le da el rol. */
        if ((int) $torneo["id_usuario"] === $idJugador)
        {
            return "creador";
        }

        $inscrito = TorneoModel::mdlSacarSeedJugador("torneo_jugador", $idJugador, $idTorneo);
        if (!$inscrito)
        {
            return "no inscrito";
        }

        $jugador = UsuariosModel::mdlSacarUsu("jugador", $idJugador);
        if (!$jugador)
        {
            return "error";
        }
        /* El admin ya puede gestionar el cuadro: no necesita el rol. */
        if ((string) $jugador["usuario"] === "admin")
        {
            return "admin";
        }

        if ($accion == "quitar")
        {
            UsuariosModel::mdlQuitarOrganizador($idJugador, $idTorneo);
            return "ok";
        }

        if ($accion == "hacer")
        {
            UsuariosModel::mdlPonerOrganizador($idJugador, $idTorneo);
            return "ok";
        }

        return "error";
    }

    /* ============================================================
       BORRAR JUGADOR DE LOS ASISTENTES
       Creador, o admin si el torneo aun no ha empezado.
       Si el cuadro ya tiene partidas, no se toca.
       Si organizaba este torneo, tambien se le quita el rol.
       ============================================================ */
    public function ctrQuitarJugadorDelTorneo($idTorneo, $idJugador)
    {
        $idTorneo = (int) $idTorneo;
        $idJugador = (int) $idJugador;
        if ($idJugador <= 0 || !self::ctrPuedeGestionarAsistentes($idTorneo))
        {
            return "sin permiso";
        }

        $torneo = $this->ctrSacarTorneo($idTorneo);
        if (!$torneo || !empty($torneo["estado"]))
        {
            return "cerrado";
        }
        /* Admin (si no es el creador): solo en torneos con fecha futura. */
        if (self::ctrEsAdminSesion() && !self::ctrEsCreadorTorneo($idTorneo) && !$this->ctrTorneoSinIniciar($torneo))
        {
            return "iniciado";
        }
        if ($this->ctrEsNpc($idJugador))
        {
            return "npc";
        }
        if (TorneoModel::mdlHayPartidasTorneo($idTorneo))
        {
            return "con partidas";
        }

        $inscrito = TorneoModel::mdlSacarSeedJugador("torneo_jugador", $idJugador, $idTorneo);
        if (!$inscrito)
        {
            return "no inscrito";
        }

        UsuariosModel::mdlQuitarOrganizador($idJugador, $idTorneo);
        TorneoModel::mdlQuitarJugadorDeTorneo($idTorneo, $idJugador);
        $this->ctrRehacerSeedPorPuntos($idTorneo);

        return "ok";
    }

    /* ============================================================
       DESAPUNTARSE (solo el logueado, y solo a si mismo)
       En Asistentes. No gestiona a otros jugadores.
       Solo si el torneo aun no ha empezado y no hay partidas.
       ============================================================ */
    public function ctrDesapuntarseLogueado($idTorneo)
    {
        if (!isset($_SESSION["id"]))
        {
            return "login";
        }
        $idTorneo = (int) $idTorneo;
        $idJugador = (int) $_SESSION["id"];
        if ($idTorneo < 1 || $idJugador < 1)
        {
            return "error";
        }
        if ($this->ctrEsNpc($idJugador))
        {
            return "npc";
        }

        $torneo = $this->ctrSacarTorneo($idTorneo);
        if (!$torneo || !empty($torneo["estado"]))
        {
            return "cerrado";
        }
        if (!$this->ctrTorneoSinIniciar($torneo) || TorneoModel::mdlHayPartidasTorneo($idTorneo))
        {
            return "iniciado";
        }

        $inscrito = TorneoModel::mdlSacarSeedJugador("torneo_jugador", $idJugador, $idTorneo);
        if (!$inscrito)
        {
            return "no inscrito";
        }

        UsuariosModel::mdlQuitarOrganizador($idJugador, $idTorneo);
        TorneoModel::mdlQuitarJugadorDeTorneo($idTorneo, $idJugador);
        $this->ctrRehacerSeedPorPuntos($idTorneo);

        return "ok";
    }

    public static function ctrEsCreadorTorneo($idTorneo)
    {
        if (!isset($_SESSION["id"]))
        {
            return false;
        }
        $torneo = TorneoModel::mdlSacarTorneo("torneo", "id_torneo", (int) $idTorneo);
        if (!$torneo)
        {
            return false;
        }

        return ((int) $torneo["id_usuario"] === (int) $_SESSION["id"]);
    }

    /* ============================================================
       CREAR / EDITAR TORNEO DESDE MIS TORNEOS
       Inicio: desde manana (hoy y dias pasados no). Sin tope futuro.
       Fin: el mismo instante que el inicio o mas adelante.
       ============================================================ */
    public function ctrCrearTorneoLogueado()
    {
        if ($_SERVER["REQUEST_METHOD"] != "POST" || !isset($_POST["mt_guardar_torneo"]))
        {
            return "";
        }
        if (!isset($_SESSION["id"]))
        {
            return "Debes iniciar sesión.";
        }

        $idEdit = isset($_POST["id"]) ? (int) $_POST["id"] : 0;
        $nombre = isset($_POST["nombre"]) ? trim((string) $_POST["nombre"]) : "";
        $descripcion = isset($_POST["descripcion"]) ? trim((string) $_POST["descripcion"]) : "";
        $fechaInicio = isset($_POST["fecha_inicio"]) ? trim((string) $_POST["fecha_inicio"]) : "";
        $fechaFin = isset($_POST["fecha_fin"]) ? trim((string) $_POST["fecha_fin"]) : "";
        $maxEntrant = isset($_POST["max_entrant"]) ? (int) $_POST["max_entrant"] : 0;
        $idRegion = isset($_POST["id_region"]) ? (int) $_POST["id_region"] : 0;
        /* Acepta 5,00 o 5.00. Cuota de inscripcion entre 5 y 20 euros. */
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
        $diaInicio = date("Y-m-d", $marcaInicio);
        $hoy = date("Y-m-d");

        /* Alta y edicion: el inicio no puede ser hoy ni un dia pasado.
           Hoy el torneo ya habria arrancado sin poder apuntarse. */
        if ($diaInicio <= $hoy)
        {
            return "La fecha de inicio debe ser posterior a hoy.";
        }
        /* El fin no puede ser anterior al inicio: no se acaba antes de empezar.
           Puede ser el mismo instante o mas adelante. */
        if ($marcaFin < $marcaInicio)
        {
            return "La fecha de fin no puede ser anterior al inicio.";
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
        $idUsuario = (int) $_SESSION["id"];
        /* Sin archivo: $img queda vacio. En alta = default; en edicion = se conserva. */
        $errorImg = "";
        $archivoImg = isset($_FILES["img"]) ? $_FILES["img"] : null;
        $img = TorneoModel::mdlGuardarImgTorneo($archivoImg, $errorImg);
        if ($errorImg !== "")
        {
            return $errorImg;
        }

        if ($idEdit > 0)
        {
            if (!self::ctrEsCreadorTorneo($idEdit))
            {
                return "No puedes editar este torneo.";
            }
            $ok = TorneoModel::mdlActualizarTorneo($idEdit, $nombre, $descripcion, $inicioSql, $finSql, $maxEntrant, $idRegion, $img, $precio);
            if (!$ok)
            {
                return "No se han podido guardar los cambios.";
            }
            Funciones::avisoOk("Se ha editado el torneo.", "editar");
            header("Location: ".Ruta::abs(Ruta::url("mis-torneos")));
            exit;
        }

        $idRanking = TorneoModel::mdlPrimerIdRanking();
        $ok = TorneoModel::mdlCrearTorneo($nombre, $descripcion, $inicioSql, $finSql, $maxEntrant, $idRegion, $idUsuario, $idRanking, $img, $precio);
        if (!$ok)
        {
            return "No se ha podido crear el torneo.";
        }

        Funciones::avisoOk("Se ha creado el torneo.", "crear");
        header("Location: ".Ruta::abs(Ruta::url("mis-torneos")));
        exit;
    }

    /* ============================================================
       ¿SE PUEDE BORRAR ESTE TORNEO AHORA?
       Temporada actual: solo si no ha empezado y no hay inscritos.
       ============================================================ */
    public function ctrPuedeBorrarTorneo($torneo)
    {
        if (!$torneo)
        {
            return array("ok" => false, "motivo" => "No se ha encontrado el torneo.");
        }
        $inscritos = TorneoModel::mdlContarInscritos((int) $torneo["id_torneo"]);
        $tempCtrl = new TemporadaController();
        $actual = $tempCtrl->ctrTemporadaActual();

        return TorneoModel::mdlPuedeBorrarTorneo(
            $torneo,
            $inscritos,
            $tempCtrl->ctrFechaInicioTemporada($actual),
            $tempCtrl->ctrFechaFinTemporada($actual)
        );
    }

    /* Lineas del modal de Mis torneos: que se pierde al borrar. */
    public function ctrLineasAvisoBorrarTorneo($torneo)
    {
        $id = (int) $torneo["id_torneo"];
        $nombre = (string) $torneo["nombre"];
        $inscritos = TorneoModel::mdlContarInscritos($id);
        $partidas = TorneoModel::mdlContarPartidasTorneo($id);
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

        return $lineas;
    }

    /* ============================================================
       BORRAR TORNEO DESDE MIS TORNEOS
       Solo el creador. Misma regla de temporada que el panel.
       ============================================================ */
    public function ctrBorrarTorneoLogueado()
    {
        if ($_SERVER["REQUEST_METHOD"] != "POST" || !isset($_POST["mt_borrar_torneo"]))
        {
            return;
        }
        $id = isset($_POST["id"]) ? (int) $_POST["id"] : 0;
        if ($id <= 0 || !self::ctrEsCreadorTorneo($id))
        {
            header("Location: ".Ruta::abs(Ruta::url("mis-torneos")));
            exit;
        }
        $torneo = $this->ctrSacarTorneo($id);
        $puede = $this->ctrPuedeBorrarTorneo($torneo);
        if (!$puede["ok"])
        {
            Funciones::avisoOk($puede["motivo"], "borrar");
            header("Location: ".Ruta::abs(Ruta::url("mis-torneos")));
            exit;
        }
        TorneoModel::mdlBorrarTorneo($id);
        Funciones::avisoOk("Se ha borrado el torneo.", "borrar");
        header("Location: ".Ruta::abs(Ruta::url("mis-torneos")));
        exit;
    }

}