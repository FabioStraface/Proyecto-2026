<?php
  
class PartidasController{

    /* Recuerdo games y W-L por jugador+set para no repetir SQL en el cuadro */
    private $cacheGamesJugador = array();
    private $cacheRecordSets = array();

    /* ============================================================
       CREAR PARTIDA PRELIMINAR
       Si todavía no hay ninguna fila para esa ronda + pool,
       inserto el combate vacío para que exista en el cuadro.
       ============================================================ */
    public function ctrCrearPartidaPreliminar($jugador1, $jugador2, $idTorneo, $ronda, $pools)
    {
        $tabla = "partidas";

        $datos = array("jugador1" => $jugador1,
                        "jugador2" => $jugador2,
                        "id_Torneo" => $idTorneo,
                        "pools" => (int) $pools,
                        "ronda" => $ronda);

        $partida = PartidasModel::mdlSacarPartida($tabla, $datos);

        if (!$partida) 
        {
            $respuesta = PartidasModel::mdlIngresarPartidaPreliminar($tabla, $datos);
        }
    }

    /* ============================================================
       COMPROBAR SI EL SET YA ESTÁ REPORTADO
       Si hay filas con game, devuelvo el ganador de la primera.
       Si solo existe el preliminar (ganador NULL) o no hay nada,
       devuelvo null y el cuadro enseña el formulario.
       ============================================================ */
    public function ctrBuscarSiEstasReportado($idTorneo, $ronda, $pools)
    {
        $tabla = "partidas";

        $datos = array("id_Torneo" => $idTorneo,
                        "pools" => (int) $pools,
                        "ronda" => $ronda);

        $games = PartidasModel::mdlSacarPartidasConGames($tabla, $datos);

        if (!$games) 
        {
            return null;
        }

        return $games[0]['ganador'];

    }

    /* ============================================================
       ICONO DEL PERSONAJE
       Sale del roster de la BD (emoji). Misma fuente que el picker JS.
       ============================================================ */
    public function ctrIconoPersonaje($idPersonaje)
    {
        $roster = PersonajeController::ctrSacarRoster();
        $id = (int) $idPersonaje;
        if (isset($roster[$id]['emoji'])) 
        {
            return $roster[$id]['emoji'];
        }

        return "❔";
    }

    /* ============================================================
       ID DEL PERSONAJE MÁS USADO EN UNA LISTA
       Si hay empate (no hay mayoría), el primero de la lista
       (primer game del enfrentamiento).
       ============================================================ */
    public function ctrIdPersonajeMasUsado($listaIds)
    {
        if (!$listaIds) 
        {
            return "";
        }

        $conteo = array_count_values($listaIds);
        $maximo = max($conteo);
        $elegido = $listaIds[0];
        $empates = 0;

        foreach ($conteo as $id => $veces) 
        {
            if ($veces == $maximo) 
            {
                $empates++;
                if ($empates == 1) 
                {
                    $elegido = $id;
                }
            }
        }

        if ($empates > 1) 
        {
            $elegido = $listaIds[0];
        }

        return $elegido;
    }

    /* ============================================================
       PERSONAJE MÁS USADO EN EL SET (icono para la caja)
       ============================================================ */
    public function ctrPersonajeMasUsado($listaIds)
    {
        $id = $this->ctrIdPersonajeMasUsado($listaIds);
        if ($id === "") 
        {
            return "❔";
        }

        return $this->ctrIconoPersonaje($id);
    }

    /* ============================================================
       PERSONAJE MAS USADO DE CADA JUGADOR EN UN TORNEO
       Recorro los games del evento. Empate: el primero que jugo.
       ============================================================ */
    public function ctrMainsDelTorneo($idTorneo)
    {
        $games = PartidasModel::mdlSacarGamesTorneo("partidas", (int) $idTorneo);
        $idsPorJugador = array();
        foreach ($games as $game)
        {
            $id1 = (int) $game['id_jugador1'];
            $id2 = (int) $game['id_jugador2'];
            $c1 = (int) $game['id_personaje1'];
            $c2 = (int) $game['id_personaje2'];
            if ($id1 > 0 && $c1 > 0)
            {
                if (!isset($idsPorJugador[$id1]))
                {
                    $idsPorJugador[$id1] = array();
                }
                $idsPorJugador[$id1][] = $c1;
            }
            if ($id2 > 0 && $c2 > 0)
            {
                if (!isset($idsPorJugador[$id2]))
                {
                    $idsPorJugador[$id2] = array();
                }
                $idsPorJugador[$id2][] = $c2;
            }
        }

        $mapa = array();
        foreach ($idsPorJugador as $idJ => $lista)
        {
            $mapa[$idJ] = $this->ctrPersonajeMasUsado($lista);
        }

        return $mapa;
    }

    /* ============================================================
       SETS CERRADOS DE UN TORNEO
       Cada set: jugadores, games, ronda, pool y personajes usados.
       Sirve al modal de resultados de la ficha.
       ============================================================ */
    public function ctrSacarSetsCompletosTorneo($idTorneo)
    {
        $games = PartidasModel::mdlSacarGamesTorneo("partidas", (int) $idTorneo);
        $sets = array();
        foreach ($games as $game)
        {
            $grupo = $game['pools']."|".$game['ronda'];
            if (!isset($sets[$grupo]))
            {
                $sets[$grupo] = array(
                    "j1" => (int) $game['id_jugador1'],
                    "j2" => (int) $game['id_jugador2'],
                    "g1" => 0,
                    "g2" => 0,
                    "orden" => (int) $game['id'],
                    "ronda" => $game['ronda'],
                    "pools" => (int) $game['pools'],
                    "chars1" => array(),
                    "chars2" => array()
                );
            }
            $c1 = (int) $game['id_personaje1'];
            $c2 = (int) $game['id_personaje2'];
            if ($c1 > 0)
            {
                $sets[$grupo]['chars1'][] = $c1;
            }
            if ($c2 > 0)
            {
                $sets[$grupo]['chars2'][] = $c2;
            }
            if ((int) $game['ganador'] == $sets[$grupo]['j1'])
            {
                $sets[$grupo]['g1']++;
            }
            elseif ((int) $game['ganador'] == $sets[$grupo]['j2'])
            {
                $sets[$grupo]['g2']++;
            }
        }

        return array_values($sets);
    }

    /* ============================================================
       PUNTOS DE UN GAME (PREMIAR LA SORPRESA)
       Seed bajo = favorito.
       - Si gana el favorito: 2 a 7 pts (cuanto más claro, menos pts).
       - Si pierde el favorito: 20 a 40 pts (cuanto mayor el upset, más pts).
       Esa cifra se suma al ganador y se resta al perdedor al cerrar temporada.
       ============================================================ */
    public function ctrCalcularPuntosGame($idGanador, $idJugador1, $idJugador2, $seed1, $seed2)
    {
        $seed1 = (int) $seed1;
        $seed2 = (int) $seed2;
        $diferencia = abs($seed1 - $seed2);
        if ($diferencia < 1) 
        {
            $diferencia = 1;
        }

        /* Seed del que ha ganado este game */
        if ($idGanador == $idJugador1) 
        {
            $seedGanador = $seed1;
            $seedRival = $seed2;
        }
        else 
        {
            $seedGanador = $seed2;
            $seedRival = $seed1;
        }

        /* Número de seed más bajo = favorito */
        if ($seedGanador < $seedRival) 
        {
            /* Favorito gana: de 7 (casi igualados) a 2 (muy favorito) */
            $menos = (int) floor(($diferencia - 1) / 8);
            $puntos = 7 - min(5, $menos);
        }
        else 
        {
            /* Favorito pierde: de 20 (upset corto) a 40 (upset enorme) */
            $mas = (int) floor(($diferencia - 1) * 20 / 40);
            $puntos = 20 + min(20, $mas);
        }

        return $puntos;
    }

    /* ============================================================
       RESUMEN DEL SET PARA PINTAR EL CUADRO Y EL MODAL
       Devuelve games ganados, ganador, perdedor e iconos.
       ============================================================ */
    public function ctrSacarResumenSet($idTorneo, $ronda, $pools)
    {
        $tabla = "partidas";

        $datos = array("id_Torneo" => $idTorneo,
                        "pools" => (int) $pools,
                        "ronda" => $ronda);

        $games = PartidasModel::mdlSacarPartidasConGames($tabla, $datos);

        if (!$games) 
        {
            return array("reportado" => false);
        }

        $jugador1 = $games[0]['id_jugador1'];
        $jugador2 = $games[0]['id_jugador2'];
        $wins1 = 0;
        $wins2 = 0;
        $chars1 = array();
        $chars2 = array();
        $listaGames = array();

        foreach ($games as $game) 
        {
            if ($game['ganador'] == $jugador1) 
            {
                $wins1++;
                $lado = "p1";
            }
            else 
            {
                $wins2++;
                $lado = "p2";
            }

            $chars1[] = $game['id_personaje1'];
            $chars2[] = $game['id_personaje2'];

            /* Formato simple p1-3-4 para el data-games (sin JSON ni emojis) */
            $listaGames[] = $lado."-".$game['id_personaje1']."-".$game['id_personaje2'];
        }

        if ($wins1 > $wins2) 
        {
            $ganador = $jugador1;
            $perdedor = $jugador2;
        }
        else 
        {
            $ganador = $jugador2;
            $perdedor = $jugador1;
        }

        return array(
            "reportado" => true,
            "id_jugador1" => $jugador1,
            "id_jugador2" => $jugador2,
            "wins1" => $wins1,
            "wins2" => $wins2,
            "ganador" => $ganador,
            "perdedor" => $perdedor,
            "icono1" => $this->ctrPersonajeMasUsado($chars1),
            "icono2" => $this->ctrPersonajeMasUsado($chars2),
            "games_attr" => implode("|", $listaGames)
        );
    }

