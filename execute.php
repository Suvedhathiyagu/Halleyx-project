<?php
include "config.php";
$workflow_id = intval($_GET['workflow_id'] ?? 0);
if(!$workflow_id){ echo "Invalid workflow!"; exit; }

$res = $conn->query("SELECT * FROM workflows WHERE id=$workflow_id");
$workflow = $res->fetch_assoc();

$exec_res = $conn->query("SELECT * FROM executions WHERE workflow_id=$workflow_id ORDER BY id DESC LIMIT 1");
$execution = $exec_res->fetch_assoc();

if($_POST && empty($execution)){
    $data = json_encode($_POST);
    $conn->query("INSERT INTO executions(workflow_id,workflow_version,status,data) VALUES($workflow_id,{$workflow['version']},'pending','$data')");
    header("Location: execute.php?workflow_id=$workflow_id");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Execute Workflow</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background:#ffe6f0; font-family:sans-serif; }
.container { max-width:700px; margin:auto; margin-top:30px; }
h1 { text-align:center; color:orange; font-weight:bold; margin-bottom:20px; }
.box { background:#fff0f5; padding:20px; border-radius:8px; border:1px solid #ffcce0; margin-bottom:20px; }
pre { background:#ffe6f0; padding:10px; border-radius:5px; border:1px solid #ffcce0; }
</style>
</head>
<body>
<div class="container">
<h1>Execute Workflow: <?= htmlspecialchars($workflow['name']) ?></h1>
<div class="box">
<?php if(empty($execution)){ ?>
<h4>Input Data</h4>
<form method="post">
<?php
$schema = json_decode($workflow['input_schema'], true);
foreach($schema as $k=>$v){
    echo '<div class="mb-3"><label>'.htmlspecialchars($k).'</label>';
    echo '<input name="'.$k.'" class="form-control" required></div>';
}
?>
<button class="btn btn-success">Start Execution</button>
<a href="workflows.php" class="btn btn-secondary">Back</a>
</form>
<?php } else { ?>
<h4>Workflow: <?= htmlspecialchars($workflow['name']) ?><br>
Execution ID: <?= $execution['id'] ?><br>
Status: <?= $execution['status'] ?></h4>

<h4>Input Data</h4>
<pre><?= json_encode(json_decode($execution['data']), JSON_PRETTY_PRINT) ?></pre>

<h4>Logs</h4>
<pre><?= $execution['logs'] ?? '{}' ?></pre>
<a href="workflows.php" class="btn btn-secondary">Back</a>
<?php } ?>
</div>
</div>
</body>
</html>