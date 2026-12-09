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

    include('nav-guardian.php');
    include('status-badge.php');

    ?>

    <br>
    
    <main class="container text-center">
        <div class="col-md-6 offset-md-3 mb-5">
            <h2 class="text-center my-3"> Reserva nro. <?php echo $reserv->getId_reservation() ?> </h2>
            <table class="table table-striped">
                <tbody>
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
                        <th scope="row"> Costo por día: </th>
                        <td> $<?php echo number_format($guardian->getCost(), 2, ',', '.') ?> </td>
                    </tr>
                    <tr>
                        <th scope="row"> Total a cobrar: </th>
                        <td> <b>$<?php echo number_format($total, 2, ',', '.') ?></b> </td>
                    </tr>
                    <tr>
                        <th scope="row"> Seña (50%): </th>
                        <td> $<?php echo number_format($deposit, 2, ',', '.') ?> </td>
                    </tr>
                    <tr>
                        <th colspan="2"> Estado </th>
                    </tr>
                    <tr>
                        <th scope="row"> Estado: </th>
                        <td> <?php echo statusBadge($reserv->getStatus()) ?> </td>
                    </tr>
                    <?php if ($reserv->getCancelled_by() != null) { ?>
                    <tr>
                        <th scope="row"> Cancelada por: </th>
                        <td> <?php echo ($reserv->getCancelled_by() == 'owner') ? 'el dueño' : (($reserv->getCancelled_by() == 'guardian') ? 'el guardian' : 'el sistema') ?> <?php echo $reserv->getCancel_reason() != '' ? '(' . htmlspecialchars($reserv->getCancel_reason()) . ')' : '' ?> </td>
                    </tr>
                    <?php } ?>
                    <tr>
                        <th colspan="2"> Mascotas: </th>
                    </tr>
                    <tr>
                        <th scope="col"> Dueño </th>
                        <th scope="col"> Mascota </th>
                    </tr>

                    <?php foreach($pets_and_owners as $pet_and_owner) { ?>
                        <tr> 
                            <td> <?php echo htmlspecialchars($pet_and_owner['owner']->getName() . " " . $pet_and_owner['owner']->getLast_name()) ?> </td>
                            <td> <?php echo $pet_and_owner['pet']->getName() . " - Tipo: " . $pet_and_owner['pet']->getType() ?> </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>    
            <?php if ($can_chat) { ?>
                <h5 class="mt-4"> Chat con los dueños </h5>
                <div class="list-group mb-3">
                    <?php foreach ($chats as $chat) { ?>
                        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                           href="<?php echo FRONT_ROOT . "Chat/Show/" . $reserv->getId_reservation() . "/" . $chat['owner']->getId_owner() ?>">
                            <span><i class="bi bi-chat-dots"></i> <?php echo htmlspecialchars($chat['owner']->getName() . " " . $chat['owner']->getLast_name()) ?></span>
                            <?php echo unreadBadge($chat['unread']) ?>
                        </a>
                    <?php } ?>
                </div>
            <?php } ?>

            <div class="text-center">
                <?php if ($can_cancel) { ?>
                <form action="<?php echo FRONT_ROOT . "Reservation/CancelReservation" ?>" method="POST" onsubmit="return confirm('¿Seguro que querés cancelar esta reserva? Se reintegran las señas pagadas.');">
                    <input type="hidden" name="id_reservation" value="<?php echo $reserv->getId_reservation() ?>">
                    <div class="input-group mb-2">
                        <input type="text" name="reason" maxlength="200" class="form-control" placeholder="Motivo (opcional)">
                        <button class="btn btn-outline-danger" type="submit"> Cancelar reserva </button>
                    </div>
                    <div class="alert alert-light border text-start small"> Si cancelás vos, las señas ya pagadas se reintegran siempre a los dueños. </div>
                </form>
                <?php } ?>
                <?php if ($can_decide) { ?>
                <div class="d-flex justify-content-center gap-2 mb-2">
                    <form action="<?php echo FRONT_ROOT . "Reservation/AcceptedReserv" ?>" method="POST">
                        <button class="btn btn-success" type="submit" name="id" value="<?php echo $reserv->getId_reservation() ?>"> Aceptar </button>
                    </form>
                    <form action="<?php echo FRONT_ROOT . "Reservation/DenyReserv" ?>" method="POST">
                        <button class="btn btn-outline-danger" type="submit" name="id" value="<?php echo $reserv->getId_reservation() ?>"> Rechazar </button>
                    </form>
                </div>
                <?php } ?>
                <a class="btn btn-primary px-5" role="button" href="<?php echo FRONT_ROOT . "Guardian/ShowHome_Guardian" ?>"> Volver </a>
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