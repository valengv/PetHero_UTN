<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Dueño Home </title>


    <!-- Link use Css_file -->
    <link rel="stylesheet" href=" <?php echo CSS_PATH . "styles.css" ?> ">

    <!-- Link use Boostrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-gH2yIJqKdNHPEq0n4Mqa/HGKIhSkIHeL5AyhkYV8i59U5AR6csBvApHHNl/vI1Bx" crossorigin="anonymous" />

    <!-- Link icon's Boostrap -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css" />

</head>

<body>
    <!-- Barra de navegacion -->
    <?php
        include('nav-owner.php');
    ?>

    <br>

    <?php include('status-badge.php'); ?>
    <?php $stayDAO = new \DAO_SQL\AvStayDAO(); $occupancyDAO = new \DAO_SQL\ReservationDAO(); ?>
    <?php $filters = isset($filters) ? $filters : array('first_day' => '', 'last_day' => '', 'min_rating' => '', 'max_price' => '', 'order' => 'name'); ?>

    <main class="container-fluid">

        <div class="row">

            <div class="col-12 col-lg-4 pt-3">
                <h2 class="text-center"> Reservas vigentes </h2>

                <div class="mb-3 table-responsive">
                    <table class="table text-center">
                        <thead>
                            <tr>
                                <th scope="col"> Desde </th>
                                <th scope="col"> Hasta </th>
                                <th scope="col"> Mascota </th>
                                <th scope="col"> Estado </th>
                                <th scope="col"> Acciones </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dailyReservs)) { ?>
                                <tr><td colspan="5" class="text-muted"> No tenés reservas vigentes </td></tr>
                            <?php } else { foreach ($dailyReservs as $reserv) { ?>

                            <tr class="align-middle">
                                <td> <?php echo $reserv['reserv']->getFirst_day() ?> </td>
                                <td> <?php echo $reserv['reserv']->getLast_day() ?> </td>
                                <td> <?php echo htmlspecialchars($reserv['pet']) ?> </td>
                                <td> <?php echo statusBadge($reserv['status']) ?> </td>
                                <td class="d-inline-flex">
                                    <form action="<?php echo FRONT_ROOT . "Owner/ShowReservation" ?>" method="POST">
                                        <button class="btn btn-link px-1" type="submit" title="Ver" name="id_coupon" value="<?php echo $reserv['coupon']->getId_paymentCoupon() ?>">
                                            <i class="bi bi-eye-fill text-primary"></i>
                                        </button>
                                    </form>
                                    <?php if ($reserv['can_pay']) { ?>
                                    <form action="<?php echo FRONT_ROOT . "Owner/Show_PaymentCoupon" ?>" method="POST">
                                        <button class="btn btn-link px-1" type="submit" title="Pagar seña" name="id" value="<?php echo $reserv['coupon']->getId_paymentCoupon() ?>">
                                            <i class="bi bi-credit-card text-primary"></i>
                                        </button>
                                    </form>
                                    <?php } ?>
                                    <?php if ($reserv['can_chat']) { ?>
                                    <a class="btn btn-link px-1" title="Chat con el guardian" href="<?php echo FRONT_ROOT . "Chat/Show/" . $reserv['reserv']->getId_reservation() . "/" . $_SESSION['idOwner'] ?>">
                                        <i class="bi bi-chat-dots text-primary"></i><?php echo unreadBadge($reserv['unread']) ?>
                                    </a>
                                    <?php } ?>
                                </td>
                            </tr>

                            <?php } } ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="text-center col-12 col-lg-4 pt-3">
                <h2 class="text-center"> Lista de guardianes </h2>

                <!-- Filtros -->
                <div class="my-3 border border-dark p-2 border-opacity-50 rounded-2">
                    <h5 class="text-center mb-3"> Filtrar y ordenar </h5>
                    <form action="<?php echo FRONT_ROOT . "Owner/ShowHome_FilterGuardians" ?>" method="POST">
                        <div class="row g-2 text-start">
                            <div class="col-6">
                                <label for="f_first_day" class="form-label"> Desde </label>
                                <input id="f_first_day" name="first_day" type="date" class="form-control form-control-sm" value="<?php echo htmlspecialchars($filters['first_day']) ?>">
                            </div>
                            <div class="col-6">
                                <label for="f_last_day" class="form-label"> Hasta </label>
                                <input id="f_last_day" name="last_day" type="date" class="form-control form-control-sm" value="<?php echo htmlspecialchars($filters['last_day']) ?>">
                            </div>
                            <div class="col-4">
                                <label for="f_min_rating" class="form-label"> Calif. mín. </label>
                                <select id="f_min_rating" name="min_rating" class="form-select form-select-sm">
                                    <option value=""> Cualquiera </option>
                                    <?php for ($i = 1; $i <= 5; $i++) { ?>
                                        <option value="<?php echo $i ?>" <?php echo ($filters['min_rating'] == $i) ? 'selected' : '' ?>> <?php echo $i ?>+ </option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="col-4">
                                <label for="f_max_price" class="form-label"> Precio máx. </label>
                                <input id="f_max_price" name="max_price" type="number" min="0" class="form-control form-control-sm" placeholder="$ x día" value="<?php echo htmlspecialchars($filters['max_price']) ?>">
                            </div>
                            <div class="col-4">
                                <label for="f_order" class="form-label"> Ordenar por </label>
                                <select id="f_order" name="order" class="form-select form-select-sm">
                                    <option value="name" <?php echo ($filters['order'] == 'name') ? 'selected' : '' ?>> Nombre </option>
                                    <option value="rating" <?php echo ($filters['order'] == 'rating') ? 'selected' : '' ?>> Mejor calificados </option>
                                    <option value="price" <?php echo ($filters['order'] == 'price') ? 'selected' : '' ?>> Menor precio </option>
                                </select>
                            </div>
                            <div class="col-12 d-flex justify-content-end gap-2">
                                <a class="btn btn-sm btn-outline-secondary" href="<?php echo FRONT_ROOT . "Owner/ShowHome_Owner" ?>"> Limpiar </a>
                                <button class="btn btn-sm btn-primary" type="submit"> <i class="bi bi-search"></i> Buscar </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Tabla -->
                <div class="table-responsive">
                    <table class="table text-center">
                        <thead>
                            <tr>
                                <th scope="col"> Guardian </th>
                                <th scope="col"> Calificación </th>
                                <th scope="col"> $ x día </th>
                                <th scope="col"> Fechas disponibles </th>
                                <th scope="col"> </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($guardiansList)) { ?>
                                <tr><td colspan="5" class="text-muted"> No hay guardianes para mostrar </td></tr>
                            <?php } else { foreach ($guardiansList as $row) { $guardian = $row['guardian']; ?>
                            <tr class="align-middle">
                                <td>
                                    <?php echo htmlspecialchars($guardian->getName() . " " . $guardian->getLast_name()) ?>
                                    <div class="small text-muted"> <?php echo \Services\CareRules::Preferences($guardian) ?> </div>
                                </td>
                                <td>
                                    <?php if ($row['reviews'] > 0) { ?>
                                        <span class="text-warning"><?php echo stars($row['rating']) ?></span>
                                        <small class="text-muted"> <?php echo number_format($row['rating'], 1) ?> (<?php echo $row['reviews'] ?>) </small>
                                    <?php } else { ?>
                                        <small class="text-muted"> Sin reseñas </small>
                                    <?php } ?>
                                </td>
                                <td> $<?php echo $guardian->getCost() ?> </td>
                                <td class="small">
                                    <?php $segments = \Services\CareRules::Segments($stayDAO->GetAvailableByKeeper($guardian->getId_guardian()), $occupancyDAO->GetOccupancy($guardian->getId_guardian()), $guardian->getMaxPets(), date('Y-m-d')); ?>
                                    <?php if (empty($segments)) { ?>
                                        <span class="text-muted"> Sin fechas </span>
                                    <?php } else { foreach ($segments as $seg) { ?>
                                        <div><?php echo date('d/m', strtotime($seg['from'])) . " al " . date('d/m', strtotime($seg['to'])) . ": " . htmlspecialchars($seg['label']) ?></div>
                                    <?php } } ?>
                                </td>
                                <td>
                                    <form action="<?php echo FRONT_ROOT . "Owner/ShowViewGuardian" ?>" method="POST">
                                        <button class="btn btn-link" type="submit" name="id" value="<?php echo $guardian->getId_guardian() ?>">
                                            <i class="bi bi-eye-fill text-primary"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php } } ?>
                        </tbody>
                    </table>
                </div>

                <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#requestReservation_modal">
                    Solicitar reserva
                </button>
            </div>

            <div class="col-12 col-lg-4 pt-3">
                <h2 class="text-center"> Historial </h2>
                <div class="mb-3 table-responsive">
                    <table class="table text-center">
                        <thead>
                            <tr>
                                <th scope="col"> Desde </th>
                                <th scope="col"> Hasta </th>
                                <th scope="col"> Mascota </th>
                                <th scope="col"> Estado </th>
                                <th scope="col"> Acciones </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pastReserv)) { ?>
                                <tr><td colspan="5" class="text-muted"> Todavía no hay historial </td></tr>
                            <?php } else { foreach ($pastReserv as $reserv) { ?>

                            <tr class="align-middle">
                                <td> <?php echo $reserv['reserv']->getFirst_day() ?> </td>
                                <td> <?php echo $reserv['reserv']->getLast_day() ?> </td>
                                <td> <?php echo htmlspecialchars($reserv['pet']) ?> </td>
                                <td> <?php echo statusBadge($reserv['status']) ?> </td>
                                <td class="d-inline-flex">
                                    <form action="<?php echo FRONT_ROOT . "Owner/ShowReservation" ?>" method="POST">
                                        <button class="btn btn-link px-1" type="submit" title="Ver" name="id_coupon" value="<?php echo $reserv['coupon']->getId_paymentCoupon() ?>">
                                            <i class="bi bi-eye-fill text-primary"></i>
                                        </button>
                                    </form>
                                    <?php if ($reserv['can_review']) { ?>
                                    <form action="<?php echo FRONT_ROOT . "Owner/ShowReviewed_Guardian" ?>" method="POST">
                                        <button class="btn btn-link px-1" type="submit" title="Calificar" name="id_coupon" value="<?php echo $reserv['coupon']->getId_paymentCoupon() ?>">
                                            <i class="bi bi-stars text-primary"></i>
                                        </button>
                                    </form>
                                    <?php } ?>
                                    <?php if ($reserv['can_chat']) { ?>
                                    <a class="btn btn-link px-1" title="Ver chat" href="<?php echo FRONT_ROOT . "Chat/Show/" . $reserv['reserv']->getId_reservation() . "/" . $_SESSION['idOwner'] ?>">
                                        <i class="bi bi-chat-dots text-primary"></i>
                                    </a>
                                    <?php } ?>
                                </td>
                            </tr>

                            <?php } } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </main>

    <!-- Modal - request reservation -->
    <div class="modal fade" id="requestReservation_modal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="exampleModalLabel"> Solicitar una reserva </h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="<?php echo FRONT_ROOT . "Reservation/RequestReservation" ?>" method="POST" class="text-start">
                        <div class="my-1">
                            <label for="first_day" class="form-label"> Desde </label>
                            <input id="first_day" name="first_day" type="date" class="form-control" value="<?php echo htmlspecialchars($filters['first_day']) ?>" required>
                        </div>

                        <div class="my-1">
                            <label for="last_day" class="form-label"> Hasta </label>
                            <input id="last_day" name="last_day" type="date" class="form-control" value="<?php echo htmlspecialchars($filters['last_day']) ?>" required>
                        </div>

                        <!-- SELECT PET -->
                        <div class="my-1">    
                            <label for="id_pet" class="form-label"> Seleccione la mascota </label>
                            <select id="id_pet" class="form-select form-select-sm"
                                aria-label=".form-select-sm example" name="id_pet" required>
                                <?php foreach ($petsList as $pet) { ?>
                                <option value="<?php echo $pet->getId_pet() ?>" data-key="<?php echo $pet->getType() . "-" . $pet->getSize() ?>"> <?php echo $pet->getName() . " - " . $pet->getType() . " - " . $pet->getBreed() . " - " . $pet->getSize() ?> </option>
                                <?php } ?>
                            </select>
                        </div>

                        <!-- SELECT GUARDIAN -->
                        <div class="my-1">
                            <label for="id_guardian" class="form-label"> Seleccione el guardian </label>
                            <select id="id_guardian" class="form-select form-select-sm" name="id_guardian" required>
                                <?php foreach ($guardiansList as $row) { $guardian = $row['guardian']; ?>
                                    <?php
                                        $accepts = array();
                                        if ($guardian->getCaresDogs()) { foreach ($guardian->getDogSizes() as $s) { $accepts[] = "Perro-" . $s; } }
                                        if ($guardian->getCaresCats()) { foreach (\Services\CareRules::SIZES as $s) { $accepts[] = "Gato-" . $s; } }
                                    ?>
                                    <option value="<?php echo $guardian->getId_guardian() ?>" data-accepts="<?php echo implode(",", $accepts) ?>" data-cost="<?php echo $guardian->getCost() ?>"> <?php echo htmlspecialchars($guardian->getName() . " " . $guardian->getLast_name()) . " - $" . $guardian->getCost() . " x día" ?> </option>
                                <?php } ?>
                            </select>
                            <div id="no_guardian" class="form-text text-danger d-none"> Ningún guardián de la lista cuida a esta mascota </div>
                        </div>

                        <!-- COSTO ESTIMADO -->
                        <div id="cost_summary" class="alert alert-info py-2 my-2 d-none" role="alert">
                            <div> <span id="cost_days"></span> día(s) x $<span id="cost_unit"></span> </div>
                            <div> <b>Total: $<span id="cost_total"></span></b> </div>
                            <div> Seña a pagar al ser aceptada (50%): <b>$<span id="cost_deposit"></span></b> </div>
                        </div>

                        <hr class="my-3">

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"> Cerrar </button>
                            <button type="submit" class="btn btn-primary"> Solicitar </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php if(isset($alert) && $alert != '') { ?>
        <div class="alert-floating">
            <div class="alert alert-<?php echo $alert['type'] ?>" role="alert">
                <?php echo $alert['text'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    <?php } ?>


    <!-- Boostrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM"
        crossorigin="anonymous"></script>
    <script>
        // muestra solo los guardianes que cuidan el tipo y tamaño de la mascota elegida
        const petSelect = document.getElementById("id_pet");
        const guardianSelect = document.getElementById("id_guardian");
        const allGuardians = Array.from(guardianSelect.options);

        function filterGuardians() {
            const pet = petSelect.options[petSelect.selectedIndex];
            const compatible = allGuardians.filter(o => pet && o.dataset.accepts.split(",").includes(pet.dataset.key));
            guardianSelect.replaceChildren(...compatible);
            document.getElementById("no_guardian").classList.toggle("d-none", compatible.length > 0);
        }

        // muestra el total y la seña (50%) segun las fechas y el guardian elegidos
        const firstDay = document.getElementById("first_day");
        const lastDay = document.getElementById("last_day");

        function updateCost() {
            const box = document.getElementById("cost_summary");
            const option = guardianSelect.options[guardianSelect.selectedIndex];
            const from = new Date(firstDay.value), to = new Date(lastDay.value);
            const days = Math.round((to - from) / 86400000);
            if (!option || !firstDay.value || !lastDay.value || !(days > 0)) { box.classList.add("d-none"); return; }
            const cost = parseFloat(option.dataset.cost), total = cost * days;
            const fmt = n => n.toLocaleString("es-AR", { maximumFractionDigits: 2 });
            document.getElementById("cost_days").textContent = days;
            document.getElementById("cost_unit").textContent = fmt(cost);
            document.getElementById("cost_total").textContent = fmt(total);
            document.getElementById("cost_deposit").textContent = fmt(total / 2);
            box.classList.remove("d-none");
        }

        petSelect.addEventListener("change", function () { filterGuardians(); updateCost(); });
        [firstDay, lastDay, guardianSelect].forEach(e => e.addEventListener("change", updateCost));
        filterGuardians();
        updateCost();
    </script>
</body>

</html>