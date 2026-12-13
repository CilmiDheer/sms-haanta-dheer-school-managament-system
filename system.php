<?php
/*
ma isticmaali kartid fasax la,aan 
 */
declare(strict_types=1);
session_start();
date_default_timezone_set('Africa/Mogadishu');

const DB_HOST = 'localhost';
const DB_NAME = 'school_management';
const DB_USER = 'root';
const DB_PASS = '';

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function calculate_grade(float $marks): string {
    if ($marks >= 90) return 'A';
    if ($marks >= 80) return 'B';
    if ($marks >= 70) return 'C';
    if ($marks >= 60) return 'D';
    return 'F';
}
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $server = new PDO('mysql:host='.DB_HOST.';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    $server->exec("CREATE DATABASE IF NOT EXISTS `".DB_NAME."` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    initialize_database($pdo);
    return $pdo;
}
function initialize_database(PDO $pdo): void {
    $sql = [
    "CREATE TABLE IF NOT EXISTS admins (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(60) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS students (id INT AUTO_INCREMENT PRIMARY KEY, student_id VARCHAR(40) NOT NULL UNIQUE, full_name VARCHAR(150) NOT NULL, gender ENUM('Male','Female') NOT NULL, dob DATE NOT NULL, phone VARCHAR(30) NOT NULL, parent_name VARCHAR(150) NOT NULL, parent_phone VARCHAR(30) NOT NULL, class_name VARCHAR(80) NOT NULL, address VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS teachers (id INT AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(150) NOT NULL, gender ENUM('Male','Female') NOT NULL, phone VARCHAR(30) NOT NULL, email VARCHAR(150) NOT NULL, subject VARCHAR(100) NOT NULL, salary DECIMAL(10,2) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS classes (id INT AUTO_INCREMENT PRIMARY KEY, class_name VARCHAR(80) NOT NULL, section VARCHAR(40) NOT NULL, room VARCHAR(40) NOT NULL, class_teacher VARCHAR(150) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS subjects (id INT AUTO_INCREMENT PRIMARY KEY, subject_name VARCHAR(100) NOT NULL, class_name VARCHAR(80) NOT NULL, teacher_name VARCHAR(150) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS attendance (id INT AUTO_INCREMENT PRIMARY KEY, student_id VARCHAR(40) NOT NULL, student_name VARCHAR(150) NOT NULL, class_name VARCHAR(80) NOT NULL, attendance_date DATE NOT NULL, status ENUM('Present','Absent','Late') NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS fees (id INT AUTO_INCREMENT PRIMARY KEY, student_id VARCHAR(40) NOT NULL, student_name VARCHAR(150) NOT NULL, amount DECIMAL(10,2) NOT NULL, paid_amount DECIMAL(10,2) NOT NULL, payment_date DATE NOT NULL, status ENUM('Paid','Partial','Unpaid') NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS exams (id INT AUTO_INCREMENT PRIMARY KEY, exam_name VARCHAR(120) NOT NULL, class_name VARCHAR(80) NOT NULL, term VARCHAR(50) NOT NULL, exam_date DATE NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS results (id INT AUTO_INCREMENT PRIMARY KEY, student_id VARCHAR(40) NOT NULL, student_name VARCHAR(150) NOT NULL, subject_name VARCHAR(100) NOT NULL, exam_name VARCHAR(120) NOT NULL, marks DECIMAL(6,2) NOT NULL, grade VARCHAR(10) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS parents (id INT AUTO_INCREMENT PRIMARY KEY, parent_name VARCHAR(150) NOT NULL, phone VARCHAR(30) NOT NULL, email VARCHAR(150) NOT NULL, address VARCHAR(255) NOT NULL, student_id VARCHAR(40) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS timetable (id INT AUTO_INCREMENT PRIMARY KEY, class_name VARCHAR(80) NOT NULL, day_name VARCHAR(20) NOT NULL, subject_name VARCHAR(100) NOT NULL, teacher_name VARCHAR(150) NOT NULL, start_time TIME NOT NULL, end_time TIME NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE IF NOT EXISTS school_settings (id TINYINT PRIMARY KEY, school_name VARCHAR(150) NOT NULL DEFAULT 'School Portal', logo_data MEDIUMBLOB NULL, logo_mime VARCHAR(80) NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)"
    ];
    foreach ($sql as $q) $pdo->exec($q);
    $pdo->exec("INSERT IGNORE INTO school_settings(id,school_name) VALUES(1,'School Portal')");
    $count = (int)$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
    if ($count === 0) {
        $st = $pdo->prepare("INSERT INTO admins(username,password_hash) VALUES(?,?)");
        $st->execute(['admin', password_hash('password', PASSWORD_DEFAULT)]);
    }
}
function logged_in(): bool { return isset($_SESSION['admin_id']); }
function require_login(): void { if (!logged_in()) { header('Location: ?page=login'); exit; } }
function token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function check_token(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); exit('Session token is invalid. Refresh the page and try again.');
    }
}
function notice(string $msg, string $type='success'): void { $_SESSION['notice']=['msg'=>$msg,'type'=>$type]; }

