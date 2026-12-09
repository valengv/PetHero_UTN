// Control del tamaño de los archivos ANTES de enviar el formulario.
// Cada <input type="file"> declara su limite en MB con el atributo data-max-mb.
// Si el archivo elegido lo supera, se avisa y se vacia el campo (asi nunca se envia).
// Es solo una ayuda para el usuario: el servidor vuelve a validar el tamaño (FileController).
document.querySelectorAll('input[type=file][data-max-mb]').forEach(function (input) {
    var maxBytes = parseFloat(input.dataset.maxMb) * 1024 * 1024;

    // mensaje de error debajo del campo (se crea una sola vez)
    var msg = document.createElement('div');
    msg.className = 'form-text text-danger d-none';
    input.insertAdjacentElement('afterend', msg);

    input.addEventListener('change', function () {
        msg.classList.add('d-none');

        if (input.files.length && input.files[0].size > maxBytes) {
            var mb = (input.files[0].size / 1024 / 1024).toFixed(1);
            msg.textContent = 'El archivo pesa ' + mb + ' MB y el máximo es ' + input.dataset.maxMb + ' MB. Elegí otro.';
            msg.classList.remove('d-none');
            input.value = ''; // vacia la seleccion

            // si se vacia el video, tampoco debe quedar guardada su duracion
            var hidden = input.form.querySelector('input[name=video_duration]');
            if (hidden && input.name === 'video') { hidden.value = ''; }
        }
    });
});
