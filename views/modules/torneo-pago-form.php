<?php
/* ============================================================
   CHECKOUT REAL DE INSCRIPCION
   Tarjeta = Stripe. PayPal = PayPal Checkout.
   Sin claves el servidor no inscribe: avisa que falta configurar.
   ============================================================ */
$pagoUi = new PagosController();
$cuotaPago = $pagoUi->ctrTextoCuota($valor);
$metodoPago = "paypal";
if (isset($_SESSION["bt_pago_metodo"]))
{
    $cand = (string) $_SESSION["bt_pago_metodo"];
    unset($_SESSION["bt_pago_metodo"]);
    if ($cand === "paypal" || $cand === "tarjeta")
    {
        $metodoPago = $cand;
    }
}
$okPaypal = $pagoUi->ctrProveedorListo("paypal");
$okTarjeta = $pagoUi->ctrProveedorListo("tarjeta");
?>
<form method="post" class="bt-pago" id="bt-pago-form">
    <input type="hidden" name="bt_pago_metodo" id="bt_pago_metodo" value="<?php echo htmlspecialchars($metodoPago, ENT_QUOTES, "UTF-8"); ?>">

    <dl class="bt-pago-resumen">
        <div>
            <dt>Jugador</dt>
            <dd><?php echo htmlspecialchars($nickIns, ENT_QUOTES, "UTF-8"); ?></dd>
        </div>
        <div>
            <dt>Torneo</dt>
            <dd><?php echo htmlspecialchars((string) $valor["nombre"], ENT_QUOTES, "UTF-8"); ?></dd>
        </div>
        <div>
            <dt>Cuota de inscripción</dt>
            <dd class="bt-pago-cuota"><?php echo htmlspecialchars($cuotaPago, ENT_QUOTES, "UTF-8"); ?></dd>
        </div>
    </dl>

    <p class="bt-pago-lab">Método de pago</p>
    <div class="bt-pago-metodos" role="tablist" aria-label="Método de pago">
        <button type="button" class="bt-pago-tab<?php echo $metodoPago === "tarjeta" ? " is-on" : ""; ?>" data-pago="tarjeta" role="tab">Tarjeta</button>
        <button type="button" class="bt-pago-tab<?php echo $metodoPago === "paypal" ? " is-on" : ""; ?>" data-pago="paypal" role="tab">PayPal</button>
    </div>

    <div class="bt-pago-panel" data-pago-panel="tarjeta"<?php echo $metodoPago === "tarjeta" ? "" : " hidden"; ?>>
        <p class="bt-pago-hint">Pagarás con tarjeta en Stripe. No pedimos el número en esta web (normas PCI). En pruebas usa 4242 4242 4242 4242, una fecha futura y un CVC cualquiera.</p>
        <?php if (!$okTarjeta) { ?>
        <p class="bt-pago-hint">Aún no hay claves de Stripe en <code>config/pagos.php</code>.</p>
        <?php } ?>
    </div>

    <div class="bt-pago-panel" data-pago-panel="paypal"<?php echo $metodoPago === "paypal" ? "" : " hidden"; ?>>
        <p class="bt-pago-hint">Te redirigimos a PayPal para autorizar el cobro. Luego vuelves inscrito. En pruebas cierra antes la sesión de PayPal y entra con la cuenta sandbox, no con un correo real.</p>
        <?php if (!$okPaypal) { ?>
        <p class="bt-pago-hint">Aún no hay Client ID y Secret de PayPal en <code>config/pagos.php</code>.</p>
        <?php } ?>
    </div>

    <p class="bt-pago-nota">La plaza se reserva solo cuando el proveedor confirma el pago.</p>
    <button type="submit" name="bt_inscribir" value="1" class="bt-ins-btn bt-pago-btn">Pagar e inscribirse</button>
</form>
<script src="views/assets/js/torneo-pago.js?v=20261126c"></script>
