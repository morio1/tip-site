<?php
require __DIR__.'/bootstrap.php';
require_post(); rate_limit('request', 8, 900); $data=input();
$kind=field($data,'kind',20,true);
if (!in_array($kind,['join','partner','sponsor','invite','volunteer','contact'],true)) reply(['error'=>'Invalid request type.'],422);
if (($data['consent']??false)!==true || !empty($data['website'])) reply(['error'=>'Please accept the privacy notice.'],422);
$ref=reference('REQ');
$db->prepare('INSERT INTO requests(reference,kind,full_name,email,phone,organisation,subject,message) VALUES(?,?,?,?,?,?,?,?)')->execute([
    $ref,$kind,field($data,'full_name',120,true),email_field($data,'email',true),field($data,'phone',30),field($data,'organisation',180),field($data,'subject',180,true),field($data,'message',4000,true)
]);
reply(['reference'=>$ref,'status'=>'new'],201);
