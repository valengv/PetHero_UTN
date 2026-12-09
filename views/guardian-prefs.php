<?php
// Campos de preferencias del guardian (registro y modificacion de perfil).
// Espera $prefs = ['dogs' => bool, 'cats' => bool, 'sizes' => array, 'max' => int] y $prefsDisabled.
$off = !empty($prefsDisabled) ? 'disabled' : '';
?>
<fieldset id="guardian_prefs" class="text-start" <?php echo $off ?>>
    <div class="form-label"> ¿Qué mascotas cuidás? </div>
    <div class="form-check form-check-inline">
        <input class="form-check-input" type="checkbox" name="care_dogs" id="care_dogs" value="1" <?php echo $prefs['dogs'] ? 'checked' : '' ?>>
        <label class="form-check-label" for="care_dogs"> Perros </label>
    </div>
    <div class="form-check form-check-inline">
        <input class="form-check-input" type="checkbox" name="care_cats" id="care_cats" value="1" <?php echo $prefs['cats'] ? 'checked' : '' ?>>
        <label class="form-check-label" for="care_cats"> Gatos </label>
    </div>

    <div class="form-label mt-2"> Tamaños de perro que aceptás </div>
    <?php foreach (\Services\CareRules::SIZES as $size) { ?>
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="checkbox" name="dog_sizes[]" id="size_<?php echo $size ?>" value="<?php echo $size ?>" <?php echo in_array($size, $prefs['sizes']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="size_<?php echo $size ?>"> <?php echo $size ?> </label>
        </div>
    <?php } ?>

    <div class="mt-2">
        <label for="max_pets" class="form-label"> Cupo máximo de mascotas a la vez </label>
        <input id="max_pets" name="max_pets" type="number" class="form-control" min="1" max="<?php echo \Services\CareRules::MAX_PETS_LIMIT ?>" value="<?php echo (int) $prefs['max'] ?>" required>
    </div>
</fieldset>
