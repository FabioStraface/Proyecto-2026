    <!-- START FOOTER -->
    <!-- Textos de la comunidad (no de la plantilla de agencia).
         Las 4 columnas y las clases se quedan para no romper el CSS. -->
    <div class="footer" style="background-image: url(views/assets/img/bg/footer.png);">
        <!-- Curva del borde superior: el recorte del PNG no se veia. -->
        <div class="footer-ola" aria-hidden="true">
            <svg viewBox="0 0 1440 220" preserveAspectRatio="none" focusable="false">
                <path fill="#ffffff" d="M0 0h1440v22C1300 230 1140 6 960 125 760 250 560 8 360 140 200 240 90 18 0 165V0z"/>
            </svg>
        </div>
        <div class="site-container">		
            <div class="footer_bg flex flex-wrap">						
                <div class="w-full min-[576px]:w-1/2 min-[992px]:w-1/4">
                    <div class="footer_logo">
                        <img src="views/assets/img/logo-footer.png?v=arena6" alt="Arena" />
                        <p>Torneos por regiones, ranking por temporadas y cuadros en directo. Compite, organiza y reporta tus sets.</p>
                    </div>
                    <div class="social_profile">
                        <ul>
                            <li><a href="#" class="f_facebook"><i class="fa fa-facebook" title="Facebook"></i></a></li>
                            <li><a href="#" class="f_twitter"><i class="fa fa-youtube" title="YouTube"></i></a></li>
                            <li><a href="#" class="f_instagram"><i class="fa fa-instagram" title="Instagram"></i></a></li>
                            <li><a href="#" class="f_linkedin"><i class="fa fa-linkedin" title="LinkedIn"></i></a></li>
                        </ul>
                    </div>							
                </div><!--- END COL -->						
                <div class="w-full min-[576px]:w-1/2 min-[992px]:w-1/4">
                    <div class="single_footer">
                        <h4>La comunidad</h4>
                        <ul>
                            <li><a href="inicio">Inicio</a></li>
                            <li><a href="about">Sobre nosotros</a></li>
                            <li><a href="<?= htmlspecialchars(Ruta::url('jugadores'), ENT_QUOTES, 'UTF-8') ?>">Jugadores</a></li>
                            <li><a href="<?= htmlspecialchars(Ruta::url('rankings'), ENT_QUOTES, 'UTF-8') ?>">Rankings</a></li>
                            <li><a href="<?= htmlspecialchars(Ruta::url('calendario'), ENT_QUOTES, 'UTF-8') ?>">Calendario</a></li>
                        </ul>
                    </div>
                </div><!--- END COL -->	
                <div class="w-full min-[576px]:w-1/2 min-[992px]:w-1/4">
                    <div class="single_footer">
                        <h4>Torneos</h4>
                        <ul>
                            <li><a href="<?= htmlspecialchars(Ruta::url('torneos'), ENT_QUOTES, 'UTF-8') ?>">Todos los torneos</a></li>
                            <li><a href="<?= htmlspecialchars(Ruta::url('torneos', 0, array('vista' => 'ultimos')), ENT_QUOTES, 'UTF-8') ?>">Últimos torneos</a></li>
                            <li><a href="<?= htmlspecialchars(Ruta::url('calendario'), ENT_QUOTES, 'UTF-8') ?>">Fechas de torneos</a></li>
                            <?php
                                /* Mis torneos solo si hay sesion (igual que la cabecera). */
                                if (isset($_SESSION["usuario"]))
                                {
                            ?>
                            <li><a href="<?= htmlspecialchars(Ruta::url('mis-torneos'), ENT_QUOTES, 'UTF-8') ?>">Mis torneos</a></li>
                            <?php
                                }
                            ?>
                        </ul>
                    </div>
                </div><!--- END COL -->
                <div class="w-full min-[576px]:w-1/2 min-[992px]:w-1/4">
                    <!-- Misma caja que el resto: enlaces de cuenta, sin formulario falso. -->
                    <div class="single_footer">
                        <h4>Tu cuenta</h4>
                        <ul>
                            <?php
                                if (isset($_SESSION["usuario"]))
                                {
                            ?>
                            <li><a href="<?= htmlspecialchars(Ruta::url('perfil'), ENT_QUOTES, 'UTF-8') ?>">Ver perfil</a></li>
                            <li><a href="<?= htmlspecialchars(Ruta::url('editar-perfil'), ENT_QUOTES, 'UTF-8') ?>">Editar perfil</a></li>
                            <li><a href="<?= htmlspecialchars(Ruta::url('mis-torneos'), ENT_QUOTES, 'UTF-8') ?>">Organizar un torneo</a></li>
                            <?php
                                }
                                else
                                {
                            ?>
                            <li><a href="<?= htmlspecialchars(Ruta::url('login'), ENT_QUOTES, 'UTF-8') ?>">Iniciar sesión</a></li>
                            <li><a href="registrate">Crear cuenta</a></li>
                            <li><a href="<?= htmlspecialchars(Ruta::url('torneos'), ENT_QUOTES, 'UTF-8') ?>">Ver torneos</a></li>
                            <?php
                                }
                            ?>
                        </ul>
                    </div>
                </div><!--- END COL -->		
            </div><!--- END ROW -->		
            <div class="flex flex-wrap">
                <div class="w-full text-center">
                    <div class="footer_copyright">
                        <p>&copy; 2026 Arena. Ranking, pools y Top 16 por regiones.</p>
                    </div>
                </div>
            </div>				
        </div><!--- END CONTAINER -->
    </div>
    <!-- END FOOTER -->	

    <!-- Latest jQuery -->
        <script src="views/assets/js/jquery-1.12.4.min.js"></script>
    <!-- Latest compiled and minified Bootstrap -->
        <script src="views/assets/bootstrap/js/bootstrap.min.js"></script>
    <?php
        /* Overlay y torneo.js solo en el cuadro, y el SVG del overlay
           solo cuando viene anim=1 (tras pulsar Jugar). */
        $rutaPie = isset($_GET["ruta"]) ? (string) $_GET["ruta"] : "";
        $rutasCuadro = array(
            "bracket-pools",
            "bracket-final",
            "torneo-resumen",
            "torneo-participantes",
            "torneo-posicionamiento",
            "blog-torneo"
        );
        $cargaTorneoJs = in_array($rutaPie, $rutasCuadro, true);
        $pintaAnimJugar = $cargaTorneoJs && isset($_GET["anim"]) && (string) $_GET["anim"] === "1";
        if ($pintaAnimJugar)
        {
    ?>
    <!-- ============================================================
         OVERLAY JUGAR
         Dos espadas de verdad: hoja ancha, guarda, empuñadura y pomo.
         El dibujo se incluye dos veces (izquierda / derecha).
         ============================================================ -->
    <?php
        /* Dibujo SVG de UNA espada (punta arriba). Lo pinto dos veces. */
        $jaEspadaSvg = '
                    <path d="M40 8 L56 42 L58 158 L50 170 L30 170 L22 158 L24 42 Z" fill="url(#ja-blade)" stroke="#374151" stroke-width="1.4" stroke-linejoin="round"/>
                    <path d="M40 14 L28 44 L26 156 L40 168 Z" fill="#111827" opacity="0.16"/>
                    <path d="M40 14 L52 44 L54 156 L40 168 Z" fill="#ffffff" opacity="0.22"/>
                    <rect x="37" y="36" width="6" height="122" rx="3" fill="#64748b" opacity="0.45"/>
                    <rect x="38.5" y="40" width="3" height="114" rx="1.5" fill="#e2e8f0" opacity="0.55"/>
                    <path d="M8 168 C6 174 10 180 18 178 L30 176 L50 176 L62 178 C70 180 74 174 72 168 L50 170 L30 170 Z" fill="url(#ja-gold)" stroke="#92400e" stroke-width="1.2" stroke-linejoin="round"/>
                    <rect x="28" y="166" width="24" height="16" rx="3" fill="#fbbf24" stroke="#92400e" stroke-width="1"/>
                    <rect x="33" y="180" width="14" height="38" rx="4" fill="url(#ja-grip)" stroke="#2a1a0c" stroke-width="1"/>
                    <g stroke="#d4a574" stroke-width="1.6" stroke-linecap="round">
                        <line x1="34" y1="186" x2="46" y2="190"/>
                        <line x1="34" y1="192" x2="46" y2="196"/>
                        <line x1="34" y1="198" x2="46" y2="202"/>
                        <line x1="34" y1="204" x2="46" y2="208"/>
                        <line x1="34" y1="210" x2="46" y2="214"/>
                    </g>
                    <circle cx="40" cy="226" r="12" fill="url(#ja-gold)" stroke="#92400e" stroke-width="1.4"/>
                    <circle cx="40" cy="226" r="5.5" fill="#fde68a"/>';
    ?>
    <div id="jugar-anim" class="ja-overlay">
        <div class="ja-stage ja-stage-swords">
            <span class="ja-sword ja-l" aria-hidden="true">
                <svg viewBox="0 0 80 240" focusable="false">
                    <defs>
                        <!-- Acero: filos oscuros, lomo claro -->
                        <linearGradient id="ja-blade" x1="0" y1="0" x2="1" y2="0">
                            <stop offset="0" stop-color="#6b7280"/>
                            <stop offset="0.22" stop-color="#d1d5db"/>
                            <stop offset="0.5" stop-color="#f8fafc"/>
                            <stop offset="0.78" stop-color="#d1d5db"/>
                            <stop offset="1" stop-color="#4b5563"/>
                        </linearGradient>
                        <!-- Oro de guarda y pomo -->
                        <linearGradient id="ja-gold" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#ffe08a"/>
                            <stop offset="0.45" stop-color="#ffaa17"/>
                            <stop offset="1" stop-color="#b45309"/>
                        </linearGradient>
                        <!-- Cuero de la empuñadura -->
                        <linearGradient id="ja-grip" x1="0" y1="0" x2="1" y2="0">
                            <stop offset="0" stop-color="#3f2a14"/>
                            <stop offset="0.5" stop-color="#8b5a2b"/>
                            <stop offset="1" stop-color="#3f2a14"/>
                        </linearGradient>
                    </defs>
                    <?= $jaEspadaSvg ?>
                </svg>
            </span>
            <span class="ja-vs">VS</span>
            <span class="ja-sword ja-r" aria-hidden="true">
                <svg viewBox="0 0 80 240" focusable="false">
                    <?= $jaEspadaSvg ?>
                </svg>
            </span>
        </div>

        <!-- ============================================================
             ANIMACION 2: CASTILLOS Y FLECHAS
             Un castillo a cada lado, varias flechas cruzan y el VS
             crece en el centro. JS enseña este escenario al azar.
             ============================================================ -->
        <?php
            /* Un castillo de piedra (torres, almenas, puerta). */
            $jaCastilloSvg = '
                    <ellipse cx="70" cy="148" rx="62" ry="12" fill="#14532d" opacity="0.55"/>
                    <rect x="22" y="78" width="96" height="64" fill="#8b909c" stroke="#4b5563" stroke-width="1.4"/>
                    <g fill="#a1a7b3">
                        <rect x="22" y="70" width="14" height="10"/>
                        <rect x="44" y="70" width="14" height="10"/>
                        <rect x="66" y="70" width="14" height="10"/>
                        <rect x="88" y="70" width="14" height="10"/>
                        <rect x="104" y="70" width="14" height="10"/>
                    </g>
                    <rect x="8" y="52" width="26" height="90" fill="#7c8491" stroke="#374151" stroke-width="1.3"/>
                    <rect x="106" y="52" width="26" height="90" fill="#7c8491" stroke="#374151" stroke-width="1.3"/>
                    <g fill="#9ca3af">
                        <rect x="8" y="44" width="8" height="10"/>
                        <rect x="17" y="44" width="8" height="10"/>
                        <rect x="26" y="44" width="8" height="10"/>
                        <rect x="106" y="44" width="8" height="10"/>
                        <rect x="115" y="44" width="8" height="10"/>
                        <rect x="124" y="44" width="8" height="10"/>
                    </g>
                    <polygon points="8,44 21,18 34,44" fill="#b91c1c"/>
                    <polygon points="106,44 119,18 132,44" fill="#b91c1c"/>
                    <rect x="50" y="28" width="40" height="56" fill="#9aa1ad" stroke="#374151" stroke-width="1.3"/>
                    <g fill="#b8bec8">
                        <rect x="50" y="20" width="10" height="10"/>
                        <rect x="65" y="20" width="10" height="10"/>
                        <rect x="80" y="20" width="10" height="10"/>
                    </g>
                    <polygon points="48,22 70,2 92,22" fill="#dc2626"/>
                    <rect x="62" y="8" width="4" height="18" fill="#92400e"/>
                    <rect x="62" y="6" width="16" height="10" fill="#ffaa17"/>
                    <rect x="62" y="100" width="16" height="42" rx="8" fill="#1f2937"/>
                    <rect x="16" y="70" width="10" height="12" fill="#1e293b"/>
                    <rect x="114" y="70" width="10" height="12" fill="#1e293b"/>
                    <rect x="62" y="42" width="8" height="12" fill="#1e293b"/>';
            /* Flecha gruesa y clara para verse sobre el fondo oscuro. */
            $jaFlechaSvg = '
                    <polygon points="0,10 18,2 18,7 14,10 18,13 18,18" fill="#ef4444"/>
                    <rect x="16" y="7" width="46" height="6" rx="1.5" fill="#fbbf24"/>
                    <polygon points="58,1 78,10 58,19" fill="#f8fafc" stroke="#cbd5e1" stroke-width="1"/>';
        ?>
        <div class="ja-stage ja-stage-castles">
            <span class="ja-castle ja-castle-l" aria-hidden="true">
                <svg viewBox="0 0 140 160" focusable="false"><?= $jaCastilloSvg ?></svg>
            </span>
            <span class="ja-castle ja-castle-r" aria-hidden="true">
                <svg viewBox="0 0 140 160" focusable="false"><?= $jaCastilloSvg ?></svg>
            </span>
            <span class="ja-arrow ja-ar-1" aria-hidden="true"><svg viewBox="0 0 70 16" focusable="false"><?= $jaFlechaSvg ?></svg></span>
            <span class="ja-arrow ja-ar-2" aria-hidden="true"><svg viewBox="0 0 70 16" focusable="false"><?= $jaFlechaSvg ?></svg></span>
            <span class="ja-arrow ja-ar-3" aria-hidden="true"><svg viewBox="0 0 70 16" focusable="false"><?= $jaFlechaSvg ?></svg></span>
            <span class="ja-arrow ja-ar-4" aria-hidden="true"><svg viewBox="0 0 70 16" focusable="false"><?= $jaFlechaSvg ?></svg></span>
            <span class="ja-arrow ja-ar-5" aria-hidden="true"><svg viewBox="0 0 70 16" focusable="false"><?= $jaFlechaSvg ?></svg></span>
            <span class="ja-arrow ja-ar-6" aria-hidden="true"><svg viewBox="0 0 70 16" focusable="false"><?= $jaFlechaSvg ?></svg></span>
            <span class="ja-vs">VS</span>
        </div>
    </div>
    <?php
        }
    ?>
    <!-- modernizer JS -->		
        <script src="views/assets/js/modernizr-2.8.3.min.js"></script>																		
    <!-- owl-carousel min js  -->
        <script src="views/assets/owlcarousel/js/owl.carousel.min.js"></script>					
    <!-- magnific-popup js -->               
        <script src="views/assets/js/jquery.magnific-popup.min.js"></script>			
    <!-- jquery mixitup js -->   
        <script src="views/assets/js/jquery.mixitup.js"></script>			
    <!-- jquery appear js -->
        <script src="views/assets/js/jquery.appear.js"></script>							
    <!-- countTo js -->
        <script src="views/assets/js/jquery.inview.min.js"></script>	
    <!-- stellar js -->
        <script src="views/assets/js/jquery.stellar.min.js"></script>			
    <!-- WOW - Reveal Animations When You Scroll -->
        <script src="views/assets/js/wow.min.js"></script>	
    <!-- Menu js -->
        <script src="views/assets/js/menu.js"></script>																				
        <script src="views/assets/js/jquery.sticky.js"></script>		
    <!-- form contact js -->																				
        <script src="views/assets/js/form-contact.js"></script>				
    <!-- scrolltopcontrol js -->																				
        <script src="views/assets/js/scrolltopcontrol.js"></script>																				
    <!-- scripts js -->
        <script src="views/assets/js/scripts.js"></script>
    <?php
        if (!empty($cargaTorneoJs))
        {
    ?>
        <script src="views/assets/js/torneo.js?v=20261125c"></script>
    <?php
        }
    ?>
</body>
</html>
