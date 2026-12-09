<?php
    namespace Services;

    /**
     * Reglas de cuidado de mascotas, en un solo lugar:
     *  1. El guardian elige si cuida perros, gatos o ambos (y, para perros, que tamaños).
     *  2. En un mismo dia solo cuida mascotas del mismo tipo y la misma raza.
     *  3. En un mismo dia no puede superar su cupo maximo de mascotas.
     * Solo las reservas ya aceptadas ocupan lugar; las pendientes no bloquean.
     */
    class CareRules
    {
        const SIZES = array('Chico', 'Mediano', 'Grande');
        const MAX_PETS_LIMIT = 10;

        const BREEDS = array(
            'Perro' => array('Mestizo', 'Beagle', 'Boxer', 'Bulldog', 'Caniche', 'Chihuahua', 'Cocker', 'Dachshund', 'Dogo Argentino', 'Golden Retriever', 'Labrador', 'Ovejero Alemán', 'Pug', 'Rottweiler', 'Schnauzer', 'Yorkshire'),
            'Gato' => array('Mestizo', 'Angora', 'Bengalí', 'Común Europeo', 'Maine Coon', 'Persa', 'Siamés', 'Sphynx')
        );

        public static function IsValidBreed($type, $breed)
        {
            return isset(self::BREEDS[$type]) && in_array($breed, self::BREEDS[$type], true);
        }

        /** Valida las preferencias cargadas en el registro o el perfil y las deja normalizadas. */
        public static function ParsePreferences($care_dogs, $care_cats, $dog_sizes, $max_pets)
        {
            $dogs = !empty($care_dogs);
            $cats = !empty($care_cats);
            $sizes = $dogs ? array_values(array_intersect(self::SIZES, (array) $dog_sizes)) : array();

            if (!$dogs && !$cats)
            {
                throw new \Exception("Elegí si cuidás perros, gatos o ambos");
            }

            if ($dogs && empty($sizes))
            {
                throw new \Exception("Elegí al menos un tamaño de perro");
            }

            if ((int) $max_pets < 1 || (int) $max_pets > self::MAX_PETS_LIMIT)
            {
                throw new \Exception("El cupo máximo debe ser entre 1 y " . self::MAX_PETS_LIMIT);
            }

            return array('dogs' => $dogs, 'cats' => $cats, 'sizes' => $sizes, 'max' => (int) $max_pets);
        }

        /** @return string|null motivo por el que el guardian no cuida esa mascota, o null si la cuida */
        public static function Incompatibility($guardian, $type, $size)
        {
            if ($type == 'Perro')
            {
                if (!$guardian->getCaresDogs())
                {
                    return "El guardian no cuida perros";
                }

                if (!in_array($size, $guardian->getDogSizes()))
                {
                    return "El guardian no cuida perros de tamaño " . strtolower($size);
                }
            }
            else if (!$guardian->getCaresCats())
            {
                return "El guardian no cuida gatos";
            }

            return null;
        }

        /**
         * Revisa las reglas 2 y 3 dia por dia.
         * @param array $occupied filas con first_day, last_day, type, breed (una por mascota ya aceptada)
         * @param array $newPets  filas con type, breed (las que se quieren sumar)
         * @return string|null motivo del rechazo, o null si entran
         */
        public static function Conflict($occupied, $newPets, $first_day, $last_day, $max_pets)
        {
            foreach ($newPets as $pet)
            {
                if (self::Key($pet) !== self::Key($newPets[0]))
                {
                    return "Las mascotas de la reserva no son del mismo tipo y raza";
                }
            }

            for ($day = $first_day; $day <= $last_day; $day = self::NextDay($day))
            {
                $today = self::OnDay($occupied, $day);

                foreach ($today as $other)
                {
                    if (self::Key($other) !== self::Key($newPets[0]))
                    {
                        return "El " . self::Format($day) . " el guardian ya cuida " . self::Describe($other) . ": en esas fechas solo admite el mismo tipo y raza";
                    }
                }

                if (count($today) + count($newPets) > $max_pets)
                {
                    return "El guardian no tiene cupo el " . self::Format($day) . " (máximo " . $max_pets . " mascotas a la vez)";
                }
            }

            return null;
        }

        /** Mayor cantidad de mascotas aceptadas en un mismo dia. */
        public static function PeakOccupancy($occupied)
        {
            $peak = 0;

            foreach ($occupied as $row)
            {
                $peak = max($peak, count(self::OnDay($occupied, $row['first_day'])));
            }

            return $peak;
        }

        /**
         * Divide las estadias en tramos para mostrarle al dueño que queda libre.
         * @return array de ['from', 'to', 'label']
         */
        public static function Segments($stays, $occupied, $max_pets, $today)
        {
            $segments = array();

            foreach ($stays as $stay)
            {
                $current = null;

                for ($day = max($stay->getFirst_day(), $today); $day <= $stay->getLast_day(); $day = self::NextDay($day))
                {
                    $pets = self::OnDay($occupied, $day);
                    $label = "Libre";

                    if (!empty($pets))
                    {
                        $free = $max_pets - count($pets);
                        $label = ($free <= 0) ? "Completo" : "Solo " . self::Describe($pets[0]) . " (quedan " . $free . ")";
                    }

                    if ($current != null && $current['label'] == $label)
                    {
                        $current['to'] = $day;
                    }
                    else
                    {
                        if ($current != null)
                        {
                            $segments[] = $current;
                        }

                        $current = array('from' => $day, 'to' => $day, 'label' => $label);
                    }
                }

                if ($current != null)
                {
                    $segments[] = $current;
                }
            }

            return $segments;
        }

        /** Texto de lo que cuida un guardian. */
        public static function Preferences($guardian)
        {
            $parts = array();

            if ($guardian->getCaresDogs())
            {
                $parts[] = "Perros (" . strtolower(implode(", ", $guardian->getDogSizes())) . ")";
            }

            if ($guardian->getCaresCats())
            {
                $parts[] = "Gatos";
            }

            return implode(" y ", $parts);
        }

        public static function Format($day)
        {
            return date('d/m/Y', strtotime($day));
        }

        private static function Describe($pet)
        {
            return strtolower($pet['type']) . "s " . $pet['breed'];
        }

        private static function Key($pet)
        {
            return $pet['type'] . "|" . mb_strtolower(trim($pet['breed']));
        }

        private static function OnDay($occupied, $day)
        {
            return array_values(array_filter($occupied, function ($row) use ($day) {
                return $row['first_day'] <= $day && $row['last_day'] >= $day;
            }));
        }

        private static function NextDay($day)
        {
            return date('Y-m-d', strtotime($day . ' +1 day'));
        }
    }
?>
