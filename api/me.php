<?php 
// Author: Teammate A

// private page for the user own profile 
require dirname(__DIR__) . "/includes/db.php";
require dirname(__DIR__) . "/includes/config.php";


header("Content-Type: application/json");

require dirname(__DIR__) . "/includes/check_ticket.php";

$statement = $pdo->prepare(
"
SELECT id, email FROM users
 WHERE id = ?
 "
);

$statement->execute([$userId]); // $userId is from check_ticket.php
$userRow = $statement->fetch(PDO::FETCH_ASSOC);

echo json_encode([
	"ok"=>true,
	"id"=> (int)$userRow["id"],
	"email"=>$userRow["email"],
	"is_admin" => in_array($userRow["email"], ADMIN_EMAILS) // only when is indeed admin 
]);
