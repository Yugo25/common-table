<?php
// Author: Teammate A
// Modified by: Teammate B

// GET for this file 

//  api/places.php / give all the places 
// GET api/places.php?type=XXX     filter by type result places 

require dirname(__DIR__) . "/includes/db.php";

header("Content-Type: application/json");

$type  = trim($_GET["type"] ?? "");

$types = ["cafe", "fast_food", "restaurant", "depanneur", "microwave", "water", "vending"];


// guard 
if ( $type !== "" &&   !in_array($type, $types)  ) {
	
    http_response_code(400);
    echo json_encode([
	"ok" => false, "error" => "unknown type"
	]);
	
    exit();
}

// all 
if ($type === "") {
    $statement = $pdo->prepare(
	"
        SELECT id, type, name, building, detail, lat, lon FROM places
        ORDER BY name
    "
	);
    $statement->execute();
} 
else {  // filter by type 
    $statement = $pdo->prepare(
	"
        SELECT id, type, name, building, detail, lat, lon FROM places
        WHERE type = ?
        ORDER BY name
    "
	);
    $statement->execute([$type]);
}

$rows = $statement->fetchAll(PDO::FETCH_ASSOC);

$places = [];
foreach ($rows as $row) {
    $places[] = [
        "id"       => (int)$row["id"],
        "type"     => $row["type"],
        "name"     => $row["name"],
        "building" => $row["building"],
        "detail"   => $row["detail"],
        "lat"      => (float)$row["lat"],
        "lon"      => (float)$row["lon"]
    ];
}

echo json_encode([
"ok" => true, 
"places" => $places
]);