$modules = [
 'students'=>['title'=>'Students','icon'=>'people','fields'=>[
  'student_id'=>['Student ID','text'],'full_name'=>['Full name','text'],'gender'=>['Gender','select:Male,Female'],
  'dob'=>['Date of birth','date'],'phone'=>['Student phone','tel'],'parent_name'=>['Parent name','text'],
  'parent_phone'=>['Parent phone','tel'],'class_name'=>['Class','text'],'address'=>['Address','text']]],
 'teachers'=>['title'=>'Teachers','icon'=>'person-workspace','fields'=>[
  'full_name'=>['Full name','text'],'gender'=>['Gender','select:Male,Female'],'phone'=>['Phone','tel'],
  'email'=>['Email','email'],'subject'=>['Subject','text'],'salary'=>['Salary','number']]],
 'classes'=>['title'=>'Classes','icon'=>'building','fields'=>[
  'class_name'=>['Class name','text'],'section'=>['Section','text'],'room'=>['Room','text'],'class_teacher'=>['Class teacher','text']]],
 'subjects'=>['title'=>'Subjects','icon'=>'book','fields'=>[
  'subject_name'=>['Subject name','text'],'class_name'=>['Class','text'],'teacher_name'=>['Teacher','text']]],
 'attendance'=>['title'=>'Attendance','icon'=>'calendar-check','fields'=>[
  'student_id'=>['Student ID','text'],'student_name'=>['Student name','text'],'class_name'=>['Class','text'],
  'attendance_date'=>['Date','date'],'status'=>['Status','select:Present,Absent,Late']]],
 'fees'=>['title'=>'Fees','icon'=>'cash-coin','fields'=>[
  'student_id'=>['Student ID','text'],'student_name'=>['Student name','text'],'amount'=>['Total fee','number'],
  'paid_amount'=>['Paid amount','number'],'payment_date'=>['Payment date','date'],'status'=>['Status','select:Paid,Partial,Unpaid']]],
 'exams'=>['title'=>'Exams','icon'=>'file-earmark-text','fields'=>[
  'exam_name'=>['Exam name','text'],'class_name'=>['Class','text'],'term'=>['Term','text'],'exam_date'=>['Exam date','date']]],
 'results'=>['title'=>'Results','icon'=>'award','fields'=>[
  'student_id'=>['Student ID','text'],'student_name'=>['Student name','text'],'subject_name'=>['Subject','text'],
  'exam_name'=>['Exam name','text'],'marks'=>['Marks','number'],'grade'=>['Grade','text']]],
 'timetable'=>['title'=>'Timetable','icon'=>'calendar-week','fields'=>[
  'class_name'=>['Class','text'],'day_name'=>['Day','select:Saturday,Sunday,Monday,Tuesday,Wednesday,Thursday'],
  'subject_name'=>['Subject','text'],'teacher_name'=>['Teacher','text'],'start_time'=>['Start time','time'],'end_time'=>['End time','time']]]
];

try { $pdo = db(); $dbError = ''; }
catch (Throwable $ex) { $pdo = null; $dbError = $ex->getMessage(); }

