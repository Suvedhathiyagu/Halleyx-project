<?php
include "config.php";
$id=$_GET['id'];
$exec=$conn->query("SELECT * FROM executions WHERE id='$id'")->fetch_assoc();
$logs=json_decode($exec['logs'],true);
?>
<!DOCTYPE html><html><head><title>Execution Logs</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="p-3"><div class="container">
<h2>Execution Logs</h2>
<p>Status: <?= $exec['status'] ?> | Started: <?= $exec['started_at'] ?> | Ended: <?= $exec['ended_at'] ?></p>
<table class="table table-bordered"><tr><th>Step</th><th>Type</th><th>Next Step</th></tr>
<?php foreach($logs as $l){ ?>
<tr><td><?= $l['step'] ?></td><td><?= $l['type'] ?></td><td><?= $l['next'] ?? 'END' ?></td></tr>
<?php } ?>
</table>
<a href="workflows.php" class="btn btn-secondary">Back</a>
</div></body></html>