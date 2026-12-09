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

    
    <main class="container text-center">
        <div class="col-md-6 offset-md-3"> 
            <h2 class="text-center my-3"> Modificar Perfil </h2>
            <form action="<?php echo FRONT_ROOT . "Pet/UpdateProfile_Pet" ?>" method="POST" enctype="multipart/form-data">
                <table class="table table-striped">
                    <tbody>
                        <tr class="align-middle">
                            <div class="d-flex">
                                <th scope="row"><label class="me-3" for="name" class="form-label"> </label> Nombre: </th> 
                                <td> <input id="name" name="name" type="text" class="form-control" value="<?php echo htmlspecialchars($pet->getName()) ?>" required ></td>    
                            </div>
                        </tr>
                        <tr class="align-middle">
                            <div class="d-flex">
                                <th scope="row"><label class="me-3" for="type" class="form-label"></label> Tipo: </th> 
                                <td> <?php echo $pet->getType() ?> </td>    
                            </div>
                        </tr>
                        <tr class="align-middle">
                            <div class="d-flex">
                                <th scope="row"><label class="me-3" for="breed" class="form-label"> </label> Raza: </th> 
                                <td> <select id="breed" name="breed" class="form-select" required>
                                    <?php $breedTypes = array($pet->getType()); $selectedBreed = $pet->getBreed(); include('breed-options.php'); ?>
                                </select></td>    
                            </div>
                        </tr>
                        <tr class="align-middle">
                            <div class="d-flex">    
                                <th scope="row"><label class="me-3"  for="size" class="form-label align-middle"> </label> Tamaño: </th> 
                                <td>
                                    <select id="size" class="form-select" aria-label="Default select example" name="size" required >
                                        <option selected value="<?php echo $pet->getSize() ?>"> <?php echo $pet->getSize() ?> </option>
                                        <option value="1"> Chico </option>
                                        <option value="2"> Mediano </option>
                                        <option value="3"> Grande </option>
                                    </select>
                                </td>
                            </div>        
                        </tr>
                        <tr class="align-middle">
                            <div class="d-flex">
                                <th scope="row"><label class="me-3" for="info" class="form-label"> </label> Observaciones: </th> 
                                <td> <textarea id="info" name="info" class="form-control" rows="3" required><?php echo htmlspecialchars($pet->getInfo()) ?></textarea> </td>    
                            </div>
                        </tr>
                        <tr class="align-middle">
                            <th scope="row"> Foto: </th>
                            <td>
                                <input name="imgFile" class="form-control" type="file" accept="image/jpeg,image/png,image/gif" data-max-mb="5">
                                <div class="form-text"> Dejalo vacío para conservar <?php echo isset($files['img']) ? 'la actual' : 'sin foto' ?> </div>
                            </td>
                        </tr>
                        <tr class="align-middle">
                            <th scope="row"> Plan de vacunación: </th>
                            <td>
                                <input name="pvFile" class="form-control" type="file" accept="image/jpeg,image/png,image/gif" data-max-mb="5">
                                <div class="form-text"> Dejalo vacío para conservar el actual </div>
                            </td>
                        </tr>
                        <tr class="align-middle">
                            <th scope="row"> Video: </th>
                            <td>
                                <input name="video" class="form-control" type="file" accept="video/mp4,video/webm,video/quicktime" data-max-mb="20">
                                <input type="hidden" name="video_duration" value="">
                                <?php if (isset($files['video'])) { ?>
                                    <div class="form-check mt-1 text-start">
                                        <input class="form-check-input" type="checkbox" name="remove_video" value="1" id="remove_video">
                                        <label class="form-check-label" for="remove_video"> Quitar el video actual </label>
                                    </div>
                                <?php } ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div class="row justify-content-evenly">
                    <div class="col-4">
                        <a class="btn btn-primary px-5" role="button" href="<?php echo FRONT_ROOT . "Pet/ShowView_Profile/" . $pet->getId_pet() ?>"> Volver </a>
                    </div>
                    <div class="col-4">
                        <button type="submit" class="btn btn-primary" name="id" value="<?php echo $pet->getId_pet() ?>"> Guardar cambios </button>
                    </div>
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

    <script src="<?php echo JS_PATH . "FileLimits.js" ?>"></script>
    <script>
        // la duracion del video la informa el navegador y se guarda junto al archivo
        document.querySelectorAll('input[type=file][name=video]').forEach(function (input) {
            input.addEventListener('change', function () {
                var hidden = input.form.querySelector('input[name=video_duration]');
                if (hidden) { hidden.value = ''; }
                if (!input.files.length) { return; }
                var v = document.createElement('video');
                v.preload = 'metadata';
                v.onloadedmetadata = function () { URL.revokeObjectURL(v.src); if (hidden) { hidden.value = v.duration; } };
                v.src = URL.createObjectURL(input.files[0]);
            });
        });
    </script>
</body>

</html>