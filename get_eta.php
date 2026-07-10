<?php
require 'config.php';
auth_required('parent');

$bus_id = isset($_GET['bus_id']) ? (int)$_GET['bus_id'] : 0;
if(!$bus_id) { 
    http_response_code(400); 
    echo json_encode(['error'=>'bus_id required']); 
    exit; 
}

// Get bus location
$stmt = $conn->prepare("SELECT latitude, longitude FROM locations WHERE bus_id=? ORDER BY id DESC LIMIT 1");
$stmt->bind_param("i",$bus_id);
$stmt->execute();
$bus = $stmt->get_result()->fetch_assoc();

// Get student's stop location
$stmt2 = $conn->prepare("
    SELECT stop_lat, stop_lon 
    FROM students 
    WHERE bus_id=? AND parent_id=?
    LIMIT 1
");
$stmt2->bind_param("ii",$bus_id,$_SESSION['user']['id']);
$stmt2->execute();
$stop = $stmt2->get_result()->fetch_assoc();

if(!$bus || !$stop){
    echo json_encode(['distance_m'=>null,'eta_min'=>null]);
    exit;
}

// Haversine formula to calculate distance in meters
function distance($lat1,$lon1,$lat2,$lon2){
    $R = 6371000; // meters
    $phi1 = deg2rad($lat1); $phi2 = deg2rad($lat2);
    $dphi = deg2rad($lat2-$lat1);
    $dlambda = deg2rad($lon2-$lon1);
    $a = sin($dphi/2)*sin($dphi/2) + cos($phi1)*cos($phi2)*sin($dlambda/2)*sin($dlambda/2);
    $c = 2*atan2(sqrt($a), sqrt(1-$a));
    return $R*$c;
}

$dist = distance($bus['latitude'],$bus['longitude'],$stop['stop_lat'],$stop['stop_lon']);

// Assume average bus speed 30 km/h
$eta_min = round(($dist/1000)/30*60);

header('Content-Type: application/json');
echo json_encode(['distance_m'=>$dist,'eta_min'=>$eta_min]);
