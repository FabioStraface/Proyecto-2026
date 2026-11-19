<?php
/* ============================================================
   URLS AMIGABLES
   Traduce /torneo/13/pools a $_GET (ruta, id, pool...) y
   genera enlaces sin &id= ni &vista=.
   ============================================================ */
class Ruta
{
    /* Carpeta publica de la app (/Proyecto-2026 o vacio si esta en raiz). */
    public static function baseWeb()
    {
        $dir = str_replace("\\", "/", dirname(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : "/"));
        $dir = rtrim($dir, "/");
        if ($dir == "" || $dir == "." || $dir == "\\")
        {
            return "";
        }
        return $dir;
    }

    /* Para <base href>: assets y enlaces relativos funcionan en /torneo/13. */
    public static function baseHref()
    {
        $b = self::baseWeb();
        return ($b == "") ? "/" : $b."/";
    }

    /* Ruta absoluta para header Location. */
    public static function abs($rel)
    {
        $rel = ltrim((string) $rel, "/");
        $query = "";
        $pos = strpos($rel, "?");
        if ($pos !== false)
        {
            $query = substr($rel, $pos);
            $rel = substr($rel, 0, $pos);
        }
        $base = self::baseWeb();
        if ($base == "")
        {
            return "/".$rel.$query;
        }
        return $base."/".$rel.$query;
    }

    /* ============================================================
       LEE LA URI Y RELLENA $_GET
       Soporta slashes nuevos y el formato viejo pagina&id=1.
       ============================================================ */
    public static function arrancar()
    {
        $uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : "";
        $path = parse_url($uri, PHP_URL_PATH);
        $base = self::baseWeb();
        if ($base != "" && strpos($path, $base) === 0)
        {
            $path = substr($path, strlen($base));
        }
        $path = trim($path, "/");
        if ($path == "" || $path == "index.php")
        {
            return;
        }

        /* Formato antiguo: blog-single&id=13 */
        if (strpos($path, "&") !== false)
        {
            self::parsearAntiguo($path);
            return;
        }

        $seg = explode("/", $path);
        $limpios = array();
        foreach ($seg as $p)
        {
            if ($p !== "")
            {
                $limpios[] = $p;
            }
        }
        self::parsearSegmentos($limpios);
    }

    /* blog-single&id=13&pool=2 -> mismos $_GET de siempre */
    private static function parsearAntiguo($path)
    {
        $trozos = explode("&", $path);
        $_GET['ruta'] = $trozos[0];
        $n = count($trozos);
        for ($i = 1; $i < $n; $i++)
        {
            $kv = array();
            parse_str($trozos[$i], $kv);
            foreach ($kv as $k => $v)
            {
                $_GET[$k] = $v;
            }
        }
    }

