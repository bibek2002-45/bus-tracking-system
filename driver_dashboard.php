<?php
require 'config.php'; 
auth_required('driver');

// Get the driver’s assigned bus
$driver_id = $_SESSION['user']['id'];
$stmt = $conn->prepare("SELECT id, bus_no FROM buses WHERE driver_id=?");
$stmt->bind_param("i", $driver_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
if(!$result){
    echo "You are not assigned to any bus yet.";
    exit;
}
$bus_id = $result['id'];
$bus_no = $result['bus_no'];
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Driver Dashboard</title>
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<style>
body { font-family: Arial, sans-serif; background:#121212; color:#e0e0e0; margin:0; padding:0; }
.nav { background:#1f1f1f; padding:10px; font-weight:bold; display:flex; justify-content:space-between; align-items:center; }
.container { padding:20px; }
#map { height:400px; width:100%; margin-top:20px; border-radius:8px; }
button { padding:10px 20px; background:#007bff; border:none; color:#fff; cursor:pointer; border-radius:5px; font-weight:bold; }
button:hover { background:#0056b3; }
.status { margin-top:10px; font-weight:bold; }
</style>
</head>
<body>

<div class="nav">
    <div>Driver Dashboard (Bus: <?= htmlspecialchars($bus_no) ?>)</div>
    <a href="logout.php" style="color:#fff;">Logout</a>
</div>

<div class="container">
    <div class="status" id="status">Waiting for location...</div>
    <div id="map"></div>
    <button onclick="sendLocation()">Send Location Now</button>
</div>

<script>
let busId = <?= $bus_id ?>;
let map = L.map('map').setView([26.5455, 87.8942], 15);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

let marker = L.marker([26.5455, 87.8942]).addTo(map).bindPopup("Bus Location");

// Send location to server
function sendLocation(){
    if(navigator.geolocation){
        navigator.geolocation.getCurrentPosition(pos=>{
            const lat = pos.coords.latitude;
            const lon = pos.coords.longitude;

            fetch('update_location.php', {
                method:'POST',
                headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:`bus_id=${busId}&lat=${lat}&lon=${lon}`
            }).then(r=>r.text()).then(resp=>{
                document.getElementById('status').innerText = resp;
                marker.setLatLng([lat, lon]);
                map.setView([lat, lon], map.getZoom());
            }).catch(err=>{
                document.getElementById('status').innerText = 'Error sending location';
            });
        }, err=>{
            document.getElementById('status').innerText = 'GPS error: ' + err.message;
        }, { enableHighAccuracy:true });
    } else {
        alert('Geolocation not supported on this device.');
    }
}

// Auto send location every 5 seconds
setInterval(sendLocation, 5000);
</script>

</body>
</html>
