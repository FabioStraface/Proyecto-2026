                </div>
                <!-- Fin container-fluid -->

            </div>
            <!-- Fin content -->

            <footer class="sticky-footer bg-white">
                <div class="container my-auto">
                    <div class="copyright text-center my-auto">
                        <span>Torneo Admin · Panel admin</span>
                    </div>
                </div>
            </footer>

        </div>
        <!-- Fin content-wrapper -->

    </div>
    <!-- Fin wrapper -->

    <a class="scroll-to-top rounded" href="#page-top">
        <i class="fas fa-angle-up"></i>
    </a>

    <!-- Modal de confirmacion de borrado (jugadores, torneos, personajes, regiones) -->
    <div class="modal fade" id="borrarModal" tabindex="-1" role="dialog" aria-labelledby="borrarModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <form method="post" id="formBorrar" action="">
                    <input type="hidden" name="id" id="borrarId" value="">
                    <input type="hidden" name="" id="borrarCampo" value="1">
                    <div class="modal-header">
                        <h5 class="modal-title" id="borrarModalLabel">¿Borrar?</h5>
                        <button class="close" type="button" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">×</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p id="borrarIntro" class="mb-2">Si aceptas se perderá exactamente esto:</p>
                        <ul id="borrarLista" class="mb-0 pl-3"></ul>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancelar</button>
                        <button class="btn btn-danger" type="submit">Aceptar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de logout (plantilla SB Admin 2) -->
    <div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="logoutModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="logoutModalLabel">¿Cerrar sesión?</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Cerrar">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">Se cerrará la sesión y volverás a la página de inicio.</div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancelar</button>
                    <a class="btn btn-primary" href="logout">Salir</a>
                </div>
            </div>
        </div>
    </div>

    <!-- JS de SB Admin 2 (ahora en views/vendor y views/js) -->
    <script src="<?php echo htmlspecialchars(AdminRuta::asset("vendor/jquery/jquery.min.js"), ENT_QUOTES, "UTF-8"); ?>"></script>
    <script src="<?php echo htmlspecialchars(AdminRuta::asset("vendor/bootstrap/js/bootstrap.bundle.min.js"), ENT_QUOTES, "UTF-8"); ?>"></script>
    <script src="<?php echo htmlspecialchars(AdminRuta::asset("vendor/jquery-easing/jquery.easing.min.js"), ENT_QUOTES, "UTF-8"); ?>"></script>
    <script src="<?php echo htmlspecialchars(AdminRuta::asset("js/sb-admin-2.min.js"), ENT_QUOTES, "UTF-8"); ?>"></script>
    <script src="<?php echo htmlspecialchars(AdminRuta::asset("vendor/chart.js/Chart.min.js"), ENT_QUOTES, "UTF-8"); ?>"></script>
    <script src="<?php echo htmlspecialchars(AdminRuta::asset("vendor/datatables/jquery.dataTables.min.js"), ENT_QUOTES, "UTF-8"); ?>"></script>
    <script src="<?php echo htmlspecialchars(AdminRuta::asset("vendor/datatables/dataTables.bootstrap4.min.js"), ENT_QUOTES, "UTF-8"); ?>"></script>
    <script>
        /* Tablas del panel: busqueda y paginacion de DataTables */
        $(function () {
            var dtOpts = {
                language: {
                    search: "Buscar:",
                    lengthMenu: "Mostrar _MENU_",
                    info: "_START_–_END_ de _TOTAL_",
                    paginate: { previous: "Ant", next: "Sig" },
                    zeroRecords: "Sin resultados"
                },
                order: []
            };
            if ($("#dataTable").length) {
                $("#dataTable").DataTable(dtOpts);
            }
        });

        /* Borrar: titulo, lista de perdidas y Aceptar / Cancelar */
        $(document).on("click", "button[data-target='#borrarModal']", function (e) {
            e.preventDefault();
            var btn = $(this);
            var titulo = btn.attr("data-titulo") || "¿Borrar?";
            var intro = btn.attr("data-intro") || "Si aceptas se perderá exactamente esto:";
            var items = (btn.attr("data-items") || "").split("||");
            var lista = $("#borrarLista");
            $("#formBorrar").attr("action", btn.attr("data-action"));
            $("#borrarId").val(btn.attr("data-id"));
            $("#borrarCampo").attr("name", btn.attr("data-campo"));
            $("#borrarModalLabel").text(titulo);
            $("#borrarIntro").text(intro);
            lista.empty();
            items.forEach(function (txt) {
                txt = $.trim(txt);
                if (txt) {
                    lista.append($("<li></li>").text(txt));
                }
            });
            $("#borrarModal").modal("show");
        });

        /* Doughnut de jugadores por region (dashboard) */
        (function () {
            var nodo = document.getElementById("chart-regiones-data");
            var canvas = document.getElementById("chartRegiones");
            if (!nodo || !canvas || typeof Chart === "undefined") {
                return;
            }
            var payload = JSON.parse(nodo.textContent);
            new Chart(canvas, {
                type: "doughnut",
                data: {
                    labels: payload.labels,
                    datasets: [{
                        data: payload.data,
                        backgroundColor: ["#4e73df", "#1cc88a", "#36b9cc", "#f6c23e", "#e74a3b", "#858796", "#5a5c69", "#2e59d9"]
                    }]
                },
                options: { maintainAspectRatio: false, legend: { position: "bottom" } }
            });
        })();
    </script>
</body>
</html>
