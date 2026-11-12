<?php

class PerfilController {

    /* ============================================================
       TEXTO DE PUESTO (1º, 2º, 13º...)
       ============================================================ */
    public function ctrTextoPuesto($puesto)
    {
        return ((int) $puesto)."º";
    }

    /* ============================================================
       CLASE DE COLOR DEL PUESTO
       Cada bloque de doble elim tiene un color fijo, como
       en la referencia: 1 oro, 2 plata, 3 bronce, etc.
       ============================================================ */
    public function ctrClasePuesto($puesto)
    {
        $puesto = (int) $puesto;
        $mapa = array(
            1 => "pf-place-1",
            2 => "pf-place-2",
            3 => "pf-place-3",
            4 => "pf-place-4",
            5 => "pf-place-5",
            7 => "pf-place-7",
            9 => "pf-place-9",
            13 => "pf-place-13",
            17 => "pf-place-17",
            25 => "pf-place-25",
            33 => "pf-place-33",
            49 => "pf-place-49"
        );
        return isset($mapa[$puesto]) ? $mapa[$puesto] : "pf-place-otro";
    }

    /* ============================================================
       ¿LA RONDA ES DE LOSERS?
       Lo saco de la etiqueta (LR1, LQF...): la letra L inicial.
       Asi no se mezclan G/H de pool 64 (winners) con losers.
       ============================================================ */
    public function ctrEsRondaLosers($ronda, $pools, $maxEntrant = 32)
    {
        $tag = $this->ctrEtiquetaRonda($ronda, $pools, $maxEntrant);
        $partes = explode(" ", $tag);
        $clave = $partes[0];
        return (isset($clave[0]) && $clave[0] == "L");
    }

    /* ============================================================
       ETIQUETA DE RONDA (WR1, WSF, GF...)
       En pool: ronda + P1/P2... En Top 16 (pools=0): solo ronda.
       ============================================================ */
    public function ctrEtiquetaRonda($ronda, $pools, $maxEntrant)
    {
        $letra = strtoupper((string) $ronda);
        $pools = (int) $pools;
        $max = (int) $maxEntrant;

        if ($pools == 0)
        {
            $mapa = array(
                "A" => "WQF", "B" => "WQF", "C" => "WQF", "D" => "WQF",
                "E" => "WSF", "F" => "WSF",
                "G" => "WF",
                "H" => "GF",
                "X" => "GFR",
                "J" => "LR1", "K" => "LR1", "L" => "LR1", "M" => "LR1",
                "N" => "LR2", "O" => "LR2", "P" => "LR2", "Q" => "LR2",
                "R" => "LR3", "S" => "LR3",
                "T" => "LQF", "U" => "LQF",
                "V" => "LSF",
                "W" => "LF"
            );
            return isset($mapa[$letra]) ? $mapa[$letra] : $letra;
        }

        if ($max == 64)
        {
            $mapa = array(
                "A" => "WR1", "B" => "WR1", "C" => "WR1", "D" => "WR1",
                "E" => "WR1", "F" => "WR1", "G" => "WR1", "H" => "WR1",
                "R" => "LR1", "S" => "LR1", "T" => "LR1", "U" => "LR1",
                "I" => "WQF", "J" => "WQF", "K" => "WQF", "L" => "WQF",
                "V" => "LR2", "W" => "LR2", "X" => "LR2", "Y" => "LR2",
                "M" => "WSF", "N" => "WSF",
                "Z" => "LR3", "AA" => "LR3",
                "AB" => "LQF", "AC" => "LQF"
            );
        }
        else
        {
            $mapa = array(
                "A" => "WR1", "B" => "WR1", "C" => "WR1", "D" => "WR1",
                "G" => "LR1", "H" => "LR1",
                "E" => "WSF", "F" => "WSF",
                "I" => "LQF", "J" => "LQF"
            );
        }

        $tag = isset($mapa[$letra]) ? $mapa[$letra] : $letra;
        return $tag." P".$pools;
    }

