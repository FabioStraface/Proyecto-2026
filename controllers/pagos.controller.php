<?php
/* ============================================================
   PAGOS REALES DE INSCRIPCION
   Tarjeta = Stripe Checkout. PayPal = Orders API.
   Sin claves no se inscribe.
   ============================================================ */
class PagosController {

    private function cfg()
    {
        $ruta = dirname(__DIR__).DIRECTORY_SEPARATOR."config".DIRECTORY_SEPARATOR."pagos.php";
        $datos = is_file($ruta) ? include $ruta : array();

        return is_array($datos) ? $datos : array();
    }

    public function ctrImporteTorneo($torneo)
    {
        if ($torneo && isset($torneo["precio"]) && is_numeric($torneo["precio"]))
        {
            return round((float) $torneo["precio"], 2);
        }

        return 5.00;
    }

    public function ctrTextoCuota($torneo)
    {
        return number_format($this->ctrImporteTorneo($torneo), 2, ",", "")." €";
    }

    public function ctrProveedorListo($metodo)
    {
        $cfg = $this->cfg();
        if ($metodo === "paypal")
        {
            $p = isset($cfg["paypal"]) ? $cfg["paypal"] : array();
            return !empty($p["activo"]) && trim((string) $p["client_id"]) !== "" && trim((string) $p["secret"]) !== "";
        }
        if ($metodo === "tarjeta")
        {
            $p = isset($cfg["stripe"]) ? $cfg["stripe"] : array();
            return !empty($p["activo"]) && strpos(trim((string) $p["secret_key"]), "sk_") === 0;
        }

        return false;
    }

    /* URL de vuelta a /torneo/{id}/registro con ?pago=...
       PayPal y Stripe piden la URL completa (http://host/...), no solo la ruta. */
    private function urlRegistro($idTorneo, $qs)
    {
        $base = Ruta::abs(Ruta::url("torneo", (int) $idTorneo, array("vista" => "registro")));
        $sep = (strpos($base, "?") === false) ? "?" : "&";

        return $this->urlPublica($base.$sep.$qs);
    }

    /* Antepone esquema y host. Sin esto PayPal responde INVALID_PARAMETER_SYNTAX. */
    private function urlPublica($path)
    {
        $path = (string) $path;
        if (preg_match('#^https?://#i', $path))
        {
            return $path;
        }
        if ($path === "" || $path[0] !== "/")
        {
            $path = "/".$path;
        }
        $https = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
            || (isset($_SERVER["SERVER_PORT"]) && (string) $_SERVER["SERVER_PORT"] === "443")
            || (!empty($_SERVER["HTTP_X_FORWARDED_PROTO"]) && strtolower((string) $_SERVER["HTTP_X_FORWARDED_PROTO"]) === "https");
        if (!empty($_SERVER["HTTP_HOST"]))
        {
            $host = (string) $_SERVER["HTTP_HOST"];
        }
        elseif (!empty($_SERVER["SERVER_NAME"]))
        {
            $host = (string) $_SERVER["SERVER_NAME"];
        }
        else
        {
            $host = "localhost";
        }

        return ($https ? "https" : "http")."://".$host.$path;
    }

    /* ============================================================
       ARRANQUE DEL COBRO
       Crea fila pendiente y redirige al proveedor. No inscribe.
       ============================================================ */
    public function ctrIniciarPago($idTorneo, $metodo)
    {
        $metodo = trim((string) $metodo);
        if ($metodo !== "tarjeta" && $metodo !== "paypal")
        {
            return array("ok" => false, "error" => "Elige un método de pago.");
        }
        if (!$this->ctrProveedorListo($metodo))
        {
            if ($metodo === "paypal")
            {
                return array("ok" => false, "error" => "PayPal no está configurado. Añade Client ID y Secret en config/pagos.php (o pagos.local.php) y pon activo = true.");
            }

            return array("ok" => false, "error" => "La tarjeta va con Stripe. Añade la clave secreta (sk_test_ o sk_live_) en config/pagos.php y pon activo = true.");
        }

        $torneoCtrl = new TorneoController();
        $puede = $torneoCtrl->ctrPuedeInscribirse((int) $idTorneo);
        if ($puede !== "ok")
        {
            return array("ok" => false, "codigo" => $puede);
        }

        $torneo = $torneoCtrl->ctrSacarTorneo((int) $idTorneo);
        $idJugador = (int) $_SESSION["id"];
        $importe = $this->ctrImporteTorneo($torneo);
        $mapaProv = array("paypal" => "paypal", "tarjeta" => "stripe");
        $idPago = PagoModel::mdlCrearPago((int) $idTorneo, $idJugador, $metodo, $importe, $mapaProv[$metodo]);
        if ($idPago < 1)
        {
            return array("ok" => false, "error" => "No se ha podido crear el cobro.");
        }

        if ($metodo === "paypal")
        {
            return $this->paypalCrearPedido($idPago, $torneo, $importe);
        }

        return $this->stripeCrearSesion($idPago, $torneo, $importe);
    }

