<?php
// Author: Teammate A

require dirname(__DIR__) . "/includes/db.php";

header("Content-Type: application/json");

// inside : $userId = $row["id"] ?? false;
require dirname(__DIR__) . "/includes/check_ticket.php";

require dirname(__DIR__) . "/includes/config.php"; // ADMIN_EMAILS


$statement = $pdo->prepare("
SELECT email FROM users
WHERE id = ?
");

$statement->execute([$userId]);
$userRow = $statement->fetch(PDO::FETCH_ASSOC);

if (!$userRow || !in_array($userRow["email"], ADMIN_EMAILS)) {
    http_response_code(403);
    echo json_encode(["ok" => false, "error" => "admin only"]);
    exit();
}


$sources = [
    "cafe"       => ["amenity", "cafe"],
    "fast_food"  => ["amenity", "fast_food"],
    "restaurant" => ["amenity", "restaurant"],
    "depanneur"  => ["shop",    "convenience"],
];

$type = $_POST["type"] ?? "";

if (!isset($sources[$type])) {
    http_response_code(400);
    echo json_encode(["ok" => false, "error" => "unknown type"]);
    exit();
}

$key = $sources[$type][0];
$val = $sources[$type][1];

// mcgill geo
$lat    = 45.5048;
$lon    = -73.5772;
$radius = 2000; // 2000m range from mcgill
$limit  = 100;

ini_set("user_agent", "CommonTable/1.0 (McGill COMP 307 student project)"); // the calling agent lable else overpass reject calling without it 
ini_set("default_socket_timeout", 60); // wait up to 60 s for each server 

set_time_limit(200); // give longertime else might fail 

// better test the same query by hand first 
//    https://overpass-turbo.eu/      use same query 
$query ="[out:json][timeout:25];node[\"$key\"=\"$val\"](around:$radius,$lat,$lon);out $limit;";

$servers = [
    "https://overpass-api.de/api/",
    "https://overpass.kumi.systems/api/",
    "https://overpass.private.coffee/api/",
];


$body = false;  // php allow declare inside loop .. but i prefer set here 
$data = null;
$usedServer = ""; // save here 

foreach ($servers as $server) {
	
    $body = @file_get_contents($server . "interpreter?data=" . urlencode($query)); //call one type at time
    $data = $body ? json_decode($body, true) : null;

	// success 
    if (is_array($data)) {
        $usedServer = $server;
        break;
    }
}

if (!is_array($data)) {
    http_response_code(502);
    echo json_encode(["ok" => false, "error" => "all Overpass servers failed"]);
    exit();
}


// save to db // FIX : use   INSERT INTO  , only use UPDATE SET when ON CONFLICT 
$statement = $pdo->prepare("
    INSERT INTO places (osm_id, type, name, detail, lat, lon)
    VALUES (?, ?, ?, ?, ?, ?)

    ON CONFLICT(osm_id) DO UPDATE SET
        type   = excluded.type,
        name   = excluded.name,
        detail = excluded.detail,
        lat    = excluded.lat,
        lon    = excluded.lon
");

$count = 0;

// to db
foreach ($data["elements"] ?? [] as $node) {

	$tags = $node["tags"] ?? [];
    $name = $tags["name"] ?? "";

    if ($name === "") {
        continue;
    }

    $number = $tags["addr:housenumber"] ?? "";
    $street = $tags["addr:street"] ?? "";

    if ($number === "" || $street === "") {
        continue; //FIX: no full address -> do not save ( Previouly missing this guard )
    }

	$statement->execute([
        $node["id"],
        $type,
        $name,
        $number . " " . $street, // full where , eg 845 Rue Sherbrooke Ouest
        $node["lat"],
        $node["lon"]
    ]);

	$count++;
}

echo json_encode(["ok" => true, "type" => $type, "saved" => $count, "server" => $usedServer]); // each type count