    /* ============================================================
       AGRUPAR GAMES EN SETS (ronda + pool + torneo)
       Cada set guarda W-L de games, rival, personajes y fecha.
       ============================================================ */
    private function ctrAgruparSets($games, $idYo)
    {
        $idYo = (int) $idYo;
        $sets = array();
        foreach ($games as $game)
        {
            $clave = $game['id_torneo']."|".$game['pools']."|".$game['ronda'];
            if (!isset($sets[$clave]))
            {
                $sets[$clave] = array(
                    "id_torneo" => (int) $game['id_torneo'],
                    "nombre" => $game['nombre'],
                    "img" => $game['img'],
                    "fecha_inicio" => $game['fecha_inicio'],
                    "lugar" => $game['lugar'],
                    "max_entrant" => (int) $game['max_entrant'],
                    "estado" => $game['estado'],
                    "id_region" => (int) $game['id_region'],
                    "ronda" => $game['ronda'],
                    "pools" => (int) $game['pools'],
                    "orden" => (int) $game['id'],
                    "gYo" => 0,
                    "gRival" => 0,
                    "idRival" => 0,
                    "charsYo" => array(),
                    "charsRival" => array(),
                    "gamesPar" => array()
                );
            }

            $id1 = (int) $game['id_jugador1'];
            $id2 = (int) $game['id_jugador2'];
            $rival = ($id1 == $idYo) ? $id2 : $id1;
            $sets[$clave]['idRival'] = $rival;
            if ((int) $game['id'] < $sets[$clave]['orden'])
            {
                $sets[$clave]['orden'] = (int) $game['id'];
            }

            $charYo = ($id1 == $idYo) ? (int) $game['id_personaje1'] : (int) $game['id_personaje2'];
            $charRival = ($id1 == $idYo) ? (int) $game['id_personaje2'] : (int) $game['id_personaje1'];
            if ($charYo > 0)
            {
                $sets[$clave]['charsYo'][] = $charYo;
            }
            if ($charRival > 0)
            {
                $sets[$clave]['charsRival'][] = $charRival;
            }

            if ((int) $game['ganador'] == $idYo)
            {
                $sets[$clave]['gYo']++;
            }
            elseif ((int) $game['ganador'] == $rival)
            {
                $sets[$clave]['gRival']++;
            }

            /* Un game = un duelo de personajes, para el versus. */
            if ($charYo > 0 && $charRival > 0 && ((int) $game['ganador'] == $idYo || (int) $game['ganador'] == $rival))
            {
                $sets[$clave]['gamesPar'][] = array(
                    "idYo" => $charYo,
                    "idRival" => $charRival,
                    "win" => ((int) $game['ganador'] == $idYo)
                );
            }
        }

        $lista = array_values($sets);
        $orden = array();
        foreach ($lista as $i => $set)
        {
            $orden[$i] = (int) $set['orden'];
        }
        array_multisort($orden, SORT_ASC, $lista);

        return $lista;
    }

    /* ============================================================
       USO DE PERSONAJES EN UN LISTADO DE GAMES
       Devuelve barras ordenadas de mas a menos partidas.
       ============================================================ */
    private function ctrUsoDesdeGames($games, $idYo, $roster)
    {
        $idYo = (int) $idYo;
        $conteo = array();
        $total = 0;
        foreach ($games as $game)
        {
            $idChar = 0;
            if ((int) $game['id_jugador1'] == $idYo)
            {
                $idChar = (int) $game['id_personaje1'];
            }
            else
            {
                $idChar = (int) $game['id_personaje2'];
            }
            if ($idChar < 1)
            {
                continue;
            }
            if (!isset($conteo[$idChar]))
            {
                $conteo[$idChar] = 0;
            }
            $conteo[$idChar]++;
            $total++;
        }

        $lista = array();
        foreach ($conteo as $idChar => $veces)
        {
            if (!isset($roster[$idChar]))
            {
                continue;
            }
            $lista[] = array(
                "id" => $idChar,
                "nombre" => $roster[$idChar]['nombre'],
                "emoji" => $roster[$idChar]['emoji'],
                "games" => $veces,
                "pct" => ($total > 0) ? round(($veces / $total) * 100) : 0
            );
        }
        $porGames = array();
        $porId = array();
        foreach ($lista as $i => $fila)
        {
            $porGames[$i] = $fila['games'];
            $porId[$i] = $fila['id'];
        }
        if ($lista)
        {
            array_multisort($porGames, SORT_DESC, $porId, SORT_ASC, $lista);
        }

        $max = 0;
        if ($lista)
        {
            $max = (int) $lista[0]['games'];
        }
        foreach ($lista as $i => $fila)
        {
            $lista[$i]['ancho'] = ($max > 0) ? round(($fila['games'] / $max) * 100) : 0;
        }

        return array("total" => $total, "lista" => $lista);
    }

