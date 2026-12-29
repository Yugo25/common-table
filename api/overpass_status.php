<?php
// Author: Teammate A

require dirname(__DIR__) . "/includes/db.php";

header("Content-Type: application/json");

require dirname(__DIR__) . "/includes/check_ticket.php";
require dirname(__DIR__) . "/includes/config.php";


// this check status is only callable from amidn 

$statement = $pdo->prepare("SELECT email FROM users WHERE id = ?");
$statement->execute([$userId]);
$userRow = $statement->fetch(PDO::FETCH_ASSOC);

if (!$userRow || !in_array($userRow["email"], ADMIN_EMAILS)) {
    http_response_code(403);
    echo json_encode(["ok" => false, "error" => "admin only"]);
    exit();
}


$servers = [
    "https://overpass-api.de/api/", // offical
    "https://overpass.kumi.systems/api/", // backup 1
    "https://overpass.private.coffee/api/", // backup 2 host by community
];

// for machien2machine the public api want to know who other wise block 
ini_set("user_agent", "CommonTable/1.0 (McGill COMP 307 student project)"); // same name as import_places.php
ini_set("default_socket_timeout", 10);

$results = [];

foreach ($servers as $server) {
	// call
    $body = @file_get_contents($server . "status");

    if ($body === false && isset($http_response_header)) {
        $status = "busy";
    } else if ($body === false) {
        $status = "down";
    } else if (str_contains($body, "available now")) {
        $status = "ok";
    } else {
        $status = "busy";
    }

    $results[] = ["server" => $server, "status" => $status];

    unset($http_response_header); // do not keep old header . need to delete them 
	// avoid has some replied then no replied case 
}

echo json_encode(["ok" => true, "servers" => $results]);