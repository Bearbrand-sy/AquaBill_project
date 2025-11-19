<?php
// api_admins.php
require 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['admin'])) {
    echo json_encode(['success'=>false,'message'=>'Not authenticated']); exit;
}
$me = $_SESSION['admin'];
$me_id = $me['id'];
$me_role = $me['role'] ?? 'admin';
$action = $_REQUEST['action'] ?? 'list';

function respond($data){ echo json_encode($data); exit; }

if ($action === 'list') {
    if (!in_array($me_role,['admin','superadmin'])) respond(['success'=>false,'message'=>'Permission denied']);
    $stmt = $pdo->query("SELECT id,name,email,role,created_at FROM admins ORDER BY id DESC");
    $rows = $stmt->fetchAll();
    respond(['success'=>true,'data'=>$rows]);
}

if ($action === 'create') {
    if ($me_role !== 'superadmin') respond(['success'=>false,'message'=>'Only superadmin can create admins']);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'admin';
    if ($name==='' || $email==='' || $password==='') respond(['success'=>false,'message'=>'Missing fields']);
    if (!in_array($role,['superadmin','admin','viewer'])) respond(['success'=>false,'message'=>'Invalid role']);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) respond(['success'=>false,'message'=>'Invalid email']);

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $ins = $pdo->prepare("INSERT INTO admins (name,email,password,role) VALUES (?,?,?,?)");
    $ins->execute([$name,$email,$hash,$role]);
    $newId = $pdo->lastInsertId();

    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $log = $pdo->prepare("INSERT INTO audit_logs (admin_id, action, table_name, record_id, details, ip) VALUES (?,?,?,?,?,?)");
    $log->execute([$me_id, 'admin_create', 'admins', $newId, json_encode(['name'=>$name,'email'=>$email,'role'=>$role]), $ip]);

    respond(['success'=>true,'message'=>'Admin created']);
}

if ($action === 'update') {
    if ($me_role !== 'superadmin') respond(['success'=>false,'message'=>'Only superadmin can change roles']);
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $role = $_POST['role'] ?? 'admin';
    if ($id<=0) respond(['success'=>false,'message'=>'Invalid ID']);
    if (!in_array($role,['superadmin','admin','viewer'])) respond(['success'=>false,'message'=>'Invalid role']);

    $upd = $pdo->prepare("UPDATE admins SET name=?, role=? WHERE id=?");
    $upd->execute([$name,$role,$id]);

    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $log = $pdo->prepare("INSERT INTO audit_logs (admin_id, action, table_name, record_id, details, ip) VALUES (?,?,?,?,?,?)");
    $log->execute([$me_id, 'admin_update', 'admins', $id, json_encode(['name'=>$name,'role'=>$role]), $ip]);

    respond(['success'=>true,'message'=>'Admin updated']);
}

if ($action === 'delete') {
    if ($me_role !== 'superadmin') respond(['success'=>false,'message'=>'Only superadmin can delete admins']);
    $id = intval($_POST['id'] ?? 0);
    if ($id<=0) respond(['success'=>false,'message'=>'Invalid ID']);
    if ($id == $me_id) respond(['success'=>false,'message'=>'Cannot delete yourself']);

    $stmt = $pdo->prepare("SELECT id,name,email,role FROM admins WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    $del = $pdo->prepare("DELETE FROM admins WHERE id = ?");
    $del->execute([$id]);

    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $log = $pdo->prepare("INSERT INTO audit_logs (admin_id, action, table_name, record_id, details, ip) VALUES (?,?,?,?,?,?)");
    $log->execute([$me_id, 'admin_delete', 'admins', $id, json_encode($row), $ip]);

    respond(['success'=>true,'message'=>'Admin deleted']);
}

if ($action === 'logs') {
    if (!in_array($me_role, ['admin','superadmin'])) respond(['success'=>false,'message'=>'Permission denied']);

    $page = max(1, intval($_GET['page'] ?? 1));
    $per_page = max(10, min(200, intval($_GET['per_page'] ?? 20)));
    $offset = ($page-1)*$per_page;

    $stmt = $pdo->prepare("SELECT al.*, a.name as admin_name, a.email as admin_email FROM audit_logs al LEFT JOIN admins a ON al.admin_id = a.id ORDER BY al.id DESC LIMIT ? OFFSET ?");
    $stmt->bindValue(1, (int)$per_page, PDO::PARAM_INT);
    $stmt->bindValue(2, (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    $cnt = $pdo->query("SELECT COUNT(*) FROM audit_logs")->fetchColumn();

    respond(['success'=>true,'data'=>$rows,'meta'=>['total'=>$cnt,'page'=>$page,'per_page'=>$per_page]]);
}

respond(['success'=>false,'message'=>'Unknown action']);