    /* ============================================================
       RECORD DE SETS HASTA ESTE ENFRENTAMIENTO
       No es el total al acabar el torneo: solo sets que este
       jugador ya habia jugado cuando se reporto este (incluido).
       Primer set = 1-0 / 0-1; el siguiente suma encima de ese.
       ============================================================ */
    public function ctrSacarRecordSets($idJugador, $idTorneo, $ronda, $pools)
    {
        $clave = $idJugador."-".$idTorneo."-".$pools."-".$ronda;

        if (isset($this->cacheRecordSets[$clave])) 
        {
            return $this->cacheRecordSets[$clave];
        }

        /* Games del jugador: los cacheo porque el cuadro pregunta muchos sets */
        $claveGames = $idJugador."-".$idTorneo;
        if (!isset($this->cacheGamesJugador[$claveGames])) 
        {
            $this->cacheGamesJugador[$claveGames] = PartidasModel::mdlSacarGamesJugadorTorneo("partidas", $idJugador, $idTorneo);
        }
        $games = $this->cacheGamesJugador[$claveGames];

        /* Agrupo games por set y guardo el id mas bajo (cuando se reporto) */
        $sets = array();
        foreach ($games as $game) 
        {
            $grupo = $game['pools']."|".$game['ronda'];

            if (!isset($sets[$grupo])) 
            {
                $sets[$grupo] = array(
                    "ganados" => 0,
                    "perdidos" => 0,
                    "orden" => (int) $game['id']
                );
            }

            if ((int) $game['id'] < $sets[$grupo]['orden']) 
            {
                $sets[$grupo]['orden'] = (int) $game['id'];
            }

            if ($game['ganador'] == $idJugador) 
            {
                $sets[$grupo]['ganados']++;
            }
            else 
            {
                $sets[$grupo]['perdidos']++;
            }
        }

        /* Tope: este enfrentamiento. Lo que se reporto despues no cuenta */
        $grupoActual = ((int) $pools)."|".$ronda;
        $tope = isset($sets[$grupoActual]) ? $sets[$grupoActual]['orden'] : 0;

        $setsGanados = 0;
        $setsPerdidos = 0;
        foreach ($sets as $set) 
        {
            if ($tope > 0 && $set['orden'] > $tope) 
            {
                continue;
            }

            if ($set['ganados'] > $set['perdidos']) 
            {
                $setsGanados++;
            }
            elseif ($set['ganados'] < $set['perdidos']) 
            {
                $setsPerdidos++;
            }
        }

        $texto = $setsGanados." - ".$setsPerdidos;
        $this->cacheRecordSets[$clave] = $texto;

        return $texto;
    }

    /* ============================================================
       CARGAR UN SLOT PARA AVANZAR EN EL CUADRO
       Si el set origen ya está reportado, saco ganador o perdedor
       (según $campo) con nombre y seed. Si no, el slot queda vacío
       y la caja enseña el texto de espera.
       ============================================================ */
    public function ctrCargarSlot($resumen, $campo, $usuario, $torneo, $idTorneo)
    {
        $slot = array("id" => "", "nombre" => "", "seed" => "");

        if (!empty($resumen['reportado']) && !empty($resumen[$campo])) 
        {
            $slot['id'] = $resumen[$campo];
            $jugador = $usuario->ctrSacarUsuario($slot['id']);
            $seed = $torneo->ctrSacarSeedDelJugador($slot['id'], $idTorneo);
            $slot['nombre'] = $jugador['usuario'];
            $slot['seed'] = $seed['seed'];
        }

        return $slot;
    }

    /* ============================================================
       PERSONAJE A PRESELECCIONAR EN EL SIGUIENTE REPORTE
       Cojo el último enfrentamiento reportado de este jugador
       (no el último game suelto). En ese set uso el personaje
       más jugado; si hay empate, el del primer game.
       ============================================================ */
    public function ctrSacarUltimoPersonaje($idJugador, $idTorneo)
    {
        $tabla = "partidas";
        $ultimoGame = PartidasModel::mdlSacarUltimoGameJugador($tabla, $idJugador, $idTorneo);

        if (!$ultimoGame) 
        {
            return "";
        }

        /* Todo el set de ese último combate (misma ronda + pool) */
        $datosSet = array(
            "id_Torneo" => $idTorneo,
            "ronda" => $ultimoGame['ronda'],
            "pools" => $ultimoGame['pools']
        );
        $games = PartidasModel::mdlSacarPartidasConGames($tabla, $datosSet);

        if (!$games) 
        {
            return "";
        }

        $listaIds = array();
        foreach ($games as $game) 
        {
            if ($game['id_jugador1'] == $idJugador) 
            {
                $listaIds[] = $game['id_personaje1'];
            }
            else 
            {
                $listaIds[] = $game['id_personaje2'];
            }
        }

        return $this->ctrIdPersonajeMasUsado($listaIds);
    }

    /* ============================================================
       REPORTAR EL ENFRENTAMIENTO
       Lee el POST del formulario (quién ganó cada game y con qué
       personaje), calcula puntos, borra el preliminar e inserta
       solo los games que se han jugado.
       ============================================================ */
    public function ctrReportar($jugador1, $jugador2, $idTorneo, $ronda, $pools)
    {
        /* Sin creador/organizador no se guarda el set. */
        if (!TorneoController::ctrPuedeGestionarCuadro($idTorneo))
        {
            return "sin permiso";
        }

        $tabla = "partidas";

        $partida = array("jugador1" => $jugador1,
                        "jugador2" => $jugador2,
                        "id_Torneo" => $idTorneo,
                        "pools" => (int) $pools,
                        "ronda" => $ronda);

        /* Si este set ya tiene games: o es una edicion, o no se toca. */
        $yaReportado = PartidasModel::mdlSacarPartidasConGames($tabla, $partida);
        if ($yaReportado)
        {
            if (!empty($_POST["editar_set"]))
            {
                return $this->ctrEditarSetCuadro($jugador1, $jugador2, $idTorneo, $ronda, $pools);
            }
            return "ya reportado";
        }

        if (isset($_POST['game1']))
        {
            $seed1 = isset($_POST['seed1']) ? (int) $_POST['seed1'] : 0;
            $seed2 = isset($_POST['seed2']) ? (int) $_POST['seed2'] : 0;
            $datos = array();
            for ($i = 1; $i <= 5; $i++) 
            {
                if (!isset($_POST['game'.$i])) 
                {
                    break;
                }
                $datos['game'.$i] = $_POST['game'.$i];
                $datos['game'.$i.'_p1_char'] = (int) $_POST['game'.$i.'_p1_char'];
                $datos['game'.$i.'_p2_char'] = (int) $_POST['game'.$i.'_p2_char'];
            }

            return $this->ctrGrabarGamesSet($jugador1, $jugador2, $idTorneo, $ronda, $pools, $datos, $seed1, $seed2);
        }

        return "no entra";
    }

    /* ============================================================
       GRABAR GAMES (REPORTE MANUAL O BOTON JUGAR)
       Calcula puntos, inserta filas y resuelve H/X si toca.
       ============================================================ */
    public function ctrGrabarGamesSet($jugador1, $jugador2, $idTorneo, $ronda, $pools, $datos, $seed1, $seed2)
    {
        $tabla = "partidas";
        $partida = array("jugador1" => $jugador1,
                        "jugador2" => $jugador2,
                        "id_Torneo" => $idTorneo,
                        "pools" => (int) $pools,
                        "ronda" => $ronda);

        $torneoNpc = new TorneoController();
        for ($i = 1; $i <= 5; $i++) 
        {
            if (!isset($datos['game'.$i])) 
            {
                break;
            }

            $idGanadorGame = ($datos['game'.$i] == "p1") ? $jugador1 : $jugador2;
            $puntos = $this->ctrCalcularPuntosGame($idGanadorGame, $jugador1, $jugador2, $seed1, $seed2);
            $idPerdedorGame = ($idGanadorGame == $jugador1) ? $jugador2 : $jugador1;
            $ganaNpc = $torneoNpc->ctrEsNpc($idGanadorGame);

            /* La puntuacion del jugador es fija durante la temporada.
               Aqui solo guardo el delta del game: al cerrar el ciclo
               se publica el ranking y se actualiza jugador.puntuacion.
               Si gana un NPC, dejo 20-40 para restarselos al humano. */
            if ($ganaNpc) 
            {
                $puntos = 0;
                if (!$torneoNpc->ctrEsNpc($idPerdedorGame)) 
                {
                    $puntos = rand(20, 40);
                }
            }

            $datos['puntos_game'.$i] = $puntos;
        }

        $respuesta = PartidasModel::mdlIngresarPartida($tabla, $datos, $partida);
        if ($respuesta && (int) $pools === 0)
        {
            /* Si el torneo ya esta cerrado, no reabro H/X ni creo el reset. */
            if (!TorneoController::ctrTorneoEstaCerrado($idTorneo))
            {
                $this->ctrResolverFinalTorneo($idTorneo, $ronda, $jugador1, $jugador2);
            }
        }

        return $respuesta;
    }

