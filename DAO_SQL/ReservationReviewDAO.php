<?php
    namespace DAO_SQL;

    use DAO_SQL\Connection as Connection;
    use Models\ReservationReview as ReservationReview;
    use Exception;

    /**
     * RF19 - Resenas con puntaje, fecha y observaciones (una por mascota y reserva).
     */
    class ReservationReviewDAO
    {
        private $connection;
        private $tableName = "reservation_review";

        public function Add(ReservationReview $review)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "INSERT INTO $this->tableName (id_reservation, id_pet, id_owner, id_guardian, rating, comment, created_at)
                          VALUES (:id_reservation, :id_pet, :id_owner, :id_guardian, :rating, :comment, :created_at)";

                $parameters['id_reservation'] = $review->getId_reservation();
                $parameters['id_pet'] = $review->getId_pet();
                $parameters['id_owner'] = $review->getId_owner();
                $parameters['id_guardian'] = $review->getId_guardian();
                $parameters['rating'] = $review->getRating();
                $parameters['comment'] = $review->getComment();
                $parameters['created_at'] = date('Y-m-d H:i:s');

                $this->connection->ExecuteNonQuery($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        public function Exists($id_reservation, $id_pet)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "SELECT COUNT(*) FROM $this->tableName WHERE id_reservation = :id_reservation AND id_pet = :id_pet";
                $parameters['id_reservation'] = $id_reservation;
                $parameters['id_pet'] = $id_pet;

                $rta = $this->connection->Execute($query, $parameters);

                return ((int) $rta[0][0]) > 0;
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        /** Resenas que escribio un dueño, con el guardian y la mascota. */
        public function GetByOwner($id_owner)
        {
            $this->connection = Connection::GetInstance();

            $query = "SELECT rr.rating, rr.comment, rr.created_at, g.first_name, g.last_name, p.name AS pet_name
                      FROM $this->tableName rr
                      INNER JOIN guardians g ON g.id_guardian = rr.id_guardian
                      INNER JOIN pets p ON p.id_pet = rr.id_pet
                      WHERE rr.id_owner = :id_owner
                      ORDER BY rr.created_at DESC";

            return $this->connection->Execute($query, array('id_owner' => $id_owner));
        }

        /** Ultimas resenas de un guardian, con el nombre del dueño que la escribio. */
        public function GetByGuardian($id_guardian, $limit = 10)
        {
            $list = array();

            try
            {
                $this->connection = Connection::GetInstance();

                $query = "SELECT rr.*, o.first_name AS owner_name FROM $this->tableName rr
                          INNER JOIN owners o ON o.id_owner = rr.id_owner
                          WHERE rr.id_guardian = :id_guardian
                          ORDER BY rr.id_reservation_review DESC LIMIT " . (int) $limit;
                $parameters['id_guardian'] = $id_guardian;

                $rta = $this->connection->Execute($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }

            foreach ($rta as $row)
            {
                $r = new ReservationReview();

                $r->setId_reservation_review($row['id_reservation_review']);
                $r->setId_reservation($row['id_reservation']);
                $r->setId_pet($row['id_pet']);
                $r->setId_owner($row['id_owner']);
                $r->setId_guardian($row['id_guardian']);
                $r->setRating($row['rating']);
                $r->setComment($row['comment']);
                $r->setCreated_at($row['created_at']);
                $r->setOwner_name($row['owner_name']);

                array_push($list, $r);
            }

            return $list;
        }
    }
?>
