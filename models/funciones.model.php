<?php
  
require_once("conexion.model.php");

class Funciones {
    static public function sanar_datos($campo,$tipo,&$error)
    {
        if(isset($campo) && !empty($campo))
        {
            switch($tipo)
            {
                case "string":/*comprueba si es un string*/
                    $campo = filter_var(stripslashes($campo),FILTER_SANITIZE_STRING);
                    return $campo;
                break;
                case "email":/*comprueba si es un email*/
                    $campo = filter_var($campo,FILTER_SANITIZE_EMAIL);
                    if(filter_var($campo,FILTER_VALIDATE_EMAIL))
                    {return $campo;}
                    else{$error .="email invalido";}
                break;
                case "pass":/*comprueba si es una foto*/
                    $campo = filter_var(stripslashes($campo),FILTER_SANITIZE_STRING);
                    $campo = hash('sha512', $campo);
                    return $campo;
                break;
                case "int":/*comprueba si es un numero*/
                    $campo = (int)$campo;
                    $campo = floor($campo);
                    if($campo == ""){$campo = 0;}
                    return $campo;
                break;
                case "foto":/*comprueba si es una imagen*/
                    $rand = rand();
                    if(!empty($_FILES))
                    {
                        if($_FILES["foto"]["size"]>0)
                        {
                            $comprueba = @getimagesize($_FILES["foto"]["tmp_name"]);
                            if($comprueba != false){
                                $ruta = "admin/views/images/faces/".$rand."".$_FILES["foto"]["name"];
                                move_uploaded_file($_FILES["foto"]["tmp_name"],$ruta);
                                $campo = $_FILES["foto"]["name"];
                                $campo = $rand."".$campo;
                                return $campo;
                            }
                            else{$error = "El archivo no es una imagen";}
                        }
                        else{$campo = "default.png";return $campo;}
                        
                    }else{$campo = "default.png";return $campo;}
                break;
            }
        }
        else{$error = "Campo vacio";}
    }

    static public function borrar_consulta($tabla,$ids)
    {
        $conexion = Conexion::conectar();
        $sql = "DELETE FROM $tabla WHERE id LIKE $ids";
        $consulta = $conexion->query($sql);
        $registro = $consulta->fetchAll(PDO::FETCH_ASSOC);

        return $registro;
    }
    

    static public function borrar_imagenes($tabla,$id)
    {
        $conexion = Conexion::conectar();
        $consulta2="SELECT * FROM $tabla WHERE id LIKE '$id'";
        $registro2 = $conexion->query($consulta2);
        $registro = $registro2->Fetch();
        
        $consulta="SELECT * FROM $tabla WHERE img LIKE '".$registro['img']."'";
        $registrou = $conexion->query($consulta);
        $total = $registrou->rowCount();

        if ($registro['img'] != "default.png" && $total == 1) 
        {
            unlink("admin/views/images/faces/".$registro['img']);
        }
        return $total;
    }

    /* ============================================================
       AVISO DE ACCION (crear / editar / borrar)
       Se guarda en sesion y se pinta una sola vez.
       crear = verde, editar = amarillo, borrar = rojo.
       ============================================================ */
    static public function avisoOk($texto, $tipo = "crear")
    {
        $tipo = (string) $tipo;
        if ($tipo !== "editar" && $tipo !== "borrar")
        {
            $tipo = "crear";
        }
        $_SESSION["aviso_ok"] = trim((string) $texto);
        $_SESSION["aviso_tipo"] = $tipo;
    }

    static public function pintarAvisoOk($estilo = "web")
    {
        if (empty($_SESSION["aviso_ok"]))
        {
            return;
        }
        $txt = htmlspecialchars((string) $_SESSION["aviso_ok"], ENT_QUOTES, "UTF-8");
        $tipo = isset($_SESSION["aviso_tipo"]) ? (string) $_SESSION["aviso_tipo"] : "crear";
        unset($_SESSION["aviso_ok"]);
        unset($_SESSION["aviso_tipo"]);
        if ($tipo !== "editar" && $tipo !== "borrar")
        {
            $tipo = "crear";
        }
        /* Bootstrap: login y panel admin. */
        if ($estilo == "login" || $estilo == "admin")
        {
            $claseBs = "alert-success";
            if ($tipo == "editar")
            {
                $claseBs = "alert-warning";
            }
            elseif ($tipo == "borrar")
            {
                $claseBs = "alert-danger";
            }
            echo '<div class="alert '.$claseBs.'" role="status">'.$txt.'</div>';
            return;
        }
        /* Se pinta oculto; el script lo mueve al sitio (gris, tnav o azul). */
        echo '<div id="aviso-app" class="aviso-ok aviso-'.$tipo.'" role="status">'.$txt.'</div>';
        echo '<script>
        (function () {
            function colocarAviso() {
                var box = document.getElementById("aviso-app");
                if (!box) { return; }
                /* 1) Fondo gris: mismo ancho que la tabla (asistentes, etc.). */
                var gris = document.querySelector(".zona-gris");
                if (gris) {
                    var ancho = gris.querySelector(".zona-gris-ancho") || gris;
                    ancho.insertBefore(box, ancho.firstChild);
                    box.classList.add("aviso-listo");
                    return;
                }
                /* 2) Subbarra: debajo del tnav, no dentro. */
                var tnav = document.querySelector(".tnav");
                if (tnav && tnav.parentNode) {
                    var wrap = document.createElement("div");
                    wrap.className = "container aviso-sitio";
                    wrap.appendChild(box);
                    tnav.parentNode.insertBefore(wrap, tnav.nextSibling);
                    box.classList.add("aviso-listo");
                    return;
                }
                /* 3) Sin subbarra: debajo del fondo azul. */
                var azul = document.querySelector(".section-top");
                var dest = null;
                if (azul) {
                    var sig = azul.nextElementSibling;
                    if (sig) {
                        dest = sig.querySelector(".container") || sig;
                    }
                }
                if (dest) {
                    dest.insertBefore(box, dest.firstChild);
                }
                box.classList.add("aviso-listo");
            }
            if (document.readyState === "loading") {
                document.addEventListener("DOMContentLoaded", colocarAviso);
            } else {
                colocarAviso();
            }
        })();
        </script>';
    }
}