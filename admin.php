<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$pdo = new PDO("mysql:host=localhost;dbname=curtin_ict;charset=utf8mb4","root","",[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
]);
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
$msg=""; $error="";

/* Delete */
if(isset($_GET["delete"])){
    $id=(int)$_GET["delete"];
    $q=$pdo->prepare("SELECT photo FROM students WHERE id=?"); $q->execute([$id]);
    $s=$q->fetch();
    if($s){
        $q=$pdo->prepare("DELETE FROM students WHERE id=?"); $q->execute([$id]);
        if(!empty($s["photo"])){
            $file=__DIR__."/uploads/".basename($s["photo"]);
            if(is_file($file)) @unlink($file);
        }
    }
    header("Location: admin.php?message=deleted"); exit;
}

/* Update */
if($_SERVER["REQUEST_METHOD"]==="POST" && isset($_POST["update_student"])){
    $id=(int)$_POST["id"];
    $data=[
        trim($_POST["first_name"]??""), trim($_POST["surname"]??""),
        (int)($_POST["age"]??0), trim($_POST["course"]??""),
        trim($_POST["year"]??""), trim($_POST["telephone"]??""),
        $_POST["date"]??"", trim($_POST["comment"]??""), $id
    ];
    if($data[0]===""||$data[1]===""||$data[2]<1||$data[3]===""||$data[4]===""||$data[5]===""||$data[6]===""){
        $error="Please fill in all required fields.";
    }else{
        $q=$pdo->prepare("UPDATE students SET first_name=?,surname=?,age=?,course=?,year_of_course=?,telephone=?,registration_date=?,comment=? WHERE id=?");
        $q->execute($data);
        header("Location: admin.php?message=updated"); exit;
    }
}

$edit=null;
if(isset($_GET["edit"])){
    $q=$pdo->prepare("SELECT * FROM students WHERE id=?"); $q->execute([(int)$_GET["edit"]]);
    $edit=$q->fetch();
}
if(($_GET["message"]??"")==="deleted") $msg="Student record deleted successfully.";
if(($_GET["message"]??"")==="updated") $msg="Student record updated successfully.";

$search=trim($_GET["search"]??"");
if($search!==""){
    $q=$pdo->prepare("SELECT * FROM students WHERE first_name LIKE ? OR surname LIKE ? OR course LIKE ? OR telephone LIKE ? OR year_of_course LIKE ? ORDER BY id DESC");
    $x="%$search%"; $q->execute([$x,$x,$x,$x,$x]); $students=$q->fetchAll();
}else{
    $students=$pdo->query("SELECT * FROM students ORDER BY id DESC")->fetchAll();
}
$total=(int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Student Records</title><link rel="stylesheet" href="style.css">
<style>
.admin{max-width:1250px;margin:25px auto;padding:15px}.card{background:#fff;padding:22px;margin-bottom:20px;border-radius:10px;box-shadow:0 2px 10px #0002}
.search{display:flex;gap:8px;margin:15px 0}.search input{flex:1;padding:10px}
table{width:100%;border-collapse:collapse;min-width:1000px}th,td{padding:9px;border-bottom:1px solid #ddd;text-align:left}th{background:#eee}
.table{overflow:auto}.photo{width:55px;height:55px;object-fit:cover;border-radius:5px}
.btn{padding:8px 12px;border-radius:5px;text-decoration:none;display:inline-block;border:0;cursor:pointer}.edit{background:#1976d2;color:white}.del{background:#c62828;color:white}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.grid label{display:flex;flex-direction:column;gap:5px}.grid input,.grid textarea{padding:9px}
.ok{color:green;font-weight:bold}.err{color:#b00020;font-weight:bold}
@media(max-width:700px){.grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<header><h1>CURTIN UNIVERSITY OF TECHNOLOGY</h1><p>ICT Department - Administration</p></header>
<nav><a href="index.html">HOME</a><a href="register.php">REGISTRATION</a><a href="admin.php">ADMIN RECORDS</a><a href="logout.php">LOGOUT</a></nav>
<main class="admin">
<div class="card">
<h2>Student Registration Records</h2>
<p><strong>Total registered students: <?=h($total)?></strong></p>
<?php if($msg):?><p class="ok"><?=h($msg)?></p><?php endif;?>
<?php if($error):?><p class="err"><?=h($error)?></p><?php endif;?>
<form class="search" method="get">
<input name="search" value="<?=h($search)?>" placeholder="Search name, course, year or telephone">
<button class="btn" type="submit">Search</button><a class="btn" href="admin.php">Clear</a>
</form>
<div class="table"><table><thead><tr>
<th>ID</th><th>Photo</th><th>Name</th><th>Age</th><th>Course</th><th>Year</th><th>Telephone</th><th>Date</th><th>Comment</th><th>Actions</th>
</tr></thead><tbody>
<?php if(!$students):?><tr><td colspan="10">No records found.</td></tr>
<?php else: foreach($students as $s):?><tr>
<td><?=h($s["id"])?></td>
<td><?php if($s["photo"]):?><img class="photo" src="uploads/<?=h(basename($s["photo"]))?>"><?php else:?>No photo<?php endif;?></td>
<td><?=h($s["first_name"]." ".$s["surname"])?></td><td><?=h($s["age"])?></td><td><?=h($s["course"])?></td>
<td><?=h($s["year_of_course"])?></td><td><?=h($s["telephone"])?></td><td><?=h($s["registration_date"])?></td>
<td><?=nl2br(h($s["comment"]))?></td>
<td><a class="btn edit" href="admin.php?edit=<?=$s["id"]?>">Edit</a>
<a class="btn del" href="admin.php?delete=<?=$s["id"]?>" onclick="return confirm('Delete this student record?')">Delete</a></td>
</tr><?php endforeach; endif;?>
</tbody></table></div>
</div>
<?php if($edit):?><div class="card"><h2>Edit Student #<?=h($edit["id"])?></h2>
<form method="post"><input type="hidden" name="id" value="<?=h($edit["id"])?>">
<div class="grid">
<label>First Name<input name="first_name" required value="<?=h($edit["first_name"])?>"></label>
<label>Surname<input name="surname" required value="<?=h($edit["surname"])?>"></label>
<label>Age<input type="number" name="age" min="1" max="100" required value="<?=h($edit["age"])?>"></label>
<label>Course<input name="course" required value="<?=h($edit["course"])?>"></label>
<label>Year<input name="year" required value="<?=h($edit["year_of_course"])?>"></label>
<label>Telephone<input name="telephone" required value="<?=h($edit["telephone"])?>"></label>
<label>Date<input type="date" name="date" required value="<?=h($edit["registration_date"])?>"></label>
<label>Comment<textarea name="comment" rows="4"><?=h($edit["comment"])?></textarea></label>
</div><p><button class="btn" name="update_student" type="submit">Save Changes</button> <a class="btn" href="admin.php">Cancel</a></p>
</form></div><?php endif;?>
</main><footer>ICT Department &copy; 2026</footer>
</body></html>
