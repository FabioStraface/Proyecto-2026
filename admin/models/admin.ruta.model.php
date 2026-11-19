<?php
/* ============================================================
   URLS AMIGABLES DEL PANEL
   /admin/torneos o /admin/jugador-editar/5 en vez de ?ruta=
   ============================================================ */
class AdminRuta
{
    /* Carpeta web del admin (/Proyecto-2026/admin). */
    public static function baseWeb()
    {
        $dir = str_replace("\\", "/", dirname(isset($_SERVER["SCRIPT_NAME"]) ? $_SERVER["SCRIPT_NAME"] : "/"));
        $dir = rtrim($dir, "/");
        if ($dir == "" || $dir == "." || $dir == "\\")
        {
            return "";
        }
        return $dir;
    }

    /* Para <base href> de css/js/vendor de SB Admin 2. */
    public static function baseHref()
    {
        $b = self::baseWeb();
        return ($b == "") ? "/" : $b."/";
    }

    /* ============================================================
       ASSETS DENTRO DE views/ (css, js, img, vendor, scss)
       El <base href> apunta a /admin/, asi que hay que prefijar views/.
       ============================================================ */
    public static function asset($rel)
    {
        $rel = ltrim((string) $rel, "/");
        return "views/".$rel;
    }

    /* Ruta absoluta dentro del admin. */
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

    /* Sitio publico (un nivel por encima de /admin). */
    public static function absPublico($rel)
    {
        $rel = ltrim((string) $rel, "/");
        $admin = self::baseWeb();
        $publico = ($admin == "") ? "" : dirname($admin);
        if ($publico == "/" || $publico == "\\" || $publico == ".")
        {
            $publico = "";
        }
        if ($publico == "")
        {
            return "/".$rel;
        }
        return $publico."/".$rel;
    }

    /* ============================================================
       LEE /admin/jugadores o /admin/torneo-editar/3
       Rellena $_GET['ruta'] e $_GET['id'] si viene un numero.
       ============================================================ */
    public static function arrancar()
    {
        if (isset($_GET["ruta"]) && $_GET["ruta"] !== "")
        {
            return;
        }

        $uri = isset($_SERVER["REQUEST_URI"]) ? $_SERVER["REQUEST_URI"] : "";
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

        $seg = explode("/", $path);
        $limpios = array();
        foreach ($seg as $p)
        {
            if ($p !== "")
            {
                $limpios[] = $p;
            }
        }
        if (count($limpios) == 0)
        {
            return;
        }

        $_GET["ruta"] = $limpios[0];
        if (isset($limpios[1]) && ctype_digit((string) $limpios[1]))
        {
            $_GET["id"] = (int) $limpios[1];
        }
    }
}
