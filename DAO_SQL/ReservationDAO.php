<?php
    namespace DAO_SQL;

    use DAO_SQL\I_DAO as I_DAO;
    use DAO_SQL\GuardianDAO as GuardianDAO;
    
    use Models\Guardian as Guardian;
    use Models\Pet as Pet;
    use Models\Reservation as Reservation;
    use Models\ReservationForPet as ReservationForPet;
    
    // use to bdd
    use DAO_SQL\Connection as Connection;
    use Exception;
    use PDOException;

    class ReservationDAO implements I_DAO
    {
        private $connection;
        private $tableName = "reservation";

        public function AddReservation(Reservation $reserv)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "INSERT INTO $this->tableName (id_guardian, pet_size, pet_breed, first_day, last_day, total_days)
                      VALUES (:id_guardian, :pet_size, :pet_breed, :first_day, :last_day, :total_days)";

                $parameters['id_guardian'] = $reserv->getId_guardian();
                $parameters['pet_size'] = $reserv->getPet_size();
                $parameters['pet_breed'] = $reserv->getPet_breed();
                $parameters['first_day'] = $reserv->getFirst_day();
                $parameters['last_day'] = $reserv->getLast_day();
                $parameters['total_days'] = $reserv->getTotal_days();

                $this->connection->ExecuteNonQuery($query, $parameters);

                return $this->connection->LastInsertId();
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        public function AddPet_ToReservation($id_reserv, $id_pet, $id_owner, $id_payment) // en controller se crea el cupon
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "INSERT INTO pets_x_reservation (id_reservation, id_pet, id_owner, id_payment_coupon)
                      VALUES (:id_reservation, :id_pet, :id_owner, :id_payment_coupon)";

                $parameters['id_reservation'] = $id_reserv;
                $parameters['id_pet'] = $id_pet;
                $parameters['id_owner'] = $id_owner;
                $parameters['id_payment_coupon'] = $id_payment;

            $this->connection->ExecuteNonQuery($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        public function GetAll()
        {
            $reservList = array();
            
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
                    $reserv = $this->map($row);
                    array_push($reservList, $reserv);
                }
            }

            return $reservList;
        }

        public function GetById($id)
        {
            $reservList = array();
            
            try 
            {
                $this->connection = Connection::GetInstance();
                $query = "SELECT * FROM $this->tableName WHERE id_reservation = :id ";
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
        }

        public function GetIdByDates($id_guardian, $first_day, $last_day)
        {
            try 
            {
                $this->connection = Connection::GetInstance();
                $query = "SELECT id_reservation FROM $this->tableName WHERE id_guardian = :id_guardian AND first_day <= :first_day AND last_day >= :last_day ";
                $parameters['id_guardian'] = $id_guardian;
                $parameters['first_day'] = $first_day;
                $parameters['last_day'] = $last_day;

                $rta = $this->connection->Execute($query, $parameters);
            } 
            catch (Exception $e) 
            {
                throw $e;
            }

            return $rta[0][0];
        }

        public function GetPetsByIdReservation($id_reserv, $includeCancelled = false)
        {
            $petsXreserv = array();
            
            try 
            {
                $this->connection = Connection::GetInstance();
                $query = "SELECT * FROM pets_x_reservation WHERE id_reservation = :id_reservation " . ($includeCancelled ? "" : "AND is_cancelled = 0");
                $parameters['id_reservation'] = $id_reserv;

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
                    $petForReserv = $this->map_petXreserv($row);
                    array_push($petsXreserv, $petForReserv);
                }
            }

            return $petsXreserv;
        }

        public function PetHasReservations($id_pet)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $rta = $this->connection->Execute("SELECT COUNT(*) FROM pets_x_reservation WHERE id_pet = :id_pet", array('id_pet' => $id_pet));

                return ((int) $rta[0][0]) > 0;
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        public function GetByGuardian($id_guardian)
        {
            $reservList = array();
            
            try
            {
                $this->connection = Connection::GetInstance();
                $query = "SELECT * FROM $this->tableName WHERE id_guardian = :id_guardian ";
                $parameters['id_guardian'] = $id_guardian;
                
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
                    $reserv = $this->map($row);
                    array_push($reservList, $reserv);
                }
            }

            return $reservList;
        }

        public function GetByOwner($id_owner) // esta se va a usar para listar las reservas que tiene pendientes el dueño
        {
            $reservList = array();
            
            try
            {
                $this->connection = Connection::GetInstance();
                $query = "SELECT * FROM pets_x_reservation WHERE id_owner = :id_owner";
                $parameters['id_owner'] = $id_owner;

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
                    $reserv = $this->map_petXreserv($row);
                    array_push($reservList, $reserv);
                }
            }

            return $reservList;
        }

        public function IsExist_Reserv($id_guardian, $first_day, $last_day)
        {
            try 
            {
                $this->connection = Connection::GetInstance();
                $query = "SELECT * FROM $this->tableName WHERE id_guardian = :id_guardian AND first_day <= :first_day AND last_day >= :last_day";
                $parameters['id_guardian'] = $id_guardian;
                $parameters['first_day'] = $first_day;
                $parameters['last_day'] = $last_day;

                $rta = $this->connection->Execute($query, $parameters);
            } 
            catch (Exception $e) 
            {
                throw $e;
            }

            if(!empty($rta))
            {
                return true; // EXISTE 
            }
            else
            {
                return false; // NO EXISTE
            }
        }

        public function ChangeToAccepted($id)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "UPDATE $this->tableName SET is_accepted = :is_accepted, status = :status, accepted_at = :accepted_at
                            WHERE id_reservation = :id";
                $parameters['is_accepted'] = 1;
                $parameters['status'] = 'Aceptada';
                $parameters['accepted_at'] = date('Y-m-d H:i:s');
                $parameters['id'] = $id;

                $this->connection->ExecuteNonQuery($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        public function ChangeToReviewed($id_reserv, $id_pet)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "UPDATE pets_x_reservation SET is_reviewed = :is_reviewed
                            WHERE id_reservation = :id_reserv AND id_pet = :id_pet";
                $parameters['is_reviewed'] = 1;
                $parameters['id_reserv'] = $id_reserv;
                $parameters['id_pet'] = $id_pet;

                $this->connection->ExecuteNonQuery($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        public function ChangeToConfirm($id)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "UPDATE $this->tableName SET is_confirm = :is_confirm, status = :status
                            WHERE id_reservation = :id AND status = 'Aceptada'";
                $parameters['is_confirm'] = 1;
                $parameters['status'] = 'Confirmada';
                $parameters['id'] = $id;

                $this->connection->ExecuteNonQuery($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        public function GetSize_Condition($id)
        {
            try 
            {
                $this->connection = Connection::GetInstance();
                $query = "SELECT pet_size FROM $this->tableName WHERE id_reservation = :id ";
                $parameters['id'] = $id;

                $rta = $this->connection->Execute($query, $parameters);
            } 
            catch (Exception $e) 
            {
                throw $e;
            }

            if(!empty($rta))
            {
                return $rta[0][0];
            }
        }

        public function GetBreed_Condition($id)
        {
            try 
            {
                $this->connection = Connection::GetInstance();
                $query = "SELECT pet_breed FROM $this->tableName WHERE id_reservation = :id ";
                $parameters['id'] = $id;

                $rta = $this->connection->Execute($query, $parameters);
            } 
            catch (Exception $e) 
            {
                throw $e;
            }

            if(!empty($rta))
            {
                return $rta[0][0];
            }
        }
        
        public function Update($id, Reservation $reserv)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "UPDATE $this->tableName SET pet_size = :pet_size, pet_breed = :pet_breed, is_accepted = :is_accepted, is_confirm = :is_confirm, first_day = :first_day, last_day = :last_day, total_days = :total_days
                            WHERE id_reservation = :id";

                $parameters['pet_size'] = $reserv->getPet_size();
                $parameters['pet_breed'] = $reserv->getPet_breed();
                $parameters['is_accepted'] = $reserv->getIs_accepted();
                $parameters['is_confirm'] = $reserv->getIs_confirm();
                $parameters['first_day'] = $reserv->getFirst_day();
                $parameters['last_day'] = $reserv->getLast_day();
                $parameters['total_days'] = $reserv->getTotal_days();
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
            try 
            {
                $this->connection = Connection::GetInstance();
                $query = "DELETE FROM $this->tableName WHERE id_reservation = :id";
                $parameters['id'] = $id;

                $rta = $this->connection->ExecuteNonQuery($query, $parameters);
                
                return $rta;
            } 
            catch (Exception $e) 
            {
                throw $e;
            }
        }

        public function RemovePets($id)
        {
            try 
            {
                $this->connection = Connection::GetInstance();
                $query = "DELETE FROM pets_x_reservation WHERE id_reservation = :id";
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
         * Una mascota no puede estar en dos reservas activas que se superpongan en fechas.
         */
        public function PetHasActiveReservation($id_pet, $first_day, $last_day)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "SELECT COUNT(*) FROM pets_x_reservation px
                          INNER JOIN $this->tableName r ON r.id_reservation = px.id_reservation
                          WHERE px.id_pet = :id_pet AND px.is_cancelled = 0
                            AND r.status IN ('Pendiente', 'Aceptada', 'Confirmada', 'En curso')
                            AND r.first_day <= :last_day AND r.last_day >= :first_day";
                $parameters['id_pet'] = $id_pet;
                $parameters['last_day'] = $last_day;
                $parameters['first_day'] = $first_day;

                $rta = $this->connection->Execute($query, $parameters);

                return ((int) $rta[0][0]) > 0;
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        // ---------- RF17 / RF18: estados de la reserva ----------

        /**
         * Reservas del guardian que todavia ocupan sus fechas
         * (excluye canceladas, rechazadas, vencidas y finalizadas).
         */
        public function GetActiveByGuardian($id_guardian)
        {
            $reservList = array();

            try
            {
                $this->connection = Connection::GetInstance();
                $query = "SELECT * FROM $this->tableName WHERE id_guardian = :id_guardian
                            AND status IN ('Pendiente', 'Aceptada', 'Confirmada', 'En curso')";
                $parameters['id_guardian'] = $id_guardian;

                $rta = $this->connection->Execute($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }

            foreach ($rta as $row)
            {
                array_push($reservList, $this->map($row));
            }

            return $reservList;
        }

        /**
         * Mascotas de las reservas vivas de un guardian, una fila por mascota.
         * Sin pendientes devuelve solo las que ya ocupan lugar (aceptadas en adelante).
         */
        public function GetOccupancy($id_guardian, $includePending = false, $exclude_reservation = 0)
        {
            $this->connection = Connection::GetInstance();

            $statuses = "'Aceptada', 'Confirmada', 'En curso'" . ($includePending ? ", 'Pendiente'" : "");

            $query = "SELECT r.first_day, r.last_day, t.type, p.breed, s.size FROM $this->tableName r
                        INNER JOIN pets_x_reservation px ON px.id_reservation = r.id_reservation AND px.is_cancelled = 0
                        INNER JOIN pets p ON p.id_pet = px.id_pet
                        INNER JOIN types t ON t.id_type = p.id_type
                        INNER JOIN sizes s ON s.id_size = p.id_size
                        WHERE r.id_guardian = :id_guardian AND r.status IN ($statuses) AND r.id_reservation <> :excluded";

            return $this->connection->Execute($query, array('id_guardian' => $id_guardian, 'excluded' => (int) $exclude_reservation));
        }

        public function ChangeStatus($id, $status, $cancelled_by = null, $reason = null)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "UPDATE $this->tableName SET status = :status, cancelled_by = :cancelled_by,
                            cancelled_at = :cancelled_at, cancel_reason = :cancel_reason
                            WHERE id_reservation = :id";
                $parameters['status'] = $status;
                $parameters['cancelled_by'] = $cancelled_by;
                $parameters['cancelled_at'] = ($cancelled_by == null) ? null : date('Y-m-d H:i:s');
                $parameters['cancel_reason'] = $reason;
                $parameters['id'] = $id;

                $this->connection->ExecuteNonQuery($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        public function CancelPetsOfOwner($id_reservation, $id_owner)
        {
            try
            {
                $this->connection = Connection::GetInstance();

                $query = "UPDATE pets_x_reservation SET is_cancelled = 1
                            WHERE id_reservation = :id_reservation AND id_owner = :id_owner";
                $parameters['id_reservation'] = $id_reservation;
                $parameters['id_owner'] = $id_owner;

                $this->connection->ExecuteNonQuery($query, $parameters);
            }
            catch (Exception $e)
            {
                throw $e;
            }
        }

        /**
         * RF18 - Pasa las reservas al estado que les corresponde segun la fecha/hora actual.
         *  - Aceptada y sin pagar pasado el plazo del cupon     -> Vencida
         *  - Pendiente/Aceptada cuya fecha de inicio ya paso     -> Vencida
         *  - Confirmada dentro de sus fechas                     -> En curso
         *  - Confirmada/En curso cuya fecha de fin ya paso       -> Finalizada
         * @return int cantidad de reservas modificadas
         */
        public function RefreshStates($now, $today, $unpaidCutoff)
        {
            $changed = 0;

            try
            {
                $this->connection = Connection::GetInstance();

                $queries = array(
                    array("UPDATE $this->tableName SET status = 'Vencida', cancelled_at = :now, cancel_reason = 'El cupon de pago no se pago a tiempo'
                            WHERE status = 'Aceptada' AND accepted_at <= :cutoff",
                          array('now' => $now, 'cutoff' => $unpaidCutoff)),

                    array("UPDATE $this->tableName SET status = 'Vencida', cancelled_at = :now, cancel_reason = 'Paso la fecha de inicio sin confirmarse'
                            WHERE status IN ('Pendiente', 'Aceptada') AND first_day < :today",
                          array('now' => $now, 'today' => $today)),

                    array("UPDATE $this->tableName SET status = 'En curso'
                            WHERE status = 'Confirmada' AND first_day <= :today AND last_day >= :today2",
                          array('today' => $today, 'today2' => $today)),

                    array("UPDATE $this->tableName SET status = 'Finalizada'
                            WHERE status IN ('Confirmada', 'En curso') AND last_day < :today",
                          array('today' => $today))
                );

                foreach ($queries as $q)
                {
                    $changed += $this->connection->ExecuteNonQuery($q[0], $q[1]);
                }
            }
            catch (Exception $e)
            {
                throw $e;
            }

            return $changed;
        }

        /**
        *	@param Array -> listado que se transforma en objeto
        */
        protected function map ($p)
        {
            $reserv = new Reservation();

            $reserv->setId_reservation($p['id_reservation']);
            $reserv->setId_guardian($p['id_guardian']);
            $reserv->setPet_size($p['pet_size']);
            $reserv->setPet_breed($p['pet_breed']);
            $reserv->setIs_accepted($p['is_accepted']);
            $reserv->setIs_confirm($p['is_confirm']);
            $reserv->setFirst_day($p['first_day']);
            $reserv->setLast_day($p['last_day']);
            $reserv->setTotal_days($p['total_days']);
            $reserv->setStatus($p['status'] ?? 'Pendiente');
            $reserv->setAccepted_at($p['accepted_at'] ?? null);
            $reserv->setCancelled_by($p['cancelled_by'] ?? null);
            $reserv->setCancelled_at($p['cancelled_at'] ?? null);
            $reserv->setCancel_reason($p['cancel_reason'] ?? null);

            return $reserv;
        }

        /**
        *	@param Array -> listado que se transforma en objeto
        */
        protected function map_petXreserv ($p)
        {
            $reservForPet = new ReservationForPet();

            $reservForPet->setId_reservation($p['id_reservation']);
            $reservForPet->setId_owner($p['id_owner']);
            $reservForPet->setId_pet($p['id_pet']);
            $reservForPet->setIs_reviewed($p['is_reviewed']);
            $reservForPet->setId_coupon($p['id_payment_coupon']);
            $reservForPet->setIs_cancelled($p['is_cancelled'] ?? 0);

            return $reservForPet;
        }
    }
?>