    private static function parsearSegmentos($seg)
    {
        $n = count($seg);
        if ($n < 1)
        {
            return;
        }

        /* pagina/N al final: /torneos/pagina/2 */
        if ($n >= 2 && $seg[$n - 2] == "pagina" && ctype_digit((string) $seg[$n - 1]))
        {
            $_GET['pagina'] = (int) $seg[$n - 1];
            array_splice($seg, $n - 2, 2);
            $n = count($seg);
        }

        $slug = $seg[0];

        /* Listado antiguo con sidebar: ya no es el de nav, se deja por si llega un enlace viejo. */
        if ($slug == "blog-sidebar")
        {
            $_GET['ruta'] = "blog-sidebar";
            if ($n >= 3 && $seg[1] == "region" && ctype_digit((string) $seg[2]))
            {
                $_GET['region'] = (int) $seg[2];
            }
            return;
        }

        /* Listado publico: /torneos (estetica Blog Feo). /blog sigue valiendo. */
        if ($slug == "torneos" || $slug == "blog")
        {
            /* Enlace viejo: /blog/torneo/13[/vista] -> misma ficha que /torneo/13. */
            if ($slug == "blog" && $n >= 3 && $seg[1] == "torneo" && ctype_digit((string) $seg[2]))
            {
                $_GET['ruta'] = "blog-torneo";
                $_GET['id'] = (int) $seg[2];
                $vistaBlog = ($n >= 4) ? (string) $seg[3] : "inicio";
                $vistasOk = array("inicio", "registro", "asistentes", "resultados", "bracket");
                $_GET['vista'] = in_array($vistaBlog, $vistasOk, true) ? $vistaBlog : "inicio";
                return;
            }
            $_GET['ruta'] = "blog";
            if ($n >= 2 && $seg[1] == "ultimos")
            {
                $_GET['vista'] = "ultimos";
                return;
            }
            if ($n >= 3 && $seg[1] == "region" && ctype_digit((string) $seg[2]))
            {
                $_GET['region'] = (int) $seg[2];
            }
            return;
        }

        if ($slug == "torneo" || $slug == "blog-single" || $slug == "torneo-resumen" || $slug == "bracket-pools" || $slug == "bracket-final" || $slug == "torneo-participantes" || $slug == "torneo-posicionamiento")
        {
            self::parsearTorneo($slug, $seg);
            return;
        }

        if ($slug == "perfil")
        {
            $_GET['ruta'] = "perfil";
            if ($n == 1)
            {
                return;
            }
            if ($seg[1] == "torneos" || $seg[1] == "versus")
            {
                $_GET['vista'] = $seg[1];
                return;
            }
            if (ctype_digit((string) $seg[1]))
            {
                $_GET['id'] = (int) $seg[1];
                if ($n >= 3 && ($seg[2] == "torneos" || $seg[2] == "versus"))
                {
                    $_GET['vista'] = $seg[2];
                }
            }
            return;
        }

        if ($slug == "rankings" || $slug == "casoestudio")
        {
            $_GET['ruta'] = ($slug == "casoestudio") ? "casoestudio" : "rankings";
            if ($n >= 2 && ctype_digit((string) $seg[1]))
            {
                $_GET['temporada'] = (int) $seg[1];
            }
            return;
        }

        if ($slug == "jugadores")
        {
            $_GET['ruta'] = "jugadores";
            return;
        }

        if ($slug == "editar-perfil")
        {
            $_GET['ruta'] = "editar-perfil";
            return;
        }

        /* Listado de torneos creados por el logueado. */
        if ($slug == "mis-torneos")
        {
            $_GET['ruta'] = "mis-torneos";
            if ($n >= 2 && $seg[1] == "crear")
            {
                $_GET['vista'] = "crear";
            }
            /* Edicion: /mis-torneos/editar/12 */
            if ($n >= 3 && $seg[1] == "editar" && ctype_digit((string) $seg[2]))
            {
                $_GET['vista'] = "editar";
                $_GET['id'] = (int) $seg[2];
            }
            return;
        }

        /* calendario | calendario/2026/11[/region/N] */
        if ($slug == "calendario")
        {
            $_GET['ruta'] = "calendario";
            $idxCal = 1;
            if ($n >= 3 && ctype_digit((string) $seg[1]) && ctype_digit((string) $seg[2]))
            {
                $_GET['anio'] = (int) $seg[1];
                $_GET['mes'] = (int) $seg[2];
                $idxCal = 3;
            }
            if ($n >= ($idxCal + 2) && $seg[$idxCal] == "region" && ctype_digit((string) $seg[$idxCal + 1]))
            {
                $_GET['region'] = (int) $seg[$idxCal + 1];
            }
            return;
        }

        $_GET['ruta'] = $slug;
        if ($n >= 2 && ctype_digit((string) $seg[1]))
        {
            $_GET['id'] = (int) $seg[1];
        }
    }

