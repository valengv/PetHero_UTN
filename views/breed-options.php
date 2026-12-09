<?php
// Opciones de raza agrupadas por tipo. Espera $breedTypes (array) y $selectedBreed.
foreach ($breedTypes as $type) { ?>
    <optgroup label="<?php echo $type ?>" data-type="<?php echo $type ?>">
        <?php foreach (\Services\CareRules::BREEDS[$type] as $breed) { ?>
            <option value="<?php echo $breed ?>" <?php echo ($selectedBreed === $breed) ? 'selected' : '' ?>> <?php echo $breed ?> </option>
        <?php } ?>
    </optgroup>
<?php } ?>
