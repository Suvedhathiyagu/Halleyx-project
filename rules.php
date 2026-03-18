<?php
include "config.php";
$step_id = intval($_GET['step_id'] ?? 0);
if(!$step_id){ echo "Invalid step!"; exit; }

$action = $_GET['action'] ?? 'list';

if($action=='list'){
    $res = $conn->query("SELECT r.*, s.name as next_step_name FROM rules r LEFT JOIN steps s ON r.next_step_id=s.id WHERE r.step_id=$step_id");
?>
<!DOCTYPE html>
<html>
<head>
<title>Rules</title>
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
<h1>Rules</h1>
<div class="box">
<a href="?step_id=<?= $step_id ?>&action=create" class="btn btn-primary mb-2">Add Rule</a>
<table class="table table-bordered table-hover">
<tr><th>ID</th><th>Condition</th><th>Next Step</th><th>Priority</th><th>Actions</th></tr>
<?php while($row=$res->fetch_assoc()){ ?>
<tr>
<td><?= $row['id'] ?></td>
<td><?= htmlspecialchars($row['condition_text']) ?></td>
<td><?= htmlspecialchars($row['next_step_name']) ?></td>
<td><?= $row['priority'] ?></td>
<td>
<a href="?step_id=<?= $step_id ?>&action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
<a href="?step_id=<?= $step_id ?>&action=delete&id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this rule?')">Delete</a>
</td>
</tr>
<?php } ?>
</table>
<a href="steps.php?workflow_id=<?= $_GET['workflow_id'] ?? 0 ?>" class="btn btn-secondary">Back to Steps</a>
</div>
</div>
</body>
</html>
<?php
}

if($action=='create' || $action=='edit'){
    $rule = ['condition_text'=>'','next_step_id'=>0,'priority'=>1];
    $id = 0;
    if($action=='edit'){
        $id = intval($_GET['id']);
        $res = $conn->query("SELECT * FROM rules WHERE id=$id");
        $rule = $res->fetch_assoc();
    }
    $steps_res = $conn->query("SELECT id,name FROM steps");
    $steps_list = [];
    while($s=$steps_res->fetch_assoc()) $steps_list[$s['id']] = $s['name'];

    if($_POST){
        $cond = $conn->real_escape_string($_POST['condition_text']);
        $next = intval($_POST['next_step_id']);
        $prio = intval($_POST['priority']);
        if($id){
            $conn->query("UPDATE rules SET condition_text='$cond', next_step_id=$next, priority=$prio, updated_at=NOW() WHERE id=$id");
        }else{
            $conn->query("INSERT INTO rules(step_id,condition_text,next_step_id,priority) VALUES($step_id,'$cond',$next,$prio)");
        }
        header("Location: rules.php?step_id=$step_id");
        exit;
    }
?>
<!DOCTYPE html>
<html>
<head>
<title><?= $action=='edit'?'Edit':'Add' ?> Rule</title>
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
<h1><?= $action=='edit'?'Edit':'Add' ?> Rule</h1>
<div class="box">
<form method="post">
<div class="mb-3">
<label>Condition</label>
<input name="condition_text" class="form-control" required value="<?= htmlspecialchars($rule['condition_text']) ?>">
</div>
<div class="mb-3">
<label>Next Step</label>
<select name="next_step_id" class="form-control">
<option value="0">-- None --</option>
<?php foreach($steps_list as $sid=>$sname){ ?>
<option value="<?= $sid ?>" <?= $rule['next_step_id']==$sid?'selected':'' ?>><?= htmlspecialchars($sname) ?></option>
<?php } ?>
</select>
</div>
<div class="mb-3">
<label>Priority</label>
<input type="number" name="priority" class="form-control" value="<?= $rule['priority'] ?>">
</div>
<button class="btn btn-success"><?= $action=='edit'?'Update':'Create' ?></button>
<a href="rules.php?step_id=<?= $step_id ?>" class="btn btn-secondary">Back</a>
</form>
</div>
</div>
</body>
</html>
<?php
}

if($action=='delete'){
    $id = intval($_GET['id']);
    $conn->query("DELETE FROM rules WHERE id=$id");
    header("Location: rules.php?step_id=$step_id");
}
?>