    /* ============================================================
       PERFIL COMPLETO DE UN JUGADOR (el pedido por id o el de sesion)
       ============================================================ */
    public function ctrSacarPerfil($idJugador)
    {
        $idJugador = (int) $idJugador;
        $jugador = UsuariosModel::mdlSacarUsu("jugador", $idJugador);
        $games = PerfilModel::mdlSacarGamesJugador($idJugador);
        $roster = PersonajeController::ctrSacarRoster();
        $ctrlTemp = new TemporadaController();
        $partidasC = new PartidasController();
        $inicioTemp = $ctrlTemp->ctrFechaInicioTemporada($ctrlTemp->ctrTemporadaActual());
        $marcaInicio = strtotime($inicioTemp);

        $gamesTemp = array();
        foreach ($games as $game)
        {
            if (strtotime($game['fecha_inicio']) >= $marcaInicio)
            {
                $gamesTemp[] = $game;
            }
        }

        $usoTotal = $this->ctrUsoDesdeGames($games, $idJugador, $roster);
        $usoTemp = $this->ctrUsoDesdeGames($gamesTemp, $idJugador, $roster);
        $main = null;
        if ($usoTotal['lista'])
        {
            $main = $usoTotal['lista'][0];
        }

        $sets = $this->ctrAgruparSets($games, $idJugador);
        $torneosIds = array();
        foreach ($sets as $set)
        {
            $idT = (int) $set['id_torneo'];
            if (!isset($torneosIds[$idT]))
            {
                $torneosIds[$idT] = array(
                    "id_torneo" => $idT,
                    "nombre" => $set['nombre'],
                    "img" => $set['img'],
                    "fecha_inicio" => $set['fecha_inicio'],
                    "lugar" => $set['lugar'],
                    "max_entrant" => $set['max_entrant'],
                    "estado" => $set['estado'],
                    "id_region" => $set['id_region'],
                    "sets" => array()
                );
            }
            $torneosIds[$idT]['sets'][] = $set;
        }

        $eventos = array_values($torneosIds);
        $fechas = array();
        foreach ($eventos as $i => $ev)
        {
            $fechas[$i] = strtotime($ev['fecha_inicio']);
        }
        if ($eventos)
        {
            array_multisort($fechas, SORT_DESC, $eventos);
        }

        foreach ($eventos as $i => $ev)
        {
            $filaSt = null;
            if (!empty($ev['estado']))
            {
                $filaSt = $partidasC->ctrSacarStandingJugador($ev['id_torneo'], $idJugador);
            }
            $eventos[$i]['puesto'] = $filaSt ? (int) $filaSt['puesto'] : 0;
            $eventos[$i]['seed'] = $filaSt ? (int) $filaSt['seed'] : 0;
            $eventos[$i]['bloques'] = $filaSt ? (int) $filaSt['bloques'] : 0;
            $eventos[$i]['textoPuesto'] = $filaSt ? $this->ctrTextoPuesto($filaSt['puesto']) : "—";

            /* Seed de cada inscrito: para el # del set y el upset. */
            $mapaSeed = array();
            $filasSeed = TorneoModel::mdlSacarRegistrosDelTorneoEspecifico("torneo_jugador", "id_torneos", $ev['id_torneo']);
            foreach ($filasSeed as $filaSeed)
            {
                $mapaSeed[(int) $filaSeed['id_jugador']] = (int) $filaSeed['seed'];
            }
            $eventos[$i]['mapaSeed'] = $mapaSeed;
        }

        $form = array_slice($eventos, 0, 10);

        /* Nicks de rivales */
        $idsRival = array();
        foreach ($sets as $set)
        {
            $idsRival[(int) $set['idRival']] = (int) $set['idRival'];
        }
        $filasRival = PerfilModel::mdlSacarJugadoresPorIds($idsRival);
        $mapaRival = array();
        foreach ($filasRival as $fila)
        {
            $mapaRival[(int) $fila['id']] = $fila;
        }

        $cerradas = $ctrlTemp->ctrSacarTemporadasCerradas();
        $tempPub = $cerradas ? (int) $cerradas[count($cerradas) - 1] : 0;
        $rankingPub = ($tempPub > 0) ? $ctrlTemp->ctrSacarRankingPagina($tempPub) : array();
        $puestoRank = array();
        $p = 1;
        foreach ($rankingPub as $filaRk)
        {
            $puestoRank[$filaRk['usuario']] = $p;
            $p++;
        }

        $versus = $this->ctrArmarVersus($sets, $mapaRival, $roster, $idJugador);
        $victorias = $this->ctrArmarVictorias($sets, $mapaRival, $puestoRank, $roster);
        $nicks = array();
        if ($jugador)
        {
            $nicks[(int) $jugador['id']] = $jugador['usuario'];
        }
        foreach ($mapaRival as $idR => $filaR)
        {
            $nicks[(int) $idR] = $filaR['usuario'];
        }

        return array(
            "jugador" => $jugador,
            "main" => $main,
            "usoTotal" => $usoTotal,
            "usoTemp" => $usoTemp,
            "form" => $form,
            "eventos" => $eventos,
            "versus" => $versus,
            "victorias" => $victorias,
            "tempPub" => $tempPub,
            "puestoRank" => $puestoRank,
            "nicks" => $nicks
        );
    }

