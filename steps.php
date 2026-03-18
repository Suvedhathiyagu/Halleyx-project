<?php
include "config.php";
$workflow_id = intval($_GET['workflow_id'] ?? 0);
if(!$workflow_id){
    echo "Invalid workflow!";
    exit;
}

$action = $_GET['action'] ?? 'list';

if($action=='list'){
    $res = $conn->query("SELECT * FROM steps WHERE workflow_id=$workflow_id ORDER BY step_order ASC");
?>
<!DOCTYPE html>
<html>
<head>
<title>Steps</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background:#ffe6f0; font-family:sans-serif; }
.container { max-width:800px; margin:auto; margin-top:30px; }
h1 { text-align:center; color:orange; font-weight:bold; margin-bottom:20px; }
.box { background:#fff0f5; padding:20px; border-radius:8px; border:1px solid #ffcce0; margin-bottom:20px; }
.table td, .table th { text-align:center; vertical-align: middle; }
</style>
</head>
<body>
<div class="container">
<h1>Steps</h1>
<div class="box">
<a href="?workflow_id=<?= $workflow_id ?>&action=create" class="btn btn-primary mb-2">Add Step</a>
<table class="table table-bordered table-hover">
<tr><th>ID</th><th>Name</th><th>Type</th><th>Order</th><th>Actions</th></tr>
<?php while($row=$res->fetch_assoc()){ ?>
<tr>
<td><?= $row['id'] ?></td>
<td><?= htmlspecialchars($row['name']) ?></td>
<td><?= $row['step_type'] ?></td>
<td><?= $row['step_order'] ?></td>
<td>
<a href="?workflow_id=<?= $workflow_id ?>&action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
<a href="?workflow_id=<?= $workflow_id ?>&action=delete&id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this step?')">Delete</a>
<a href="rules.php?step_id=<?= $row['id'] ?>" class="btn btn-sm btn-info">Rules</a>
</td>
</tr>
<?php } ?>
</table>
<a href="workflows.php" class="btn btn-secondary">Back to Workflows</a>
</div>
</div>
</body>
</html>
<?php
}

if($action=='create' || $action=='edit'){
    $step = ['name'=>'','step_type'=>'task','step_order'=>1];
    $id = 0;
    if($action=='edit'){
        $id = intval($_GET['id']);
        $res = $conn->query("SELECT * FROM steps WHERE id=$id");
        $step = $res->fetch_assoc();
    }

    if($_POST){
        $name = $conn->real_escape_string($_POST['name']);
        $type = $_POST['step_type'];
        $order = intval($_POST['step_order']);
        if($id){
            $conn->query("UPDATE steps SET name='$name', step_type='$type', step_order=$order, updated_at=NOW() WHERE id=$id");
        }else{
            $conn->query("INSERT INTO steps(workflow_id,name,step_type,step_order) VALUES($workflow_id,'$name','$type',$order)");
        }
        header("Location: steps.php?workflow_id=$workflow_id");
        exit;
    }
?>
<!DOCTYPE html>
<html>
<head>
<title><?= $action=='edit'?'Edit':'Add' ?> Step</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background:#ffe6f0; font-family:sans-serif; }
.container { max-width:600px; margin:auto; margin-top:50px; }
h1 { text-align:center; color:orange; font-weight:bold; margin-bottom:20px; }
.box { background:#fff0f5; padding:20px; border-radius:8px; border:1px solid #ffcce0; }
</style>
</head>
<body>
<div class="container">
<h1><?= $action=='edit'?'Edit':'Add' ?> Step</h1>
<div class="box">
<form method="post">
<div class="mb-3">
<label>Name</label>
<input name="name" class="form-control" required value="<?= htmlspecialchars($step['name']) ?>">
</div>
<div class="mb-3">
<label>Type</label>
<select name="step_type" class="form-control">
<option value="task" <?= $step['step_type']=='task'?'selected':'' ?>>Task</option>
<option value="approval" <?= $step['step_type']=='approval'?'selected':'' ?>>Approval</option>
<option value="notification" <?= $step['step_type']=='notification'?'selected':'' ?>>Notification</option>
</select>
</div>
<div class="mb-3">
<label>Order</label>
<input type="number" name="step_order" class="form-control" value="<?= $step['step_order'] ?>">
</div>
<button class="btn btn-success"><?= $action=='edit'?'Update':'Create' ?></button>
<a href="steps.php?workflow_id=<?= $workflow_id ?>" class="btn btn-secondary">Back</a>
</form>
</div>
</div>
</body>
</html>
<?php
}

if($action=='delete'){
    $id = intval($_GET['id']);
    $conn->query("DELETE FROM steps WHERE id=$id");
    header("Location: steps.php?workflow_id=$workflow_id");
}
?>