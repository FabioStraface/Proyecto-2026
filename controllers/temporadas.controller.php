<?php

class TemporadaController {

    /* Primera temporada: 01-01-2025. Cada una dura 6 meses. */
    const FECHA_INICIO_T1 = "2025-01-01";

    /* ============================================================
       NUMERO DE TEMPORADA DE UNA FECHA
       T1 = ene-jun 2025, T2 = jul-dic 2025, T3 = ene-jun 2026...
       ============================================================ */
    public function ctrNumeroTemporada($fecha = null)
    {
        if ($fecha === null) 
        {
            $marca = time();
        }
        else 
        {
            $marca = strtotime($fecha);
        }

        $anio = (int) date("Y", $marca);
        $mes = (int) date("n", $marca);
        $mitad = ($mes >= 7) ? 1 : 0;

        return (($anio - 2025) * 2) + $mitad + 1;
    }

    /* ============================================================
       FECHA DE INICIO (00:00) DE UNA TEMPORADA
       ============================================================ */
    public function ctrFechaInicioTemporada($temporada)
    {
        $n = max(1, (int) $temporada) - 1;
        $anio = 2025 + (int) floor($n / 2);
        $mes = ($n % 2 == 0) ? 1 : 7;

        return sprintf("%04d-%02d-01 00:00:00", $anio, $mes);
    }

    /* ============================================================
       FECHA DE FIN (exclusiva): inicio de la siguiente
       ============================================================ */
    public function ctrFechaFinTemporada($temporada)
    {
        return $this->ctrFechaInicioTemporada(((int) $temporada) + 1);
    }

    /* ============================================================
       TEMPORADA ACTUAL SEGUN HOY
       ============================================================ */
    public function ctrTemporadaActual()
    {
        return $this->ctrNumeroTemporada(date("Y-m-d"));
    }

    /* ============================================================
       TEMPORADAS YA CERRADAS (para el ranking publico)
       La actual no sale hasta que termine el ciclo.
       ============================================================ */
    public function ctrSacarTemporadasCerradas()
    {
        $actual = $this->ctrTemporadaActual();
        $todas = TemporadaModel::mdlSacarTemporadas();
        $cerradas = array();
        foreach ($todas as $num) 
        {
            $num = (int) $num;
            if ($num > 0 && $num < $actual) 
            {
                $cerradas[] = $num;
            }
        }

        return $cerradas;
    }

    /* ============================================================
       CERRAR TEMPORADAS YA TERMINADAS
       Recorre T1..actual-1. Si esa temporada no esta en ranking,
       hago el recuento, publico el top y actualizo jugador.
       ============================================================ */
    public function ctrCerrarTemporadasPendientes()
    {
        /* Una vez al dia por sesion: el cierre no cambia en cada clic. */
        $hoy = date("Y-m-d");
        if (isset($_SESSION["_cierre_temp"]) && $_SESSION["_cierre_temp"] === $hoy)
        {
            return;
        }

        $actual = $this->ctrTemporadaActual();
        for ($t = 1; $t < $actual; $t++)
        {
            if (TemporadaModel::mdlExisteTemporada($t))
            {
                continue;
            }

            $this->ctrCerrarUnaTemporada($t);
        }
        $_SESSION["_cierre_temp"] = $hoy;
    }

