<?php
require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . "/includes/lang.php";

$event_id = intval($_GET['event_id'] ?? 0);
$msg=null;

if ($_SERVER['REQUEST_METHOD']==='POST'){
  $code = trim($_POST['invite_code'] ?? '');
  $q = $conn->prepare("SELECT * FROM invitations WHERE invite_code=? AND event_id=? LIMIT 1");
  $q->bind_param("si", $code, $event_id);
  $q->execute();
  $g = $q->get_result()->fetch_assoc();
  if($g){
    if ($g['status']!=='accepted'){
      $msg = "<div class='alert alert-warning'>Not accepted or already used.</div>";
    } elseif ($g['checked_in']) {
      $msg = "<div class='alert alert-danger'>Already checked in.</div>";
    } else {
      $conn->query("UPDATE invitations SET checked_in=1, status='checked-in' WHERE id=".$g['id']);
      $msg = "<div class='alert alert-success'>".$g['guest_name']." checked in successfully.</div>";
    }
  } else { $msg = "<div class='alert alert-danger'>Invalid code.</div>"; }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title><?= t('checkin') ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="container py-4">
  <h3><?= t('checkin') ?></h3>
  <?= $msg ?? "" ?>
  <form method="post" class="d-flex gap-2">
    <input name="invite_code" class="form-control" placeholder="Enter code">
    <button class="btn btn-primary"><?= t('checkin') ?></button>
  </form>
</body>
</html>
