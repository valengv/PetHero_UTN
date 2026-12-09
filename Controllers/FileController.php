<?php
    namespace Controllers;

    use Models\PetFile as PetFile;

    use Exception;

    /**
     * Subida de archivos de las mascotas (entidades Imagen y Video del modelo conceptual):
     *  - Imagen: foto de la mascota ('img') y plan de vacunacion ('pv'). Maximo 2 por mascota.
     *  - Video: opcional ('video'). Maximo 1 por mascota.
     * Se valida extension, tipo real del contenido y peso. Los archivos se guardan en /uploads/pets/<id_pet>/.
     */
    class FileController
    {
        const IMAGE_EXTENSIONS = array('jpg', 'jpeg', 'png', 'gif');
        const VIDEO_EXTENSIONS = array('mp4', 'webm', 'mov');

        const IMAGE_MIMES = array('image/jpeg', 'image/png', 'image/gif');
        const VIDEO_MIMES = array('video/mp4', 'video/webm', 'video/quicktime');

        const MAX_IMAGE_SIZE = 5242880;   // 5 MB
        const MAX_VIDEO_SIZE = 20971520;  // 20 MB

        public function __construct()
        {

        }

        /**
         * Valida el archivo subido y lo mueve a la carpeta de la mascota.
         * @param array  $file       elemento de $_FILES
         * @param string $kind       'img', 'pv' o 'video'
         * @param int    $id_pet
         * @param int    $duration   duracion en segundos (solo video, la informa el navegador)
         * @return PetFile|null      null si no se subio ningun archivo
         * @throws Exception         si el archivo no es valido
         */
        public function _Upload($file, $kind, $id_pet, $duration = null)
        {
            if (!is_array($file) || !isset($file['error']) || $file['error'] == UPLOAD_ERR_NO_FILE)
            {
                return null;
            }

            $label = ($kind == 'img') ? "la foto" : (($kind == 'pv') ? "el plan de vacunación" : "el video");

            if ($file['error'] == UPLOAD_ERR_INI_SIZE || $file['error'] == UPLOAD_ERR_FORM_SIZE)
            {
                throw new Exception("El archivo de $label supera el tamaño máximo permitido");
            }

            if ($file['error'] != UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']))
            {
                throw new Exception("No se pudo subir $label");
            }

            $isVideo = ($kind == 'video');
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if (!in_array($extension, $isVideo ? self::VIDEO_EXTENSIONS : self::IMAGE_EXTENSIONS))
            {
                throw new Exception("El archivo de $label debe ser " . strtoupper(implode(", ", $isVideo ? self::VIDEO_EXTENSIONS : self::IMAGE_EXTENSIONS)));
            }

            if ($file['size'] > ($isVideo ? self::MAX_VIDEO_SIZE : self::MAX_IMAGE_SIZE))
            {
                throw new Exception("El archivo de $label no puede pesar más de " . ($isVideo ? "20 MB" : "5 MB"));
            }

            // el tipo real se toma del contenido, no del nombre ni de lo que informa el navegador
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            if (!in_array($mime, $isVideo ? self::VIDEO_MIMES : self::IMAGE_MIMES))
            {
                throw new Exception("El archivo de $label no tiene un formato válido");
            }

            $dir = UPLOADS_DIR . "pets/" . (int) $id_pet . "/";

            if (!is_dir($dir) && !mkdir($dir, 0775, true))
            {
                throw new Exception("No se pudo crear la carpeta para guardar $label");
            }

            $storedName = $kind . "_" . bin2hex(random_bytes(8)) . "." . $extension;

            if (!move_uploaded_file($file['tmp_name'], $dir . $storedName))
            {
                throw new Exception("No se pudo guardar $label");
            }

            $petFile = new PetFile();
            $petFile->setId_pet($id_pet);
            $petFile->setKind($kind);
            $petFile->setOriginal_name(mb_substr(basename($file['name']), 0, 255));
            $petFile->setUrl("uploads/pets/" . (int) $id_pet . "/" . $storedName);
            $petFile->setExtension($extension);
            $petFile->setMime($mime);
            $petFile->setSize_bytes((int) $file['size']);
            $petFile->setDuration_seconds($isVideo && is_numeric($duration) ? max(0, min(36000, (int) round($duration))) : null);

            return $petFile;
        }

        /** Borra del disco un archivo guardado (por su url relativa). */
        public function _Delete($url)
        {
            if ($url != null && strpos($url, 'uploads/pets/') === 0 && strpos($url, '..') === false)
            {
                $path = ROOT . $url;

                if (is_file($path))
                {
                    unlink($path);
                }
            }
        }

        /** Borra del disco todos los archivos de una mascota. */
        public function _DeletePetFolder($id_pet)
        {
            $dir = UPLOADS_DIR . "pets/" . (int) $id_pet . "/";

            if (is_dir($dir))
            {
                foreach (glob($dir . "*") as $path)
                {
                    if (is_file($path))
                    {
                        unlink($path);
                    }
                }

                rmdir($dir);
            }
        }
    }
?>