    /* ============================================================
       GRAND FINAL Y RESET
       - Si gana el de G en H: el torneo termina (estado = true).
       - Si gana el de W en H: se crea el set X (Grand final reset).
       - Si se reporta X: el ganador es campeon y se cierra el torneo.
       ============================================================ */
    public function ctrResolverFinalTorneo($idTorneo, $ronda, $jugador1, $jugador2)
    {
        if ($ronda == "X") 
        {
            TorneoModel::mdlCerrarTorneo("torneo", $idTorneo);
            $this->ctrAvisoTorneoFinalizado($idTorneo, "X");
            return;
        }

        if ($ronda != "H") 
        {
            return;
        }

        $resumenH = $this->ctrSacarResumenSet($idTorneo, "H", 0);
        $resumenG = $this->ctrSacarResumenSet($idTorneo, "G", 0);

        if (empty($resumenH['reportado']) || empty($resumenG['ganador'])) 
        {
            return;
        }

        /* El de winners (G) gano la Grand Final: no hace falta reset */
        if ($resumenH['ganador'] == $resumenG['ganador']) 
        {
            TorneoModel::mdlCerrarTorneo("torneo", $idTorneo);
            $this->ctrAvisoTorneoFinalizado($idTorneo, "H");
            return;
        }

        /* Gano el que venia de losers (W): mismo vs mismo en X */
        $this->ctrCrearPartidaPreliminar($jugador1, $jugador2, $idTorneo, "X", 0);
    }

    /* ============================================================
       AVISO AL CERRAR POR GRAND FINAL / RESET
       Se guarda en sesion y el modal lo pinta una sola vez
       al recargar el cuadro (no sale si cierras a mano en admin).
       ============================================================ */
    public function ctrAvisoTorneoFinalizado($idTorneo, $ronda)
    {
        $torneo = TorneoModel::mdlSacarTorneo("torneo", "id_torneo", (int) $idTorneo);
        $nombre = ($torneo && !empty($torneo["nombre"])) ? (string) $torneo["nombre"] : "el torneo";
        $letra = ($ronda == "X") ? "X" : "H";
        $resumen = $this->ctrSacarResumenSet($idTorneo, $letra, 0);
        $nick = "";
        if (!empty($resumen["ganador"]))
        {
            $jug = UsuariosModel::mdlSacarUsu("jugador", (int) $resumen["ganador"]);
            if ($jug && !empty($jug["usuario"]))
            {
                $nick = (string) $jug["usuario"];
            }
        }

        $_SESSION["aviso_torneo_fin"] = array(
            "nombre" => $nombre,
            "campeon" => $nick,
            "reset" => ($ronda == "X")
        );
    }

    /* ============================================================
       CLASIFICADOS AL TOP 16
       Torneo 32: de cada pool salen E, F, I, J.
       Torneo 64: de cada pool salen M, N, AB, AC.
       El resumen solo enseña el bloque cuando estan los 16.
       ============================================================ */
    public function ctrSacarJugadoresTop16($idTorneo, $torneoCtrl)
    {
        $lista = array();
        $datosTorneo = $torneoCtrl->ctrSacarTorneo($idTorneo);
        $rondasSalida = array("E", "F", "I", "J");
        if (!empty($datosTorneo['max_entrant']) && (int) $datosTorneo['max_entrant'] == 64) 
        {
            $rondasSalida = array("M", "N", "AB", "AC");
        }

        for ($pool = 1; $pool <= 4; $pool++) 
        {
            foreach ($rondasSalida as $ronda) 
            {
                $resumen = $this->ctrSacarResumenSet($idTorneo, $ronda, $pool);

                if (empty($resumen['reportado']) || empty($resumen['ganador'])) 
                {
                    continue;
                }

                $seed = $torneoCtrl->ctrSacarSeedDelJugador($resumen['ganador'], $idTorneo);
                $lista[] = array(
                    "id" => $resumen['ganador'],
                    "seed" => isset($seed['seed']) ? (int) $seed['seed'] : 999
                );
            }
        }

        /* Seed mas baja = mejor (mas puntuacion al inscribir) */
        usort($lista, function($a, $b) {
            if ($a['seed'] == $b['seed']) 
            {
                return 0;
            }
            return ($a['seed'] < $b['seed']) ? -1 : 1;
        });

        return $lista;
    }

    /* ============================================================
       PESO DE UNA RONDA PARA EL RANKING
       Cuanto mas tarde te eliminan, mas alto el numero.
       pools = 0 es el Top 16; el resto son las pools.
       ============================================================ */
    private function ctrPesoRondaStanding($ronda, $pools, $maxEntrant)
    {
        $letra = strtoupper((string) $ronda);
        $pools = (int) $pools;

        if ($pools == 0) 
        {
            $mapa = array(
                "J" => 40, "K" => 40, "L" => 40, "M" => 40,
                "N" => 45, "O" => 45, "P" => 45, "Q" => 45,
                "A" => 50, "B" => 50, "C" => 50, "D" => 50,
                "R" => 55, "S" => 55,
                "T" => 60, "U" => 60,
                "E" => 65, "F" => 65,
                "V" => 70,
                "G" => 75,
                "W" => 85,
                "H" => 95,
                "X" => 100
            );
            return isset($mapa[$letra]) ? $mapa[$letra] : 35;
        }

        if ((int) $maxEntrant == 64) 
        {
            $mapa = array(
                "A" => 10, "B" => 10, "C" => 10, "D" => 10,
                "E" => 10, "F" => 10, "G" => 10, "H" => 10,
                "R" => 12, "S" => 12, "T" => 12, "U" => 12,
                "V" => 14, "W" => 14, "X" => 14, "Y" => 14,
                "I" => 18, "J" => 18, "K" => 18, "L" => 18,
                "Z" => 20, "AA" => 20,
                "M" => 28, "N" => 28, "AB" => 28, "AC" => 28
            );
            return isset($mapa[$letra]) ? $mapa[$letra] : 8;
        }

        $mapa = array(
            "A" => 10, "B" => 10,
            "G" => 12, "H" => 16,
            "C" => 18, "D" => 18,
            "E" => 28, "F" => 28, "I" => 28, "J" => 28
        );
        return isset($mapa[$letra]) ? $mapa[$letra] : 8;
    }

    /* ============================================================
       TABLA DE PUESTOS DE DOBLE ELIMINACION (32 O 64)
       1 primero, 1 segundo, 1 tercero, 1 cuarto,
       2 quintos, 2 septimos, 4 novenos, 4 decimoterceros...
       El tamaño de cada par de bloques se duplica.
       ============================================================ */
    private function ctrTablaPuestosDobleElim($maxEntrant)
    {
        $max = ((int) $maxEntrant == 64) ? 64 : 32;
        $puestos = array(1, 2, 3, 4);
        $tamBloque = 2;
        $marca = 5;
        while (count($puestos) < $max)
        {
            for ($i = 0; $i < $tamBloque && count($puestos) < $max; $i++)
            {
                $puestos[] = $marca;
            }
            $marca2 = $marca + $tamBloque;
            for ($i = 0; $i < $tamBloque && count($puestos) < $max; $i++)
            {
                $puestos[] = $marca2;
            }
            $marca = $marca2 + $tamBloque;
            $tamBloque = $tamBloque * 2;
        }

        return $puestos;
    }

    /* ============================================================
       BLOQUES UNICOS DE MEJOR A PEOR
       32: 1,2,3,4,5,7,9,13,17,25
       64: eso mas 33 y 49
       ============================================================ */
    private function ctrBloquesDobleElim($maxEntrant)
    {
        $tabla = $this->ctrTablaPuestosDobleElim($maxEntrant);
        $bloques = array();
        foreach ($tabla as $p)
        {
            if (!in_array($p, $bloques))
            {
                $bloques[] = $p;
            }
        }

        return $bloques;
    }

    /* ============================================================
       INDICE DEL BLOQUE (0 = campeon)
       Sirve para contar cuantos bloques se han superado o bajado.
       ============================================================ */
    private function ctrIndiceBloque($puesto, $maxEntrant)
    {
        $bloques = $this->ctrBloquesDobleElim($maxEntrant);
        foreach ($bloques as $i => $p)
        {
            if ((int) $p == (int) $puesto)
            {
                return (int) $i;
            }
        }

        return 0;
    }

