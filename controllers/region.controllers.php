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
       fondo = barra; tinta = texto. Ids fijos de la tabla region.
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

    public function ctrColorRegion($id)
    {
        $paleta = $this->ctrPaletaRegiones();
        $id = (int) $id;
        if (isset($paleta[$id]))
        {
            return $paleta[$id];
        }

        return array("fondo" => "#64748b", "tinta" => "#fff");
    }
}