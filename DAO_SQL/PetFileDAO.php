<?php
    namespace DAO_SQL;

    use DAO_SQL\Connection as Connection;
    use Models\PetFile as PetFile;
    use Exception;

    /**
     * Archivos de una mascota: Imagen (foto 'img' y plan de vacunacion 'pv') y Video ('video').
     */
    class PetFileDAO
    {
        private $connection;
        private $tableName = "pet_file";

        /** Guarda el archivo; si la mascota ya tenia uno de ese tipo, lo reemplaza. */
        public function Save(PetFile $file)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $this->RemoveByKind($file->getId_pet(), $file->getKind());

                $query = "INSERT INTO $this->tableName (id_pet, kind, original_name, url, extension, mime, size_bytes, duration_seconds)
                          VALUES (:id_pet, :kind, :original_name, :url, :extension, :mime, :size_bytes, :duration_seconds)";

                $parameters['id_pet'] = $file->getId_pet();
                $parameters['kind'] = $file->getKind();
                $parameters['original_name'] = $file->getOriginal_name();
                $parameters['url'] = $file->getUrl();
                $parameters['extension'] = $file->getExtension();
                $parameters['mime'] = $file->getMime();
                $parameters['size_bytes'] = $file->getSize_bytes();
                $parameters['duration_seconds'] = $file->getDuration_seconds();

                $this->connection->ExecuteNonQuery($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        /** @return array kind => PetFile */
        public function GetByPet($id_pet)
        {
            $files = array();

            try
            {
                $this->connection = Connection::GetInstance();

                $query = "SELECT * FROM $this->tableName WHERE id_pet = :id_pet";
                $parameters['id_pet'] = $id_pet;

                $rta = $this->connection->Execute($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }

            foreach ($rta as $row)
            {
                $file = $this->map($row);
                $files[$file->getKind()] = $file;
            }

            return $files;
        }

        public function RemoveByKind($id_pet, $kind)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "DELETE FROM $this->tableName WHERE id_pet = :id_pet AND kind = :kind";
                $parameters['id_pet'] = $id_pet;
                $parameters['kind'] = $kind;

                $this->connection->ExecuteNonQuery($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        protected function map($row)
        {
            $f = new PetFile();

            $f->setId_file($row['id_file']);
            $f->setId_pet($row['id_pet']);
            $f->setKind($row['kind']);
            $f->setOriginal_name($row['original_name']);
            $f->setUrl($row['url']);
            $f->setExtension($row['extension']);
            $f->setMime($row['mime']);
            $f->setSize_bytes($row['size_bytes']);
            $f->setDuration_seconds($row['duration_seconds']);
            $f->setCreated_at($row['created_at']);

            return $f;
        }
    }
?>
