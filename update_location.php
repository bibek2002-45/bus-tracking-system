<?php
require 'config.php'; 
auth_required('driver');

// Get parameters from POST or GET
$bus_id = (int)($_POST['bus_id'] ?? $_GET['bus_id'] ?? 0);
$lat    = isset($_POST['lat']) ? (float)$_POST['lat'] : (isset($_GET['lat']) ? (float)$_GET['lat'] : 0);
$lon    = isset($_POST['lon']) ? (float)$_POST['lon'] : (isset($_GET['lon']) ? (float)$_GET['lon'] : 0);
$speed  = isset($_POST['speed_kmh']) ? (float)$_POST['speed_kmh'] : null;
$head   = isset($_POST['heading']) ? (float)$_POST['heading'] : null;

// Check required params
if(!$bus_id || !$lat || !$lon){
    http_response_code(400);
    echo "Missing params";
    exit;
}

// Verify driver owns this bus
$driver_id = $_SESSION['user']['id'];
$stmt = $conn->prepare("SELECT id FROM buses WHERE id=? AND driver_id=?");
$stmt->bind_param("ii", $bus_id, $driver_id);
$stmt->execute();
if(!$stmt->get_result()->fetch_assoc()){
    http_response_code(403);
    echo "Not your bus";
    exit;
}

// Insert location into locations table
$stmt = $conn->prepare("
    INSERT INTO locations (bus_id, latitude, longitude, speed_kmh, heading)
    VALUES (?, ?, ?, ?, ?)
");
$stmt->bind_param("idddd", $bus_id, $lat, $lon, $speed, $head);
$stmt->execute();

echo "Location updated successfully!";
?>
