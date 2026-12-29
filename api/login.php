<?php
// Author: Teammate A

//import db 
require dirname(__DIR__) . "/includes/db.php";   


header("Content-Type: application/json");

$email    = strtolower(trim($_POST["email"] ?? ""));
$password = $_POST["password"] ?? "";


// find if user and email in db and check match 
$statement = $pdo->prepare(
"
SELECT id, password_hash FROM users   -- FIX: password_verify needs the stored hash
WHERE email = ?
"
);

$statement->execute([$email]);

$row = $statement->fetch(PDO::FETCH_ASSOC);

if(!$row ||  !password_verify($password, $row["password_hash"]) ){
	// no such user and password match 
	http_response_code(401);
	echo json_encode(
	[
	"ok" => false,
	"error" => "wrong auth"
	]
	);
	exit;   // stop: no ticket for a wrong password
}

// is correct auth , create ticket , save into db 
// respond to frontend that ticket 

$ticket = bin2hex( random_bytes(16)); // for 16 bytes , that is 32 hex char 

$statement = $pdo->prepare(
"
UPDATE users SET ticket= ?
WHERE id =?
"
);
$statement->execute([$ticket , $row["id"]]);

// setcookie(name, value, options)
setcookie("ticket" , $ticket , [   
	"expires"=> time() +  7 * 24 *  3600,
	"httponly"  =>true,
	"samesite" => "Lax" // sent only when the user clicks a normal link 
]);

echo json_encode([
	"ok"=>true,
	
]);