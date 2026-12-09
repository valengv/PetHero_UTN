<?php
    namespace DAO_SQL;

    use DAO_SQL\I_DAO as I_DAO;
    use DAO_SQL\ReviewDAO as ReviewDAO;
    use Models\Guardian as Guardian;
    use Models\Review as Review;

    // use to bdd
    use DAO_SQL\Connection as Connection;
    use Exception;
    use PDOException;

    class GuardianDao implements I_DAO
    {

        private $connection;
        private $tableName =  "guardians";

        public function Add(Guardian $guardian)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "INSERT INTO $this->tableName (first_name, last_name, dni, telephone, address, email, pass, care_dogs, care_cats, dog_sizes, max_pets, cost)
                      VALUES (:first_name, :last_name, :dni, :telephone, :address, :email, :pass, :care_dogs, :care_cats, :dog_sizes, :max_pets, :cost)";

                $parameters['first_name'] = $guardian->getName();
                $parameters['last_name'] = $guardian->getLast_name();
                $parameters['dni'] = $guardian->getDni();
                $parameters['telephone'] = $guardian->getTelephone();
                $parameters['address'] = $guardian->getAddress();
                $parameters['email'] = $guardian->getEmail();
                $parameters['pass'] = $guardian->getPassword();
                $parameters['care_dogs'] = $guardian->getCaresDogs() ? 1 : 0;
                $parameters['care_cats'] = $guardian->getCaresCats() ? 1 : 0;
                $parameters['dog_sizes'] = implode(",", $guardian->getDogSizes());
                $parameters['max_pets'] = $guardian->getMaxPets();
                $parameters['cost'] = $guardian->getCost();

            $this->connection->ExecuteNonQuery($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        public function GetAll()
        {
            $guardList = array();

            try
            {
                $this->connection = Connection::GetInstance();
                $query = "SELECT * FROM $this->tableName";
                $rta = $this->connection->Execute($query);
            }
            catch (Exception $e) 
            {
                throw $e;
            }

            if(!empty($rta))
            {
                foreach ($rta as $row) 
                {
                    $guardian = $this->map($row);
                    array_push($guardList, $guardian);
                }
            }

            return $guardList;
        }

        public function GetById($id)
        {
            try {
                $this->connection = Connection::GetInstance();
                $query = "SELECT * FROM $this->tableName WHERE id_guardian = :id ";
                $parameters['id'] = $id;

                $rta = $this->connection->Execute($query, $parameters);
            } 
            catch (Exception $e) 
            {
                throw $e;
            }

            if(!empty($rta))
            {
                foreach ($rta as $row) 
                {
                    return $this->map($row);
                } 
            }
            else
            {
                return null;
            }
        }

        public function GetByDni($dni){

            $guardList = array();

            try {
                $this->connection = Connection::GetInstance();
                $query = "SELECT * FROM $this->tableName WHERE dni = :dni ";
                $parameters['dni'] = $dni;

                $rta = $this->connection->Execute($query, $parameters);
            } 
            catch (Exception $e) 
            {
                throw $e;
            }

            if(!empty($rta))
            {
                foreach ($rta as $row) 
                {
                    return $this->map($row);
                } 
            }
            else
            {
                return null;
            }
        }

        public function GetByEmail($email){
            
            $guardList = array();

            try {
                $this->connection = Connection::GetInstance();
                $query = "SELECT * FROM $this->tableName WHERE email = :email ";
                $parameters['email'] = $email;

                $rta = $this->connection->Execute($query, $parameters);
            } 
            catch (Exception $e) 
            {
                throw $e;
            }

            if(!empty($rta))
            {
                foreach ($rta as $row) 
                {
                    $guardian = $this->map($row);
                    array_push($guardList, $guardian);
                }

                return $guardList[0];  
            }
            else
            {
                return null;
            }
        }

        public function Update($id, Guardian $guardian)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "UPDATE $this->tableName SET first_name=:first_name, last_name=:last_name, telephone=:telephone, address=:address, pass=:pass, care_dogs=:care_dogs, care_cats=:care_cats, dog_sizes=:dog_sizes, max_pets=:max_pets, cost=:cost
                            WHERE id_guardian = :id_guardian";

                $parameters['first_name'] = $guardian->getName();
                $parameters['last_name'] = $guardian->getLast_name();
                $parameters['telephone'] = $guardian->getTelephone();
                $parameters['address'] = $guardian->getAddress();
                $parameters['pass'] = $guardian->getPassword();
                $parameters['id_guardian'] = $id;
                $parameters['care_dogs'] = $guardian->getCaresDogs() ? 1 : 0;
                $parameters['care_cats'] = $guardian->getCaresCats() ? 1 : 0;
                $parameters['dog_sizes'] = implode(",", $guardian->getDogSizes());
                $parameters['max_pets'] = $guardian->getMaxPets();
                $parameters['cost'] = $guardian->getCost();

                $this->connection->ExecuteNonQuery($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        public function UpdatePassword($id, $hash)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "UPDATE $this->tableName SET pass = :pass WHERE id_guardian = :id";

                $parameters['pass'] = $hash;
                $parameters['id'] = $id;

                $this->connection->ExecuteNonQuery($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        public function Remove($id)
        {
            try {
                $this->connection = Connection::GetInstance();
                $query = "DELETE FROM $this->tableName WHERE id_guardian = :id ";
                $parameters['id'] = $id;

                $rta = $this->connection->ExecuteNonQuery($query, $parameters);
                
                return $rta;
            } 
            catch (Exception $e) 
            {
                throw $e;
            }
        }

        /**
         * RF7 + RF19 - Busca guardianes combinando filtros (todos opcionales).
         * @param string $first_day, $last_day  rango de fechas que debe cubrir una estadia disponible
         * @param string $min_rating            calificacion promedio minima (0 a 5)
         * @param string $max_price             precio maximo por dia
         * @param string $order                 name | price_asc | price_desc | rating_desc
         * @return array de ['guardian' => Guardian, 'rating' => promedio, 'reviews' => cantidad]
         */
        public function Search($first_day = '', $last_day = '', $min_rating = '', $max_price = '', $order = 'name')
        {
            $list = array();

            try
            {
                $this->connection = Connection::GetInstance();

                $query = "SELECT g.*, COALESCE(r.review, 0) AS avg_rating, COALESCE(r.quantity_reviews, 0) AS qty_reviews
                          FROM $this->tableName g
                          LEFT JOIN review r ON r.id_guardian = g.id_guardian
                          WHERE 1 = 1";
                $parameters = array();

                if ($first_day != '' && $last_day != '')
                {
                    $query .= " AND EXISTS (SELECT 1 FROM avstay a WHERE a.id_guardian = g.id_guardian
                                            AND a.first_day <= :first_day AND a.last_day >= :last_day)";
                    $parameters['first_day'] = $first_day;
                    $parameters['last_day'] = $last_day;
                }

                if ($min_rating != '' && is_numeric($min_rating))
                {
                    $query .= " AND COALESCE(r.review, 0) >= CAST(:min_rating AS DECIMAL(4,2))";
                    $parameters['min_rating'] = $min_rating;
                }

                if ($max_price != '' && is_numeric($max_price))
                {
                    $query .= " AND g.cost <= CAST(:max_price AS DECIMAL(10,2))";
                    $parameters['max_price'] = $max_price;
                }

                $orders = array(
                    'price_asc' => 'g.cost ASC',
                    'price_desc' => 'g.cost DESC',
                    'rating_desc' => 'avg_rating DESC, qty_reviews DESC',
                    'name' => 'g.first_name ASC, g.last_name ASC'
                );

                $query .= " ORDER BY " . (isset($orders[$order]) ? $orders[$order] : $orders['name']);

                $rta = $this->connection->Execute($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }

            foreach ($rta as $row)
            {
                array_push($list, array(
                    'guardian' => $this->map($row),
                    'rating' => (float) $row['avg_rating'],
                    'reviews' => (int) $row['qty_reviews']
                ));
            }

            return $list;
        }

        /**
        *	@param Array -> listado que se transforma en objeto
        */

        protected function map ($rta)
        {
            $guardian = new Guardian;

            $guardian->setId_guardian($rta['id_guardian']);
            $guardian->setName($rta['first_name']);
            $guardian->setLast_name($rta['last_name']);
            $guardian->setDni($rta['dni']);
            $guardian->setTelephone($rta['telephone']);
            $guardian->setAddress($rta['address']);
            $guardian->setEmail($rta['email']);
            $guardian->setPassword($rta['pass']);
            $guardian->setPreferences(array(
                'dogs' => (bool) $rta['care_dogs'],
                'cats' => (bool) $rta['care_cats'],
                'sizes' => ($rta['dog_sizes'] != '') ? explode(",", $rta['dog_sizes']) : array(),
                'max' => (int) $rta['max_pets']
            ));
            $guardian->setCost($rta['cost']);
            
            return $guardian;
        }
    }
?>