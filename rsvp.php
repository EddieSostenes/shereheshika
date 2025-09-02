<?php
require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . "/includes/lang.php";

$code = $_GET['code'] ?? '';
$stmt = $conn->prepare("SELECT i.*, e.title, e.event_date, e.location FROM invitations i JOIN events e ON i.event_id=e.id WHERE i.invite_code=? LIMIT 1");
$stmt->bind_param("s", $code);
$stmt->execute();
$guest = $stmt->get_result()->fetch_assoc();
$msg=null;

if (!$guest){ die("Invalid code."); }

if ($_SERVER['REQUEST_METHOD']==='POST'){
  $status = $_POST['status'] === 'declined' ? 'declined' : 'accepted';
  $q = $conn->prepare("UPDATE invitations SET status=? WHERE invite_code=?");
  $q->bind_param("ss", $status, $code);
  $q->execute();
  $msg = t('thank_you') . "! Your RSVP is recorded.";
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>RSVP</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="container py-4">
  <h3>RSVP: <?= htmlspecialchars($guest['title']) ?></h3>
  <p><strong>Date:</strong> <?= htmlspecialchars($guest['event_date']) ?> | <strong>Location:</strong> <?= htmlspecialchars($guest['location']) ?></p>
  <?php if($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <form method="post" class="d-flex gap-2">
    <button name="status" value="accepted" class="btn btn-success"><?= t('accepted') ?></button>
    <button name="status" value="declined" class="btn btn-outline-danger"><?= t('declined') ?></button>
  </form>
</body>
</html>