    /* ============================================================
       BLOQUES DE UPSET ENTRE DOS SEEDS
       Solo si gana el peor seed. Seed 3 gana al 1 = 2 bloques.
       ============================================================ */
    public function ctrBloquesUpset($seedGanador, $seedPerdedor, $maxEntrant)
    {
        $seedG = (int) $seedGanador;
        $seedP = (int) $seedPerdedor;
        if ($seedG < 1 || $seedP < 1 || $seedG <= $seedP)
        {
            return 0;
        }

        $tabla = $this->ctrTablaPuestosDobleElim($maxEntrant);
        $espG = $seedG;
        $espP = $seedP;
        if ($seedG <= count($tabla))
        {
            $espG = (int) $tabla[$seedG - 1];
        }
        if ($seedP <= count($tabla))
        {
            $espP = (int) $tabla[$seedP - 1];
        }
        $delta = $this->ctrIndiceBloque($espG, $maxEntrant) - $this->ctrIndiceBloque($espP, $maxEntrant);

        return ($delta > 0) ? $delta : 0;
    }

    /* ============================================================
       STANDING DE PARTICIPANTES
       Ranking = resultado del cuadro (mas lejos = mejor puesto).
       "pierde con" = cada rival que te gano un set, en orden.
       Si el mismo te gano dos veces, el nick sale dos veces.
       Los NPC no salen en la lista, pero su nick si en "pierde con".
       ============================================================ */
    public function ctrSacarStandingParticipantes($idTorneo, $inscritos)
    {
        $datosTorneo = TorneoModel::mdlSacarTorneo("torneo", "id_torneo", $idTorneo);
        $maxEntrant = (!empty($datosTorneo['max_entrant'])) ? (int) $datosTorneo['max_entrant'] : 32;

        $nicks = array();
        $standing = array();

        foreach ($inscritos as $fila) 
        {
            $id = (int) $fila['id_jugador'];
            $nicks[$id] = $fila['usuario'];
            $standing[$id] = array(
                "id" => $id,
                "usuario" => $fila['usuario'],
                "img" => isset($fila['img']) ? $fila['img'] : "default.png",
                "id_region" => isset($fila['id_region']) ? (int) $fila['id_region'] : 0,
                "seed" => (int) $fila['seed'],
                /* Lo arrastro; Participantes ordena por esta fecha, Posicionamiento no */
                "fecha_inscripcion" => isset($fila['fecha_inscripcion']) ? $fila['fecha_inscripcion'] : "",
                "wins" => 0,
                "losses" => 0,
                "lostTo" => array(),
                "pesoMax" => 0,
                "pesoElim" => 0,
                "campeon" => 0
            );
        }

        $games = PartidasModel::mdlSacarGamesTorneo("partidas", $idTorneo);
        $sets = array();

        foreach ($games as $game) 
        {
            $grupo = $game['pools']."|".$game['ronda'];

            if (!isset($sets[$grupo])) 
            {
                $sets[$grupo] = array(
                    "j1" => (int) $game['id_jugador1'],
                    "j2" => (int) $game['id_jugador2'],
                    "g1" => 0,
                    "g2" => 0,
                    "orden" => (int) $game['id'],
                    "ronda" => $game['ronda'],
                    "pools" => (int) $game['pools']
                );
            }

            if ((int) $game['ganador'] == $sets[$grupo]['j1']) 
            {
                $sets[$grupo]['g1']++;
            }
            elseif ((int) $game['ganador'] == $sets[$grupo]['j2']) 
            {
                $sets[$grupo]['g2']++;
            }
        }

        /* Orden cronologico: primero las derrotas viejas, luego las nuevas */
        usort($sets, function($a, $b) {
            return ($a['orden'] < $b['orden']) ? -1 : 1;
        });

        foreach ($sets as $set) 
        {
            if ($set['g1'] == $set['g2']) 
            {
                continue;
            }

            $ganador = ($set['g1'] > $set['g2']) ? $set['j1'] : $set['j2'];
            $perdedor = ($ganador == $set['j1']) ? $set['j2'] : $set['j1'];
            $peso = $this->ctrPesoRondaStanding($set['ronda'], $set['pools'], $maxEntrant);

            if (isset($standing[$ganador])) 
            {
                $standing[$ganador]['wins']++;
                if ($peso > $standing[$ganador]['pesoMax']) 
                {
                    $standing[$ganador]['pesoMax'] = $peso;
                }
            }

            if (isset($standing[$perdedor])) 
            {
                $standing[$perdedor]['losses']++;
                $standing[$perdedor]['lostTo'][] = isset($nicks[$ganador]) ? $nicks[$ganador] : "";
                if ($peso > $standing[$perdedor]['pesoElim']) 
                {
                    $standing[$perdedor]['pesoElim'] = $peso;
                }
            }
        }

        /* Campeon: gano el reset X, o gano H si no hubo reset */
        foreach ($sets as $set) 
        {
            if ((int) $set['pools'] != 0) 
            {
                continue;
            }
            $letra = strtoupper((string) $set['ronda']);
            if ($letra != "H" && $letra != "X") 
            {
                continue;
            }
            if ($set['g1'] == $set['g2']) 
            {
                continue;
            }
            $ganador = ($set['g1'] > $set['g2']) ? $set['j1'] : $set['j2'];
            if (isset($standing[$ganador]) && $letra == "X") 
            {
                $standing[$ganador]['campeon'] = 1;
            }
            if (isset($standing[$ganador]) && $letra == "H") 
            {
                $standing[$ganador]['campeon'] = 1;
            }
        }

        /* Si existe X cerrado, el campeon es solo el de X (no el de H) */
        foreach ($sets as $set) 
        {
            if ((int) $set['pools'] == 0 && strtoupper((string) $set['ronda']) == "X" && $set['g1'] != $set['g2']) 
            {
                foreach ($standing as $id => $fila) 
                {
                    $standing[$id]['campeon'] = 0;
                }
                $ganador = ($set['g1'] > $set['g2']) ? $set['j1'] : $set['j2'];
                if (isset($standing[$ganador])) 
                {
                    $standing[$ganador]['campeon'] = 1;
                }
            }
        }

        $lista = array_values($standing);
        usort($lista, function($a, $b) {
            if ($a['campeon'] != $b['campeon']) 
            {
                return ($a['campeon'] > $b['campeon']) ? -1 : 1;
            }

            /* Quien sigue vivo (menos de 2 derrotas) va delante */
            $vivoA = ($a['losses'] < 2) ? 1 : 0;
            $vivoB = ($b['losses'] < 2) ? 1 : 0;
            if ($vivoA != $vivoB) 
            {
                return ($vivoA > $vivoB) ? -1 : 1;
            }

            if ($vivoA == 1) 
            {
                if ($a['pesoMax'] != $b['pesoMax']) 
                {
                    return ($a['pesoMax'] > $b['pesoMax']) ? -1 : 1;
                }
                if ($a['wins'] != $b['wins']) 
                {
                    return ($a['wins'] > $b['wins']) ? -1 : 1;
                }
            }
            else 
            {
                /* Eliminado: mas tarde en el cuadro = mejor puesto */
                if ($a['pesoElim'] != $b['pesoElim']) 
                {
                    return ($a['pesoElim'] > $b['pesoElim']) ? -1 : 1;
                }
                if ($a['wins'] != $b['wins']) 
                {
                    return ($a['wins'] > $b['wins']) ? -1 : 1;
                }
            }

            return ($a['seed'] < $b['seed']) ? -1 : 1;
        });

        /* ============================================================
           PUESTO SMASH (DOBLE ELIMINACION) Y FLECHA VS SEED
           Asigno 1,2,3,4,5,5,7,7,9... sobre el cuadro completo
           (NPC incluidos). La flecha cuenta bloques, no puestos
           sueltos: seed 8 que queda 3 supera 3 bloques (7, 5 y 4).
           ============================================================ */
        $tablaPuestos = $this->ctrTablaPuestosDobleElim($maxEntrant);
        foreach ($lista as $i => $fila)
        {
            $puestoReal = isset($tablaPuestos[$i]) ? (int) $tablaPuestos[$i] : ($i + 1);
            $seedFila = (int) $fila['seed'];
            $esperado = $puestoReal;
            if ($seedFila >= 1 && $seedFila <= count($tablaPuestos))
            {
                $esperado = (int) $tablaPuestos[$seedFila - 1];
            }
            $idxActual = $this->ctrIndiceBloque($puestoReal, $maxEntrant);
            $idxEsperado = $this->ctrIndiceBloque($esperado, $maxEntrant);
            $lista[$i]['puesto'] = $puestoReal;
            $lista[$i]['bloques'] = $idxEsperado - $idxActual;
        }

        /* ============================================================
           QUITAR NPC DEL LISTADO
           Los NPC siguen en las partidas: si un humano pierde un set
           contra uno, "pierde con" enseña ese NPC. Aqui no pintamos
           la fila del NPC en Participantes ni en Posicionamiento.
           ============================================================ */
        $sinNpc = array();
        foreach ($lista as $fila) 
        {
            if (strpos($fila['usuario'], "NPC") === 0) 
            {
                continue;
            }
            $sinNpc[] = $fila;
        }

        return $sinNpc;
    }

    /* ============================================================
       FILA DE STANDING DE UN JUGADOR EN UN TORNEO
       Puesto smash, seed y bloques vs seed para el perfil.
       ============================================================ */
    public function ctrSacarStandingJugador($idTorneo, $idJugador)
    {
        $torneoC = new TorneoController();
        $inscritos = $torneoC->ctrSacarInscritosTorneo($idTorneo);
        $lista = $this->ctrSacarStandingParticipantes($idTorneo, $inscritos);
        $idJugador = (int) $idJugador;
        foreach ($lista as $fila)
        {
            if ((int) $fila['id'] == $idJugador)
            {
                return $fila;
            }
        }

        return null;
    }

