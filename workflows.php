<?php
include "config.php";

$action = $_GET['action'] ?? 'list';

if($action=='delete' && isset($_GET['id'])){
    $id = intval($_GET['id']);
    $conn->query("DELETE FROM workflows WHERE id=$id");
    header("Location: workflows.php");
    exit;
}
if($action=='add' || $action=='edit'){
    $workflow = [
        'id'=>'',
        'name'=>'',
        'input_schema'=>'{
  \"amount\":{\"type\":\"number\",\"required\":true},
  \"country\":{\"type\":\"string\",\"required\":true},
  \"priority\":{\"type\":\"string\",\"required\":true,\"allowed_values\":[\"High\",\"Medium\",\"Low\"]}
}'
    ];

    if($action=='edit' && isset($_GET['id'])){
        $id = intval($_GET['id']);
        $res = $conn->query("SELECT * FROM workflows WHERE id=$id");
        if($res && $res->num_rows){
            $workflow = $res->fetch_assoc();
        } else {
            echo "<div style='color:red;text-align:center;'>Workflow not found!</div>";
            exit;
        }
    }

    if($_POST){
        $name = $conn->real_escape_string($_POST['name']);
        $schema = $conn->real_escape_string($_POST['input_schema']);
        if($action=='add'){
            $conn->query("INSERT INTO workflows(name,input_schema) VALUES('$name','$schema')");
        } else {
            $conn->query("UPDATE workflows SET name='$name', input_schema='$schema', updated_at=NOW() WHERE id={$workflow['id']}");
        }
        header("Location: workflows.php");
        exit;
    }
    ?>

<!DOCTYPE html>
<html>
<head>
    <title><?= $action=='add'?'Add':'Edit' ?> Workflow</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {background:#fef0f5;}
        .box {background:#ffe6f0;border:1px solid #ffb3c6;padding:20px;border-radius:8px;margin:20px auto;max-width:700px;}
        h2 {text-align:center;color:orange;font-weight:bold;margin-bottom:20px;}
    </style>
</head>
<body>
<div class="box">
    <h2><?= $action=='add'?'Add':'Edit' ?> Workflow</h2>
    <form method="post">
        <div class="mb-3">
            <label>Name</label>
            <input name="name" class="form-control" required value="<?= htmlspecialchars($workflow['name']) ?>">
        </div>
        <div class="mb-3">
            <label>Input Schema (JSON)</label>
            <textarea name="input_schema" class="form-control" rows="6" required><?= htmlspecialchars($workflow['input_schema']) ?></textarea>
        </div>
        <button class="btn btn-success"><?= $action=='add'?'Create':'Update' ?></button>
        <a href="workflows.php" class="btn btn-secondary">Back</a>
    </form>
</div>
</body>
</html>

<?php
    exit;
}

$res = $conn->query("SELECT w.*, COUNT(s.id) as steps_count 
                     FROM workflows w 
                     LEFT JOIN steps s ON s.workflow_id=w.id 
                     GROUP BY w.id 
                     ORDER BY w.id ASC"); 

?>

<!DOCTYPE html>
<html>
<head>
    <title>Workflow System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {background:#fef0f5;}
        .heading-box {background:#ffe6f0;border:1px solid #ffb3c6;padding:15px;border-radius:8px;text-align:center;color:orange;font-weight:bold;margin:30px auto;max-width:600px;font-size:24px;}
        .table-box {background:#ffe6f0;border:1px solid #ffb3c6;padding:20px;border-radius:8px;margin:20px auto;max-width:900px;}
        .btn {margin-right:5px;margin-bottom:5px;}
    </style>
</head>
<body>
<div class="heading-box">Workflow System</div>

<div class="table-box">
    <div style="text-align:center;margin-bottom:15px;">
        <a href="?action=add" class="btn btn-primary">Add Workflow</a>
    </div>
    <table class="table table-bordered table-hover">
        <thead>
            <tr style="background:#ffd1dc;">
                <th>ID</th>
                <th>Name</th>
                <th>Steps</th>
                <th>Version</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $res->fetch_assoc()){ ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= $row['steps_count'] ?></td>
                <td><?= $row['version'] ?></td>
                <td><?= $row['is_active']?'Active':'Inactive' ?></td>
                <td>
                    <a href="?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                    <a href="steps.php?workflow_id=<?= $row['id'] ?>" class="btn btn-sm btn-info">Steps</a>
                    <a href="execute.php?workflow_id=<?= $row['id'] ?>" class="btn btn-sm btn-success">Execute</a>
                    <a href="?action=delete&id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                </td>
            </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
</body>
</html>