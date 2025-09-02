<?php
require_once __DIR__ . "/includes/db.php";

$email = "admin@example.com";
$name = "Administrator";
$pass_plain = "admin123";
$hash = password_hash($pass_plain, PASSWORD_DEFAULT);

$q = $conn->prepare("SELECT id FROM users WHERE email=?");
$q->bind_param("s", $email);
$q->execute();
$r = $q->get_result();
if ($r && $r->num_rows) { echo "Admin already exists."; exit; }

$stmt = $conn->prepare("INSERT INTO users (name,email,password,role,active) VALUES (?,?,?,?,1)");
$role = 'admin';
$stmt->bind_param("ssss", $name, $email, $hash, $role);
if ($stmt->execute()) echo "Admin created. Email: $email | Password: $pass_plain";
else echo "Failed to create admin.";
?>