    /* ============================================================
       BOTON JUGAR: SIGUIENTE OLA DE ESTA PANTALLA
       $modo = "pool" (solo la pool en la que estas) o "t16".
       Cada pool lleva su propio avance: P1 puede ir en WR1
       y P2 en WSF a la vez. Si esa pool ya esta cerrada, null.
       ============================================================ */
    public function ctrSacarSiguientePasoJugar($idTorneo, $modo, $pool)
    {
        $torneoC = new TorneoController();
        $torneoC->ctrRellenarConNpc($idTorneo);
        $torneo = $torneoC->ctrSacarTorneo($idTorneo);
        if (!$torneo || !empty($torneo['estado'])) 
        {
            return null;
        }

        $olas = $this->ctrOlasJugarSegunPantalla($idTorneo, $torneo, $modo, $pool);
        if (!$olas) 
        {
            return null;
        }

        foreach ($olas as $ola) 
        {
            if ($this->ctrOlaJugarLista($idTorneo, $ola)) 
            {
                continue;
            }

            return array(
                "etiqueta" => $ola['etiqueta'],
                "redirect" => $ola['redirect']
            );
        }

        return null;
    }

    /* ============================================================
       BOTON JUGAR: SIMULAR LA OLA DE ESTA PANTALLA
       No toca otras pools. En Top 16 solo si las 4 pools ya
       han cerrado su LQF.
       ============================================================ */
    public function ctrEjecutarJugar($idTorneo, $modo, $pool)
    {
        /* Sin creador/organizador no se simula ninguna ola. */
        if (!TorneoController::ctrPuedeGestionarCuadro($idTorneo))
        {
            $idBloqueo = (int) $idTorneo;
            if ($modo == "t16")
            {
                return Ruta::url("bracket-final", $idBloqueo);
            }
            return Ruta::url("bracket-pools", $idBloqueo, array("pool" => (int) $pool));
        }

        $torneoC = new TorneoController();
        $torneoC->ctrRellenarConNpc($idTorneo);
        $torneo = $torneoC->ctrSacarTorneo($idTorneo);
        $id = (int) $idTorneo;
        if (!$torneo || !empty($torneo['estado'])) 
        {
            return Ruta::url("torneo-resumen", $id);
        }

        $olas = $this->ctrOlasJugarSegunPantalla($idTorneo, $torneo, $modo, $pool);
        if (!$olas) 
        {
            if ($modo == "t16") 
            {
                return Ruta::url("bracket-final", $id);
            }
            return Ruta::url("bracket-pools", $id, array("pool" => (int) $pool));
        }

        foreach ($olas as $ola) 
        {
            if ($this->ctrOlaJugarLista($idTorneo, $ola)) 
            {
                continue;
            }

            $pendientes = $this->ctrSetsPendientesOla($idTorneo, $ola);
            foreach ($pendientes as $set) 
            {
                $this->ctrSimularSetJugar(
                    $set['j1'],
                    $set['j2'],
                    $idTorneo,
                    $set['ronda'],
                    $set['pools'],
                    $set['seed1'],
                    $set['seed2']
                );
            }

            $this->ctrAsegurarCuadroJugar($idTorneo, $torneo);
            $redir = $ola['redirect'];
            if (strpos($redir, "?") === false)
            {
                return $redir."?anim=1";
            }
            return $redir."&anim=1";
        }

        if ($modo == "t16") 
        {
            return Ruta::url("bracket-final", $id);
        }
        return Ruta::url("bracket-pools", $id, array("pool" => (int) $pool));
    }

    /* ============================================================
       OLAS SEGUN DONDE ESTAS
       pool: winners/losers de ESA pool (si no esta terminada).
       t16: Top 16, y solo si las 4 pools ya acabaron.
       ============================================================ */
    public function ctrOlasJugarSegunPantalla($idTorneo, $torneo, $modo, $pool)
    {
        $usuario = new UsuarioController();
        $torneoC = new TorneoController();
        $max = (int) $torneo['max_entrant'];

        if ($modo == "pool") 
        {
            $pool = (int) $pool;
            if ($pool < 1 || $pool > 4) 
            {
                return array();
            }
            $this->ctrAsegurarR1PoolJugar($idTorneo, $pool, $max, $torneoC);
            $this->ctrAsegurarHijosPoolJugar($idTorneo, $pool, $max, $usuario, $torneoC);
            if ($this->ctrPoolJugarTerminada($idTorneo, $pool, $torneo)) 
            {
                return array();
            }
            return $this->ctrOlasJugarDePool($idTorneo, $torneo, $pool);
        }

        if ($modo == "t16") 
        {
            $this->ctrAsegurarCuadroJugar($idTorneo, $torneo);
            if (!$this->ctrTodasLasPoolsJugarTerminadas($idTorneo, $torneo)) 
            {
                return array();
            }
            return $this->ctrOlasJugarTop16($idTorneo);
        }

        return array();
    }

    /* True si esa pool ya jugo su ultima ronda (LQF) */
    public function ctrPoolJugarTerminada($idTorneo, $pool, $torneo)
    {
        $max = (int) $torneo['max_entrant'];
        $letrasFinal = ($max == 64) ? array("AB", "AC") : array("I", "J");
        $ola = $this->ctrMontarOlaJugar($letrasFinal, (int) $pool, "", "");
        return $this->ctrOlaJugarLista($idTorneo, $ola);
    }

    public function ctrTodasLasPoolsJugarTerminadas($idTorneo, $torneo)
    {
        for ($p = 1; $p <= 4; $p++) 
        {
            if (!$this->ctrPoolJugarTerminada($idTorneo, $p, $torneo)) 
            {
                return false;
            }
        }
        return true;
    }

    /* ============================================================
       COLA DE UNA SOLA POOL (WINNERS, LUEGO LOSERS, LUEGO WINNERS)
       Independiente de las otras pools.
       ============================================================ */
    public function ctrOlasJugarDePool($idTorneo, $torneo, $pool)
    {
        $id = (int) $idTorneo;
        $p = (int) $pool;
        $max = (int) $torneo['max_entrant'];
        $urlPool = Ruta::url("bracket-pools", $id, array("pool" => $p));
        if ($max == 64) 
        {
            return array(
                $this->ctrMontarOlaJugar(array("A","B","C","D","E","F","G","H"), $p, "WR1 P".$p, $urlPool),
                $this->ctrMontarOlaJugar(array("R","S","T","U"), $p, "LR1 P".$p, $urlPool),
                $this->ctrMontarOlaJugar(array("I","J","K","L"), $p, "WQF P".$p, $urlPool),
                $this->ctrMontarOlaJugar(array("V","W","X","Y"), $p, "LR2 P".$p, $urlPool),
                $this->ctrMontarOlaJugar(array("M","N"), $p, "WSF P".$p, $urlPool),
                $this->ctrMontarOlaJugar(array("Z","AA"), $p, "LR3 P".$p, $urlPool),
                $this->ctrMontarOlaJugar(array("AB","AC"), $p, "LQF P".$p, $urlPool)
            );
        }

        return array(
            $this->ctrMontarOlaJugar(array("A","B","C","D"), $p, "WR1 P".$p, $urlPool),
            $this->ctrMontarOlaJugar(array("G","H"), $p, "LR1 P".$p, $urlPool),
            $this->ctrMontarOlaJugar(array("E","F"), $p, "WSF P".$p, $urlPool),
            $this->ctrMontarOlaJugar(array("I","J"), $p, "LQF P".$p, $urlPool)
        );
    }

    public function ctrOlasJugarTop16($idTorneo)
    {
        $urlT16 = Ruta::url("bracket-final", (int) $idTorneo);
        $reset = $this->ctrMontarOlaJugar(array("X"), 0, "GFR T16", $urlT16);
        $reset['reset'] = true;
        return array(
            $this->ctrMontarOlaJugar(array("A","B","C","D"), 0, "WQF T16", $urlT16),
            $this->ctrMontarOlaJugar(array("J","K","L","M"), 0, "LR1 T16", $urlT16),
            $this->ctrMontarOlaJugar(array("E","F"), 0, "WSF T16", $urlT16),
            $this->ctrMontarOlaJugar(array("N","O","P","Q"), 0, "LR2 T16", $urlT16),
            $this->ctrMontarOlaJugar(array("G"), 0, "WF T16", $urlT16),
            $this->ctrMontarOlaJugar(array("R","S"), 0, "LR3 T16", $urlT16),
            $this->ctrMontarOlaJugar(array("T","U"), 0, "LQF T16", $urlT16),
            $this->ctrMontarOlaJugar(array("V"), 0, "LSF T16", $urlT16),
            $this->ctrMontarOlaJugar(array("W"), 0, "LF T16", $urlT16),
            $this->ctrMontarOlaJugar(array("H"), 0, "GF T16", $urlT16),
            $reset
        );
    }

