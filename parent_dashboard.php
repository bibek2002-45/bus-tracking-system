<?php
require 'config.php'; 
auth_required('parent');

// Get parent student
$pid = $_SESSION['user']['id'];
$sql = "SELECT s.id AS student_id, s.bus_id, s.stop_lat, s.stop_lon, b.bus_no
        FROM students s JOIN buses b ON b.id=s.bus_id
        WHERE s.parent_id=? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $pid);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Parent — Live Bus & ETA</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<style>
body { font-family: Arial,sans-serif; background:#121212; color:#e0e0e0; margin:0; padding:0;}
.nav { display:flex; align-items:center; background:#1f1f1f; color:#fff; padding:10px; font-weight:bold;}
.nav .grow { flex-grow:1; }
.nav a { color:#fff; text-decoration:none; margin-left:10px; }
.container { padding:20px; }
.row { display:flex; flex-wrap:wrap; gap:20px; margin-bottom:20px; }
.card { background:#1f1f1f; padding:20px; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,0.5); flex:1; min-width:300px; }
button { background:#007bff; color:#fff; border:none; cursor:pointer; font-weight:bold; padding:10px; width:100%; margin-top:5px; }
button:hover { background:#0056b3; }
.muted { color:#4caf50; margin-bottom:10px; font-weight:bold; }
h3 { color:#00bfff; }
#map { height:400px; width:100%; border-radius:8px; margin-top:20px; }
</style>
</head>
<body>
<div class="nav">
    <div>Parent Panel</div>
    <div class="grow"></div>
    <div><?= e($_SESSION['user']['name']) ?></div>
    <a href="logout.php">Logout</a>
</div>

<div class="container">
<?php if(!$row): ?>
    <div class="card"><div class="alert">No student linked to your account. Ask admin to create one.</div></div>
<?php else: ?>
    <div class="row">
        <div class="card">
            <h3>Your Child’s Stop</h3>
            <p>Bus: <b><?= e($row['bus_no']) ?></b></p>
            <p>Stop: <?= $row['stop_lat'] ?>, <?= $row['stop_lon'] ?></p>
            <button id="notify">Enable Notifications</button>
            <div id="notifyStatus" class="muted" style="margin-top:6px">Notifications: Off</div>
            <audio id="beep" src="data:audio/mp3;base64,//uQZAAAAAAAAAAAAAAAAAAAA" preload="auto"></audio>
        </div>
        <div class="card">
            <h3>ETA</h3>
            <div id="etaBox" style="font-size:28px">—</div>
        </div>
    </div>

    <div class="card">
        <h3>Live Map</h3>
        <div id="map"></div>
    </div>
<?php endif; ?>
</div>

<?php if($row): ?>
<script>
const stop = { lat: <?= (float)$row['stop_lat'] ?>, lon: <?= (float)$row['stop_lon'] ?> };
const busId = <?= (int)$row['bus_id'] ?>;

const map = L.map('map').setView([26.5455,87.8942],13);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom:19 }).addTo(map);

const stopMarker = L.marker([stop.lat, stop.lon]).addTo(map).bindPopup('Your Stop');
let busMarker = null;

async function refresh(){
    // Get bus latest location
    const loc = await fetch(`get_location.php?bus_id=${busId}`).then(r=>r.json());
    if(loc && loc.length>0 && loc[0].lat){
        const b = loc[0];
        if(!busMarker){ 
            busMarker = L.marker([b.lat, b.lon]).addTo(map).bindPopup('Bus'); 
        } else { 
            busMarker.setLatLng([b.lat, b.lon]); 
        }
        const group = L.featureGroup([busMarker, stopMarker]);
        map.fitBounds(group.getBounds(), { padding:[30,30] });

        // Get ETA from server
        const eta = await fetch(`get_eta.php?bus_id=${busId}`).then(r=>r.json());
        const etaBox = document.getElementById('etaBox');
        if(eta && eta.distance_m !== null){
            etaBox.textContent = `${(eta.distance_m/1000).toFixed(2)} km • ETA ${eta.eta_min} min`;

            if(eta.distance_m <= 500 && Notification.permission==='granted'){
                new Notification("Bus is arriving", { body: "The bus is within 500 meters of your stop." });
                document.getElementById('notifyStatus').textContent = "Notifications: Triggered (within 500m)";
                try{ document.getElementById('beep').play(); } catch(e){}
            }
        } else {
            etaBox.textContent = 'No bus location yet';
        }
    } else {
        document.getElementById('etaBox').textContent = 'No bus location yet';
    }
}
setInterval(refresh,3000);
refresh();

// Notifications
let notified=false;
document.getElementById('notify').onclick = async ()=>{
    if(Notification.permission!=='granted'){
        await Notification.requestPermission();
    }
    document.getElementById('notifyStatus').textContent = 'Notifications: '+(Notification.permission==='granted'?'On':'Blocked');
};
</script>
<?php endif; ?>
</body>
</html>
