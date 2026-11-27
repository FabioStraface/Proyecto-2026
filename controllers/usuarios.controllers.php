<?php

class UsuarioController
{
    public function ctrSacarUsuario($id)/*Sacar registros del usuario mediante el id*/
    {
        $tabla = "jugador";
        $respuesta = UsuariosModel::mdlSacarUsu($tabla, $id);
        return $respuesta;
    }

    /* ============================================================
       PAGINA DE JUGADORES: 8 por hoja, ordenados por puntos.
       ============================================================ */
    public function ctrListarJugadoresPagina($pagina, $porPagina)
    {
        $inicio = PaginacionModel::inicio_cada_pagina($pagina, $porPagina);

        return UsuariosModel::mdlListarJugadoresPagina($inicio, $porPagina);
    }

    public function ctrPaginaJugadores($lugar, $porPagina)
    {
        $pagina = PaginacionModel::mdlTuPagina();
        $total = UsuariosModel::mdlTotalJugadoresLista();
        $numPaginas = ($porPagina > 0) ? ceil($total / $porPagina) : 1;

        return PaginacionModel::btn($pagina, $numPaginas, $lugar);
    }

    public static function ctrComprobacion()
    {
        if (!isset($_SESSION['usuario'])) 
        {
            $volver = Ruta::destinoLoginPermitido(Ruta::rutaActualRel());
            header("Location: ".Ruta::abs(Ruta::url("login", 0, array("volver" => $volver))));
            exit;
        }
    }

    public static function ctrComprobacionVersionModal()
    {
        return isset($_SESSION['usuario']);
    }

