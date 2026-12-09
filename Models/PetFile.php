<?php
    namespace Models;

    class PetFile
    {
        private $id_file;
        private $id_pet;
        private $kind;
        private $original_name;
        private $url;
        private $extension;
        private $mime;
        private $size_bytes;
        private $duration_seconds;
        private $created_at;

        public function getId_file()
        {
            return $this->id_file;
        }

        public function setId_file($id_file)
        {
            $this->id_file = $id_file;
        }

        public function getId_pet()
        {
            return $this->id_pet;
        }

        public function setId_pet($id_pet)
        {
            $this->id_pet = $id_pet;
        }

        public function getKind()
        {
            return $this->kind;
        }

        public function setKind($kind)
        {
            $this->kind = $kind;
        }

        public function getOriginal_name()
        {
            return $this->original_name;
        }

        public function setOriginal_name($original_name)
        {
            $this->original_name = $original_name;
        }

        public function getUrl()
        {
            return $this->url;
        }

        public function setUrl($url)
        {
            $this->url = $url;
        }

        public function getExtension()
        {
            return $this->extension;
        }

        public function setExtension($extension)
        {
            $this->extension = $extension;
        }

        public function getMime()
        {
            return $this->mime;
        }

        public function setMime($mime)
        {
            $this->mime = $mime;
        }

        public function getSize_bytes()
        {
            return $this->size_bytes;
        }

        public function setSize_bytes($size_bytes)
        {
            $this->size_bytes = $size_bytes;
        }

        public function getDuration_seconds()
        {
            return $this->duration_seconds;
        }

        public function setDuration_seconds($duration_seconds)
        {
            $this->duration_seconds = $duration_seconds;
        }

        public function getCreated_at()
        {
            return $this->created_at;
        }

        public function setCreated_at($created_at)
        {
            $this->created_at = $created_at;
        }
    }
?>