    /* ============================================================
       PAYPAL: crear pedido y URL de aprobacion
       ============================================================ */
    private function paypalCrearPedido($idPago, $torneo, $importe)
    {
        $token = $this->paypalToken();
        if ($token === "")
        {
            PagoModel::mdlMarcarEstado($idPago, "fallido");
            return array("ok" => false, "error" => "PayPal no ha aceptado las claves. Revisa Client ID, Secret y si usas sandbox.");
        }

        $idTorneo = (int) $torneo["id_torneo"];
        $cuerpo = array(
            "intent" => "CAPTURE",
            "purchase_units" => array(array(
                "custom_id" => (string) $idPago,
                "description" => "Inscripción ".(string) $torneo["nombre"],
                "amount" => array(
                    "currency_code" => "EUR",
                    "value" => number_format($importe, 2, ".", "")
                )
            )),
            "application_context" => array(
                "brand_name" => "Arena",
                "landing_page" => "LOGIN",
                "user_action" => "PAY_NOW",
                "shipping_preference" => "NO_SHIPPING",
                "return_url" => $this->urlRegistro($idTorneo, "pago=paypal_ok"),
                "cancel_url" => $this->urlRegistro($idTorneo, "pago=paypal_cancel")
            )
        );
        $res = $this->paypalHttp("POST", "/v2/checkout/orders", $token, $cuerpo);
        $orderId = isset($res["id"]) ? (string) $res["id"] : "";
        $approve = "";
        if (!empty($res["links"]) && is_array($res["links"]))
        {
            foreach ($res["links"] as $link)
            {
                if (isset($link["rel"]) && $link["rel"] === "approve" && !empty($link["href"]))
                {
                    $approve = (string) $link["href"];
                    break;
                }
            }
        }
        if ($orderId === "" || $approve === "")
        {
            PagoModel::mdlMarcarEstado($idPago, "fallido");
            $detalle = "";
            if (!empty($res["details"][0]["description"]))
            {
                $detalle = " ".(string) $res["details"][0]["description"];
            }
            elseif (!empty($res["message"]))
            {
                $detalle = " ".(string) $res["message"];
            }

            return array("ok" => false, "error" => "PayPal no ha creado el pedido.".$detalle);
        }
        PagoModel::mdlPonerExterno($idPago, $orderId);

        return array("ok" => true, "redirect" => $approve);
    }