    public function ctrMontarOlaJugar($letras, $pools, $etiqueta, $redirect)
    {
        return array(
            "letras" => $letras,
            "pools" => (int) $pools,
            "etiqueta" => $etiqueta,
            "redirect" => $redirect,
            "reset" => false
        );
    }

    /* True si esa ola ya no tiene sets que jugar (o el reset no toca) */
    public function ctrOlaJugarLista($idTorneo, $ola)
    {
        if (!empty($ola['reset']) && !$this->ctrHaceFaltaResetGrandFinal($idTorneo)) 
        {
            return true;
        }

        foreach ($ola['letras'] as $letra) 
        {
            $resumen = $this->ctrSacarResumenSet($idTorneo, $letra, $ola['pools']);
            if (empty($resumen['reportado'])) 
            {
                return false;
            }
        }

        return true;
    }

    public function ctrHaceFaltaResetGrandFinal($idTorneo)
    {
        $h = $this->ctrSacarResumenSet($idTorneo, "H", 0);
        $g = $this->ctrSacarResumenSet($idTorneo, "G", 0);
        return !empty($h['reportado'])
            && !empty($g['ganador'])
            && $h['ganador'] != $g['ganador'];
    }

    public function ctrSetsPendientesOla($idTorneo, $ola)
    {
        $torneoC = new TorneoController();
        $lista = array();
        foreach ($ola['letras'] as $letra) 
        {
            $resumen = $this->ctrSacarResumenSet($idTorneo, $letra, $ola['pools']);
            if (!empty($resumen['reportado'])) 
            {
                continue;
            }

            $fila = PartidasModel::mdlSacarPartida("partidas", array(
                "id_Torneo" => $idTorneo,
                "ronda" => $letra,
                "pools" => $ola['pools']
            ));
            if (!$fila || empty($fila['id_jugador1']) || empty($fila['id_jugador2'])) 
            {
                continue;
            }

            $s1 = $torneoC->ctrSacarSeedDelJugador($fila['id_jugador1'], $idTorneo);
            $s2 = $torneoC->ctrSacarSeedDelJugador($fila['id_jugador2'], $idTorneo);
            $lista[] = array(
                "j1" => $fila['id_jugador1'],
                "j2" => $fila['id_jugador2'],
                "ronda" => $letra,
                "pools" => $ola['pools'],
                "seed1" => isset($s1['seed']) ? (int) $s1['seed'] : 99,
                "seed2" => isset($s2['seed']) ? (int) $s2['seed'] : 99
            );
        }

        return $lista;
    }

    /* ============================================================
       SIMULAR UN SET Bo5
       Seed mas baja = favorita. Cuanto mayor el hueco de seed,
       mas probable que gane el favorito cada game.
       ============================================================ */
    public function ctrSimularSetJugar($jugador1, $jugador2, $idTorneo, $ronda, $pools, $seed1, $seed2)
    {
        $ya = PartidasModel::mdlSacarPartidasConGames("partidas", array(
            "jugador1" => $jugador1,
            "jugador2" => $jugador2,
            "id_Torneo" => $idTorneo,
            "pools" => (int) $pools,
            "ronda" => $ronda
        ));
        if ($ya) 
        {
            return;
        }

        $roster = PersonajeController::ctrSacarRoster();
        $ids = array_keys($roster);
        if (!$ids) 
        {
            return;
        }

        $char1 = $ids[array_rand($ids)];
        $char2 = $ids[array_rand($ids)];
        $pP1 = $this->ctrProbabilidadGameFavorito((int) $seed1, (int) $seed2);

        $wins1 = 0;
        $wins2 = 0;
        $datos = array();
        $game = 0;
        while ($wins1 < 3 && $wins2 < 3 && $game < 5) 
        {
            $game++;
            $p1Gana = (mt_rand(1, 10000) / 10000) <= $pP1;
            if ($p1Gana) 
            {
                $wins1++;
                $datos['game'.$game] = "p1";
            }
            else 
            {
                $wins2++;
                $datos['game'.$game] = "p2";
            }
            $datos['game'.$game.'_p1_char'] = $char1;
            $datos['game'.$game.'_p2_char'] = $char2;
        }

        $this->ctrGrabarGamesSet($jugador1, $jugador2, $idTorneo, $ronda, $pools, $datos, $seed1, $seed2);
    }

    /* Favorito = seed numerica mas baja. Diff 0 → 50%. Diff grande → ~92%. */
    public function ctrProbabilidadGameFavorito($seed1, $seed2)
    {
        if ($seed1 == $seed2) 
        {
            return 0.5;
        }

        $diff = abs($seed1 - $seed2);
        $pFav = 0.50 + min(0.42, $diff * 0.02);
        if ($seed1 < $seed2) 
        {
            return $pFav;
        }

        return 1 - $pFav;
    }

    /* ============================================================
       CREAR PRELIMINARES QUE EL CUADRO CREARIA AL PINTAR
       Asi Jugar funciona desde el resumen, sin abrir cada pool.
       ============================================================ */
    public function ctrAsegurarCuadroJugar($idTorneo, $torneo)
    {
        $max = (int) $torneo['max_entrant'];
        $usuario = new UsuarioController();
        $torneoC = new TorneoController();
        for ($p = 1; $p <= 4; $p++) 
        {
            $this->ctrAsegurarR1PoolJugar($idTorneo, $p, $max, $torneoC);
            $this->ctrAsegurarHijosPoolJugar($idTorneo, $p, $max, $usuario, $torneoC);
        }
        $this->ctrAsegurarHijosTop16Jugar($idTorneo, $max, $usuario, $torneoC);
    }

    public function ctrAsegurarR1PoolJugar($idTorneo, $pool, $max, $torneoC)
    {
        if ($max == 64) 
        {
            $favoritos = array(1, 8, 4, 5, 2, 7, 3, 6);
            $letras = array("A", "B", "C", "D", "E", "F", "G", "H");
            for ($u = 0; $u < 8; $u++) 
            {
                $seedBajoNum = $pool + ($favoritos[$u] - 1) * 4;
                $seedAltoNum = 65 - $seedBajoNum;
                $this->ctrCrearR1DesdeSeeds($idTorneo, $pool, $letras[$u], $seedBajoNum, $seedAltoNum, $torneoC);
            }
            return;
        }

        $numeroSeed = (int) $pool;
        $letras = array("A", "B", "C", "D");
        for ($u = 0; $u < 4; $u++) 
        {
            $seedAltoNum = 33 - $numeroSeed;
            $this->ctrCrearR1DesdeSeeds($idTorneo, $pool, $letras[$u], $numeroSeed, $seedAltoNum, $torneoC);
            if ($u == 0) 
            {
                $numeroSeed = $numeroSeed + 12;
            }
            elseif ($u == 1) 
            {
                $numeroSeed = $numeroSeed - 8;
            }
            elseif ($u == 2) 
            {
                $numeroSeed = $numeroSeed + 4;
            }
        }
    }

    public function ctrCrearR1DesdeSeeds($idTorneo, $pool, $letra, $seedBajoNum, $seedAltoNum, $torneoC)
    {
        $bajo = $torneoC->ctrSacarSeedDelTorneo($seedBajoNum, $idTorneo);
        $alto = $torneoC->ctrSacarSeedDelTorneo($seedAltoNum, $idTorneo);
        if (!$bajo || !$alto) 
        {
            return;
        }
        $this->ctrCrearPartidaPreliminar($bajo['id_jugador'], $alto['id_jugador'], $idTorneo, $letra, $pool);
    }

    public function ctrAsegurarHijosPoolJugar($idTorneo, $pool, $max, $usuario, $torneoC)
    {
        $mapa = ($max == 64)
            ? array(
                array("I", "A", "ganador", "B", "ganador"),
                array("J", "C", "ganador", "D", "ganador"),
                array("K", "E", "ganador", "F", "ganador"),
                array("L", "G", "ganador", "H", "ganador"),
                array("M", "I", "ganador", "J", "ganador"),
                array("N", "K", "ganador", "L", "ganador"),
                array("R", "A", "perdedor", "B", "perdedor"),
                array("S", "C", "perdedor", "D", "perdedor"),
                array("T", "E", "perdedor", "F", "perdedor"),
                array("U", "G", "perdedor", "H", "perdedor"),
                array("V", "I", "perdedor", "R", "ganador"),
                array("W", "J", "perdedor", "S", "ganador"),
                array("X", "K", "perdedor", "T", "ganador"),
                array("Y", "L", "perdedor", "U", "ganador"),
                array("Z", "V", "ganador", "W", "ganador"),
                array("AA", "X", "ganador", "Y", "ganador"),
                array("AB", "M", "perdedor", "Z", "ganador"),
                array("AC", "N", "perdedor", "AA", "ganador")
            )
            : array(
                array("E", "A", "ganador", "B", "ganador"),
                array("F", "C", "ganador", "D", "ganador"),
                array("G", "A", "perdedor", "B", "perdedor"),
                array("H", "C", "perdedor", "D", "perdedor"),
                array("I", "F", "perdedor", "G", "ganador"),
                array("J", "E", "perdedor", "H", "ganador")
            );

        foreach ($mapa as $fila) 
        {
            $this->ctrAsegurarSetDesdeOrigenes(
                $idTorneo,
                $fila[0],
                $pool,
                $this->ctrCargarSlot($this->ctrSacarResumenSet($idTorneo, $fila[1], $pool), $fila[2], $usuario, $torneoC, $idTorneo),
                $this->ctrCargarSlot($this->ctrSacarResumenSet($idTorneo, $fila[3], $pool), $fila[4], $usuario, $torneoC, $idTorneo)
            );
        }
    }

