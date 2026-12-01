<?php
// Run from the cPanel terminal only; never upload this script into public_html.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$config=require dirname(__DIR__).'/tip-config.php';
$db=new PDO($config['db_dsn'],$config['db_user'],$config['db_password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$name=trim(readline('Name: '));$email=trim(readline('Email: '));
echo 'Enter a unique password (at least 14 characters): ';$password=rtrim(fgets(STDIN),"\r\n");
if (!$name||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<14) exit("Invalid details.\n");
$db->prepare("INSERT INTO staff(name,email,password_hash,role) VALUES(?,?,?,'admin')")->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);echo "Admin created.\n";
