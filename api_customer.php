<?php
// api_customers.php
require 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['admin'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$admin = $_SESSION['admin'];
$admin_id = $admin['id'];
$admin_role = $admin['role'] ?? 'admin';

$action = $_REQUEST['action'] ?? 'list';

function respond($data){ echo json_encode($data); exit; }

function validate_customer_input($data) {
    $errors = [];
    $name = trim($data['full_name'] ?? '');
    $email = trim($data['email'] ?? '');
    $address = trim($data['address'] ?? '');
    $contact = trim($data['contact'] ?? '');
    $meter = trim($data['meter_number'] ?? '');

    if ($name === '') $errors[] = 'Full name is required';
    if (mb_strlen($name) > 200) $errors[] = 'Full name too long (max 200)';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email';
    if (mb_strlen($address) > 255) $errors[] = 'Address too long';
    if (mb_strlen($contact) > 50) $errors[] = 'Contact too long';
    if (mb_strlen($meter) > 100) $errors[] = 'Meter number too long';

    return [$errors, ['full_name'=>$name,'email'=>$email,'address'=>$address,'contact'=>$contact,'meter_number'=>$meter]];
}

if ($action === 'list') {
    $page = max(1, intval($_GET['page'] ?? 1));
    $per_page = max(5, min(100, intval($_GET['per_page'] ?? 10)));
    $offset = ($page - 1) * $per_page;
    $q = trim($_GET['q'] ?? '');

    $params = [];
    $where = '';
    if ($q !== '') {
        $where = "WHERE full_name LIKE ? OR email LIKE ? OR meter_number LIKE ?";
        $like = "%$q%";
        $params = [$like, $like, $like];
    }

    $countSql = "SELECT COUNT(*) as cnt FROM customers $where";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    $listSql = "SELECT * FROM customers $where ORDER BY id DESC LIMIT ? OFFSET ?";
    $stmt = $pdo->prepare($listSql);
    $i = 1;
    foreach ($params as $p) { $stmt->bindValue($i++, $p); }
    $stmt->bindValue($i++, (int)$per_page, PDO::PARAM_INT);
    $stmt->bindValue($i++, (int)$offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    respond(['success'=>true,'data'=>$rows,'meta'=>['total'=>$total,'page'=>$page,'per_page'=>$per_page]]);
}

if (!in_array($action,['get']) && $action !== 'list' && !in_array($admin_role, ['admin','superadmin'])) {
    respond(['success'=>false,'message'=>'Permission denied']);
}

if ($action === 'get') {
    $id = intval($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    respond(['success'=>true,'data'=>$row]);
}

if ($action === 'add') {
    list($errors, $clean) = validate_customer_input($_POST);
    if (!empty($errors)) respond(['success'=>false,'message'=>'Validation failed','errors'=>$errors]);

    $ins = $pdo->prepare("INSERT INTO customers (full_name, email, address, contact, meter_number) VALUES (?,?,?,?,?)");
    $ins->execute([$clean['full_name'],$clean['email'],$clean['address'],$clean['contact'],$clean['meter_number']]);
    $newId = $pdo->lastInsertId();

    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $log = $pdo->prepare("INSERT INTO audit_logs (admin_id, action, table_name, record_id, details, ip) VALUES (?,?,?,?,?,?)");
    $log->execute([$admin_id, 'customer_add', 'customers', $newId, json_encode($clean), $ip]);

    respond(['success'=>true,'message'=>'Customer added','id'=>$newId]);
}

if ($action === 'edit') {
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) respond(['success'=>false,'message'=>'Invalid ID']);

    list($errors, $clean) = validate_customer_input($_POST);
    if (!empty($errors)) respond(['success'=>false,'message'=>'Validation failed','errors'=>$errors]);

    $upd = $pdo->prepare("UPDATE customers SET full_name=?, email=?, address=?, contact=?, meter_number=? WHERE id=?");
    $upd->execute([$clean['full_name'],$clean['email'],$clean['address'],$clean['contact'],$clean['meter_number'],$id]);

    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $log = $pdo->prepare("INSERT INTO audit_logs (admin_id, action, table_name, record_id, details, ip) VALUES (?,?,?,?,?,?)");
    $log->execute([$admin_id, 'customer_edit', 'customers', $id, json_encode($clean), $ip]);

    respond(['success'=>true,'message'=>'Customer updated']);
}

if ($action === 'delete') {
    if ($admin_role !== 'superadmin' && $admin_role !== 'admin') {
        respond(['success'=>false,'message'=>'Permission denied for delete']);
    }
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) respond(['success'=>false,'message'=>'Invalid ID']);

    $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    $del = $pdo->prepare("DELETE FROM customers WHERE id = ?");
    $del->execute([$id]);

    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $log = $pdo->prepare("INSERT INTO audit_logs (admin_id, action, table_name, record_id, details, ip) VALUES (?,?,?,?,?,?)");
    $log->execute([$admin_id, 'customer_delete', 'customers', $id, json_encode($row), $ip]);

    respond(['success'=>true,'message'=>'Customer deleted']);
}

respond(['success'=>false,'message'=>'Unknown action']);
