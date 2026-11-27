<?php
/* ============================================================
   CLAVES DE PAGO REAL
   Deja activo = false hasta pegar las claves. No subas secretos.
   Si existe config/pagos.local.php, se mezcla encima de esto.
   ============================================================ */
$pagosCfg = array(

    /* PayPal Checkout (developer.paypal.com). Sandbox = pruebas. */
    "paypal" => array(
        "activo" => false,
        "sandbox" => true,
        "client_id" => "",
        "secret" => ""
    ),

    /* Stripe Checkout: tarjeta en la pagina de Stripe (PCI).
       La sesion se crea con secret_key (sk_test_ / sk_live_).
       public_key (pk_test_) se guarda por si hace falta Elements. */
    "stripe" => array(
        "activo" => false,
        "secret_key" => "",
        "public_key" => ""
    )
);

$pagosLocal = __DIR__.DIRECTORY_SEPARATOR."pagos.local.php";
if (is_file($pagosLocal))
{
    $extra = include $pagosLocal;
    if (is_array($extra))
    {
        foreach ($extra as $prov => $vals)
        {
            if (isset($pagosCfg[$prov]) && is_array($vals))
            {
                $pagosCfg[$prov] = array_merge($pagosCfg[$prov], $vals);
            }
        }
    }
}

return $pagosCfg;
