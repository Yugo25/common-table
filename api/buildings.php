<?php
// Author: Teammate A

require dirname(__DIR__) . "/includes/buildings.php";

header("Content-Type: application/json");

echo json_encode([
"ok" => true, 
"buildings" => array_keys($buildings)
]);