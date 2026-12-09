<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Ver Reserva </title>

    <!-- Link use Css_file -->
    <link rel="stylesheet" href=" <?php echo CSS_PATH . "styles.css" ?> ">
    
    <!-- Link use Boostrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-gH2yIJqKdNHPEq0n4Mqa/HGKIhSkIHeL5AyhkYV8i59U5AR6csBvApHHNl/vI1Bx" crossorigin="anonymous">

    <!-- Link icon's Boostrap -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.9.1/font/bootstrap-icons.css" />
    
</head>

<body>
    <!-- Barra de navegacion -->
    <?php

    include('nav-owner.php');
    include('status-badge.php');
    
    ?>

    <br>
    
    <main class="container text-center">
        <div class="col-md-6 offset-md-3">
            <h2 class="text-center my-3"> Reserva nro. <?php echo $reserv->getId_reservation() ?> </h2>
            <table class="table table-striped">
                <tbody>
                    <tr>
                        <th colspan="2"> Guardian </th>
                    </tr>
                    <tr>
                        <th scope="row"> Nombre y Apellido: </th>
                        <td> <?php echo $guardian->getName() . " " . $guardian->getLast_name() ?> </td>
                    </tr>
                    <tr>
                        <th scope="row"> Calificación: </th>
                        <td> <?php echo ($review->getQuantity_reviews() > 0) ? number_format($review->getReview(), 1) . " (" . $review->getQuantity_reviews() . " reseñas)" : "Sin reseñas" ?> </td>
                    </tr>
                    <tr>
                        <th colspan="2"> Condiciones </th>
                    </tr>    
                    <tr>
                        <th scope="row"> Tamaño: </th>
                        <td> <?php echo $reserv->getPet_size() ?> </td>
                    </tr>
                    <tr>
                        <th scope="row"> Raza: </th>
                        <td> <?php echo $reserv->getPet_breed() ?> </td>
                    </tr>
                    <tr>
                        <th colspan="2"> Fechas </th>
                    </tr> 
                    <tr>
                        <th scope="row"> Desde: </th>
                        <td> <?php echo $reserv->getFirst_day() ?> </td>
                    </tr>
                    <tr>
                        <th scope="row"> Hasta: </th>
                        <td> <?php echo $reserv->getLast_day() ?> </td>
                    </tr>
                    <tr>
                        <th scope="row"> Días totales: </th>
                        <td> <?php echo $reserv->getTotal_days() ?> </td>
                    </tr>
                    <tr>
                        <th colspan="2"> Estado </th>
                    </tr>
                    <tr>
                        <th scope="row"> Estado de la reserva: </th>
                        <td> <?php echo statusBadge($status) ?> </td>
                    </tr>
                    <tr>
                        <th scope="row"> Seña: </th>
                        <td>
                            $<?php echo $coupon->getCoupon_cost() ?> -
                            <?php
                                if ($coupon->getRefund_status() == 'Reintegrada') { echo "Reintegrada"; }
                                elseif ($coupon->getRefund_status() == 'Retenida') { echo "Retenida por cancelación tardía"; }
                                elseif ($coupon->getRefund_status() == 'Anulada') { echo "Anulada"; }
                                elseif ($coupon->getIs_payment() == 1) { echo "Pagada"; }
                                else { echo "Pendiente de pago"; }
                            ?>
                        </td>
                    </tr>
                    <?php if ($reserv->getCancelled_by() != null) { ?>
                    <tr>
                        <th scope="row"> Cancelada por: </th>
                        <td> <?php echo ($reserv->getCancelled_by() == 'owner') ? 'el dueño' : (($reserv->getCancelled_by() == 'guardian') ? 'el guardian' : 'el sistema') ?> <?php echo $reserv->getCancel_reason() != '' ? '(' . htmlspecialchars($reserv->getCancel_reason()) . ')' : '' ?> </td>
                    </tr>
                    <?php } ?>
                    <tr>
                        <th colspan="2"> Mascota: </th>
                    </tr>
                    <tr>
                        <th scope="col"> Nombre </th>
                        <th scope="col"> Tipo </th>
                    </tr>
                    <tr> 
                        <td> <?php echo $pet->getName() ?> </td>
                        <td> <?php echo $pet->getType() ?> </td>
                    </tr>
                </tbody>
            </table>    
            <div class="text-center mb-5">
                <?php if ($can_cancel) { ?>
                <form action="<?php echo FRONT_ROOT . "Reservation/CancelReservation" ?>" method="POST" onsubmit="return confirm('¿Seguro que querés cancelar esta reserva?');">
                    <input type="hidden" name="id_reservation" value="<?php echo $reserv->getId_reservation() ?>">
                    <div class="input-group mb-2">
                        <input type="text" name="reason" maxlength="200" class="form-control" placeholder="Motivo (opcional)">
                        <button class="btn btn-outline-danger" type="submit"> Cancelar reserva </button>
                    </div>
                </form>
                <?php if ($can_cancel) { ?>
                <div class="alert alert-light border text-start small mt-3">
                    <strong>Política de cancelación:</strong> si cancelás con más de <?php echo \Controllers\ReservationController::FREE_CANCEL_HOURS ?> hs de anticipación a la fecha de inicio se te reintegra la seña;
                    con menos tiempo, la seña queda retenida por el guardian. Los cupones sin pagar se anulan.
                </div>
                <?php } ?>
                <?php } ?>
                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <a class="btn btn-primary px-4" role="button" href="<?php echo FRONT_ROOT . "Owner/ShowHome_Owner" ?>"> Volver </a>
                    <?php if ($can_pay) { ?>
                        <form action="<?php echo FRONT_ROOT . "Owner/Show_PaymentCoupon" ?>" method="POST">
                            <button class="btn btn-success px-4" type="submit" name="id" value="<?php echo $coupon->getId_paymentCoupon() ?>"> Pagar seña </button>
                        </form>
                    <?php } ?>
                    <?php if ($can_chat) { ?>
                        <a class="btn btn-outline-primary px-4" href="<?php echo FRONT_ROOT . "Chat/Show/" . $reserv->getId_reservation() . "/" . $_SESSION['idOwner'] ?>"> <i class="bi bi-chat-dots"></i> Chat con el guardian </a>
                    <?php } ?>
                </div>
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

    <!-- Funcionalidades JS propias de Boostrap (para uso de componentes especificos) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM"
        crossorigin="anonymous"></script>
</body>

</html>