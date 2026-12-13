<?php
// Local-only PHP/MySQL API for Wholesale Warehouse Manager.
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

const DB_HOST = '127.0.0.1';
const DB_NAME = 'wholesale_warehouse_database';
const DB_USER = 'root';
const DB_PASS = ''; // Default XAMPP MySQL root password is blank.

function out(array $data, int $code=200): never { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }
function body(): array { $v=json_decode(file_get_contents('php://input'), true); return is_array($v)?$v:[]; }
function pdo(): PDO {
  static $pdo=null; if($pdo instanceof PDO) return $pdo;
  $server=new PDO('mysql:host='.DB_HOST.';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  $server->exec('CREATE DATABASE IF NOT EXISTS `'.DB_NAME.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  $pdo=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
  $pdo->exec("CREATE TABLE IF NOT EXISTS users (id VARCHAR(80) PRIMARY KEY, username VARCHAR(80) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, role ENUM('Admin','Cashier') NOT NULL DEFAULT 'Cashier', active TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");
  $pdo->exec("CREATE TABLE IF NOT EXISTS app_state (id TINYINT PRIMARY KEY, payload LONGTEXT NOT NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB");
  return $pdo;
}
function user_safe(array $u): array { return ['id'=>$u['id'],'username'=>$u['username'],'role'=>$u['role'],'active'=>(bool)$u['active']]; }
function users(PDO $db): array { return array_map('user_safe',$db->query('SELECT id,username,role,active FROM users ORDER BY created_at,id')->fetchAll()); }
function auth(PDO $db): array { if(empty($_SESSION['uid'])) out(['ok'=>false,'error'=>'Please sign in again.'],401); $q=$db->prepare('SELECT id,username,role,active FROM users WHERE id=?');$q->execute([$_SESSION['uid']]);$u=$q->fetch();if(!$u||(int)$u['active']!==1){session_destroy();out(['ok'=>false,'error'=>'Session expired or account disabled.'],401);}return $u; }
try {
  $db=pdo(); $action=$_GET['action']??''; $in=body();
  if($action==='status') {
    // Seed one known first-run Admin on a fresh database. Change this password after first sign-in.
    if((int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn()===0) {
      $id='USR-'.bin2hex(random_bytes(8));
      $q=$db->prepare('INSERT INTO users(id,username,password_hash,role,active) VALUES(?,?,?,\'Admin\',1)');
      $q->execute([$id,'admin',password_hash('admin123',PASSWORD_DEFAULT)]);
    }
    $u=null; if(!empty($_SESSION['uid'])) { $q=$db->prepare('SELECT id,username,role,active FROM users WHERE id=? AND active=1');$q->execute([$_SESSION['uid']]);$u=$q->fetch()?:null; }
    out(['ok'=>true,'users'=>users($db),'authenticated'=>(bool)$u]);
  }
  if($action==='setup') {
    if((int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn()>0) out(['ok'=>false,'error'=>'Admin account already exists. Sign in.'],409);
    $name=trim((string)($in['username']??''));$pass=(string)($in['password']??'');if(strlen($name)<3||strlen($pass)<8)out(['ok'=>false,'error'=>'Username must be 3+ characters and password 8+ characters.'],422);
    $id='USR-'.bin2hex(random_bytes(8));$q=$db->prepare('INSERT INTO users(id,username,password_hash,role,active) VALUES(?,?,?,\'Admin\',1)');$q->execute([$id,$name,password_hash($pass,PASSWORD_DEFAULT)]);session_regenerate_id(true);$_SESSION['uid']=$id;out(['ok'=>true,'user'=>['id'=>$id,'username'=>$name,'role'=>'Admin','active'=>true]]);
  }
  if($action==='login') { $name=trim((string)($in['username']??''));$pass=(string)($in['password']??'');$q=$db->prepare('SELECT id,username,password_hash,role,active FROM users WHERE username=?');$q->execute([$name]);$u=$q->fetch();if(!$u||(int)$u['active']!==1||!password_verify($pass,$u['password_hash']))out(['ok'=>false,'error'=>'Invalid username or password.'],401);session_regenerate_id(true);$_SESSION['uid']=$u['id'];out(['ok'=>true,'user'=>user_safe($u)]); }
  if($action==='logout'){$_SESSION=[];session_destroy();out(['ok'=>true]);}
  $me=auth($db);
  if($action==='load') { $row=$db->query('SELECT payload FROM app_state WHERE id=1')->fetch();$data=$row?json_decode($row['payload'],true):[];if(!is_array($data))$data=[];if($me['role']==='Cashier'){if(isset($data['items'])&&is_array($data['items'])){foreach($data['items'] as &$item){unset($item['cost']);}unset($item);}if(isset($data['sales'])&&is_array($data['sales'])){foreach($data['sales'] as &$sale){unset($sale['cost'],$sale['profit']);if(isset($sale['items'])&&is_array($sale['items'])){foreach($sale['items'] as &$line){unset($line['cost'],$line['lineCost']);}unset($line);}}unset($sale);}}out(['ok'=>true,'data'=>$data,'users'=>users($db),'user'=>user_safe($me)]); }
  if($action==='save') {
    $data=$in['data']??null;if(!is_array($data))out(['ok'=>false,'error'=>'Invalid data payload.'],422);unset($data['users']);
    if($me['role']==='Cashier') {
      // Cashiers may create sales and maintain customer contacts, but cannot alter product costs,
      // sale prices, categories, suppliers, historical sales, stock-in or profit figures.
      $row=$db->query('SELECT payload FROM app_state WHERE id=1')->fetch();
      $old=$row?json_decode($row['payload'],true):[];if(!is_array($old))$old=[];
      $oldItems=is_array($old['items']??null)?$old['items']:[];
      $oldSales=is_array($old['sales']??null)?$old['sales']:[];
      $oldCustomers=is_array($old['customers']??null)?$old['customers']:[];
      $newSales=is_array($data['sales']??null)?$data['sales']:[];
      $known=[];foreach($oldSales as $sale){$known[(string)($sale['id']??'')]=true;}
      $mergedSales=$oldSales;$stockMoves=is_array($old['stockMoves']??null)?$old['stockMoves']:[];
      foreach($newSales as $sale){
        $sid=(string)($sale['id']??'');if($sid===''||isset($known[$sid]))continue;
        $lines=[];$total=0.0;$cost=0.0;$profit=0.0;
        foreach(($sale['items']??[]) as $line){
          $iid=(string)($line['itemId']??'');$qty=(float)($line['qty']??0);$idx=null;
          foreach($oldItems as $k=>$it){if((string)($it['id']??'')===$iid){$idx=$k;break;}}
          if($idx===null||$qty<=0)out(['ok'=>false,'error'=>'Invalid sale item or quantity. Refresh and try again.'],422);
          $it=$oldItems[$idx];if(($it['active']??true)===false)out(['ok'=>false,'error'=>'This product is inactive. Refresh the item list.'],409);$available=(float)($it['stock']??0);if($available<$qty)out(['ok'=>false,'error'=>'Insufficient stock for '.($it['name']??'item').'. Refresh inventory.'],409);
          $unitPrice=(float)($it['price']??0);$unitCost=(float)($it['cost']??0);$lineTotal=round($qty*$unitPrice,2);$lineCost=round($qty*$unitCost,2);
          $it['stock']=round($available-$qty,3);$oldItems[$idx]=$it;
          $lines[]=['itemId'=>$iid,'name'=>(string)($it['name']??'Item').(!empty($it['variant'])?' ('.$it['variant'].')':''),'qty'=>$qty,'price'=>$unitPrice,'cost'=>$unitCost,'unit'=>(string)($it['unit']??'pcs'),'lineTotal'=>$lineTotal,'lineCost'=>$lineCost];
          $total+=$lineTotal;$cost+=$lineCost;
          $stockMoves[]=['id'=>'MOV-'.bin2hex(random_bytes(5)),'date'=>(string)($sale['date']??date('Y-m-d')),'type'=>'OUT','itemId'=>$iid,'qty'=>$qty,'reference'=>(string)($sale['invoice']??$sid),'user'=>(string)$me['username']];
        }
        $customerId=(string)($sale['customerId']??'');$previous=0.0;
        foreach($mergedSales as $prior){if((string)($prior['customerId']??'')===$customerId)$previous+=(float)($prior['total']??0)-(float)($prior['paid']??0);}
        $received=max(0,(float)($sale['paid']??0));$total=round($total,2);$balance=round($previous+$total-$received,2);
        $sale['items']=$lines;$sale['total']=$total;$sale['paid']=$received;$sale['previousBalance']=round($previous,2);$sale['balanceAfter']=$balance;$sale['due']=max(0,$balance);$sale['advance']=max(0,-$balance);$sale['billDue']=max(0,round($total-$received,2));$sale['billAdvance']=max(0,round($received-$total,2));$sale['cost']=round($cost,2);$sale['profit']=round($total-$cost,2);$sale['user']=$me['username'];
        $mergedSales[]=$sale;$known[$sid]=true;
      }
      $old['items']=$oldItems;$old['sales']=$mergedSales;$old['stockMoves']=$stockMoves;
      if(is_array($data['customers']??null))$old['customers']=$data['customers'];
      $existingLogs=is_array($old['logs']??null)?$old['logs']:[];$incomingLogs=is_array($data['logs']??null)?$data['logs']:[];$old['logs']=array_slice(array_merge($existingLogs,array_slice($incomingLogs,count($existingLogs))),-2000);
      $data=$old;
    }
    $json=json_encode($data,JSON_UNESCAPED_UNICODE);$q=$db->prepare('INSERT INTO app_state(id,payload) VALUES(1,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload)');$q->execute([$json]);out(['ok'=>true]);
  }
  if($me['role']!=='Admin') out(['ok'=>false,'error'=>'Admin permission required.'],403);
  if($action==='user_create') { $name=trim((string)($in['username']??''));$pass=(string)($in['password']??'');$role=($in['role']??'Cashier')==='Admin'?'Admin':'Cashier';if(strlen($name)<3||strlen($pass)<8)out(['ok'=>false,'error'=>'Username must be 3+ characters and password at least 8 characters.'],422);$id='USR-'.bin2hex(random_bytes(8));$q=$db->prepare('INSERT INTO users(id,username,password_hash,role,active) VALUES(?,?,?,?,1)');$q->execute([$id,$name,password_hash($pass,PASSWORD_DEFAULT),$role]);out(['ok'=>true,'users'=>users($db)]); }
  if($action==='user_update') { $id=(string)($in['id']??'');$name=trim((string)($in['username']??''));$role=($in['role']??'Cashier')==='Admin'?'Admin':'Cashier';$pass=(string)($in['password']??'');if(strlen($name)<3)out(['ok'=>false,'error'=>'Username must be at least 3 characters.'],422);$q=$db->prepare('SELECT * FROM users WHERE id=?');$q->execute([$id]);$target=$q->fetch();if(!$target)out(['ok'=>false,'error'=>'User not found.'],404);if($id===$me['id']&&$role!==$me['role'])out(['ok'=>false,'error'=>'You cannot change your own role.'],422);if($target['role']==='Admin'&&$role!=='Admin'&&(int)$target['active']===1&&(int)$db->query("SELECT COUNT(*) FROM users WHERE active=1 AND role='Admin'")->fetchColumn()<=1)out(['ok'=>false,'error'=>'Keep at least one active Admin.'],422);if($pass!==''&&strlen($pass)<8)out(['ok'=>false,'error'=>'Password must be at least 8 characters.'],422);if($pass!==''){$q=$db->prepare('UPDATE users SET username=?,role=?,password_hash=? WHERE id=?');$q->execute([$name,$role,password_hash($pass,PASSWORD_DEFAULT),$id]);}else{$q=$db->prepare('UPDATE users SET username=?,role=? WHERE id=?');$q->execute([$name,$role,$id]);}out(['ok'=>true,'users'=>users($db)]); }
  if($action==='user_toggle') { $id=(string)($in['id']??'');if($id===$me['id'])out(['ok'=>false,'error'=>'Sign in with another Admin account to disable your own account.'],422);$q=$db->prepare('SELECT * FROM users WHERE id=?');$q->execute([$id]);$target=$q->fetch();if(!$target)out(['ok'=>false,'error'=>'User not found.'],404);if((int)$target['active']===1&&$target['role']==='Admin'&&(int)$db->query("SELECT COUNT(*) FROM users WHERE active=1 AND role='Admin'")->fetchColumn()<=1)out(['ok'=>false,'error'=>'Keep at least one active Admin.'],422);$q=$db->prepare('UPDATE users SET active=? WHERE id=?');$q->execute([(int)!((int)$target['active']),$id]);out(['ok'=>true,'users'=>users($db)]); }
  if($action==='user_delete') { $id=(string)($in['id']??'');if($id===$me['id'])out(['ok'=>false,'error'=>'Sign in with another Admin account to delete your own account.'],422);$q=$db->prepare('SELECT * FROM users WHERE id=?');$q->execute([$id]);$target=$q->fetch();if(!$target)out(['ok'=>false,'error'=>'User not found.'],404);if($target['role']==='Admin'&&(int)$target['active']===1&&(int)$db->query("SELECT COUNT(*) FROM users WHERE active=1 AND role='Admin'")->fetchColumn()<=1)out(['ok'=>false,'error'=>'You cannot delete the last active Admin. Create another Admin first.'],422);$q=$db->prepare('DELETE FROM users WHERE id=?');$q->execute([$id]);out(['ok'=>true,'users'=>users($db)]); }
  out(['ok'=>false,'error'=>'Unknown action.'],404);
} catch(Throwable $e) { out(['ok'=>false,'error'=>'Database error: '.$e->getMessage()],500); }
