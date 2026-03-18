<?php
include "config.php";
$action = $_GET['action'] ?? 'list';

// Edit Workflow
if($action=='edit'){
    $id = intval($_GET['id']);
    $res = $conn->query("SELECT * FROM workflows WHERE id=$id");
    $workflow = $res->fetch_assoc();
    if(!$workflow){
        echo "Workflow not found!";
        exit;
    }
}

// Create / Update Workflow
if($_SERVER['REQUEST_METHOD']=='POST'){
    $name = $_POST['name'];
    $schema = $_POST['input_schema'];
    if(isset($_POST['id'])){
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("UPDATE workflows SET name=?, input_schema=? WHERE id=?");
        $stmt->bind_param("ssi",$name,$schema,$id);
        $stmt->execute();
    } else {
        $stmt = $conn->prepare("INSERT INTO workflows(name,input_schema) VALUES(?,?)");
        $stmt->bind_param("ss",$name,$schema);
        $stmt->execute();
    }
    header("Location: index.php");
    exit;
}

// List workflows
$res = $conn->query("SELECT w.*, COUNT(s.id) as steps_count 
                     FROM workflows w 
                     LEFT JOIN steps s ON s.workflow_id=w.id 
                     GROUP BY w.id ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html>
<head>
<title>Workflows</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-3">
<div class="container">
<h2>Workflows</h2>
<a href="?action=create" class="btn btn-primary mb-2">Add Workflow</a>

<?php if($action=='create' || $action=='edit'){ ?>
<form method="post" class="mb-3">
    <?php if($action=='edit'){ ?>
        <input type="hidden" name="id" value="<?= $workflow['id'] ?>">
    <?php } ?>
    <div class="mb-2"><label>Name</label>
        <input name="name" class="form-control" required value="<?= $workflow['name'] ?? '' ?>">
    </div>
    <div class="mb-2"><label>Input Schema (JSON)</label>
        <textarea name="input_schema" class="form-control" rows="5" required><?= $workflow['input_schema'] ?? '{"amount":{"type":"number","required":true}}' ?></textarea>
    </div>
    <button class="btn btn-success"><?= $action=='edit'?'Update':'Create' ?></button>
    <a href="index.php" class="btn btn-secondary">Back</a>
</form>
<?php } else { ?>

<table class="table table-bordered table-hover">
<tr><th>ID</th><th>Name</th><th>Steps</th><th>Version</th><th>Status</th><th>Actions</th></tr>
$res = $conn->query("SELECT * FROM workflows ORDER BY created_at DESC");
if(!$res){
    die("Database Query Failed: " . $conn->error);
}

while($row = $res->fetch_assoc()){
    // your existing code
}<tr>
<td><?= $row['id'] ?></td>
<td><?= htmlspecialchars($row['name']) ?></td>
<td><?= $row['steps_count'] ?></td>
<td><?= $row['version'] ?></td>
<td><?= $row['is_active']?'Active':'Inactive' ?></td>
<td>
<a href="?action=edit&id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
<a href="steps.php?workflow_id=<?= $row['id'] ?>" class="btn btn-sm btn-info">Steps</a>
<a href="execute.php?workflow_id=<?= $row['id'] ?>" class="btn btn-sm btn-success">Execute</a>
</td>
</tr>
<?php } ?>
</table>

<?php } ?>
</div>
</body>
</html>