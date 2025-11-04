<?php

class PetController {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }

    public function index() {
        include_once '../src/views/pets/index.php';
    }

    public function show($id) {
        include_once '../src/views/pets/show.php';
    }

    public function create() {
        include_once '../src/views/pets/create.php';
    }

    public function edit($id) {
        include_once '../src/views/pets/edit.php';
    }
}