    public function ctrLoguearse()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') 
        {
            $usuario = Funciones::sanar_datos($_POST['user'],'string',$error);
            $password = Funciones::sanar_datos($_POST['pass'],'string',$error);
            
            if (!empty($usuario) || !empty($password)) 
            {
                $contador =  UsuariosModel::mdlsacar_num_usuario($usuario,$password);
                if ($contador == 0) 
                {
                    $error = "Este usuario no existe o has escrito mal la contraseña.";
                }
                else 
                {
                    $id = UsuariosModel::mdlsacarIdUsu($usuario);
                    $_SESSION['usuario'] = $usuario;
                    $_SESSION['id'] = $id;
                    /* Admin sigue al panel. El resto: a donde iban, o inicio. */
                    if ($usuario == "admin") 
                    {
                        header("Location: ".Ruta::abs("admin/inicio"));
                        exit;
                    }
                    $destino = Ruta::destinoTrasLogin();
                    header("Location: ".Ruta::abs($destino));
                    exit;
                } 
            }
            return $error;
        }
    }

    public function ctrRegistrarse()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') 
        {
            $usuario = Funciones::sanar_datos($_POST['usuario'],'string',$error);
            $nombre = Funciones::sanar_datos($_POST['nombre'],'string',$error);
            $apellidos = Funciones::sanar_datos($_POST['apellidos'],'string',$error);
            $password = Funciones::sanar_datos($_POST['password'],'string',$error);
            $password2 = Funciones::sanar_datos($_POST['password2'],'string',$error);
            
            if (!empty($usuario) || !empty($password) || !empty($password2)) 
            {
                if ($password == $password2) 
                {
                    if (UsuariosModel::mdlExisteUsuario($usuario)) 
                    {
                        $error = "Este usuario ya existe.";
                    }
                    else 
                    {
                        $crearusu = UsuariosModel::mdlanadir_usu($usuario,$nombre,$apellidos,$password);
                        Funciones::avisoOk("Se ha creado la cuenta.", "crear");
                        header("Location: ".Ruta::abs("login"));
                    }
                }
                else {
                    $error = "Las contraseñas no son iguales.";
                }
            }

            return $error;
        }
    }

    /* ============================================================
       GUARDAR EDICION DE PERFIL (solo el logueado)
       Valida nick, nombre, apellidos, region, foto y contraseña.
       ============================================================ */
    public function ctrGuardarPerfil()
    {
        if ($_SERVER['REQUEST_METHOD'] != "POST" || empty($_POST['editar_perfil']))
        {
            return "";
        }
        if (!isset($_SESSION['id']))
        {
            $volver = Ruta::destinoLoginPermitido(Ruta::rutaActualRel());
            header("Location: ".Ruta::abs(Ruta::url("login", 0, array("volver" => $volver))));
            exit;
        }

        $id = (int) $_SESSION['id'];
        $actual = UsuariosModel::mdlSacarUsu("jugador", $id);
        if (!$actual)
        {
            return "No se ha encontrado tu cuenta.";
        }

        $error = "";
        $usuario = isset($_POST['usuario']) ? trim((string) $_POST['usuario']) : "";
        $nombre = isset($_POST['nombre']) ? trim((string) $_POST['nombre']) : "";
        $apellidos = isset($_POST['apellidos']) ? trim((string) $_POST['apellidos']) : "";
        $idRegion = isset($_POST['id_region']) ? (int) $_POST['id_region'] : 0;
        $password = isset($_POST['password']) ? (string) $_POST['password'] : "";
        $password2 = isset($_POST['password2']) ? (string) $_POST['password2'] : "";

        if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $usuario))
        {
            return "El usuario debe tener entre 3 y 30 caracteres (letras, números o _).";
        }
        if (strtolower($usuario) == "admin" && strtolower((string) $actual['usuario']) != "admin")
        {
            return "Ese nombre de usuario no está permitido.";
        }
        if (stripos($usuario, "NPC") === 0)
        {
            return "Ese nombre de usuario no está permitido.";
        }
        if (UsuariosModel::mdlNickOcupado($usuario, $id))
        {
            return "Ese usuario ya está en uso.";
        }
        if (!preg_match("/^[\\p{L}\\p{N} .'\\-]{1,80}$/u", $nombre))
        {
            return "El nombre debe tener entre 1 y 80 caracteres (letras, números o espacios).";
        }
        if (!preg_match("/^[\\p{L}\\p{N} .'\\-]{1,80}$/u", $apellidos))
        {
            return "Los apellidos deben tener entre 1 y 80 caracteres (letras, números o espacios).";
        }

        $regCtrl = new RegionController();
        $regionesOk = array();
        foreach ($regCtrl->ctrSacarRegiones() as $reg)
        {
            $regionesOk[(int) $reg['id']] = true;
        }
        if (!isset($regionesOk[$idRegion]))
        {
            return "Elige una región válida.";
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

        $imgGuardar = "";
        if (isset($_FILES['foto']) && is_array($_FILES['foto']) && (int) $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE)
        {
            $imgGuardar = $this->pfGuardarFoto($id, $_FILES['foto'], $error);
            if ($error !== "")
            {
                return $error;
            }
        }

        $ok = UsuariosModel::mdlActualizarPerfil($id, $usuario, $nombre, $apellidos, $idRegion, $passGuardar, $imgGuardar);
        if (!$ok)
        {
            return "No se han podido guardar los cambios.";
        }

        $_SESSION['usuario'] = $usuario;
        Funciones::avisoOk("Se ha editado el perfil.", "editar");
        header("Location: ".Ruta::abs("editar-perfil"));
        exit;
    }

    /* Foto nueva: jpeg/png/gif/webp, max 2 MB. Se guarda en blog/. */
    private function pfGuardarFoto($id, $archivo, &$error)
    {
        $error = "";
        if ((int) $archivo['error'] !== UPLOAD_ERR_OK)
        {
            $error = "No se ha podido subir la imagen.";
            return "";
        }
        if ((int) $archivo['size'] > 2 * 1024 * 1024)
        {
            $error = "La imagen no puede superar 2 MB.";
            return "";
        }
        $tmp = $archivo['tmp_name'];
        $info = @getimagesize($tmp);
        if ($info === false)
        {
            $error = "El archivo no es una imagen válida.";
            return "";
        }
        $tipos = array(IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png", IMAGETYPE_GIF => "gif");
        if (defined("IMAGETYPE_WEBP"))
        {
            $tipos[IMAGETYPE_WEBP] = "webp";
        }
        $tipo = isset($info[2]) ? $info[2] : 0;
        if (!isset($tipos[$tipo]))
        {
            $error = "Usa una imagen JPG, PNG, GIF o WEBP.";
            return "";
        }
        $nombre = "pf".$id."_".bin2hex(random_bytes(4)).".".$tipos[$tipo];
        $destino = "views/assets/img/blog/".$nombre;
        if (!move_uploaded_file($tmp, $destino))
        {
            $error = "No se ha podido guardar la imagen.";
            return "";
        }

        return $nombre;
    }

    public function ctrEditarUsu()
    {
        if (isset($_POST['usu']))
        {
            $ruta = "";
            $foto = "";
            if (isset($_FILES["foto"]["tmp_name"]))
            {
                $foto = Funciones::sanar_datos($_FILES['foto'],'foto',$error);
            }
            else {
                $foto = "default.png";
            }
            $tabla = "jugador";
            $borrar_imagen = Funciones::borrar_imagenes($tabla,$_GET['id']);

            $datos = array("id" => $_GET['id'],
                        "usuario" => $_POST["usu"],
                        "pass" => $_POST["pass"],
                        "foto" => $foto);

            $respuesta = UsuariosModel::mdlEditarUsu($tabla, $datos);
            if ($respuesta == "SI")
            {
                echo "<script>
                        window.location = 'perfil';
                        </script>";
            }
            else {
                return $error;
            }
        }
    }

}