    public function ctrAsegurarHijosTop16Jugar($idTorneo, $max, $usuario, $torneoC)
    {
        $salida = array("E" => "E", "F" => "F", "I" => "I", "J" => "J");
        if ($max == 64) 
        {
            $salida = array("E" => "M", "F" => "N", "I" => "AB", "J" => "AC");
        }

        $poolRes = array();
        for ($p = 1; $p <= 4; $p++) 
        {
            $poolRes[$p] = array(
                "E" => $this->ctrSacarResumenSet($idTorneo, $salida["E"], $p),
                "F" => $this->ctrSacarResumenSet($idTorneo, $salida["F"], $p),
                "I" => $this->ctrSacarResumenSet($idTorneo, $salida["I"], $p),
                "J" => $this->ctrSacarResumenSet($idTorneo, $salida["J"], $p)
            );
        }

        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "A", 0,
            $this->ctrCargarSlot($poolRes[1]['E'], "ganador", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($poolRes[1]['F'], "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "B", 0,
            $this->ctrCargarSlot($poolRes[4]['E'], "ganador", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($poolRes[4]['F'], "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "C", 0,
            $this->ctrCargarSlot($poolRes[2]['E'], "ganador", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($poolRes[2]['F'], "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "D", 0,
            $this->ctrCargarSlot($poolRes[3]['E'], "ganador", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($poolRes[3]['F'], "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "J", 0,
            $this->ctrCargarSlot($poolRes[4]['I'], "ganador", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($poolRes[2]['I'], "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "K", 0,
            $this->ctrCargarSlot($poolRes[1]['I'], "ganador", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($poolRes[3]['I'], "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "L", 0,
            $this->ctrCargarSlot($poolRes[3]['J'], "ganador", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($poolRes[1]['J'], "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "M", 0,
            $this->ctrCargarSlot($poolRes[2]['J'], "ganador", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($poolRes[4]['J'], "ganador", $usuario, $torneoC, $idTorneo));

        $finA = $this->ctrSacarResumenSet($idTorneo, "A", 0);
        $finB = $this->ctrSacarResumenSet($idTorneo, "B", 0);
        $finC = $this->ctrSacarResumenSet($idTorneo, "C", 0);
        $finD = $this->ctrSacarResumenSet($idTorneo, "D", 0);
        $finJ = $this->ctrSacarResumenSet($idTorneo, "J", 0);
        $finK = $this->ctrSacarResumenSet($idTorneo, "K", 0);
        $finL = $this->ctrSacarResumenSet($idTorneo, "L", 0);
        $finM = $this->ctrSacarResumenSet($idTorneo, "M", 0);

        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "E", 0,
            $this->ctrCargarSlot($finA, "ganador", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($finB, "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "F", 0,
            $this->ctrCargarSlot($finC, "ganador", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($finD, "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "N", 0,
            $this->ctrCargarSlot($finD, "perdedor", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($finJ, "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "O", 0,
            $this->ctrCargarSlot($finC, "perdedor", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($finK, "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "P", 0,
            $this->ctrCargarSlot($finB, "perdedor", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($finL, "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "Q", 0,
            $this->ctrCargarSlot($finA, "perdedor", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($finM, "ganador", $usuario, $torneoC, $idTorneo));

        $finE = $this->ctrSacarResumenSet($idTorneo, "E", 0);
        $finF = $this->ctrSacarResumenSet($idTorneo, "F", 0);
        $finN = $this->ctrSacarResumenSet($idTorneo, "N", 0);
        $finO = $this->ctrSacarResumenSet($idTorneo, "O", 0);
        $finP = $this->ctrSacarResumenSet($idTorneo, "P", 0);
        $finQ = $this->ctrSacarResumenSet($idTorneo, "Q", 0);

        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "R", 0,
            $this->ctrCargarSlot($finN, "ganador", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($finO, "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "S", 0,
            $this->ctrCargarSlot($finP, "ganador", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($finQ, "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "T", 0,
            $this->ctrCargarSlot($finE, "perdedor", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($this->ctrSacarResumenSet($idTorneo, "R", 0), "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "U", 0,
            $this->ctrCargarSlot($finF, "perdedor", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($this->ctrSacarResumenSet($idTorneo, "S", 0), "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "V", 0,
            $this->ctrCargarSlot($this->ctrSacarResumenSet($idTorneo, "T", 0), "ganador", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($this->ctrSacarResumenSet($idTorneo, "U", 0), "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "G", 0,
            $this->ctrCargarSlot($finE, "ganador", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($finF, "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "W", 0,
            $this->ctrCargarSlot($this->ctrSacarResumenSet($idTorneo, "G", 0), "perdedor", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($this->ctrSacarResumenSet($idTorneo, "V", 0), "ganador", $usuario, $torneoC, $idTorneo));
        $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "H", 0,
            $this->ctrCargarSlot($this->ctrSacarResumenSet($idTorneo, "G", 0), "ganador", $usuario, $torneoC, $idTorneo),
            $this->ctrCargarSlot($this->ctrSacarResumenSet($idTorneo, "W", 0), "ganador", $usuario, $torneoC, $idTorneo));

        if ($this->ctrHaceFaltaResetGrandFinal($idTorneo)) 
        {
            $this->ctrAsegurarSetDesdeOrigenes($idTorneo, "X", 0,
                $this->ctrCargarSlot($this->ctrSacarResumenSet($idTorneo, "G", 0), "ganador", $usuario, $torneoC, $idTorneo),
                $this->ctrCargarSlot($this->ctrSacarResumenSet($idTorneo, "W", 0), "ganador", $usuario, $torneoC, $idTorneo));
        }
    }

    public function ctrAsegurarSetDesdeOrigenes($idTorneo, $letra, $pools, $slot1, $slot2)
    {
        if (!empty($slot1['id']) && !empty($slot2['id'])) 
        {
            $this->ctrCrearPartidaPreliminar($slot1['id'], $slot2['id'], $idTorneo, $letra, $pools);
        }
    }

    /* ============================================================
       HIJOS INMEDIATOS EN EL CUADRO
       A donde van ganador y perdedor de esta ronda (misma pool
       o Top 16 con pools = 0).
       ============================================================ */
    public function ctrHijosInmediatosSet($idTorneo, $ronda, $pools)
    {
        $idTorneo = (int) $idTorneo;
        $pools = (int) $pools;
        $ronda = (string) $ronda;
        $hijos = array();
        $torneoCtrl = new TorneoController();
        $datos = $torneoCtrl->ctrSacarTorneo($idTorneo);
        $max = $datos ? (int) $datos["max_entrant"] : 32;

        if ($pools === 0)
        {
            $mapa = array(
                "A" => array("E", "Q"),
                "B" => array("E", "P"),
                "C" => array("F", "O"),
                "D" => array("F", "N"),
                "E" => array("G", "T"),
                "F" => array("G", "U"),
                "G" => array("H", "W"),
                "J" => array("N"),
                "K" => array("O"),
                "L" => array("P"),
                "M" => array("Q"),
                "N" => array("R"),
                "O" => array("R"),
                "P" => array("S"),
                "Q" => array("S"),
                "R" => array("T"),
                "S" => array("U"),
                "T" => array("V"),
                "U" => array("V"),
                "V" => array("W"),
                "W" => array("H"),
                "H" => array("X")
            );
            if (isset($mapa[$ronda]))
            {
                foreach ($mapa[$ronda] as $letra)
                {
                    $hijos[] = array("ronda" => $letra, "pools" => 0);
                }
            }
            return $hijos;
        }

        $es64 = ($max === 64);
        if ($es64)
        {
            $mapa = array(
                "A" => array("I", "R"),
                "B" => array("I", "R"),
                "C" => array("J", "S"),
                "D" => array("J", "S"),
                "E" => array("K", "T"),
                "F" => array("K", "T"),
                "G" => array("L", "U"),
                "H" => array("L", "U"),
                "I" => array("M", "V"),
                "J" => array("M", "W"),
                "K" => array("N", "X"),
                "L" => array("N", "Y"),
                "M" => array("AB"),
                "N" => array("AC"),
                "R" => array("V"),
                "S" => array("W"),
                "T" => array("X"),
                "U" => array("Y"),
                "V" => array("Z"),
                "W" => array("Z"),
                "X" => array("AA"),
                "Y" => array("AA"),
                "Z" => array("AB"),
                "AA" => array("AC")
            );
            if (isset($mapa[$ronda]))
            {
                foreach ($mapa[$ronda] as $letra)
                {
                    $hijos[] = array("ronda" => $letra, "pools" => $pools);
                }
            }
            /* Clasificados al Top 16 (pools = 0). */
            if ($ronda === "M" || $ronda === "N")
            {
                $hijos[] = array("ronda" => $this->ctrLetraT16WinnersPool($pools), "pools" => 0);
            }
            if ($ronda === "AB")
            {
                $hijos[] = array("ronda" => $this->ctrLetraT16LosersI($pools), "pools" => 0);
            }
            if ($ronda === "AC")
            {
                $hijos[] = array("ronda" => $this->ctrLetraT16LosersJ($pools), "pools" => 0);
            }
            return $hijos;
        }

        $mapa = array(
            "A" => array("E", "G"),
            "B" => array("E", "G"),
            "C" => array("F", "H"),
            "D" => array("F", "H"),
            "E" => array("J"),
            "F" => array("I"),
            "G" => array("I"),
            "H" => array("J")
        );
        if (isset($mapa[$ronda]))
        {
            foreach ($mapa[$ronda] as $letra)
            {
                $hijos[] = array("ronda" => $letra, "pools" => $pools);
            }
        }
        if ($ronda === "E" || $ronda === "F")
        {
            $hijos[] = array("ronda" => $this->ctrLetraT16WinnersPool($pools), "pools" => 0);
        }
        if ($ronda === "I")
        {
            $hijos[] = array("ronda" => $this->ctrLetraT16LosersI($pools), "pools" => 0);
        }
        if ($ronda === "J")
        {
            $hijos[] = array("ronda" => $this->ctrLetraT16LosersJ($pools), "pools" => 0);
        }
        return $hijos;
    }

    /* QF winners del Top 16 segun la pool de origen. */
    private function ctrLetraT16WinnersPool($pool)
    {
        $pool = (int) $pool;
        if ($pool === 1)
        {
            return "A";
        }
        if ($pool === 4)
        {
            return "B";
        }
        if ($pool === 2)
        {
            return "C";
        }
        return "D";
    }

    private function ctrLetraT16LosersI($pool)
    {
        $pool = (int) $pool;
        if ($pool === 1 || $pool === 3)
        {
            return "K";
        }
        return "J";
    }

    private function ctrLetraT16LosersJ($pool)
    {
        $pool = (int) $pool;
        if ($pool === 1 || $pool === 3)
        {
            return "L";
        }
        return "M";
    }

    /* True si hay un set posterior (E, G, Top 16...) ya reportado. */
    public function ctrSetTieneHijosReportados($idTorneo, $ronda, $pools, $vistos = array())
    {
        $clave = $ronda."|".((int) $pools);
        if (isset($vistos[$clave]))
        {
            return false;
        }
        $vistos[$clave] = true;
        foreach ($this->ctrHijosInmediatosSet($idTorneo, $ronda, $pools) as $hijo)
        {
            $res = $this->ctrSacarResumenSet($idTorneo, $hijo["ronda"], $hijo["pools"]);
            if (!empty($res["reportado"]))
            {
                return true;
            }
            if ($this->ctrSetTieneHijosReportados($idTorneo, $hijo["ronda"], $hijo["pools"], $vistos))
            {
                return true;
            }
        }
        return false;
    }

    /* ============================================================
       EDITAR UN SET YA REPORTADO
       Ganador bloqueado si hay un set posterior o si el torneo
       ya esta cerrado (incluye Grand Final H y reset X).
       ============================================================ */
    public function ctrEditarSetCuadro($jugador1, $jugador2, $idTorneo, $ronda, $pools)
    {
        if (!TorneoController::ctrPuedeGestionarCuadro($idTorneo))
        {
            return "sin permiso";
        }
        if (!isset($_POST["game1"]))
        {
            return "no entra";
        }

        $actual = $this->ctrSacarResumenSet($idTorneo, $ronda, $pools);
        if (empty($actual["reportado"]))
        {
            return "no reportado";
        }
        $torneoCerrado = TorneoController::ctrTorneoEstaCerrado($idTorneo);

        $wins1 = 0;
        $wins2 = 0;
        $datos = array();
        $seed1 = isset($_POST["seed1"]) ? (int) $_POST["seed1"] : 0;
        $seed2 = isset($_POST["seed2"]) ? (int) $_POST["seed2"] : 0;
        for ($i = 1; $i <= 5; $i++)
        {
            if (!isset($_POST["game".$i]))
            {
                break;
            }
            $lado = $_POST["game".$i];
            if ($lado !== "p1" && $lado !== "p2")
            {
                return "game invalido";
            }
            if ($lado === "p1")
            {
                $wins1++;
            }
            else
            {
                $wins2++;
            }
            $datos["game".$i] = $lado;
            $datos["game".$i."_p1_char"] = isset($_POST["game".$i."_p1_char"]) ? (int) $_POST["game".$i."_p1_char"] : 0;
            $datos["game".$i."_p2_char"] = isset($_POST["game".$i."_p2_char"]) ? (int) $_POST["game".$i."_p2_char"] : 0;
        }
        if ($wins1 === $wins2 || ($wins1 < 1 && $wins2 < 1))
        {
            return "resultado invalido";
        }
        $nuevoGanador = ($wins1 > $wins2) ? (int) $jugador1 : (int) $jugador2;
        $bloquearGanador = $torneoCerrado || $this->ctrSetTieneHijosReportados($idTorneo, $ronda, $pools);
        if ($bloquearGanador && $nuevoGanador !== (int) $actual["ganador"])
        {
            if ($torneoCerrado)
            {
                Funciones::avisoOk("Torneo finalizado: no se puede cambiar ningún jugador (ni Grand Final ni reset).", "editar");
            }
            else
            {
                Funciones::avisoOk("No se puede cambiar el jugador: el siguiente set ya está reportado.", "editar");
            }
            return "ganador bloqueado";
        }

        PartidasModel::mdlBorrarFilasSet("partidas", $idTorneo, $ronda, $pools);
        $ok = $this->ctrGrabarGamesSet($jugador1, $jugador2, $idTorneo, $ronda, $pools, $datos, $seed1, $seed2);
        if ($ok)
        {
            /* Solo limpio hijos si el ganador cambia (torneo abierto). */
            if ($nuevoGanador !== (int) $actual["ganador"])
            {
                $this->ctrLimpiarPrelimsHijosNoReportados($idTorneo, $ronda, $pools, array());
            }
            Funciones::avisoOk("Se ha editado el set.", "editar");
        }
        return $ok;
    }

    /* Borra preliminares de sets hijos que aun no tienen games. */
    private function ctrLimpiarPrelimsHijosNoReportados($idTorneo, $ronda, $pools, $vistos)
    {
        $clave = $ronda."|".((int) $pools);
        if (isset($vistos[$clave]))
        {
            return;
        }
        $vistos[$clave] = true;
        foreach ($this->ctrHijosInmediatosSet($idTorneo, $ronda, $pools) as $hijo)
        {
            $res = $this->ctrSacarResumenSet($idTorneo, $hijo["ronda"], $hijo["pools"]);
            if (empty($res["reportado"]))
            {
                PartidasModel::mdlBorrarFilasSet("partidas", $idTorneo, $hijo["ronda"], $hijo["pools"]);
                $this->ctrLimpiarPrelimsHijosNoReportados($idTorneo, $hijo["ronda"], $hijo["pools"], $vistos);
            }
        }
    }

    /* ============================================================
       BORRAR UN SET DEL CUADRO
       No si el torneo esta cerrado. Tampoco si hay un set
       posterior reportado (A no si E ya se jugo).
       ============================================================ */
    public function ctrBorrarSetCuadro($idTorneo, $ronda, $pools)
    {
        if (!TorneoController::ctrPuedeGestionarCuadro($idTorneo))
        {
            return false;
        }
        if (TorneoController::ctrTorneoEstaCerrado($idTorneo))
        {
            Funciones::avisoOk("El torneo está finalizado: no se pueden borrar enfrentamientos.", "borrar");
            return false;
        }
        $res = $this->ctrSacarResumenSet($idTorneo, $ronda, $pools);
        if (empty($res["reportado"]))
        {
            return false;
        }
        if ($this->ctrSetTieneHijosReportados($idTorneo, $ronda, $pools))
        {
            Funciones::avisoOk("No se puede borrar: hay un enfrentamiento posterior reportado. Borra primero ese set.", "borrar");
            return false;
        }

        $this->ctrBorrarSetYPrelimsHijos($idTorneo, $ronda, $pools, array());
        Funciones::avisoOk("Se ha borrado el set.", "borrar");
        return true;
    }

    /* Borra este set y los preliminares de hijos que aun no tienen games. */
    private function ctrBorrarSetYPrelimsHijos($idTorneo, $ronda, $pools, $vistos)
    {
        $clave = $ronda."|".((int) $pools);
        if (isset($vistos[$clave]))
        {
            return;
        }
        $vistos[$clave] = true;
        PartidasModel::mdlBorrarFilasSet("partidas", $idTorneo, $ronda, $pools);
        foreach ($this->ctrHijosInmediatosSet($idTorneo, $ronda, $pools) as $hijo)
        {
            $res = $this->ctrSacarResumenSet($idTorneo, $hijo["ronda"], $hijo["pools"]);
            if (empty($res["reportado"]))
            {
                $this->ctrBorrarSetYPrelimsHijos($idTorneo, $hijo["ronda"], $hijo["pools"], $vistos);
            }
        }
    }

}