    /* ============================================================
       CIERRE DE UNA TEMPORADA CONCRETA
       1) Sumo/resto puntos de los games de torneos de ese ciclo
       2) Actualizo jugador.puntuacion (arranque del siguiente ciclo)
       3) Publico en ranking a los activos con mas puntos (top 50)
       ============================================================ */
    public function ctrCerrarUnaTemporada($temporada)
    {
        $temporada = (int) $temporada;
        $inicio = $this->ctrFechaInicioTemporada($temporada);
        $fin = $this->ctrFechaFinTemporada($temporada);
        $jugadores = TemporadaModel::mdlSacarJugadoresHumanos();
        $games = TemporadaModel::mdlSacarGamesRangoFechas($inicio, $fin);
        $delta = array();
        $activos = array();
        $torneoNpc = new TorneoController();

        foreach ($games as $game)
        {
            $idGanador = (int) $game['ganador'];
            $puntos = (int) $game['puntuacion_conseguida'];
            $id1 = (int) $game['id_jugador1'];
            $id2 = (int) $game['id_jugador2'];
            if (!isset($delta[$idGanador]))
            {
                $delta[$idGanador] = 0;
            }
            if (!isset($delta[$id1]))
            {
                $delta[$id1] = 0;
            }
            if (!isset($delta[$id2]))
            {
                $delta[$id2] = 0;
            }

            $idPerdedor = ($idGanador == $id1) ? $id2 : $id1;

            /* NPC gana: el humano pierde lo guardado en puntuacion_conseguida */
            if ($torneoNpc->ctrEsNpc($idGanador))
            {
                if (!$torneoNpc->ctrEsNpc($idPerdedor))
                {
                    $delta[$idPerdedor] -= $puntos;
                }
            }
            else
            {
                /* Humano gana: suma al ganador y resta al rival (si no es NPC) */
                $delta[$idGanador] += $puntos;
                if (!$torneoNpc->ctrEsNpc($idPerdedor))
                {
                    $delta[$idPerdedor] -= $puntos;
                }
            }

            /* Activo = ha jugado un game con personaje en este ciclo */
            if ((int) $game['id_personaje1'] > 0 && $id1 > 0)
            {
                $activos[$id1] = true;
            }
            if ((int) $game['id_personaje2'] > 0 && $id2 > 0)
            {
                $activos[$id2] = true;
            }
        }

        $paraRanking = array();
        foreach ($jugadores as $fila)
        {
            $id = (int) $fila['id'];
            $cambio = isset($delta[$id]) ? (int) $delta[$id] : 0;
            /* Sin techo: si sigue ganando, sigue sumando. Solo suelo 0. */
            $nuevo = (int) $fila['puntuacion'] + $cambio;
            if ($nuevo < 0)
            {
                $nuevo = 0;
            }

            /* La misma cifra queda en jugador (siguiente temporada) */
            TemporadaModel::mdlActualizarPuntuacionJugador($id, $nuevo);

            if ($fila['usuario'] == 'admin' || strpos($fila['usuario'], 'NPC') === 0)
            {
                continue;
            }
            if (!isset($activos[$id]))
            {
                continue;
            }

            $paraRanking[] = array(
                "id" => $id,
                "puntos" => $nuevo
            );
        }

        /* Top 50 de activos, mismos criterios que la pagina */
        $ordenPuntos = array();
        $ordenId = array();
        foreach ($paraRanking as $i => $filaRk)
        {
            $ordenPuntos[$i] = (int) $filaRk['puntos'];
            $ordenId[$i] = (int) $filaRk['id'];
        }
        array_multisort($ordenPuntos, SORT_DESC, $ordenId, SORT_ASC, $paraRanking);

        $tope = 0;
        foreach ($paraRanking as $filaRk)
        {
            if ($tope >= 50)
            {
                break;
            }
            TemporadaModel::mdlInsertarRanking($filaRk['id'], $filaRk['puntos'], $temporada);
            $tope++;
        }
    }

    /* ============================================================
       TOP 50 PUBLICADO DE ESA TEMPORADA
       Sale entero del snapshot (hasta 50). El emoji es el mas
       usado en games de ese ciclo; si no hay, el del historial.
       ============================================================ */
    public function ctrSacarRankingPagina($temporada)
    {
        $temporada = (int) $temporada;
        $filas = TemporadaModel::mdlSacarRankingTemporada($temporada, 50);
        $inicio = $this->ctrFechaInicioTemporada($temporada);
        $fin = $this->ctrFechaFinTemporada($temporada);
        $games = TemporadaModel::mdlSacarGamesRangoFechas($inicio, $fin);

        /* Puestos del top 50 anterior: flecha, o NEW si no salia. */
        $previas = array();
        if ($temporada > 1)
        {
            $rankingPrevio = TemporadaModel::mdlSacarRankingTemporada($temporada - 1, 50);
            $puestoPrevio = 1;
            foreach ($rankingPrevio as $prev)
            {
                $previas[$prev["usuario"]] = $puestoPrevio;
                $puestoPrevio++;
            }
        }

        $lista = array();
        $puesto = 1;
        foreach ($filas as $fila)
        {
            $id = (int) $fila["id"];
            $mov = "";
            $puestosMov = 0;
            if ($temporada > 1)
            {
                if (!isset($previas[$fila["usuario"]]))
                {
                    $mov = "new";
                }
                else
                {
                    $antes = $previas[$fila["usuario"]];
                    if ($puesto < $antes)
                    {
                        $mov = "up";
                        $puestosMov = $antes - $puesto;
                    }
                    elseif ($puesto > $antes)
                    {
                        $mov = "down";
                        $puestosMov = $puesto - $antes;
                    }
                    else
                    {
                        $mov = "same";
                    }
                }
            }

            $lista[] = array(
                "puesto" => $puesto,
                "movimiento" => $mov,
                "puestos" => $puestosMov,
                "id" => $id,
                "usuario" => $fila["usuario"],
                "id_region" => (int) $fila["id_region"],
                "localidad" => $fila["localidad"],
                "img_equipo" => $fila["img_equipo"],
                "personaje" => $this->ctrPersonajeMasUsadoJugador($id, $games),
                "puntuacion" => (int) $fila["puntuacion"]
            );
            $puesto++;
        }

        /* Sin games en ese ciclo: mismo criterio con su historial. */
        $sinPj = array();
        foreach ($lista as $filaRk)
        {
            if (empty($filaRk["personaje"]))
            {
                $sinPj[] = (int) $filaRk["id"];
            }
        }
        if ($sinPj)
        {
            $gamesHist = TemporadaModel::mdlSacarGamesDeJugadores($sinPj);
            foreach ($lista as $i => $filaRk)
            {
                if (!empty($filaRk["personaje"]))
                {
                    continue;
                }
                $lista[$i]["personaje"] = $this->ctrPersonajeMasUsadoJugador(
                    (int) $filaRk["id"],
                    $gamesHist
                );
            }
        }

        return $lista;
    }