    /* /torneo/13/pool/2 y equivalentes viejos con slash */
    private static function parsearTorneo($slug, $seg)
    {
        $n = count($seg);
        $id = 0;
        $idx = 1;
        if ($n >= 2 && ctype_digit((string) $seg[1]))
        {
            $id = (int) $seg[1];
            $idx = 2;
        }
        $_GET['id'] = $id;

        $resto = ($n > $idx) ? $seg[$idx] : "";
        /* /blog-single/13: ficha vieja con sidebar (enlaces antiguos). */
        if ($slug == "blog-single")
        {
            $_GET['ruta'] = "blog-single";
            return;
        }
        /* /torneo/13 y /torneo/13/registro|asistentes|resultados: ficha con tnav. */
        $vistasFicha = array("inicio", "registro", "asistentes", "resultados", "bracket");
        if ($slug == "torneo" && ($resto == "" || in_array($resto, $vistasFicha, true)))
        {
            $_GET['ruta'] = "blog-torneo";
            $_GET['vista'] = ($resto == "" || $resto == "inicio") ? "inicio" : $resto;
            return;
        }
        if ($slug == "torneo-resumen" || $resto == "pools")
        {
            $_GET['ruta'] = "torneo-resumen";
            return;
        }
        if ($slug == "bracket-pools" || $resto == "pool")
        {
            $_GET['ruta'] = "bracket-pools";
            $poolPos = ($resto == "pool") ? $idx + 1 : $idx;
            if ($n > $poolPos && ctype_digit((string) $seg[$poolPos]))
            {
                $_GET['pool'] = (int) $seg[$poolPos];
            }
            elseif ($slug == "bracket-pools" && $n > $idx && ctype_digit((string) $seg[$idx]))
            {
                $_GET['pool'] = (int) $seg[$idx];
            }
            return;
        }
        if ($slug == "bracket-final" || $resto == "final")
        {
            $_GET['ruta'] = "bracket-final";
            return;
        }
        if ($slug == "torneo-participantes" || $resto == "participantes")
        {
            $_GET['ruta'] = "torneo-participantes";
            return;
        }
        if ($slug == "torneo-posicionamiento" || $resto == "posicionamiento")
        {
            $_GET['ruta'] = "torneo-posicionamiento";
            return;
        }

        $_GET['ruta'] = "blog-single";
    }

    /* ============================================================
       ARMA EL ENLACE AMIGABLE
       $clave = nombre interno del modulo (blog-single, perfil...).
       ============================================================ */
    public static function url($clave, $id = 0, $extra = array())
    {
        $id = (int) $id;
        $pool = isset($extra['pool']) ? (int) $extra['pool'] : 0;
        $vista = isset($extra['vista']) ? (string) $extra['vista'] : "";
        $region = isset($extra['region']) ? (int) $extra['region'] : 0;
        $pagina = isset($extra['pagina']) ? (int) $extra['pagina'] : 0;
        $temporada = isset($extra['temporada']) ? (int) $extra['temporada'] : 0;
        $anim = !empty($extra['anim']);

        switch ($clave)
        {
            case "blog-sidebar":
                $u = "blog-sidebar";
                if ($region > 0)
                {
                    $u .= "/region/".$region;
                }
                if ($pagina > 1)
                {
                    $u .= "/pagina/".$pagina;
                }
                return $u;
            /* Listado publico: siempre /torneos, aunque el modulo interno se llame blog. */
            case "blog":
            case "torneos":
                if ($vista == "ultimos")
                {
                    return "torneos/ultimos";
                }
                $u = "torneos";
                if ($region > 0)
                {
                    $u .= "/region/".$region;
                }
                if ($pagina > 1)
                {
                    $u .= "/pagina/".$pagina;
                }
                return $u;
            case "blog-single":
                return "torneo/".$id;
            /* Ficha publica: /torneo/13[/registro|asistentes|resultados]. */
            case "torneo":
            case "blog-torneo":
                $u = "torneo/".$id;
                if ($vista != "" && $vista != "inicio")
                {
                    $u .= "/".$vista;
                }
                return $u;
            case "torneo-resumen":
                return self::conQuery("torneo/".$id."/pools", $anim, $extra);
            case "bracket-pools":
                $u = "torneo/".$id."/pool/".(($pool > 0) ? $pool : 1);
                return self::conQuery($u, $anim, $extra);
            case "bracket-final":
                return self::conQuery("torneo/".$id."/final", $anim, $extra);
            case "torneo-participantes":
                return self::conQuery("torneo/".$id."/participantes", false, $extra);
            case "torneo-posicionamiento":
                return self::conQuery("torneo/".$id."/posicionamiento", false, $extra);
            case "perfil":
                $u = "perfil";
                if ($id > 0)
                {
                    $u .= "/".$id;
                }
                if ($vista == "torneos" || $vista == "versus")
                {
                    $u .= "/".$vista;
                }
                return $u;
            case "rankings":
            case "casoestudio":
                $u = "rankings";
                if ($temporada > 0)
                {
                    $u .= "/".$temporada;
                }
                return $u;
            case "jugadores":
                $u = "jugadores";
                if ($pagina > 1)
                {
                    $u .= "/pagina/".$pagina;
                }
                return $u;
            case "editar-perfil":
                return "editar-perfil";
            case "mis-torneos":
                if ($vista == "crear")
                {
                    return "mis-torneos/crear";
                }
                if ($vista == "editar" && $id > 0)
                {
                    return "mis-torneos/editar/".$id;
                }
                $u = "mis-torneos";
                if ($pagina > 1)
                {
                    $u .= "/pagina/".$pagina;
                }
                return $u;
            case "login":
                $u = "login";
                $volver = isset($extra["volver"]) ? self::destinoLoginPermitido($extra["volver"]) : "";
                if ($volver != "")
                {
                    $u .= "?volver=".rawurlencode($volver);
                }
                return $u;
            case "calendario":
                $anioU = isset($extra['anio']) ? (int) $extra['anio'] : 0;
                $mesU = isset($extra['mes']) ? (int) $extra['mes'] : 0;
                if ($anioU >= 2020 && $mesU >= 1 && $mesU <= 12)
                {
                    $u = "calendario/".$anioU."/".$mesU;
                }
                else
                {
                    $u = "calendario";
                }
                if ($region > 0)
                {
                    $u .= "/region/".$region;
                }
                return $u;
            default:
                return $clave;
        }
    }

