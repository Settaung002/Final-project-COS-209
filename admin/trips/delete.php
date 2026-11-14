<?php
// Delete a trip only after validating the POST request and CSRF token.
require_once __DIR__.'/../admin_helpers.php';admin_require_login();
if(!is_post()||!admin_csrf_valid()){admin_flash_set('error','Invalid request. Please try again.');admin_redirect('admin/trips/index.php');}
$id=(int)($_POST['id']??0);
try{$stmt=db()->prepare('DELETE FROM trips WHERE id=?');$stmt->execute(array($id));admin_flash_set($stmt->rowCount()?'success':'error',$stmt->rowCount()?'Trip deleted.':'Trip was not found.');}
catch(PDOException $exception){error_log('Admin trip delete failed: '.$exception->getMessage());admin_flash_set('error','Trip could not be deleted. Check its booking and database links.');}
admin_redirect('admin/trips/index.php');
