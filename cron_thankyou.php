<?php
require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . "/includes/sms.php";

$yesterday = date("Y-m-d", strtotime("-1 day"));
$events = $conn->prepare("SELECT id,title FROM events WHERE event_date=?");
$events->bind_param("s", $yesterday);
$events->execute();
$ers = $events->get_result();

while($ev = $ers->fetch_assoc()){
  $eid = intval($ev['id']);
  $gs = $conn->query("SELECT guest_name, guest_phone FROM invitations WHERE event_id=$eid AND status='accepted'");
  while($g = $gs->fetch_assoc()){
    $msg = "Thank you {$g['guest_name']} for attending {$ev['title']}!";
    if (sendSMS($g['guest_phone'], $msg)) {
      $stmt = $conn->prepare("INSERT INTO thankyou_logs (event_id, sent_to, message) VALUES (?,?,?)");
      $stmt->bind_param("iss", $eid, $g['guest_phone'], $msg);
      $stmt->execute();
    }
  }
}
echo "OK";
?>