$page = $_GET['page'] ?? (logged_in() ? 'dashboard' : 'login');
$schoolSettings = ['school_name'=>'School Portal','logo_data'=>null,'logo_mime'=>null];
if ($pdo) $schoolSettings = $pdo->query("SELECT school_name,logo_data,logo_mime FROM school_settings WHERE id=1")->fetch() ?: $schoolSettings;
if ($page === 'logout') {
    $_SESSION=[]; if (ini_get('session.use_cookies')) { $cp=session_get_cookie_params(); setcookie(session_name(),'',time()-42000,$cp['path'],$cp['domain'],$cp['secure'],$cp['httponly']); }
    session_destroy(); header('Location: ?page=login'); exit;
}
if ($page === 'login' && $_SERVER['REQUEST_METHOD']==='POST' && $pdo) {
    check_token();
    $q=$pdo->prepare("SELECT id,username,password_hash FROM admins WHERE username=? LIMIT 1");
    $q->execute([trim($_POST['username'] ?? '')]); $admin=$q->fetch();
    if ($admin && password_verify($_POST['password'] ?? '',$admin['password_hash'])) {
        session_regenerate_id(true); $_SESSION['admin_id']=$admin['id']; $_SESSION['admin_name']=$admin['username'];
        header('Location: ?page=dashboard'); exit;
    }
    notice('Username ama password waa khaldan yahay.','danger');
}
if (logged_in() && $page === 'settings' && $_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    check_token();
    $action = $_POST['settings_action'] ?? 'school';
    try {
        $adminQ = $pdo->prepare("SELECT id,username,password_hash FROM admins WHERE id=?");
        $adminQ->execute([$_SESSION['admin_id']]);
        $admin = $adminQ->fetch();
        if (!$admin) throw new RuntimeException('Admin account lama helin.');

        if ($action === 'admin') {
            $username = trim($_POST['admin_username'] ?? '');
            $current = $_POST['current_password'] ?? '';
            $new = $_POST['new_password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';
            if ($username === '') throw new RuntimeException('Admin username waa qasab.');
            if ($username !== $admin['username']) {
                $dupe = $pdo->prepare("SELECT id FROM admins WHERE username=? AND id<>?");
                $dupe->execute([$username,$admin['id']]);
                if ($dupe->fetch()) throw new RuntimeException('Username-kan horay ayaa loo isticmaalay.');
                $up = $pdo->prepare("UPDATE admins SET username=? WHERE id=?");
                $up->execute([$username,$admin['id']]);
                $_SESSION['admin_name'] = $username;
            }
            if ($new !== '' || $confirm !== '') {
                if (!password_verify($current,$admin['password_hash'])) throw new RuntimeException('Current password-ka sax ma aha.');
                if (strlen($new) < 8) throw new RuntimeException('Password cusub ugu yaraan 8 xaraf ha ahaado.');
                if ($new !== $confirm) throw new RuntimeException('New password iyo confirm password isma laha.');
                $up = $pdo->prepare("UPDATE admins SET password_hash=? WHERE id=?");
                $up->execute([password_hash($new,PASSWORD_DEFAULT),$admin['id']]);
            }
            notice('Admin settings waa la kaydiyay.');
        } else {
            $schoolName = trim($_POST['school_name'] ?? '');
            if ($schoolName === '') throw new RuntimeException('School name waa qasab.');
            $logoData = null; $logoMime = null;
            if (isset($_FILES['school_logo']) && $_FILES['school_logo']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['school_logo']['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Logo upload wuu fashilmay.');
                if ($_FILES['school_logo']['size'] > 2*1024*1024) throw new RuntimeException('Logo waa inuu ka yaraadaa 2MB.');
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $logoMime = $finfo->file($_FILES['school_logo']['tmp_name']);
                if (!in_array($logoMime,['image/png','image/jpeg','image/webp'],true)) throw new RuntimeException('Logo geli PNG, JPG ama WEBP keliya.');
                $logoData = file_get_contents($_FILES['school_logo']['tmp_name']);
            }
            if ($logoData !== null) {
                $up = $pdo->prepare("UPDATE school_settings SET school_name=?,logo_data=?,logo_mime=? WHERE id=1");
                $up->execute([$schoolName,$logoData,$logoMime]);
            } else {
                $up = $pdo->prepare("UPDATE school_settings SET school_name=? WHERE id=1");
                $up->execute([$schoolName]);
            }
            notice('School information waa la kaydiyay.');
        }
    } catch (Throwable $ex) { notice($ex->getMessage(),'danger'); }
    header('Location: ?page=settings'); exit;
}

if (logged_in() && isset($modules[$page]) && $_SERVER['REQUEST_METHOD']==='POST' && $pdo) {
    check_token(); $cfg=$modules[$page]; $action=$_POST['action'] ?? '';
    try {
        if ($action==='delete') {
            $q=$pdo->prepare("DELETE FROM `$page` WHERE id=?"); $q->execute([(int)($_POST['id'] ?? 0)]);
            notice($cfg['title'].' record waa la tirtiray.');
        } elseif ($action==='save') {
            $id=(int)($_POST['id'] ?? 0); $vals=[];
            foreach($cfg['fields'] as $key=>$f) $vals[$key]=trim($_POST[$key] ?? '');
            if ($page === 'results') {
                $vals['grade'] = calculate_grade((float)($vals['marks'] ?? 0));
            }
            foreach($vals as $key=>$v) {
                if ($v==='') throw new RuntimeException('Fadlan buuxi dhammaan meelaha loo baahan yahay.');
                if (in_array($key,['full_name','parent_name','student_name','teacher_name','class_teacher']) && preg_match('/\d/u',$v))
                    throw new RuntimeException('Magacyadu tirooyin ma qaadan karaan.');
                if (in_array($key,['phone','parent_phone']) && !preg_match('/^[0-9]{5,15}$/',$v))
                    throw new RuntimeException('Lambarka telefoonka geli tirooyin keliya (5 ilaa 15 digit).');
            }
            if ($page==='students') {
                $q=$pdo->prepare("SELECT id FROM students WHERE student_id=? AND id<>?");
                $q->execute([$vals['student_id'],$id]); if($q->fetch()) throw new RuntimeException('Student ID-kan horay ayaa loo isticmaalay.');
            }
            if ($page==='results' && ((float)$vals['marks']<0 || (float)$vals['marks']>100))
                throw new RuntimeException('Marks waa inuu u dhexeeyaa 0 ilaa 100.');
            if ($id) {
                $sets=implode(',',array_map(fn($k)=>"`$k`=?",array_keys($vals)));
                $q=$pdo->prepare("UPDATE `$page` SET $sets WHERE id=?"); $q->execute([...array_values($vals),$id]);
                notice($cfg['title'].' record waa la cusboonaysiiyay.');
            } else {
                $cols=implode(',',array_map(fn($k)=>"`$k`",array_keys($vals)));
                $marks=implode(',',array_fill(0,count($vals),'?'));
                $q=$pdo->prepare("INSERT INTO `$page` ($cols) VALUES ($marks)"); $q->execute(array_values($vals));
                notice($cfg['title'].' record waa lagu daray.');
            }
        }
    } catch (Throwable $ex) { notice($ex->getMessage(),'danger'); }
    header('Location: ?page='.$page); exit;
}

$notice=$_SESSION['notice'] ?? null; unset($_SESSION['notice']);
$editRow=null; $rows=[]; $search=trim($_GET['q'] ?? '');
if ($pdo && logged_in() && isset($modules[$page])) {
    if (isset($_GET['edit'])) { $q=$pdo->prepare("SELECT * FROM `$page` WHERE id=?"); $q->execute([(int)$_GET['edit']]); $editRow=$q->fetch(); }
    $cfg=$modules[$page]; $sql="SELECT * FROM `$page`"; $params=[];
    if($search!=='') { $keys=array_keys($cfg['fields']); $sql.=' WHERE '.implode(' OR ',array_map(fn($k)=>"`$k` LIKE ?", $keys)); $params=array_fill(0,count($keys),"%$search%"); }
    $sql.=' ORDER BY id DESC LIMIT 300'; $q=$pdo->prepare($sql); $q->execute($params); $rows=$q->fetchAll();
}
$stats=[];
if($pdo && logged_in()) foreach(['students','teachers','classes','attendance','fees','exams'] as $t) $stats[$t]=(int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
$recent=[];
if($pdo && logged_in()) $recent=$pdo->query("SELECT student_id,full_name,class_name,created_at FROM students ORDER BY id DESC LIMIT 6")->fetchAll();

if ($page === 'school_logo' && $pdo) {
    $logo = $pdo->query("SELECT logo_data,logo_mime FROM school_settings WHERE id=1")->fetch();
    if ($logo && $logo['logo_data']) { header('Content-Type: '.$logo['logo_mime']); header('Cache-Control: private, max-age=3600'); echo $logo['logo_data']; }
    else http_response_code(404);
    exit;
}

function nav_item(string $key,string $label,string $icon,string $current): string {
    return '<a class="nav-link '.($key===$current?'active':'').'" href="?page='.h($key).'"><i class="bi bi-'.h($icon).'"></i><span>'.h($label).'</span></a>';
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>School Management System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
:root{--navy:#14213d;--blue:#3568f5;--muted:#8490a5;--bg:#f5f7fb}*{box-sizing:border-box}
body{margin:0;background:var(--bg);font-family:Inter,Arial,sans-serif;color:#202b3c;font-size:14px}
.app{display:flex;min-height:100vh}.sidebar{width:255px;background:#111d35;color:#d9e1f2;padding:24px 16px;display:flex;flex-direction:column;flex-shrink:0}
.brand{display:flex;align-items:center;gap:11px;padding:0 9px 30px}.school-logo-side{width:40px;height:40px;object-fit:contain;background:#fff;border-radius:12px;padding:3px}.school-logo-login{display:block;width:64px;height:64px;object-fit:contain;margin:0 auto 18px;background:#f5f7fb;border-radius:16px;padding:5px}.brand-mark{width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#5c86ff,#3159df);color:#fff;display:grid;place-items:center;font-size:21px;font-weight:800}.brand b{display:block;color:#fff;font-size:16px}.brand small{color:#8e9bb4;font-size:11px}
.nav-caption{font-size:10px;letter-spacing:1.5px;font-weight:700;color:#73819d;padding:0 12px 10px;margin-top:12px}.nav-link{color:#aebbd2;padding:11px 13px;border-radius:9px;display:flex;align-items:center;gap:13px;margin-bottom:4px;font-weight:500;text-decoration:none}.nav-link i{font-size:17px}.nav-link:hover,.nav-link.active{background:#263b65;color:#fff}.nav-link.active{box-shadow:inset 3px 0 #6e91ff}
.side-bottom{margin-top:auto;border-top:1px solid #293752;padding:18px 5px 0}.admin{display:flex;gap:10px;align-items:center;margin-bottom:14px}.avatar{width:35px;height:35px;border-radius:50%;background:#e8edff;color:#345de0;display:grid;place-items:center;font-weight:700}.admin b{display:block;color:#fff;font-size:12px}.admin small{color:#8e9bb4;font-size:10px}.logout{color:#ffb4b4;text-decoration:none;display:block;padding:9px 10px;border-radius:8px}.logout:hover{background:#382c40;color:white}
.main{flex:1;min-width:0}.topbar{height:78px;background:white;border-bottom:1px solid #edf0f5;display:flex;justify-content:space-between;align-items:center;padding:0 32px}.topbar h5{font-weight:700;margin:4px 0 0}.topright{display:flex;align-items:center;gap:18px}.date{color:#718097;font-size:12px}.body{padding:28px 32px;max-width:1700px;margin:auto}
.welcome{background:linear-gradient(110deg,#315ce4,#6385ff);color:white;border-radius:16px;padding:28px 32px;display:flex;justify-content:space-between;align-items:center}.welcome h2{font-size:24px;font-weight:800;margin:8px 0}.welcome p{margin:0;color:#e2e9ff}.eyebrow{font-size:10px;letter-spacing:1.8px;font-weight:700;color:#d8e2ff}.welcome-icon{font-size:75px;opacity:.25;margin-right:25px}
.stat{background:#fff;border:1px solid #edf0f5;border-radius:13px;padding:18px;display:flex;align-items:center;gap:14px;min-height:100px;box-shadow:0 3px 12px #1e315008}.stat-icon{width:45px;height:45px;border-radius:12px;display:grid;place-items:center;font-size:20px}.blue{background:#edf2ff;color:#4168ed}.purple{background:#f3edff;color:#8b5be8}.orange{background:#fff3e7;color:#e68a35}.green{background:#e8f8f0;color:#24a36a}.pink{background:#ffedf2;color:#e35b82}.stat span{font-size:11px;color:#8290a5}.stat h3{font-size:23px;margin:4px 0 0;font-weight:800}
.panel{background:white;border:1px solid #edf0f5;border-radius:14px;padding:22px;box-shadow:0 3px 12px #1e315008}.panel-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;gap:12px}.panel-head h5{font-size:15px;font-weight:700;margin:0 0 5px}.panel-head p{font-size:11px;color:#8b97a9;margin:0}
.table{font-size:12px;margin:0;min-width:900px}.table thead th{font-size:10px;color:#8290a5;text-transform:uppercase;letter-spacing:.5px;background:#fafbfe;padding:13px 12px;white-space:nowrap}.table tbody td{padding:13px 12px;border-color:#f0f2f6;color:#4c596d;vertical-align:middle}.form-panel{background:#f9faff;border:1px solid #edf0f7;border-radius:11px;padding:22px;margin-bottom:20px;width:100%;display:block}.form-panel>.row{width:100%;margin-left:0;margin-right:0;align-items:end}.form-panel .form-label{display:block;margin-bottom:8px;font-size:12px;font-weight:600;color:#526078}.form-panel .form-control,.form-panel .form-select{width:100%;min-height:43px}.main{flex:1;min-width:0;overflow-x:hidden}.form-control,.form-select{font-size:12px;border-color:#e2e7f0;padding:10px 12px}.form-control:focus,.form-select:focus{border-color:#7390f7;box-shadow:0 0 0 .2rem #3568f51a}.btn{font-size:12px;font-weight:600;border-radius:8px}.btn-primary{background:#3568f5;border-color:#3568f5}.search{max-width:570px;margin:20px 0}.search .form-control{min-width:100px}.table-foot,.footer{text-align:center;color:#9aa5b5;font-size:10px;padding-top:16px}.login-page{min-height:100vh;display:grid;place-items:center;background:linear-gradient(135deg,#eef2ff,#f8faff)}.login-card{background:white;width:min(420px,calc(100% - 32px));padding:38px;border-radius:20px;box-shadow:0 20px 70px #253d7418}.login-card .brand-mark{margin:0 auto 18px;width:48px;height:48px;font-size:25px}.login-card h3{font-size:22px}.login-card .form-control{padding:12px}
@media(max-width:900px){.sidebar{width:215px}.body{padding:22px 18px}.topbar{padding:0 18px}}
@media(max-width:650px){.sidebar{width:66px;padding:18px 8px}.brand{padding:0 4px 25px}.brand>div,.nav-caption,.nav-link span,.admin>div:not(.avatar),.logout span{display:none}.nav-link{justify-content:center;padding:12px 5px}.side-bottom{padding:15px 0 0}.admin{justify-content:center}.topbar{height:68px}.date{display:none}.body{padding:16px 12px}.welcome{padding:22px}.welcome h2{font-size:19px}.welcome-icon{font-size:45px;margin:0}.panel{padding:15px}.stat{padding:13px;min-height:85px}.stat h3{font-size:19px}}
</style></head><body>
<?php if (!$pdo): ?>
<div class="container py-5"><div class="alert alert-danger"><h4>Database connection failed</h4><p>Hubi in XAMPP MySQL uu shidan yahay, sidoo kalena sax DB_HOST, DB_USER iyo DB_PASS gudaha file-kan.</p><small><?=h($dbError)?></small></div></div>
<?php elseif ($page==='login' || !logged_in()): ?>
<div class="login-page"><div class="login-card"><?php if(!empty($schoolSettings['logo_data'])): ?><img class="school-logo-login" src="?page=school_logo" alt="School logo"><?php else: ?><div class="brand-mark">S</div><?php endif; ?><h3 class="text-center fw-bold mb-1"><?=h($schoolSettings['school_name'])?></h3><p class="text-center text-muted mb-4">Sign in to your administration account</p>
<?php if($notice): ?><div class="alert alert-<?=h($notice['type'])?>"><?=h($notice['msg'])?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=h(token())?>"><label class="form-label">Username</label><input class="form-control mb-3" name="username" required autofocus><label class="form-label">Password</label><input class="form-control mb-4" type="password" name="password" required><button class="btn btn-primary w-100 py-2">Sign in</button></form>
</div></div>
<?php else: ?>
<div class="app"><aside class="sidebar"><div class="brand"><?php if(!empty($schoolSettings['logo_data'])): ?><img class="school-logo-side" src="?page=school_logo" alt="School logo"><?php else: ?><span class="brand-mark">S</span><?php endif; ?><div><b><?=h($schoolSettings['school_name'])?></b><small>Management System</small></div></div>
<div class="nav-caption">MAIN MENU</div><?=nav_item('dashboard','Dashboard','grid-1x2',$page)?>
<div class="nav-caption">ACADEMIC MANAGEMENT</div>
<?php foreach($modules as $key=>$m) echo nav_item($key,$m['title'],$m['icon'],$page); ?>
<div class="nav-caption">SYSTEM</div><?=nav_item('settings','Settings','gear',$page)?>
<div class="side-bottom"><div class="admin"><div class="avatar"><?=h(strtoupper(substr($_SESSION['admin_name']??'A',0,1)))?></div><div><b><?=h($_SESSION['admin_name']??'Admin')?></b><small>System Administrator</small></div></div><a class="logout" href="?page=logout"><i class="bi bi-box-arrow-right me-2"></i><span>Logout</span></a></div></aside>
<main class="main"><header class="topbar"><div><span class="text-muted small">School Administration</span><h5><?=h($modules[$page]['title']??'Dashboard')?></h5></div><div class="topright"><span class="date"><i class="bi bi-calendar3 me-2"></i><?=date('d M Y')?></span><div class="avatar">A</div></div></header><div class="body">
<?php if($notice): ?><div class="alert alert-<?=h($notice['type'])?> alert-dismissible fade show"><?=h($notice['msg'])?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
<?php if($page==='dashboard'): ?>
<div class="welcome"><div><span class="eyebrow">SCHOOL OVERVIEW</span><h2>Welcome back, <?=h($_SESSION['admin_name']??'Admin')?> 👋</h2><p>Here is what's happening at your school today.</p></div><div class="welcome-icon"><i class="bi bi-mortarboard"></i></div></div>
<div class="row g-3 mt-1"><?php $cards=[['students','Total Students','people','blue'],['teachers','Total Teachers','person-workspace','purple'],['classes','Total Classes','building','orange'],['attendance','Attendance Records','calendar-check','green'],['fees','Fee Records','cash-coin','pink'],['exams','Exams','file-earmark-text','blue']]; foreach($cards as [$k,$label,$ico,$color]): ?>
<div class="col-12 col-sm-6 col-xl-2"><div class="stat"><div class="stat-icon <?=$color?>"><i class="bi bi-<?=$ico?>"></i></div><div><span><?=$label?></span><h3><?=number_format($stats[$k]??0)?></h3></div></div></div><?php endforeach; ?></div>
<div class="panel mt-4"><div class="panel-head"><div><h5>Recently Registered Students</h5><p>Latest student registrations</p></div><a class="btn btn-primary btn-sm" href="?page=students"><i class="bi bi-plus-lg me-1"></i>Manage students</a></div><div class="table-responsive"><table class="table"><thead><tr><th>Student ID</th><th>Full name</th><th>Class</th><th>Registered</th></tr></thead><tbody><?php foreach($recent as $r): ?><tr><td><b><?=h($r['student_id'])?></b></td><td><?=h($r['full_name'])?></td><td><?=h($r['class_name'])?></td><td><?=h($r['created_at'])?></td></tr><?php endforeach; ?><?php if(!$recent): ?><tr><td colspan="4" class="text-center text-muted py-4">No students registered yet.</td></tr><?php endif; ?></tbody></table></div></div>
<?php elseif($page==='settings'): ?>
<div class="row g-4">
<div class="col-12 col-xl-6"><div class="panel h-100"><div class="panel-head"><div><h5><i class="bi bi-building-gear me-2 text-primary"></i>School Information</h5><p>Change school name and upload its logo.</p></div></div>
<form method="post" enctype="multipart/form-data" class="form-panel border-0 p-0 mb-0"><input type="hidden" name="csrf" value="<?=h(token())?>"><input type="hidden" name="settings_action" value="school">
<div class="mb-3"><label class="form-label">School name *</label><input class="form-control" name="school_name" value="<?=h($schoolSettings['school_name'])?>" required></div>
<div class="mb-3"><label class="form-label">School logo (PNG/JPG/WEBP, max 2MB)</label><input class="form-control" type="file" name="school_logo" accept="image/png,image/jpeg,image/webp"></div>
<?php if(!empty($schoolSettings['logo_data'])): ?><div class="mb-3"><img src="?page=school_logo" alt="Current logo" style="max-width:120px;max-height:100px;object-fit:contain;padding:8px;background:#f4f6fb;border-radius:10px"></div><?php endif; ?>
<button class="btn btn-primary">Save school information</button></form></div></div>
<div class="col-12 col-xl-6"><div class="panel h-100"><div class="panel-head"><div><h5><i class="bi bi-shield-lock me-2 text-primary"></i>Admin Account</h5><p>Change administrator username and password.</p></div></div>
<form method="post" class="form-panel border-0 p-0 mb-0"><input type="hidden" name="csrf" value="<?=h(token())?>"><input type="hidden" name="settings_action" value="admin">
<div class="mb-3"><label class="form-label">Admin username *</label><input class="form-control" name="admin_username" value="<?=h($_SESSION['admin_name']??'admin')?>" required></div>
<div class="mb-3"><label class="form-label">Current password</label><input class="form-control" type="password" name="current_password" autocomplete="current-password"></div>
<div class="mb-3"><label class="form-label">New password</label><input class="form-control" type="password" name="new_password" minlength="8" placeholder="Leave blank to keep current password" autocomplete="new-password"></div>
<div class="mb-3"><label class="form-label">Confirm new password</label><input class="form-control" type="password" name="confirm_password" minlength="8" autocomplete="new-password"></div>
<button class="btn btn-primary">Save admin settings</button></form></div></div></div>
<?php elseif(isset($modules[$page])): $cfg=$modules[$page]; ?>
<div class="panel"><div class="panel-head flex-wrap"><div><h5><?=h($cfg['title'])?> Management</h5><p>Add, update, search and manage <?=h(strtolower($cfg['title']))?> records.</p></div><button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#recordForm"><i class="bi bi-plus-lg me-1"></i><?= $editRow?'Edit record':'Add new record' ?></button></div>
<div class="collapse <?=$editRow?'show':''?>" id="recordForm"><form method="post" class="form-panel"><input type="hidden" name="csrf" value="<?=h(token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=h($editRow['id']??'')?>"><div class="row g-3">
<?php foreach($cfg['fields'] as $key=>$f): [$label,$type]=$f; ?>
<div class="col-12 col-md-6 col-xl-4">
<label class="form-label"><?=h($label)?> <span class="text-danger">*</span></label>
<?php if(str_starts_with($type,'select:')): ?>
<select class="form-select" name="<?=h($key)?>" required>
<option value="">Choose...</option>
<?php foreach(explode(',',substr($type,7)) as $opt): ?>
<option value="<?=h($opt)?>" <?=($editRow[$key]??'')===$opt?'selected':''?>><?=h($opt)?></option>
<?php endforeach; ?>
</select>
<?php elseif($page==='results' && $key==='grade'): ?>
<input class="form-control" type="text" name="grade" id="gradePreview" value="<?=h($editRow['grade']??'')?>" readonly required>
<?php else: ?>
<input class="form-control" type="<?=h($type)?>" name="<?=h($key)?>" value="<?=h($editRow[$key]??'')?>" required
<?=($type==='number'?'min="0" max="100" step="0.01"':'')?>
<?=($page==='students' && in_array($key,['phone','parent_phone'],true) ? 'inputmode="numeric" pattern="[0-9]{5,15}" minlength="5" maxlength="15" oninput="this.value=this.value.replace(/[^0-9]/g,\'\')"':'')?>>
<?php endif; ?>
</div>
<?php endforeach; ?>
<div class="col-12 d-flex flex-wrap gap-2 mt-2">
<button class="btn btn-primary">Save record</button>
<a href="?page=<?=h($page)?>" class="btn btn-light border">Clear</a>
</div>
</div></form></div>
<form class="search" method="get"><input type="hidden" name="page" value="<?=h($page)?>"><div class="input-group"><span class="input-group-text bg-white"><i class="bi bi-search"></i></span><input class="form-control" name="q" value="<?=h($search)?>" placeholder="Search <?=h(strtolower($cfg['title']))?>..."><button class="btn btn-outline-primary">Search</button><a class="btn btn-outline-secondary" href="?page=<?=h($page)?>">Clear</a></div></form>
<div class="table-responsive"><table class="table align-middle"><thead><tr><?php foreach($cfg['fields'] as $f): ?><th><?=h($f[0])?></th><?php endforeach; ?><th class="text-end">Actions</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><?php foreach($cfg['fields'] as $key=>$f): ?><td><?=h($r[$key]??'')?></td><?php endforeach; ?><td class="text-end text-nowrap"><a class="btn btn-sm btn-light border" href="?page=<?=h($page)?>&edit=<?=$r['id']?>"><i class="bi bi-pencil"></i></a> <form method="post" class="d-inline" onsubmit="return confirm('Ma hubtaa inaad tirtirayso xogtan?')"><input type="hidden" name="csrf" value="<?=h(token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="<?=count($cfg['fields'])+1?>" class="text-center text-muted py-5">No records found.</td></tr><?php endif; ?></tbody></table></div><div class="table-foot">Showing <?=count($rows)?> record(s), maximum 300 per view.</div></div>
<?php else: ?><div class="alert alert-warning">Page not found. <a href="?page=dashboard">Go to dashboard</a></div><?php endif; ?>
<div class="footer">© <?=date('Y')?> School Management System. All rights reserved.</div></div></main></div>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if($page==='results'): ?>
<script>
(function () {
    const marksInput = document.querySelector('input[name="marks"]');
    const gradeInput = document.getElementById('gradePreview');
    if (!marksInput || !gradeInput) return;

    function updateGrade() {
        const raw = marksInput.value.trim();
        if (raw === '') {
            gradeInput.value = '';
            return;
        }
        const marks = Number(raw);
        if (!Number.isFinite(marks) || marks < 0 || marks > 100) {
            gradeInput.value = '';
            return;
        }
        gradeInput.value = marks >= 90 ? 'A'
            : marks >= 80 ? 'B'
            : marks >= 70 ? 'C'
            : marks >= 60 ? 'D' : 'F';
    }

    marksInput.addEventListener('input', updateGrade);
    updateGrade();
})();
</script>
<?php endif; ?>
</body></html>
