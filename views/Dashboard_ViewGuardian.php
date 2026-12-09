<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Panel de ingresos </title>

    <link rel="stylesheet" href=" <?php echo CSS_PATH . "styles.css" ?> ">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-gH2yIJqKdNHPEq0n4Mqa/HGKIhSkIHeL5AyhkYV8i59U5AR6csBvApHHNl/vI1Bx" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css" />

</head>

<body>
    <?php
        include('nav-guardian.php');
        include('status-badge.php');
        $maxExpected = 1;
        foreach ($incomeByMonth as $mth) { $maxExpected = max($maxExpected, $mth['expected']); }
        $statusColors = array('Pendiente' => 'warning', 'Aceptada' => 'info', 'Confirmada' => 'primary', 'En curso' => 'success', 'Finalizada' => 'secondary', 'Cancelada' => 'danger', 'Rechazada' => 'danger', 'Vencida' => 'dark');
    ?>

    <br>

    <main class="container">
        <h2 class="text-center mb-4"> Panel de ingresos </h2>

        <div class="row text-center g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card h-100"><div class="card-body">
                    <div class="text-dark fw-semibold small"> Señas cobradas </div>
                    <div class="fs-4 fw-bold text-dark">$<?php echo number_format($totalDeposits, 0, ',', '.') ?></div>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card h-100"><div class="card-body">
                    <div class="text-dark fw-semibold small"> Ingreso estimado total </div>
                    <div class="fs-4 fw-bold text-dark">$<?php echo number_format($totalExpected, 0, ',', '.') ?></div>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card h-100"><div class="card-body">
                    <div class="text-dark fw-semibold small"> Mascotas cuidadas </div>
                    <div class="fs-4 fw-bold text-dark"><?php echo (int) $totalPets ?></div>
                </div></div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card h-100"><div class="card-body">
                    <div class="text-dark fw-semibold small"> Calificación </div>
                    <div class="fs-4 fw-bold text-dark">
                        <?php echo ($user_review->getQuantity_reviews() > 0) ? number_format($user_review->getReview(), 1) . " <span class='text-warning'>★</span>" : "—" ?>
                    </div>
                    <div class="small text-dark"> <?php echo (int) $user_review->getQuantity_reviews() ?> reseñas </div>
                </div></div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-12 col-lg-7">
                <h5> Ingresos por mes </h5>
                <?php if (empty($incomeByMonth)) { ?>
                    <p class="text-muted"> Todavía no hay reservas confirmadas ni finalizadas. </p>
                <?php } else { ?>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead><tr><th> Mes </th><th> Mascotas </th><th> Señas cobradas </th><th> Estimado </th><th style="width:30%"></th></tr></thead>
                            <tbody>
                            <?php foreach ($incomeByMonth as $mth) { ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($mth['month']) ?></td>
                                    <td><?php echo (int) $mth['pets'] ?></td>
                                    <td>$<?php echo number_format($mth['deposits'], 0, ',', '.') ?></td>
                                    <td>$<?php echo number_format($mth['expected'], 0, ',', '.') ?></td>
                                    <td>
                                        <div class="progress" style="height: 10px;">
                                            <div class="progress-bar" role="progressbar" style="width: <?php echo round(100 * $mth['expected'] / $maxExpected) ?>%"></div>
                                        </div>
                                    </td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                    <small class="text-muted"> Estimado = costo por día × días × mascotas. Las señas retenidas por cancelación tardía cuentan como cobradas. </small>
                <?php } ?>
            </div>

            <div class="col-12 col-lg-5">
                <h5> Reservas por estado </h5>
                <ul class="list-group mb-4">
                    <?php if (empty($statusCount)) { ?>
                        <li class="list-group-item text-muted"> Sin reservas </li>
                    <?php } else { foreach ($statusCount as $status => $count) { ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?php echo statusBadge($status) ?>
                            <span class="fw-bold"><?php echo (int) $count ?></span>
                        </li>
                    <?php } } ?>
                </ul>

                <h5> Últimas reseñas </h5>
                <?php if (empty($lastReviews)) { ?>
                    <p class="text-muted"> Todavía no recibiste reseñas. </p>
                <?php } else { foreach ($lastReviews as $rv) { ?>
                    <div class="border rounded p-2 mb-2">
                        <span class="text-warning"><?php echo stars($rv->getRating()) ?></span>
                        <small class="text-muted"> <?php echo htmlspecialchars($rv->getOwner_name()) ?> · <?php echo substr($rv->getCreated_at(), 0, 10) ?></small>
                        <?php if ($rv->getComment() != '') { ?><div class="small"><?php echo htmlspecialchars($rv->getComment()) ?></div><?php } ?>
                    </div>
                <?php } } ?>
            </div>
        </div>
    </main>

    <?php if(isset($alert) && $alert != '') { ?>
        <div class="alert-floating">
            <div class="alert alert-<?php echo $alert['type'] ?>" role="alert">
                <?php echo $alert['text'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    <?php } ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM"
        crossorigin="anonymous"></script>
</body>

</html>
