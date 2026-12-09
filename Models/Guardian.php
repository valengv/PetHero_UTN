<?php

namespace Models;

class Guardian
{

    private $id_guardian;
    private $name;
    private $last_name;
    private $dni;
    private $telephone;
    private $address;
    private $email;
    private $password;
    private $caresDogs;
    private $caresCats;
    private $dogSizes = array();
    private $maxPets;
    private $cost;

    // -> SETTERS Y GETTERS

    public function getId_guardian()
    {
        return $this->id_guardian;
    }

    public function setId_guardian($id_guardian)
    {
        $this->id_guardian = $id_guardian;
    }

    public function getName()
    {
        return $this->name;
    }

    public function setName($name)
    {
        $this->name = $name;
    }

    public function getLast_name()
    {
        return $this->last_name;
    }
 
    public function setLast_name($last_name)
    {
        $this->last_name = $last_name;
    }

    public function getDni()
    {
        return $this->dni;
    }

    public function setDni($dni)
    {
        $this->dni = $dni;
        return $this;
    }

    public function getTelephone()
    {
        return $this->telephone;
    }

    public function setTelephone($telephone)
    {
        $this->telephone = $telephone;
    }

    public function getAddress()
    {
        return $this->address;
    }

    public function setAddress($address)
    {
        $this->address = $address;
    }

    public function getEmail()
    {
        return $this->email;
    }

    public function setEmail($email)
    {
        $this->email = $email;
    }

    public function getPassword()
    {
        return $this->passsword;
    }

    public function setPassword($passsword)
    {
        $this->passsword = $passsword;
    }

    public function getCaresDogs() { return $this->caresDogs; }
    public function getCaresCats() { return $this->caresCats; }
    public function getDogSizes() { return $this->dogSizes; }
    public function getMaxPets() { return $this->maxPets; }

    /** @param array $prefs resultado de CareRules::ParsePreferences */
    public function setPreferences($prefs)
    {
        $this->caresDogs = $prefs['dogs'];
        $this->caresCats = $prefs['cats'];
        $this->dogSizes = $prefs['sizes'];
        $this->maxPets = $prefs['max'];
    }

    public function getCost()
    {
        return $this->cost;
    }

    public function setCost($cost)
    {
        $this->cost = $cost;
    }
    
    // -> SETTERS Y GETTERS
}

?>