    /* ============================================================
       VERSUS: UN BLOQUE POR RIVAL HUMANO
       Set count, games, racha, personajes y % .
       ============================================================ */
    private function ctrArmarVersus($sets, $mapaRival, $roster, $idYo)
    {
        $porRival = array();
        foreach ($sets as $set)
        {
            $idR = (int) $set['idRival'];
            if (!isset($mapaRival[$idR]))
            {
                continue;
            }
            $nick = $mapaRival[$idR]['usuario'];
            if (strpos($nick, "NPC") === 0)
            {
                continue;
            }
            if (!isset($porRival[$idR]))
            {
                $porRival[$idR] = array(
                    "id" => $idR,
                    "usuario" => $nick,
                    "setsW" => 0,
                    "setsL" => 0,
                    "gamesW" => 0,
                    "gamesL" => 0,
                    "losersW" => 0,
                    "losersL" => 0,
                    "last" => array(),
                    "charsYo" => array(),
                    "charsRival" => array(),
                    "pares" => array()
                );
            }
            /* Variantes: cuento games (partidas), no sets. */
            if (!empty($set['gamesPar']))
            {
                foreach ($set['gamesPar'] as $gp)
                {
                    $idCY = (int) $gp['idYo'];
                    $idCR = (int) $gp['idRival'];
                    if ($idCY < 1 || $idCR < 1)
                    {
                        continue;
                    }
                    $clavePar = $idCY."x".$idCR;
                    if (!isset($porRival[$idR]['pares'][$clavePar]))
                    {
                        $porRival[$idR]['pares'][$clavePar] = array(
                            "idYo" => $idCY,
                            "idRival" => $idCR,
                            "w" => 0,
                            "l" => 0,
                            "n" => 0
                        );
                    }
                    if (!empty($gp['win']))
                    {
                        $porRival[$idR]['pares'][$clavePar]['w']++;
                    }
                    else
                    {
                        $porRival[$idR]['pares'][$clavePar]['l']++;
                    }
                    $porRival[$idR]['pares'][$clavePar]['n']++;
                }
            }

            if ($set['gYo'] == $set['gRival'])
            {
                continue;
            }
            $gano = ($set['gYo'] > $set['gRival']);
            if ($gano)
            {
                $porRival[$idR]['setsW']++;
            }
            else
            {
                $porRival[$idR]['setsL']++;
            }
            $porRival[$idR]['gamesW'] += $set['gYo'];
            $porRival[$idR]['gamesL'] += $set['gRival'];
            if ($this->ctrEsRondaLosers($set['ronda'], $set['pools'], $set['max_entrant']))
            {
                if ($gano)
                {
                    $porRival[$idR]['losersW']++;
                }
                else
                {
                    $porRival[$idR]['losersL']++;
                }
            }
            $porRival[$idR]['last'][] = array("win" => $gano, "orden" => $set['orden']);
            foreach ($set['charsYo'] as $c)
            {
                if (!isset($porRival[$idR]['charsYo'][$c]))
                {
                    $porRival[$idR]['charsYo'][$c] = 0;
                }
                $porRival[$idR]['charsYo'][$c]++;
            }
            foreach ($set['charsRival'] as $c)
            {
                if (!isset($porRival[$idR]['charsRival'][$c]))
                {
                    $porRival[$idR]['charsRival'][$c] = 0;
                }
                $porRival[$idR]['charsRival'][$c]++;
            }

        }

        $lista = array_values($porRival);
        foreach ($lista as $i => $fila)
        {
            $setsTot = $fila['setsW'] + $fila['setsL'];
            $gamesTot = $fila['gamesW'] + $fila['gamesL'];
            $lista[$i]['setsTot'] = $setsTot;
            $lista[$i]['pctSets'] = ($setsTot > 0) ? round(($fila['setsW'] / $setsTot) * 100) : 0;
            $lista[$i]['pctGames'] = ($gamesTot > 0) ? round(($fila['gamesW'] / $gamesTot) * 100) : 0;
            $lista[$i]['vaGanando'] = ($fila['setsW'] > $fila['setsL']);
            $lista[$i]['empate'] = ($fila['setsW'] == $fila['setsL']);

            $ult = $fila['last'];
            $ord = array();
            foreach ($ult as $k => $u)
            {
                $ord[$k] = $u['orden'];
            }
            if ($ult)
            {
                array_multisort($ord, SORT_DESC, $ult);
            }
            $lista[$i]['last5'] = array_slice($ult, 0, 5);
            $lista[$i]['racha'] = $this->ctrRacha($ult);
            $lista[$i]['iconosYo'] = $this->ctrTopChars($fila['charsYo'], $roster, 3);
            $lista[$i]['iconosRival'] = $this->ctrTopChars($fila['charsRival'], $roster, 3);
            $lista[$i]['matchups'] = $this->ctrArmarMatchups($fila['pares'], $roster);
        }

        $porSets = array();
        $porNick = array();
        foreach ($lista as $i => $fila)
        {
            $porSets[$i] = $fila['setsTot'];
            $porNick[$i] = strtolower($fila['usuario']);
        }
        if ($lista)
        {
            array_multisort($porSets, SORT_DESC, $porNick, SORT_ASC, $lista);
        }

        return $lista;
    }