    /* /torneos + pagina 2 => torneos/pagina/2 */
    public static function conPagina($lugar, $n)
    {
        $lugar = rtrim((string) $lugar, "/");
        $lugar = preg_replace('#/pagina/\d+$#', "", $lugar);
        $n = (int) $n;
        if ($n <= 1)
        {
            return ($lugar == "") ? "inicio" : $lugar;
        }
        return $lugar."/pagina/".$n;
    }

    /* Ruta actual (sin carpeta de la app) para volver tras el login. */
    public static function rutaActualRel()
    {
        $uri = isset($_SERVER["REQUEST_URI"]) ? $_SERVER["REQUEST_URI"] : "";
        $path = parse_url($uri, PHP_URL_PATH);
        $query = parse_url($uri, PHP_URL_QUERY);
        $base = self::baseWeb();
        if ($base != "" && strpos($path, $base) === 0)
        {
            $path = substr($path, strlen($base));
        }
        $path = trim((string) $path, "/");
        if ($query)
        {
            $path .= "?".$query;
        }

        return $path;
    }

    /* No se vuelve a login/alta/logout/admin: esas no sirven ya logueado. */
    public static function destinoLoginPermitido($rel)
    {
        $rel = ltrim((string) $rel, "/");
        if ($rel == "" || strpos($rel, "..") !== false)
        {
            return "";
        }
        if (!preg_match('#^[a-zA-Z0-9_\-/]+(\?[a-zA-Z0-9_\-=&]+)?$#', $rel))
        {
            return "";
        }
        $path = $rel;
        $pos = strpos($rel, "?");
        if ($pos !== false)
        {
            $path = substr($rel, 0, $pos);
        }
        $primero = strtolower(explode("/", $path)[0]);
        $bloqueados = array("login", "registrate", "logout", "admin", "index.php");
        if (in_array($primero, $bloqueados, true))
        {
            return "";
        }

        return $rel;
    }

    public static function destinoTrasLogin()
    {
        $cand = "";
        if (isset($_POST["volver"]))
        {
            $cand = (string) $_POST["volver"];
        }
        elseif (isset($_GET["volver"]))
        {
            $cand = (string) $_GET["volver"];
        }
        $ok = self::destinoLoginPermitido($cand);
        if ($ok == "")
        {
            return "inicio";
        }

        return $ok;
    }

    /* El cuadro guarda desde=torneos (o el viejo desde=blog) para volver a la ficha. */
    public static function vieneDeBlog($extra = array())
    {
        $val = "";
        if (isset($extra["desde"]))
        {
            $val = (string) $extra["desde"];
        }
        elseif (isset($_GET["desde"]))
        {
            $val = (string) $_GET["desde"];
        }

        return ($val == "torneos" || $val == "blog");
    }

    private static function conAnim($u, $anim)
    {
        return self::conQuery($u, $anim, array());
    }

    /* Junta ?anim=1 y ?desde=torneos sin pisar el otro. */
    private static function conQuery($u, $anim, $extra)
    {
        $qs = array();
        if ($anim)
        {
            $qs[] = "anim=1";
        }
        if (self::vieneDeBlog($extra))
        {
            $qs[] = "desde=torneos";
        }
        if (!$qs)
        {
            return $u;
        }

        return $u."?".implode("&", $qs);
    }
}