    public function ctrConfirmarPaypal($idTorneo, $token)
    {
        $token = trim((string) $token);
        if ($token === "")
        {
            return "PayPal no ha devuelto el pedido.";
        }
        $pago = PagoModel::mdlSacarPagoPorExterno("paypal", $token);
        if (!$pago || (int) $pago["id_torneo"] !== (int) $idTorneo)
        {
            return "No se ha encontrado el cobro de PayPal.";
        }
        if ($pago["estado"] === "pagado")
        {
            return $this->cerrarInscripcionTrasPago($pago);
        }

        $acceso = $this->paypalToken();
        if ($acceso === "")
        {
            return "PayPal no ha aceptado las claves al confirmar.";
        }
        /* Cuerpo vacio: PayPal no espera JSON en el capture. */
        $cap = $this->paypalHttp("POST", "/v2/checkout/orders/".$token."/capture", $acceso, null);
        if ($this->paypalCobroCompletado($cap))
        {
            PagoModel::mdlMarcarPagado((int) $pago["id"]);

            return $this->cerrarInscripcionTrasPago($pago);
        }

        /* Si el pedido ya estaba cobrado (doble vuelta), inscribimos igual. */
        $pedido = $this->paypalHttp("GET", "/v2/checkout/orders/".$token, $acceso, null);
        if ($this->paypalCobroCompletado($pedido))
        {
            PagoModel::mdlMarcarPagado((int) $pago["id"]);

            return $this->cerrarInscripcionTrasPago($pago);
        }

        PagoModel::mdlMarcarEstado((int) $pago["id"], "fallido");
        $issue = "";
        if (!empty($cap["details"][0]["issue"]))
        {
            $issue = (string) $cap["details"][0]["issue"];
        }
        if ($issue === "INSTRUMENT_DECLINED")
        {
            return "PayPal ha rechazado el medio de pago. En sandbox cierra la sesión de PayPal y entra con la cuenta de prueba (sb-...@personal.example.com), no con un correo real.";
        }
        if ($issue === "ORDER_NOT_APPROVED")
        {
            return "PayPal no ha confirmado el pago. Vuelve a pulsar Pagar e inscribirse y termina el proceso en PayPal.";
        }

        return "El pago de PayPal no se ha completado.";
    }

    public function ctrCancelarPaypal($idTorneo, $token)
    {
        $pago = PagoModel::mdlSacarPagoPorExterno("paypal", trim((string) $token));
        if ($pago && (int) $pago["id_torneo"] === (int) $idTorneo && $pago["estado"] === "pendiente")
        {
            PagoModel::mdlMarcarEstado((int) $pago["id"], "cancelado");
        }

        return "Has cancelado el pago de PayPal. No se ha inscrito nadie.";
    }

    /* ============================================================
       STRIPE CHECKOUT (tarjeta)
       ============================================================ */
    private function stripeCrearSesion($idPago, $torneo, $importe)
    {
        $cfg = $this->cfg();
        $sk = trim((string) $cfg["stripe"]["secret_key"]);
        $idTorneo = (int) $torneo["id_torneo"];
        $centimos = (int) round($importe * 100);
        $campos = array(
            "mode" => "payment",
            "success_url" => $this->urlRegistro($idTorneo, "pago=stripe_ok&session_id={CHECKOUT_SESSION_ID}"),
            "cancel_url" => $this->urlRegistro($idTorneo, "pago=stripe_cancel&pid=".$idPago),
            "client_reference_id" => (string) $idPago,
            "metadata[pago_id]" => (string) $idPago,
            "line_items[0][quantity]" => "1",
            "line_items[0][price_data][currency]" => "eur",
            "line_items[0][price_data][unit_amount]" => (string) $centimos,
            "line_items[0][price_data][product_data][name]" => "Inscripción ".(string) $torneo["nombre"]
        );
        $res = $this->stripeHttp($sk, $campos);
        $url = isset($res["url"]) ? (string) $res["url"] : "";
        $sid = isset($res["id"]) ? (string) $res["id"] : "";
        if ($url === "" || $sid === "")
        {
            PagoModel::mdlMarcarEstado($idPago, "fallido");
            $msg = isset($res["error"]["message"]) ? (string) $res["error"]["message"] : "Stripe no ha creado la sesión.";
            return array("ok" => false, "error" => $msg);
        }
        PagoModel::mdlPonerExterno($idPago, $sid);

        return array("ok" => true, "redirect" => $url);
    }

    public function ctrConfirmarStripe($idTorneo, $sessionId)
    {
        $sessionId = trim((string) $sessionId);
        $cfg = $this->cfg();
        if (empty($cfg["stripe"]["secret_key"]))
        {
            return "Stripe no está configurado.";
        }
        $res = $this->stripeGet(trim((string) $cfg["stripe"]["secret_key"]), $sessionId);
        $pagado = !empty($res["payment_status"]) && $res["payment_status"] === "paid";
        $idPago = 0;
        if (!empty($res["client_reference_id"]))
        {
            $idPago = (int) $res["client_reference_id"];
        }
        $pago = $idPago > 0 ? PagoModel::mdlSacarPago($idPago) : PagoModel::mdlSacarPagoPorExterno("stripe", $sessionId);
        if (!$pago || (int) $pago["id_torneo"] !== (int) $idTorneo)
        {
            return "No se ha encontrado el cobro de la tarjeta.";
        }
        if (!$pagado)
        {
            PagoModel::mdlMarcarEstado((int) $pago["id"], "fallido");
            return "Stripe no confirma el pago de la tarjeta.";
        }
        if ($pago["estado"] !== "pagado")
        {
            PagoModel::mdlMarcarPagado((int) $pago["id"]);
        }

        return $this->cerrarInscripcionTrasPago($pago);
    }