    /* ============================================================
       RACHA ACTUAL (ultimos sets, el mas reciente primero)
       ============================================================ */
    private function ctrRacha($ultimosDesc)
    {
        if (!$ultimosDesc)
        {
            return array("win" => true, "n" => 0);
        }
        $tipo = !empty($ultimosDesc[0]['win']);
        $n = 0;
        foreach ($ultimosDesc as $u)
        {
            if ((!empty($u['win'])) != $tipo)
            {
                break;
            }
            $n++;
        }

        return array("win" => $tipo, "n" => $n);
    }

    /* ============================================================
       PERSONAJE DEL SET
       El que mas games ha salido; si empatan, el ultimo.
       ============================================================ */
    private function ctrCharDeSet($ids)
    {
        if (!$ids)
        {
            return 0;
        }
        $conteo = array();
        $ultimo = 0;
        foreach ($ids as $id)
        {
            $id = (int) $id;
            if ($id < 1)
            {
                continue;
            }
            $ultimo = $id;
            if (!isset($conteo[$id]))
            {
                $conteo[$id] = 0;
            }
            $conteo[$id]++;
        }
        if (!$conteo)
        {
            return 0;
        }
        $max = 0;
        $elegido = $ultimo;
        foreach ($conteo as $id => $n)
        {
            if ($n > $max)
            {
                $max = $n;
                $elegido = (int) $id;
            }
        }

        return $elegido;
    }