    /* ============================================================
       PERSONAJE MAS USADO EN LOS GAMES DE ESA TEMPORADA
       Empate: el que salio en el game mas reciente (id mas alto).
       ============================================================ */
    public function ctrPersonajeMasUsadoJugador($idJugador, $games)
    {
        $idJugador = (int) $idJugador;
        $conteo = array();
        $ultimo = array();

        foreach ($games as $game) 
        {
            $idChar = 0;
            if ((int) $game['id_jugador1'] == $idJugador) 
            {
                $idChar = (int) $game['id_personaje1'];
            }
            elseif ((int) $game['id_jugador2'] == $idJugador) 
            {
                $idChar = (int) $game['id_personaje2'];
            }
            else 
            {
                continue;
            }

            if ($idChar < 1) 
            {
                continue;
            }

            if (!isset($conteo[$idChar])) 
            {
                $conteo[$idChar] = 0;
                $ultimo[$idChar] = 0;
            }
            $conteo[$idChar]++;
            if ((int) $game['id'] > $ultimo[$idChar]) 
            {
                $ultimo[$idChar] = (int) $game['id'];
            }
        }

        if (!$conteo) 
        {
            return null;
        }

        $elegido = 0;
        $maxVeces = -1;
        $maxId = -1;
        foreach ($conteo as $idChar => $veces) 
        {
            if ($veces > $maxVeces || ($veces == $maxVeces && $ultimo[$idChar] > $maxId)) 
            {
                $maxVeces = $veces;
                $maxId = $ultimo[$idChar];
                $elegido = $idChar;
            }
        }

        $roster = PersonajeController::ctrSacarRoster();
        if (isset($roster[$elegido])) 
        {
            return $roster[$elegido];
        }

        return null;
    }

    /* ============================================================
       RUTA DE LA BANDERA SEGUN LA REGION DEL JUGADOR
       SVG oficiales de cada provincia. Sevilla es la bandera
       verde con el escudo NO8DO.
       ============================================================ */
    public function ctrBanderaRegion($idRegion)
    {
        $mapa = array(
            1 => "huelva.png",
            2 => "sevilla.png",
            3 => "madrid.png",
            4 => "barcelona.png",
            5 => "malaga.svg",
            6 => "valencia.png",
            7 => "murcia.svg",
            8 => "cadiz.png"
        );
        $idRegion = (int) $idRegion;
        $archivo = isset($mapa[$idRegion]) ? $mapa[$idRegion] : "huelva.png";
        $ruta = "views/assets/img/flags/".$archivo;
        if (!is_file($ruta)) 
        {
            return "views/assets/img/flags/madrid.svg";
        }

        /* v= evita que el navegador deje una bandera vieja en cache */
        return $ruta."?v=20261107cad";
    }

    /* ============================================================
       IMAGEN DE EQUIPO (O DEFAULT)
       ============================================================ */
    public function ctrImgEquipo($archivo)
    {
        $nombre = trim((string) $archivo);
        if ($nombre == "" || $nombre == "equipo_default.png") 
        {
            return "views/assets/img/equipos/equipo_default.svg";
        }

        $ruta = "views/assets/img/equipos/".$nombre;
        if (!is_file($ruta)) 
        {
            return "views/assets/img/equipos/equipo_default.svg";
        }

        return $ruta;
    }

}
