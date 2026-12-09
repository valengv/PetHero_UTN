<?php
    namespace Services;

    use Exception;

    /**
     * Validaciones comunes de datos ingresados por el usuario.
     */
    class Validation
    {
        // largo minimo de la contraseña (puede ser solo numeros, letras o cualquier caracter)
        const MIN_PASSWORD = 6;

        /**
         * Lanza una excepcion si la contraseña es demasiado corta.
         * Se usa en el registro y al cambiar la contraseña desde el perfil.
         */
        public static function CheckPassword($password)
        {
            if (strlen((string)$password) < self::MIN_PASSWORD)
            {
                throw new Exception("La contraseña debe tener al menos " . self::MIN_PASSWORD . " caracteres");
            }
        }
    }
?>
