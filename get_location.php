<?php
require 'config.php';

$user = $_SESSION['user'] ?? null;
if(!$user){
    http_response_code(401);
    echo json_encode(['error'=>'Unauthorized']);
    exit;
}

$role = $user['role'];

// For admin: all buses
if($role === 'admin'){
    $sql = "
    SELECT b.id AS bus_id, b.bus_no, u.name AS driver,
           l.latitude AS lat, l.longitude AS lon
    FROM buses b
    LEFT JOIN users u ON u.id=b.driver_id
    LEFT JOIN (
        SELECT l1.*
        FROM locations l1
        INNER JOIN (
            SELECT bus_id, MAX(id) AS max_id
            FROM locations
            GROUP BY bus_id
        ) l2 ON l1.bus_id = l2.bus_id AND l1.id = l2.max_id
    ) l ON b.id = l.bus_id
    ORDER BY b.id DESC
    ";
    $stmt = $conn->prepare($sql);

// For parent: only their bus
} elseif($role === 'parent'){
    $bus_id = (int)($_GET['bus_id'] ?? 0);
    if(!$bus_id){
        echo json_encode([]);
        exit;
    }
    $sql = "
    SELECT b.id AS bus_id, b.bus_no, u.name AS driver,
           l.latitude AS lat, l.longitude AS lon
    FROM buses b
    LEFT JOIN users u ON u.id=b.driver_id
    LEFT JOIN (
        SELECT l1.*
        FROM locations l1
        INNER JOIN (
            SELECT bus_id, MAX(id) AS max_id
            FROM locations
            GROUP BY bus_id
        ) l2 ON l1.bus_id = l2.bus_id AND l1.id = l2.max_id
    ) l ON b.id = l.bus_id
    WHERE b.id = ?
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $bus_id);

} else {
    echo json_encode([]);
    exit;
}

$stmt->execute();
$res = $stmt->get_result();
$data = [];

while($row = $res->fetch_assoc()){
    $data[] = [
        'id' => (int)$row['bus_id'],
        'bus_no' => $row['bus_no'],
        'driver' => $row['driver'] ?? 'Not Assigned',
        'lat' => $row['lat'] !== null ? (float)$row['lat'] : null,
        'lon' => $row['lon'] !== null ? (float)$row['lon'] : null
    ];
}

header('Content-Type: application/json');
echo json_encode($data);
