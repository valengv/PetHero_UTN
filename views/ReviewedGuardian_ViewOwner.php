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

    ?>

    <br>
    
    <main class="container text-center">
        <div class="col-md-6 offset-md-3">
            <h2 class="text-center my-3"> Guardian nro. <?php echo $guardian->getId_guardian() ?> </h2>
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
                </tbody>
            </table>

            <form action="<?php echo FRONT_ROOT . "Owner/ReviewedGuardian" ?>" method="POST" class="text-start">
                <label class="form-label d-block"> Tu valoración </label>
                <div class="mb-3">
                    <?php for ($i = 1; $i <= 5; $i++) { ?>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="rating" id="rating<?php echo $i ?>" value="<?php echo $i ?>" <?php echo ($i == 5) ? 'checked' : '' ?> required>
                            <label class="form-check-label" for="rating<?php echo $i ?>"> <?php echo str_repeat('★', $i) ?> </label>
                        </div>
                    <?php } ?>
                </div>
                <div class="mb-3">
                    <label for="comment" class="form-label"> Observaciones (opcional) </label>
                    <textarea id="comment" name="comment" class="form-control" rows="3" maxlength="500" placeholder="Contanos cómo fue la experiencia"></textarea>
                </div>
                <div class="d-flex justify-content-evenly">
                    <a class="btn btn-primary px-5" role="button" href="<?php echo FRONT_ROOT . "Owner/ShowHome_Owner" ?>"> Volver </a>
                    <button type="submit" class="btn btn-success px-4" name="id_coupon" value="<?php echo $id_coupon ?>"> Enviar reseña </button>
                </div>
            </form>
            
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