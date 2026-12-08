<?php

$hostname = 'localhost';
$username = 'u778979584_aquatica';
$password = '2fx4+xuUs;';
$dbname = 'u778979584_aquatica';

$conn = new mysqli($hostname, $username, $password, $dbname);


if($conn->connect_error){
    die("Connection error occured code" . $conn->connect_error);
}else{
    // echo "Connection Success";
}

?>