<?php
if($_SERVER['REQUEST_METHOD']!=='POST')return;
if(!hash_equals(csrf(),p('csrf'))){http_response_code(403);exit('Invalid form token. Reload the page and try again.');}
$action=p('action');$id=(int)p('id');
try{
 switch($action){
 case 'register':
  $name=p('username');$email=strtolower(p('email'));$pw=rawp('password');
  if(!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/',$name))fail('Username must be 3–50 letters, numbers, dots, underscores or hyphens.');
  if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>150)fail('Enter a valid email.');
  if(strlen($pw)<12||strlen($pw)>72||$pw!==rawp('confirm'))fail('Use a matching password of 12–72 bytes.');
  try{q("INSERT INTO account (Username,Email,PasswordHash,AccountStatus,Role) VALUES (?,?,?,'Active','User')",[$name,$email,password_hash($pw,PASSWORD_DEFAULT)]);}catch(PDOException $ex){if($ex->getCode()==='23000')fail('Username or email already registered.');throw $ex;}
  session_regenerate_id(true);$_SESSION['uid']=(int)db()->lastInsertId();$_SESSION['csrf']=bin2hex(random_bytes(32));flash('Account created. Welcome!');go();
 case 'login':
  $now=time();$_SESSION['attempts']=array_values(array_filter($_SESSION['attempts']??[],fn($t)=>$t>$now-60));if(count($_SESSION['attempts'])>=8)fail('Too many attempts. Try again in a minute.');$_SESSION['attempts'][]=$now;
  $u=one('SELECT * FROM account WHERE Username=? OR Email=? LIMIT 1',[p('login'),p('login')]);
  if(!$u||!password_verify(rawp('password'),$u['PasswordHash'])||$u['AccountStatus']!=='Active')fail('Invalid login or inactive account.');
  if(password_needs_rehash($u['PasswordHash'],PASSWORD_DEFAULT))q('UPDATE account SET PasswordHash=? WHERE AccountID=?',[password_hash(rawp('password'),PASSWORD_DEFAULT),$u['AccountID']]);
  session_regenerate_id(true);$_SESSION['uid']=(int)$u['AccountID'];$_SESSION['csrf']=bin2hex(random_bytes(32));unset($_SESSION['attempts']);flash('Signed in.');go();
 case 'logout': $_SESSION=[];session_regenerate_id(true);flash('Signed out.');go();
 case 'profile':
  $u=require_user();$name=p('username');$email=strtolower(p('email'));if(!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/',$name)||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>150)fail('Enter a valid username and email.');
  $hash=one('SELECT PasswordHash FROM account WHERE AccountID=?',[uid()]);if(!password_verify(rawp('current'),$hash['PasswordHash']))fail('Current password is incorrect.');
  try{q('UPDATE account SET Username=?,Email=? WHERE AccountID=?',[$name,$email,uid()]);}catch(PDOException $ex){if($ex->getCode()==='23000')fail('Username or email already in use.');throw $ex;}flash('Profile saved.');go('account');
 case 'password':
  require_user();$hash=one('SELECT PasswordHash FROM account WHERE AccountID=?',[uid()]);$pw=rawp('password');if(!password_verify(rawp('current'),$hash['PasswordHash']))fail('Current password is incorrect.');if(strlen($pw)<12||strlen($pw)>72||$pw!==rawp('confirm'))fail('Use a matching password of 12–72 bytes.');q('UPDATE account SET PasswordHash=? WHERE AccountID=?',[password_hash($pw,PASSWORD_DEFAULT),uid()]);session_regenerate_id(true);flash('Password changed.');go('account');
 case 'favorite': require_user();public_listing($id);q('INSERT IGNORE INTO site_favorite (AccountID,ListingID) VALUES (?,?)',[uid(),$id]);flash('Saved to favorites.');go('detail',['id'=>$id]);
 case 'unfavorite': require_user();q('DELETE FROM site_favorite WHERE AccountID=? AND ListingID=?',[uid(),$id]);flash('Removed from favorites.');go('favorites');
 case 'seller':
  $u=require_user();$name=limittext(p('sellername'),150,'seller name',true);$phone=limittext(p('phone'),25,'phone');$email=p('email');if($email!==''&&(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>150))fail('Invalid public email.');
  q('INSERT INTO seller (SellerName,Email,PhoneNumber,AccountID) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE SellerName=VALUES(SellerName),Email=VALUES(Email),PhoneNumber=VALUES(PhoneNumber)',[$name,$email?:null,$phone?:null,uid()]);flash('Seller profile saved.');go('sell',['id'=>(int)p('returnid'),'catalog'=>(int)p('returncatalog')]);
 case 'save_listing':
  require_user();$seller=one('SELECT SellerID FROM seller WHERE AccountID=?',[uid()]);if(!$seller)fail('Create a seller profile first.');$old=$id?owner_listing($id):null;
  $catalog=validint(p('catalog'),1);if(!one('SELECT VehicleModelYearID FROM vehiclemodelyear WHERE VehicleModelYearID=?',[$catalog]))fail('Choose a vehicle from the catalog.');
  $epa=p('epa')===''?null:validint(p('epa'),1);if($epa!==null&&!one('SELECT EPAVehicleID FROM epaconfiguration WHERE EPAVehicleID=? AND VehicleModelYearID=?',[$epa,$catalog]))fail('EPA configuration must match the selected vehicle.');
  $price=p('price');if(!preg_match('/^\d{1,10}(\.\d{1,2})?$/',$price)||(float)$price<=0)fail('Enter a positive price.');$mi=validint(p('mileage'),0);$fields=[];foreach(['engine'=>255,'transmission'=>100,'drive'=>100,'exterior'=>100,'interior'=>150,'fuel'=>50] as $k=>$max)$fields[]=limittext(p($k),$max,$k)?:null;
  $flag=fn($k)=>in_array(p($k),['0','1'],true)?(int)p($k):null;$location=limittext(p('location'),150,'location');$description=limittext(p('description'),5000,'description');$photo=listing_photo_upload();$removePhoto=p('remove_photo')==='1';if($photo&&$removePhoto)fail('Choose either a replacement photo or remove the existing photo.');
  $args=array_merge([$mi],array_slice($fields,0,5),[$flag('accident'),$flag('oneowner'),$fields[5],$catalog,$epa]);
  db()->beginTransaction();
  // Vehicle may be shared by multiple legacy listings; copy on edit rather than modify another listing's vehicle.
  if($old){$locked=one('SELECT l.VehicleID FROM listing l JOIN seller s ON s.SellerID=l.SellerID WHERE l.ListingID=? AND s.AccountID=? FOR UPDATE',[$id,uid()]);if(!$locked)fail('Listing no longer exists.');$shared=one('SELECT COUNT(*) AS n FROM listing WHERE VehicleID=?',[$locked['VehicleID']]);}
  if($old&&(int)$shared['n']===1){q('UPDATE vehicle SET Mileage=?,EngineDescription=?,Transmission=?,Drivetrain=?,ExteriorColor=?,InteriorColor=?,AccidentOrDamageReported=?,OneOwner=?,FuelCategory=?,VehicleModelYearID=?,EPAVehicleID=? WHERE VehicleID=?',array_merge($args,[$locked['VehicleID']]));$vid=$locked['VehicleID'];}
  else{q('INSERT INTO vehicle (Mileage,EngineDescription,Transmission,Drivetrain,ExteriorColor,InteriorColor,AccidentOrDamageReported,OneOwner,FuelCategory,VehicleModelYearID,EPAVehicleID) VALUES (?,?,?,?,?,?,?,?,?,?,?)',$args);$vid=db()->lastInsertId();}
  if($old){q('UPDATE listing SET Price=?,VehicleID=? WHERE ListingID=? AND SellerID=?',[$price,$vid,$id,$seller['SellerID']]);}else{q("INSERT INTO listing (Price,DatePosted,ListingStatus,SellerID,VehicleID) VALUES (?,CURRENT_DATE,'Active',?,?)",[$price,$seller['SellerID'],$vid]);$id=(int)db()->lastInsertId();}
  q('INSERT INTO site_listing_extra (ListingID,Location,Description) VALUES (?,?,?) ON DUPLICATE KEY UPDATE Location=VALUES(Location),Description=VALUES(Description)',[$id,$location?:null,$description?:null]);
  if($photo){$stmt=db()->prepare('INSERT INTO site_listing_photo (ListingID,MimeType,PhotoData) VALUES (?,?,?) ON DUPLICATE KEY UPDATE MimeType=VALUES(MimeType),PhotoData=VALUES(PhotoData)');$stmt->bindValue(1,$id,PDO::PARAM_INT);$stmt->bindValue(2,$photo[0],PDO::PARAM_STR);$stmt->bindValue(3,$photo[1],PDO::PARAM_LOB);$stmt->execute();}
  elseif($removePhoto){q('DELETE FROM site_listing_photo WHERE ListingID=?',[$id]);}
  db()->commit();flash('Listing saved.');go('detail',['id'=>$id]);
 case 'status':require_user();$r=owner_listing($id);$status=p('status');if(!in_array($status,['Active','Sold','Hidden'],true))fail('Invalid status.');q('UPDATE listing SET ListingStatus=? WHERE ListingID=? AND SellerID=?',[$status,$id,$r['SellerID']]);flash('Listing status updated.');go('mylistings');
 case 'message':
  require_user();$r=public_listing($id);$recipient=validint(p('recipient'),1);$body=limittext(p('body'),3000,'message',true);if($recipient===uid())fail('You cannot message yourself.');
  if((int)$r['OwnerID']===uid()){$existing=one('SELECT MessageID FROM site_message WHERE ListingID=? AND ((SenderID=? AND RecipientID=?) OR (SenderID=? AND RecipientID=?)) LIMIT 1',[$id,$recipient,uid(),uid(),$recipient]);if(!$existing)fail('You can reply only to an existing inquiry.');}
  elseif((int)$r['OwnerID']!==$recipient||$r['ListingStatus']!=='Active')fail('This seller is not available for site messaging.');
  if(!one("SELECT AccountID FROM account WHERE AccountID=? AND AccountStatus='Active'",[$recipient]))fail('Recipient unavailable.');
  q('INSERT INTO site_message (ListingID,SenderID,RecipientID,Body) VALUES (?,?,?,?)',[$id,uid(),$recipient,$body]);flash('Message sent.');go('messages');
 default: fail('Unknown action.');
 }
}catch(DomainException $ex){if(db()->inTransaction())db()->rollBack();flash($ex->getMessage());$back=match($action){'login'=>'login','register'=>'register','profile','password'=>'account','seller'=>'sell','save_listing'=>'sell','status'=>'mylistings','message'=>'messages','favorite','unfavorite'=>'favorites',default=>'browse'};go($back,$action==='save_listing'?['id'=>(int)p('id'),'catalog'=>(int)p('catalog')]:[]);}
catch(Throwable $ex){if(db()->inTransaction())db()->rollBack();error_log((string)$ex);flash('Unable to save. Check the database setup and try again.');go();}
