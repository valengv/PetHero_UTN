<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Owner - Perfil Guardian </title>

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
    include_once('status-badge.php');

    ?>

    <br>
    
    <main class="container text-center">
        <div class="col-md-6 offset-md-3">
            <h2 class="text-center my-3"> Perfil del Guardian </h2>
            <table class="table table-striped">
                <tbody>
                    <tr>
                        <th scope="row"> Nombre: </th>
                        <td> <?php echo $guardian->getName() ?> </td>
                    </tr>
                    <tr>
                        <th scope="row"> Apellido: </th>
                        <td> <?php echo $guardian->getLast_name() ?> </td>
                    </tr>
                    <tr>
                        <th scope="row"> DNI: </th>
                        <td> <?php echo $guardian->getDni() ?> </td>
                    </tr>
                    <tr>
                        <th scope="row"> Telefono: </th>
                        <td> <?php echo $guardian->getTelephone() ?> </td>
                    </tr>
                    <tr>
                        <th scope="row"> Dirección: </th>
                        <td> <?php echo $guardian->getAddress() ?> </td>
                    </tr>
                    <tr>
                        <th scope="row"> Email: </th>
                        <td> <?php echo $guardian->getEmail() ?> </td>
                    </tr>
                    <tr>
                        <th scope="row"> Cuida: </th>
                        <td> <?php echo \Services\CareRules::Preferences($guardian) ?> (hasta <?php echo $guardian->getMaxPets() ?> a la vez) </td>
                    </tr>
                    <tr>
                        <th scope="row"> Remuneración: </th>
                        <td> $<?php echo $guardian->getCost() ?> x dia </td>
                    </tr>
                    <tr>
                        <th scope="row"> Calificación:  </th>
                        <td> <?php echo $guardian_review->getReview() ?> (<?php echo $guardian_review->getQuantity_reviews() ?>) </td> 
                    </tr>
                </tbody>
            </table>

            <h5 class="mt-4"> Estadías disponibles </h5>
            <?php if (empty($segments)) { ?>
                <p class="text-muted"> No tiene fechas disponibles por el momento. </p>
            <?php } else { ?>
                <ul class="list-group mb-3">
                    <?php foreach ($segments as $seg) { ?>
                        <li class="list-group-item"> Del <?php echo \Services\CareRules::Format($seg['from']) ?> al <?php echo \Services\CareRules::Format($seg['to']) ?>: <strong><?php echo htmlspecialchars($seg['label']) ?></strong> </li>
                    <?php } ?>
                </ul>
            <?php } ?>

            <h5 class="mt-4"> Comentarios de reservas anteriores </h5>
            <?php if (empty($comments)) { ?>
                <p class="text-muted"> Todavía no tiene comentarios. </p>
            <?php } else { foreach ($comments as $rv) { ?>
                <div class="border rounded p-2 mb-2 text-start">
                    <span class="text-warning"><?php echo stars($rv->getRating()) ?></span>
                    <small class="text-muted"> <?php echo htmlspecialchars($rv->getOwner_name()) ?> · <?php echo date('d/m/Y', strtotime($rv->getCreated_at())) ?></small>
                    <div><?php echo $rv->getComment() != '' ? htmlspecialchars($rv->getComment()) : '<span class="text-muted">Sin comentario</span>' ?></div>
                </div>
            <?php } } ?>
            <div class="row justify-content-evenly">
                <div class="col-4">
                    <a class="btn btn-primary px-5" role="button" href="<?php echo FRONT_ROOT . "Owner/ShowHome_Owner" ?>"> Volver </a>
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