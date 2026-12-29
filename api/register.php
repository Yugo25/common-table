<?php
// Author: Teammate A


require dirname(__DIR__) . "/includes/db.php"; 


// respond in json 
header("Content-Type: application/json");

$email    = strtolower(trim($_POST["email"] ?? ""));
$password = $_POST["password"] ?? "";

if($email === "" || $password ===""){
	
	http_response_code(400);
	echo json_encode(["ok" => false , "error" => "missing email/pass"]);
	
	exit ; 
}


// check email is mcgill email 
if (!filter_var($email, FILTER_VALIDATE_EMAIL)
    || (!str_ends_with($email, "@mail.mcgill.ca") && !str_ends_with($email, "@mcgill.ca"))) {
    http_response_code(400);
	
    echo json_encode(["ok" => false, "error" => "use your McGill email"]);
    exit();
}

if (strlen($password) < 8) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "password must be at least 8 characters"]);
    exit;
}




// check the email existing or not 
// do not allow dupe email 
$todo = $pdo->prepare("
 SELECT email FROM users 
 WHERE email = ? 

");

// fill in place holder 
$todo->execute([$email]);

if($todo->fetch()){
	// find row -> means there is already this email users
	http_response_code(409);
	
	echo json_encode([
		"ok"=> false,
		"error" => "email already taken"
	]);
	
	exit; 	
}

// is a brand new email , save it into db 
$todo= $pdo->prepare(
"
INSERT INTO users ( email , password_hash)   
VALUES (? ,?);

"
);

$hash = password_hash($password, PASSWORD_DEFAULT); 

$todo->execute([$email , $hash]);
$newId = $pdo->lastInsertId();   

http_response_code(201); 

echo json_encode([
	"ok" => true,
	"id" =>(int)$newId
]);