    public function ctrCancelarStripe($idPago)
    {
        $pago = PagoModel::mdlSacarPago((int) $idPago);
        if ($pago && $pago["estado"] === "pendiente")
        {
            PagoModel::mdlMarcarEstado((int) $pago["id"], "cancelado");
        }

        return "Has cancelado el pago con tarjeta. No se ha inscrito nadie.";
    }

    /* Tras cobro OK: misma inscripcion de siempre. */
    private function cerrarInscripcionTrasPago($pago)
    {
        $torneoCtrl = new TorneoController();
        $codigo = $torneoCtrl->ctrInscribirJugadorLogueado((int) $pago["id_torneo"]);
        if ($codigo === "ok" || $codigo === "ya")
        {
            return "ok";
        }

        return $codigo;
    }

    /* ============================================================
       HTTP PAYPAL / STRIPE
       ============================================================ */
    private function paypalBase()
    {
        $cfg = $this->cfg();
        $sandbox = !empty($cfg["paypal"]["sandbox"]);

        return $sandbox ? "https://api-m.sandbox.paypal.com" : "https://api-m.paypal.com";
    }

    private function paypalToken()
    {
        if (!function_exists("curl_init"))
        {
            return "";
        }
        $cfg = $this->cfg();
        $id = trim((string) $cfg["paypal"]["client_id"]);
        $sec = trim((string) $cfg["paypal"]["secret"]);
        $ch = curl_init($this->paypalBase()."/v1/oauth2/token");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_USERPWD, $id.":".$sec);
        curl_setopt($ch, CURLOPT_POSTFIELDS, "grant_type=client_credentials");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array("Accept: application/json"));
        $raw = curl_exec($ch);
        curl_close($ch);
        $json = json_decode((string) $raw, true);

        return (isset($json["access_token"])) ? (string) $json["access_token"] : "";
    }

    private function paypalHttp($metodo, $path, $token, $cuerpo)
    {
        $ch = curl_init($this->paypalBase().$path);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $metodo);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Content-Type: application/json",
            "Authorization: Bearer ".$token,
            "Prefer: return=representation"
        ));
        if ($cuerpo !== null)
        {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($cuerpo));
        }
        $raw = curl_exec($ch);
        curl_close($ch);
        $json = json_decode((string) $raw, true);

        return is_array($json) ? $json : array();
    }

    /* Capture o GET: COMPLETED en el pedido o en el cobro. */
    private function paypalCobroCompletado($res)
    {
        if (!is_array($res))
        {
            return false;
        }
        if (!empty($res["status"]) && (string) $res["status"] === "COMPLETED")
        {
            return true;
        }
        $compra = isset($res["purchase_units"][0]["payments"]["captures"][0]["status"])
            ? (string) $res["purchase_units"][0]["payments"]["captures"][0]["status"]
            : "";

        return $compra === "COMPLETED";
    }

    private function stripeHttp($sk, $campos)
    {
        $ch = curl_init("https://api.stripe.com/v1/checkout/sessions");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_USERPWD, $sk.":");
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($campos));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $raw = curl_exec($ch);
        curl_close($ch);
        $json = json_decode((string) $raw, true);

        return is_array($json) ? $json : array();
    }

    private function stripeGet($sk, $sessionId)
    {
        $ch = curl_init("https://api.stripe.com/v1/checkout/sessions/".rawurlencode($sessionId));
        curl_setopt($ch, CURLOPT_USERPWD, $sk.":");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $raw = curl_exec($ch);
        curl_close($ch);
        $json = json_decode((string) $raw, true);

        return is_array($json) ? $json : array();
    }
}
