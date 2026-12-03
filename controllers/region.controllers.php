<?php

class RegionController
{
    public function ctrSacarRegion($id)/*Sacar registros mediante el id*/
    {
        $tabla = "region";
        $respuesta = RegionModel::mdlSacarRegion($tabla, $id);
        return $respuesta;
    }

    public function ctrSacarRegiones()
    {
        $tabla = "region";
        $respuesta = RegionModel::mdlSacarRegiones($tabla);
        return $respuesta;
    }

    /* ============================================================
       COLOR DE CADA REGION (calendario)
       fondo = barra; tinta = texto. Ids 1-8 = localidades iniciales.
       ============================================================ */
    public function ctrPaletaRegiones()
    {
        return array(
            1 => array("fondo" => "#e67e22", "tinta" => "#fff"),
            2 => array("fondo" => "#27ae60", "tinta" => "#fff"),
            3 => array("fondo" => "#c0392b", "tinta" => "#fff"),
            4 => array("fondo" => "#2980b9", "tinta" => "#fff"),
            5 => array("fondo" => "#c0398b", "tinta" => "#fff"),
            6 => array("fondo" => "#f1c40f", "tinta" => "#1b2032"),
            7 => array("fondo" => "#7b1e1e", "tinta" => "#fff"),
            8 => array("fondo" => "#d35400", "tinta" => "#fff")
        );
    }

    /* ============================================================
       COLORES PARA REGIONES NUEVAS (id distinto de 1-8)
       Ninguno coincide con la paleta fija. El id 9 usa el primero,
       el 10 el segundo, y asi en orden. El mismo id siempre el mismo color.
       ============================================================ */
    public function ctrPaletaRegionesExtra()
    {
        return array(
            array("fondo" => "#8e44ad", "tinta" => "#fff"),
            array("fondo" => "#16a085", "tinta" => "#fff"),
            array("fondo" => "#2c3e50", "tinta" => "#fff"),
            array("fondo" => "#e91e63", "tinta" => "#fff"),
            array("fondo" => "#00acc1", "tinta" => "#fff"),
            array("fondo" => "#6c5ce7", "tinta" => "#fff"),
            array("fondo" => "#341f97", "tinta" => "#fff"),
            array("fondo" => "#b53471", "tinta" => "#fff"),
            array("fondo" => "#3867d6", "tinta" => "#fff"),
            array("fondo" => "#00b894", "tinta" => "#fff"),
            array("fondo" => "#222f3e", "tinta" => "#fff"),
            array("fondo" => "#fd79a8", "tinta" => "#1b2032"),
            array("fondo" => "#a3cb38", "tinta" => "#1b2032"),
            array("fondo" => "#4a235a", "tinta" => "#fff"),
            array("fondo" => "#1e8449", "tinta" => "#fff"),
            array("fondo" => "#5d4e75", "tinta" => "#fff"),
            array("fondo" => "#117864", "tinta" => "#fff"),
            array("fondo" => "#1a5276", "tinta" => "#fff"),
            array("fondo" => "#922b21", "tinta" => "#fff"),
            array("fondo" => "#5b2c6f", "tinta" => "#fff")
        );
    }

    /* ============================================================
       DISTANCIA CIRCULAR ENTRE DOS TONOS (0-360)
       ============================================================ */
    public function ctrDistanciaTono($a, $b)
    {
        $d = abs((float) $a - (float) $b);
        if ($d > 180)
        {
            $d = 360 - $d;
        }
        return $d;
    }

    /* ============================================================
       TONO HSL A PARTIR DE UN HEX (#rrggbb)
       ============================================================ */
    public function ctrTonoDeHex($hex)
    {
        $hex = ltrim(strtolower((string) $hex), "#");
        $r = hexdec(substr($hex, 0, 2)) / 255;
        $g = hexdec(substr($hex, 2, 2)) / 255;
        $b = hexdec(substr($hex, 4, 2)) / 255;
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $delta = $max - $min;
        if ($delta < 0.0001)
        {
            return 0.0;
        }
        if ($max == $r)
        {
            $h = fmod((($g - $b) / $delta), 6);
        }
        elseif ($max == $g)
        {
            $h = (($b - $r) / $delta) + 2;
        }
        else
        {
            $h = (($r - $g) / $delta) + 4;
        }
        $h = $h * 60;
        if ($h < 0)
        {
            $h += 360;
        }
        return $h;
    }

    /* ============================================================
       HEX A PARTIR DE HSL (s y l en 0-100)
       ============================================================ */
    public function ctrHexDeHsl($h, $s, $l)
    {
        $h = fmod((float) $h, 360);
        if ($h < 0)
        {
            $h += 360;
        }
        $s = max(0, min(100, (float) $s)) / 100;
        $l = max(0, min(100, (float) $l)) / 100;
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;
        $r = 0;
        $g = 0;
        $b = 0;
        if ($h < 60)
        {
            $r = $c;
            $g = $x;
        }
        elseif ($h < 120)
        {
            $r = $x;
            $g = $c;
        }
        elseif ($h < 180)
        {
            $g = $c;
            $b = $x;
        }
        elseif ($h < 240)
        {
            $g = $x;
            $b = $c;
        }
        elseif ($h < 300)
        {
            $r = $x;
            $b = $c;
        }
        else
        {
            $r = $c;
            $b = $x;
        }
        $r = (int) round(($r + $m) * 255);
        $g = (int) round(($g + $m) * 255);
        $b = (int) round(($b + $m) * 255);
        return sprintf("#%02x%02x%02x", $r, $g, $b);
    }

    /* ============================================================
       TONOS YA USADOS (fijos + extra) PARA NO PISARLOS
       ============================================================ */
    public function ctrTonosOcupados()
    {
        $tonos = array();
        foreach ($this->ctrPaletaRegiones() as $par)
        {
            $tonos[] = $this->ctrTonoDeHex($par["fondo"]);
        }
        foreach ($this->ctrPaletaRegionesExtra() as $par)
        {
            $tonos[] = $this->ctrTonoDeHex($par["fondo"]);
        }
        return $tonos;
    }

    /* ============================================================
       COLOR GENERADO SI SE ACABAN LOS EXTRA
       Mismo id = mismo color. Tono alejado (>= 22) de los ya usados.
       ============================================================ */
    public function ctrColorRegionGenerado($id)
    {
        $id = (int) $id;
        $ocupados = $this->ctrTonosOcupados();
        $base = fmod(24 + ($id * 137.508), 360);
        $elegido = $base;
        $k = 0;
        while ($k < 48)
        {
            $candidato = fmod($base + ($k * 13), 360);
            $libre = true;
            foreach ($ocupados as $t)
            {
                if ($this->ctrDistanciaTono($candidato, $t) < 22)
                {
                    $libre = false;
                    break;
                }
            }
            if ($libre)
            {
                $elegido = $candidato;
                break;
            }
            $k++;
        }
        $fondo = $this->ctrHexDeHsl($elegido, 62, 38);
        return array("fondo" => $fondo, "tinta" => "#fff");
    }

    public function ctrColorRegion($id)
    {
        $id = (int) $id;
        $paleta = $this->ctrPaletaRegiones();
        if (isset($paleta[$id]))
        {
            return $paleta[$id];
        }

        $extras = $this->ctrPaletaRegionesExtra();
        $indice = $id - 9;
        if ($indice >= 0 && $indice < count($extras))
        {
            return $extras[$indice];
        }

        return $this->ctrColorRegionGenerado($id);
    }
}