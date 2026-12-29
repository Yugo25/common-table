<?php
// Author: Teammate A

require dirname(__DIR__) . "/includes/db.php";
header("Content-Type: application/json");

$ticket = $_COOKIE["ticket"] ?? "";


// update in db users table for that row of ticket
// update to null is delete ticket 
$statement = $pdo->prepare(
"
UPDATE users SET ticket = NULL 
WHERE ticket = ?
"
);

$statement->execute([$ticket]);

setcookie("ticket" , "" , [
	"expires"=>time()- 3600,
	"httponly" =>true,
	"samesite"=>"Lax"
]);
// respond ok 
echo json_encode([
"ok"=> true
]);
