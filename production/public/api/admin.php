<?php
require __DIR__.'/bootstrap.php';
ini_set('session.use_strict_mode','1');
ini_set('session.use_only_cookies','1');
session_set_cookie_params(['secure'=>true,'httponly'=>true,'samesite'=>'Strict','path'=>'/api/']);
session_start();
$action=$_GET['action']??'session';
if (!is_string($action)) reply(['error'=>'Invalid action.'],400);
if ($action==='login') {
    require_post(); rate_limit('login',8,900); $data=input();
    $q=$db->prepare('SELECT id,name,email,password_hash,role FROM staff WHERE email=? AND active=1'); $q->execute([email_field($data,'email',true)]); $staff=$q->fetch();
    if (!$staff || !password_verify(field($data,'password',255,true),$staff['password_hash'])) reply(['error'=>'Invalid login.'],401);
    session_regenerate_id(true); $_SESSION=['id'=>$staff['id'],'csrf'=>bin2hex(random_bytes(32)),'last'=>time()];
}
if (empty($_SESSION['id']) || time()-($_SESSION['last']??0)>1800) { session_destroy(); reply(['error'=>'Sign in required.'],401); }
$q=$db->prepare('SELECT id,name,role FROM staff WHERE id=? AND active=1'); $q->execute([$_SESSION['id']]); $staff=$q->fetch();
if (!$staff) {session_destroy();reply(['error'=>'Sign in required.'],401);} $_SESSION['last']=time();
if ($action==='login' || $action==='session') reply(['staff'=>$staff,'csrf'=>$_SESSION['csrf']]);
function roles(array $allowed): void {global $staff; if (!in_array($staff['role'],$allowed,true)) reply(['error'=>'Not permitted.'],403);}
// Officers see their own assignments and category-specific incoming work.
function request_scope(string $alias='r'): array {
    global $staff;
    if (in_array($staff['role'],['admin','director','auditor'],true)) return ['1=1',[]];
    $categories=match($staff['role']){'programme'=>['invite','partner'],'membership'=>['join','volunteer'],'communications'=>['contact','sponsor'],default=>[]};
    if (!$categories) return ['1=0',[]];
    return ["($alias.assigned_to=? OR ($alias.assigned_to IS NULL AND $alias.kind IN (?,?)))",[$staff['id'],...$categories]];
}
function audit(string $action,string $ref,array $detail): void {global $db,$staff; $db->prepare('INSERT INTO audit_log(staff_id,action,object_ref,detail) VALUES(?,?,?,?)')->execute([$staff['id'],$action,$ref,json_encode($detail,JSON_THROW_ON_ERROR)]);}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!hash_equals($_SESSION['csrf'],$_SERVER['HTTP_X_CSRF_TOKEN']??'')) reply(['error'=>'Invalid session token.'],403);
    $data=input();
    if ($action==='logout') {session_destroy();reply(['ok'=>true]);}
    if ($action==='update_request') {
        roles(['admin','director','programme','membership','communications']);
        $ref=field($data,'reference',24,true); $status=field($data,'status',20,true);
        if (!in_array($status,['new','review','assigned','contacted','awaiting','approved','rejected','completed'],true)) reply(['error'=>'Invalid status.'],422);
        $follow=field($data,'follow_up_at',10); if ($follow!=='' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$follow)||!checkdate((int)substr($follow,5,2),(int)substr($follow,8,2),(int)substr($follow,0,4)))) reply(['error'=>'Invalid follow-up date.'],422);
        $assignee=$data['assigned_to']??null; if ($assignee!==null && (!is_int($assignee)||$assignee<1)) reply(['error'=>'Invalid assignee.'],422);
        $note=field($data,'note',4000); $db->beginTransaction();
        [$scope,$scopeArgs]=request_scope();$q=$db->prepare("SELECT id,status,assigned_to,follow_up_at FROM requests r WHERE reference=? AND $scope FOR UPDATE");$q->execute([$ref,...$scopeArgs]);$old=$q->fetch();if (!$old){$db->rollBack();reply(['error'=>'Request not found.'],404);}
        if (!in_array($staff['role'],['admin','director'],true) && $assignee!==null && $assignee!==(int)$staff['id'] && $assignee!==(int)$old['assigned_to']) {$db->rollBack();reply(['error'=>'Only managers may assign work to other officers.'],403);}
        if ($assignee!==null){$q=$db->prepare('SELECT id FROM staff WHERE id=? AND active=1');$q->execute([$assignee]);if (!$q->fetchColumn()){$db->rollBack();reply(['error'=>'Assignee unavailable.'],422);}}
        $db->prepare('UPDATE requests SET status=?,assigned_to=?,follow_up_at=? WHERE id=?')->execute([$status,$assignee,$follow?:null,$old['id']]);
        if ($note!=='') $db->prepare('INSERT INTO request_notes(request_id,staff_id,note) VALUES(?,?,?)')->execute([$old['id'],$staff['id'],$note]);
        audit('request.updated',$ref,['before'=>$old,'after'=>['status'=>$status,'assigned_to'=>$assignee,'follow_up_at'=>$follow]]);$db->commit();reply(['ok'=>true]);
    }
    if ($action==='verify_bank') {
        roles(['admin','finance']);$ref=field($data,'reference',24,true);$bankRef=field($data,'bank_reference',120,true);$amount=field($data,'amount',16,true);
        if (!preg_match('/^[0-9]{1,8}(\.[0-9]{1,2})?$/D',$amount)) reply(['error'=>'Invalid amount.'],422);
        $db->beginTransaction();$q=$db->prepare('SELECT id,amount_kes,status,method FROM donations WHERE reference=? FOR UPDATE');$q->execute([$ref]);$row=$q->fetch();
        if (!$row||$row['method']!=='bank'||$row['status']!=='pending'||number_format((float)$amount,2,'.','')!==$row['amount_kes']){$db->rollBack();reply(['error'=>'Donation or amount does not match a pending bank transfer.'],409);}
        try {$db->prepare("UPDATE donations SET status='confirmed',bank_reference=?,verified_by=?,verified_at=UTC_TIMESTAMP() WHERE id=?")->execute([$bankRef,$staff['id'],$row['id']]);} catch(PDOException $e){$db->rollBack();if($e->getCode()==='23000')reply(['error'=>'Bank reference already recorded.'],409);throw $e;}
        audit('donation.bank_verified',$ref,['amount'=>$amount]);$db->commit();reply(['ok'=>true]);
    }
    reply(['error'=>'Unknown action.'],404);
}
if ($action==='requests') {
    roles(['admin','director','programme','membership','communications','auditor']);
    [$scope,$args]=request_scope();$q=$db->prepare("SELECT r.*,s.name AS assigned_name FROM requests r LEFT JOIN staff s ON r.assigned_to=s.id WHERE $scope ORDER BY r.created_at DESC LIMIT 200");$q->execute($args);
    $people=$db->query('SELECT id,name FROM staff WHERE active=1 ORDER BY name')->fetchAll();reply(['requests'=>$q->fetchAll(),'staff'=>$people]);
}
if ($action==='notes') {
    roles(['admin','director','programme','membership','communications','auditor']);
    [$scope,$args]=request_scope();$q=$db->prepare("SELECT n.note,n.created_at,s.name FROM request_notes n JOIN requests r ON r.id=n.request_id JOIN staff s ON s.id=n.staff_id WHERE r.reference=? AND $scope ORDER BY n.id DESC LIMIT 100");$q->execute([field($_GET,'reference',24,true),...$args]);reply(['notes'=>$q->fetchAll()]);
}
if ($action==='donations') {roles(['admin','director','finance','auditor']);reply(['donations'=>$db->query('SELECT * FROM donations ORDER BY created_at DESC LIMIT 200')->fetchAll()]);}
if ($action==='audit') {roles(['admin','director','auditor']);reply(['audit'=>$db->query('SELECT a.*,s.name FROM audit_log a JOIN staff s ON s.id=a.staff_id ORDER BY a.id DESC LIMIT 200')->fetchAll()]);}
reply(['error'=>'Unknown action.'],404);
