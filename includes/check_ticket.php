<?php
// Author: Teammate A

// require __DIR__ . "/db.php"; call this before already in other php 

$ticket = $_COOKIE["ticket"] ?? "";


$statement = $pdo->prepare(
"
SELECT id FROM users 
WHERE ticket = ? 
"
);

$statement->execute([$ticket]);
$row = $statement->fetch(PDO::FETCH_ASSOC); 

$userId= $row["id"] ?? false;   // no row -> false (no warning)

if($ticket === "" || !$userId){
	http_response_code(401); 
	echo json_encode([
	"ok" => false,
	"error" => "invalid auth"
	
	]);
	exit;
}

// is indeed valide 
