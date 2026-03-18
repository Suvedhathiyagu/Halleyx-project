<?php
include "config.php"; // make sure $conn = new mysqli(...) is in config.php

// Handle deletes
if(isset($_GET['delete_workflow'])){
    $id = intval($_GET['delete_workflow']);
    $conn->query("DELETE FROM workflows WHERE id=$id");
    header("Location: workflow_dashboard.php");
}
if(isset($_GET['delete_step'])){
    $id = intval($_GET['delete_step']);
    $conn->query("DELETE FROM steps WHERE id=$id");
    header("Location: workflow_dashboard.php");
}
if(isset($_GET['delete_rule'])){
    $id = intval($_GET['delete_rule']);
    $conn->query("DELETE FROM rules WHERE id=$id");
    header("Location: workflow_dashboard.php");
}

// Handle create workflow
if($_POST && isset($_POST['create_workflow'])){
    $name = $_POST['name'];
    $schema = $_POST['input_schema'];
    $conn->query("INSERT INTO workflows(name,input_schema) VALUES('$name','$schema')");
    header("Location: workflow_dashboard.php");
}

// Handle execute workflow
if($_POST && isset($_POST['execute_workflow'])){
    $workflow_id = intval($_POST['workflow_id']);
    $data = json_encode($_POST['input_data']);
    $conn->query("INSERT INTO executions(workflow_id,status,data) VALUES($workflow_id,'pending','$data')");
    header("Location: workflow_dashboard.php");
}

// Get all workflows
$workflows_res = $conn->query("SELECT * FROM workflows ORDER BY id ASC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Workflow Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color:#fff0f5; }
        .box { background-color:#ffe4e1; border:1px solid #ffb6c1; padding:20px; margin:20px auto; border-radius:10px; max-width:900px; }
        .heading { color:orange; font-weight:bold; text-align:center; margin-bottom:20px; }
        .table td, .table th { vertical-align: middle; }
        .center-btn { text-align:center; margin-top:10px; }
    </style>
</head>
<body>
<div class="box">
    <div class="heading">Workflow System</div>

    <!-- Add Workflow -->
    <form method="post" class="mb-3">
        <h5>Create Workflow</h5>
        <div class="mb-2">
            <label>Name</label>
            <input name="name" class="form-control" required>
        </div>
        <div class="mb-2">
            <label>Input Schema (JSON)</label>
            <textarea name="input_schema" class="form-control" rows="3" required>{
"amount":{"type":"number","required":true},
"country":{"type":"string","required":true},
"priority":{"type":"string","required":true,"allowed_values":["High","Medium","Low"]}
}</textarea>
        </div>
        <button name="create_workflow" class="btn btn-success center-btn">Create Workflow</button>
    </form>

    <!-- Workflow List -->
    <h5 class="heading">Workflow List</h5>
    <table class="table table-bordered table-hover">
        <tr><th>ID</th><th>Name</th><th>Version</th><th>Status</th><th>Actions</th></tr>
        <?php while($wf=$workflows_res->fetch_assoc()){ ?>
        <tr>
            <td><?= $wf['id'] ?></td>
            <td><?= htmlspecialchars($wf['name']) ?></td>
            <td><?= $wf['version'] ?></td>
            <td><?= $wf['is_active']?'Active':'Inactive' ?></td>
            <td>
                <a href="?delete_workflow=<?= $wf['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete workflow?')">Delete</a>
            </td>
        </tr>

        <!-- Steps -->
        <tr>
            <td colspan="5">
                <div class="box">
                    <h6>Steps</h6>
                    <?php $steps_res = $conn->query("SELECT * FROM steps WHERE workflow_id=".$wf['id']." ORDER BY id ASC"); ?>
                    <table class="table table-bordered">
                        <tr><th>ID</th><th>Name</th><th>Type</th><th>Actions</th></tr>
                        <?php while($step = $steps_res->fetch_assoc()){ ?>
                        <tr>
                            <td><?= $step['id'] ?></td>
                            <td><?= htmlspecialchars($step['name']) ?></td>
                            <td><?= htmlspecialchars($step['step_type']) ?></td>
                            <td>
                                <a href="?delete_step=<?= $step['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete step?')">Delete</a>
                            </td>
                        </tr>
                        <?php } ?>
                    </table>
                </div>

                <!-- Rules -->
                <div class="box">
                    <h6>Rules</h6>
                    <?php
                    $rules_res = $conn->query("SELECT r.*, s.name AS step_name FROM rules r LEFT JOIN steps s ON r.step_id=s.id WHERE s.workflow_id=".$wf['id']);
                    ?>
                    <table class="table table-bordered">
                        <tr><th>ID</th><th>Step</th><th>Condition</th><th>Next Step</th><th>Actions</th></tr>
                        <?php while($rule=$rules_res->fetch_assoc()){ ?>
                        <tr>
                            <td><?= $rule['id'] ?></td>
                            <td><?= htmlspecialchars($rule['step_name']) ?></td>
                            <td><?= htmlspecialchars($rule['condition'] ?? '') ?></td>
                            <td><?= htmlspecialchars($rule['next_step_id'] ?? '') ?></td>
                            <td>
                                <a href="?delete_rule=<?= $rule['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete rule?')">Delete</a>
                            </td>
                        </tr>
                        <?php } ?>
                    </table>
                </div>

                <!-- Execute -->
                <div class="box">
                    <h6>Execute Workflow</h6>
                    <form method="post">
                        <input type="hidden" name="workflow_id" value="<?= $wf['id'] ?>">
                        <?php
                        $schema = json_decode($wf['input_schema'], true);
                        foreach($schema as $key => $val){
                            echo '<div class="mb-2">';
                            echo "<label>$key</label>";
                            echo '<input type="text" name="input_data['.$key.']" class="form-control" required>';
                            echo '</div>';
                        }
                        ?>
                        <button name="execute_workflow" class="btn btn-primary center-btn">Start Execution</button>
                    </form>

                    <!-- Latest executions -->
                    <h6 class="mt-3">Execution Logs</h6>
                    <?php $exec_res = $conn->query("SELECT * FROM executions WHERE workflow_id=".$wf['id']." ORDER BY id DESC LIMIT 5"); ?>
                    <table class="table table-bordered">
                        <tr><th>ID</th><th>Status</th><th>Data</th></tr>
                        <?php while($exec=$exec_res->fetch_assoc()){ ?>
                        <tr>
                            <td><?= $exec['id'] ?></td>
                            <td><?= $exec['status'] ?></td>
                            <td><pre><?= htmlspecialchars($exec['data']) ?></pre></td>
                        </tr>
                        <?php } ?>
                    </table>

                </div>
            </td>
        </tr>
        <?php } ?>
    </table>
</div>
</body>
</html>