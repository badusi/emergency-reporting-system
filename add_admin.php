<?php
$mysqli = new mysqli('localhost', 'root', '', 'emergency_reporting');


if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

// New admin credentials
$username = "adminEmergency"; // Change this to the desired username
$password_hash = "admin123";    // Change this to a strong password
$full_name = "System Administrator";

// Hash the password
$hashed_password = password_hash($password_hash, PASSWORD_DEFAULT);

// Insert into the database
$stmt = $mysqli->prepare("INSERT INTO admins (username, password_hash, full_name) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $username, $hashed_password,  $full_name);

if ($stmt->execute()) {
    echo "✅ New admin added successfully!";
} else {
    echo "❌ Error: " . $stmt->error;
}

$stmt->close();
$mysqli->close();
?>
