<?php
require 'config.php';
auth_required('admin');

// Handle create bus
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bus_no'])) {
    $bus_no = trim($_POST['bus_no']);
    if ($bus_no) {
        $stmt = $conn->prepare("INSERT INTO buses(bus_no, driver_id) VALUES (?, NULL)");
        $stmt->bind_param("s", $bus_no);
        $stmt->execute();
        $bus_created_msg = "Bus '$bus_no' created successfully!";
    }
}

// Assign driver to bus
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_bus_id'])) {
    $bus_id = (int)$_POST['assign_bus_id'];
    $driver_id = (int)$_POST['driver_id'];
    $stmt = $conn->prepare("UPDATE buses SET driver_id=? WHERE id=?");
    $stmt->bind_param("ii", $driver_id, $bus_id);
    $stmt->execute();
    $assign_msg = "Driver assigned successfully!";
}

// Create student (Parent + Stop + Bus)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['student_name'])) {
    $student_name = trim($_POST['student_name']);
    $parent_id = (int)$_POST['parent_id'];
    $bus_id = (int)$_POST['student_bus_id'];
    $stop_lat = (float)$_POST['stop_lat'];
    $stop_lon = (float)$_POST['stop_lon'];

    $stmt = $conn->prepare("INSERT INTO students(name, parent_id, bus_id, stop_lat, stop_lon) VALUES(?,?,?,?,?)");
    $stmt->bind_param("siidd", $student_name, $parent_id, $bus_id, $stop_lat, $stop_lon);
    $stmt->execute();

    $student_created_msg = "Student '$student_name' created successfully!";
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Admin Dashboard</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<style>
body { font-family: Arial,sans-serif; background:#121212; color:#e0e0e0; margin:0; padding:0;}
.nav { display:flex; align-items:center; background:#1f1f1f; color:#fff; padding:10px; font-weight:bold;}
.nav .grow { flex-grow:1; }
.nav a { color:#fff; text-decoration:none; margin-left:10px; }
.container { padding:20px; }
.row { display:flex; flex-wrap:wrap; gap:20px; margin-bottom:20px; }
.card { background:#1f1f1f; padding:20px; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,0.5); flex:1; min-width:300px; }
input, select, button { display:block; width:100%; padding:10px; margin-top:5px; margin-bottom:10px; border-radius:4px; border:1px solid #555; background:#2b2b2b; color:#fff; font-size:14px;}
button { background:#007bff; color:#fff; border:none; cursor:pointer; font-weight:bold; }
button:hover { background:#0056b3; }
table { width:100%; border-collapse:collapse; margin-top:10px; background:#1f1f1f; }
th, td { border:1px solid #555; padding:10px; text-align:left; }
th { background:#007bff; color:#fff; }
tr:nth-child(even) { background:#2b2b2b; }
tr:nth-child(odd) { background:#1f1f1f; }
.muted { color:#4caf50; margin-bottom:10px; font-weight:bold; }
h3 { color:#00bfff; }
#map { height:400px; width:100%; border-radius:8px; margin-bottom:20px; }
</style>
</head>
<body>
<div class="nav">
<div>Admin Dashboard</div>
<div class="grow"></div>
<div><?= e($_SESSION['user']['name']) ?></div>
<a href="logout.php">Logout</a>
</div>

<div class="container">
<!-- Messages -->
<?php if(isset($bus_created_msg)) echo "<div class='muted'>{$bus_created_msg}</div>"; ?>
<?php if(isset($assign_msg)) echo "<div class='muted'>{$assign_msg}</div>"; ?>
<?php if(isset($student_created_msg)) echo "<div class='muted'>{$student_created_msg}</div>"; ?>

<!-- Live Map -->
<div class="card">
<h3>Live Bus Locations</h3>
<div id="map"></div>
</div>

<div class="row">
<!-- Create Bus -->
<div class="card">
<h3>Create Bus</h3>
<form method="post">
<label>Bus No</label>
<input name="bus_no" placeholder="e.g., Bus-101" required>
<button type="submit">Add Bus</button>
</form>
</div>

<!-- Assign Driver -->
<div class="card">
<h3>Assign Driver to Bus</h3>
<form method="post">
<label>Bus</label>
<select name="assign_bus_id" required>
<?php
$buses = $conn->query("SELECT id,bus_no FROM buses ORDER BY id DESC");
while($r = $buses->fetch_assoc()) echo "<option value='{$r['id']}'>".e($r['bus_no'])."</option>";
?>
</select>
<label>Driver</label>
<select name="driver_id" required>
<?php
$drivers = $conn->query("SELECT id,name FROM users WHERE role='driver' ORDER BY name");
while($r = $drivers->fetch_assoc()) echo "<option value='{$r['id']}'>".e($r['name'])."</option>";
?>
</select>
<button type="submit">Assign</button>
</form>
</div>
</div>

<!-- Create Student -->
<div class="card">
<h3>Create Student (Parent + Stop + Bus)</h3>
<form method="post">
<label>Student name</label>
<input name="student_name" required>
<label>Parent</label>
<select name="parent_id" required>
<?php
$parents = $conn->query("SELECT id,name FROM users WHERE role='parent' ORDER BY name");
while($r = $parents->fetch_assoc()) echo "<option value='{$r['id']}'>".e($r['name'])."</option>";
?>
</select>
<label>Bus</label>
<select name="student_bus_id" required>
<?php
$buses = $conn->query("SELECT id,bus_no FROM buses ORDER BY bus_no");
while($r = $buses->fetch_assoc()) echo "<option value='{$r['id']}'>".e($r['bus_no'])."</option>";
?>
</select>
<div class="row">
<div><label>Stop Latitude</label><input name="stop_lat" type="number" step="0.000001" value="26.5455" required></div>
<div><label>Stop Longitude</label><input name="stop_lon" type="number" step="0.000001" value="87.8942" required></div>
</div>
<button type="submit">Create Student</button>
</form>
</div>

<!-- Display Buses -->
<div class="card">
<h3>Current Buses</h3>
<table>
<tr><th>ID</th><th>Bus No</th><th>Driver</th></tr>
<?php
$res = $conn->query("SELECT b.id,b.bus_no,u.name AS driver FROM buses b LEFT JOIN users u ON u.id=b.driver_id ORDER BY b.id DESC");
while($row = $res->fetch_assoc()){
    echo "<tr>";
    echo "<td>".e($row['id'])."</td>";
    echo "<td>".e($row['bus_no'])."</td>";
    echo "<td>".($row['driver'] ? e($row['driver']) : 'Not Assigned')."</td>";
    echo "</tr>";
}
?>
</table>
</div>

<!-- Display Students -->
<div class="card">
<h3>Students</h3>
<table>
<tr>
<th>ID</th><th>Name</th><th>Parent</th><th>Bus ID</th><th>Stop Latitude</th><th>Stop Longitude</th>
</tr>
<?php
$res = $conn->query("SELECT s.id,s.name,u.name AS parent,s.bus_id,s.stop_lat,s.stop_lon FROM students s JOIN users u ON u.id=s.parent_id ORDER BY s.id DESC");
while($row = $res->fetch_assoc()){
    echo "<tr>";
    echo "<td>".e($row['id'])."</td>";
    echo "<td>".e($row['name'])."</td>";
    echo "<td>".e($row['parent'])."</td>";
    echo "<td>".e($row['bus_id'])."</td>";
    echo "<td>".e($row['stop_lat'])."</td>";
    echo "<td>".e($row['stop_lon'])."</td>";
    echo "</tr>";
}
?>
</table>
</div>
</div>

<script>
var map = L.map('map').setView([26.5455,87.8942],12);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{ attribution:'&copy; OpenStreetMap contributors'}).addTo(map);

var markers = {};

function updateBusLocations(){
    fetch('get_location.php')
    .then(res => res.json())
    .then(data => {
        data.forEach(bus => {
            if(bus.lat && bus.lon){
                if(markers[bus.id]){
                    markers[bus.id].setLatLng([bus.lat,bus.lon]);
                    markers[bus.id].getPopup().setContent(bus.bus_no + ' (' + bus.driver + ')');
                } else {
                    markers[bus.id] = L.marker([bus.lat,bus.lon])
                        .addTo(map)
                        .bindPopup(bus.bus_no + ' (' + bus.driver + ')');
                }
            }
        });
    });
}

setInterval(updateBusLocations,5000);
updateBusLocations();
</script>
</body>
</html>
