<?php

$conn = new mysqli("localhost", "root", "", "containerdoqueijo", 3306);

if ($conn->connect_error){
    die("Erro: " . $conn->connect_error);
}

?>