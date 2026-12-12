<?php

$hst = "localhost";
$usr = "root";
$pass = "";
$db = "qcmbts";

$con = new mysqli(
    $hst,
    $usr,
    $pass,
    $db
);

if($con->connect_errno){
    die("Erreur de connection: ". $con->connect_error);
}

$con->set_charset("utf8mb4");

?>