    /* ============================================================
       VARIANTES DE PERSONAJE CONTRA UN RIVAL
       Hasta 3 pares mas jugados. W-L son games, no sets.
       ============================================================ */
    private function ctrArmarMatchups($pares, $roster)
    {
        $lista = array();
        foreach ($pares as $par)
        {
            $idYo = (int) $par['idYo'];
            $idR = (int) $par['idRival'];
            if (!isset($roster[$idYo]) || !isset($roster[$idR]))
            {
                continue;
            }
            $lista[] = array(
                "emojiYo" => $roster[$idYo]['emoji'],
                "nombreYo" => $roster[$idYo]['nombre'],
                "emojiRival" => $roster[$idR]['emoji'],
                "nombreRival" => $roster[$idR]['nombre'],
                "w" => (int) $par['w'],
                "l" => (int) $par['l'],
                "n" => (int) $par['n']
            );
        }
        $porN = array();
        $porW = array();
        foreach ($lista as $i => $f)
        {
            $porN[$i] = $f['n'];
            $porW[$i] = $f['w'];
        }
        if ($lista)
        {
            array_multisort($porN, SORT_DESC, $porW, SORT_DESC, $lista);
        }

        return array_slice($lista, 0, 3);
    }

    /* ============================================================
       TOP PERSONAJES POR USOS (para iconos del versus)
       ============================================================ */
    private function ctrTopChars($conteo, $roster, $limite)
    {
        $lista = array();
        foreach ($conteo as $idChar => $veces)
        {
            if (!isset($roster[$idChar]))
            {
                continue;
            }
            $lista[] = array(
                "emoji" => $roster[$idChar]['emoji'],
                "nombre" => $roster[$idChar]['nombre'],
                "veces" => $veces
            );
        }
        $porV = array();
        foreach ($lista as $i => $f)
        {
            $porV[$i] = $f['veces'];
        }
        if ($lista)
        {
            array_multisort($porV, SORT_DESC, $lista);
        }

        return array_slice($lista, 0, $limite);
    }

    /* ============================================================
       MEJORES VICTORIAS
       Hasta 10 rivales humanos a los que se ha ganado en todo
       el historial. Orden: primero quien esta en el ranking
       publicado (aunque tenga menos puntos por inactividad),
       y dentro de cada grupo de mas puntos a menos.
       A cada rival le pongo su personaje mas jugado de siempre.
       ============================================================ */
    private function ctrArmarVictorias($sets, $mapaRival, $puestoRank, $roster)
    {
        $wins = array();
        foreach ($sets as $set)
        {
            if ($set['gYo'] <= $set['gRival'])
            {
                continue;
            }
            $idR = (int) $set['idRival'];
            if (!isset($mapaRival[$idR]))
            {
                continue;
            }
            $nick = $mapaRival[$idR]['usuario'];
            if (strpos($nick, "NPC") === 0 || $nick == "admin")
            {
                continue;
            }
            if (!isset($wins[$idR]))
            {
                $rank = isset($puestoRank[$nick]) ? (int) $puestoRank[$nick] : 0;
                $wins[$idR] = array(
                    "id" => $idR,
                    "usuario" => $nick,
                    "veces" => 0,
                    "rank" => $rank,
                    "enRank" => ($rank > 0) ? 1 : 0,
                    "puntos" => (int) $mapaRival[$idR]['puntuacion'],
                    "charEmoji" => "",
                    "charNombre" => ""
                );
            }
            $wins[$idR]['veces']++;
        }

        $lista = array_values($wins);
        $porGrupo = array();
        $porPts = array();
        foreach ($lista as $i => $f)
        {
            $porGrupo[$i] = $f['enRank'];
            $porPts[$i] = $f['puntos'];
        }
        if ($lista)
        {
            array_multisort($porGrupo, SORT_DESC, $porPts, SORT_DESC, $lista);
        }

        $lista = array_slice($lista, 0, 10);

        /* Main de todos los tiempos solo de estos 10 rivales. */
        $idsWin = array();
        foreach ($lista as $f)
        {
            $idsWin[] = (int) $f['id'];
        }
        $mains = PerfilModel::mdlSacarMainCharsPorIds($idsWin);
        foreach ($lista as $i => $f)
        {
            $idChar = isset($mains[$f['id']]) ? (int) $mains[$f['id']] : 0;
            if ($idChar > 0 && isset($roster[$idChar]))
            {
                $lista[$i]['charEmoji'] = $roster[$idChar]['emoji'];
                $lista[$i]['charNombre'] = $roster[$idChar]['nombre'];
            }
        }

        return $lista;
    }

}
