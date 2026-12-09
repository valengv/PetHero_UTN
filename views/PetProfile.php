<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Dueño - Perfil Mascota </title>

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


    <main class="container">
        <div class="col-md-6 offset-md-3">
            <h2 class="text-center my-3"> Perfil Mascota </h2>
            <div class="row g-2 mb-3 text-center">
                <?php if (isset($files['img'])) { ?>
                <div class="col-6">
                    <div class="small text-muted"> Foto </div>
                    <a href="<?php echo FRONT_ROOT . $files['img']->getUrl() ?>" target="_blank"><img class="img-fluid rounded" style="max-height:220px" src="<?php echo FRONT_ROOT . $files['img']->getUrl() ?>" alt="Foto de <?php echo htmlspecialchars($pet->getName()) ?>"></a>
                </div>
                <?php } ?>
                <?php if (isset($files['pv'])) { ?>
                <div class="col-6">
                    <div class="small text-muted"> Plan de vacunación </div>
                    <a href="<?php echo FRONT_ROOT . $files['pv']->getUrl() ?>" target="_blank"><img class="img-fluid rounded" style="max-height:220px" src="<?php echo FRONT_ROOT . $files['pv']->getUrl() ?>" alt="Plan de vacunación"></a>
                </div>
                <?php } ?>
                <?php if (isset($files['video'])) { ?>
                <div class="col-12">
                    <div class="small text-muted"> Video <?php echo $files['video']->getDuration_seconds() !== null ? '(' . $files['video']->getDuration_seconds() . ' s)' : '' ?> </div>
                    <video class="w-100 rounded" style="max-height:300px" controls preload="metadata" src="<?php echo FRONT_ROOT . $files['video']->getUrl() ?>"></video>
                </div>
                <?php } ?>
            </div>
            <table class="table table-striped">
                <tbody>
                    <tr>
                        <th scope="row"> Nombre: </th>
                        <td> <?php echo htmlspecialchars($pet->getName()) ?> </td>
                    </tr>
                    <tr>
                        <th scope="row"> Tipo: </th>
                        <td> <?php echo $pet->getType() ?> </td>
                    </tr>
                    <tr>
                        <th scope="row"> Raza: </th>
                        <td> <?php echo htmlspecialchars($pet->getBreed()) ?> </td>
                    </tr>                        <tr>
                       <th scope="row"> Tamaño: </th>
                        <td> <?php echo $pet->getSize() ?> </td>
                    </tr>
                    <tr>
                        <th scope="row"> Observaciones: </th>
                        <td> <?php echo htmlspecialchars($pet->getInfo()) ?> </td>
                    </tr>
                </tbody>
            </table>    
            <div class="text-center">
                <div class="row justify-content-evenly">
                    <div class="col-4">
                        <a class="btn btn-primary px-5" role="button" href="<?php echo FRONT_ROOT . "Pet/ShowList" ?>"> Volver </a>
                    </div>
                    <div class="col-4">
                        <form action="<?php echo FRONT_ROOT . "Pet/ShowModifyProfile_Pet" ?>" method="POST">
                            <button class="btn btn-primary" type="submit" name="id" value="<?php echo $pet->getId_pet() ?>"> Modificar </button>
                        </form>
                    </div>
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