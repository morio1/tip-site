<?php
require __DIR__.'/bootstrap.php';
$bank = !empty($config['bank_enabled']) && !empty($config['bank_name']) && !empty($config['bank_account_name']) && !empty($config['bank_account_number']);
if ($_SERVER['REQUEST_METHOD']==='GET') reply(['bank_available'=>$bank,'mpesa_available'=>false]);
require_post(); rate_limit('donation',8,900); $data=input();
if (($data['consent']??false)!==true) reply(['error'=>'Please accept the privacy notice.'],422);
$method=field($data,'method',10,true);
if ($method!=='bank' || !$bank) reply(['error'=>'This payment method is not available yet.'],503);
$amount=field($data,'amount',16,true);
if (!preg_match('/^[0-9]{1,8}(\.[0-9]{1,2})?$/D',$amount) || (float)$amount<1) reply(['error'=>'Enter a valid amount in KES.'],422);
$ref=reference('DON');
$db->prepare('INSERT INTO donations(reference,project,amount_kes,donor_name,donor_email,method) VALUES(?,?,?,?,?,?)')->execute([$ref,field($data,'project',180,true),$amount,field($data,'donor_name',120),email_field($data,'donor_email',false),$method]);
reply(['reference'=>$ref,'status'=>'pending','bank'=>['name'=>$config['bank_name'],'account_name'=>$config['bank_account_name'],'account_number'=>$config['bank_account_number']]],201);
