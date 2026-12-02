<?php
declare(strict_types=1);
ini_set('display_errors','0');
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
session_start();
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Content-Security-Policy: default-src \'self\'; img-src \'self\' data:; style-src \'self\'; script-src \'self\'; frame-ancestors \'none\'; form-action \'self\'; base-uri \'self\'');
header('Cache-Control: no-store');
function e($v):string{return htmlspecialchars((string)($v??''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function g($k,$default=''):string {return is_scalar($_GET[$k]??null)?trim((string)$_GET[$k]):$default;}
function p($k,$default=''):string {return is_scalar($_POST[$k]??null)?trim((string)$_POST[$k]):$default;}
function rawp($k):string{return is_string($_POST[$k]??null)?$_POST[$k]:'';}
function url($page='browse',$args=[]):string{return 'index.php?'.http_build_query(['page'=>$page]+$args);}
function go($page='browse',$args=[]):never{header('Location: '.url($page,$args),true,303);exit;}
function flash($msg):void{$_SESSION['flash']=$msg;}
function csrf():string{return $_SESSION['csrf']??=bin2hex(random_bytes(32));}
function token():string{return '<input type="hidden" name="csrf" value="'.e(csrf()).'">';}
function db():PDO{static $db;if(!$db){$c=require __DIR__.'/config.php';$db=new PDO('mysql:host='.$c['host'].';port='.$c['port'].';dbname='.$c['database'].';charset=utf8mb4',$c['username'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);}return $db;}
function q($sql,$args=[]):PDOStatement{$s=db()->prepare($sql);$s->execute($args);return $s;}
function one($sql,$args=[]):?array{return q($sql,$args)->fetch()?:null;}
function all($sql,$args=[]):array{return q($sql,$args)->fetchAll();}
function uid():int{return (int)($_SESSION['uid']??0);}
function me():?array{static $loaded=false,$u;if(!$loaded){$loaded=true;$u=uid()?one("SELECT AccountID,Username,Email,Role FROM account WHERE AccountID=? AND AccountStatus='Active'",[uid()]):null;if(!$u)unset($_SESSION['uid']);}return $u;}
function require_user():array{if(!$u=me()){flash('Please sign in first.');go('login');}return $u;}
function fail($msg):never{throw new DomainException($msg);}
function validint($value,$min=0,$max=2147483647):int{$v=filter_var($value,FILTER_VALIDATE_INT);if($v===false||$v<$min||$v>$max)fail('Enter a valid number.');return $v;}
function limittext($v,$max,$label,$required=false):string{if(($required&&$v==='')||(function_exists('mb_strlen')?mb_strlen($v,'UTF-8'):strlen($v))>$max)fail("Check $label (maximum $max characters).");return $v;}
function money($v):string{return $v===null?'Price not provided':'$'.number_format((float)$v,((float)$v===(float)(int)$v)?0:2);}
function miles($v):string{return $v===null?'Mileage unknown':number_format((int)$v).' mi';}
function carname($r):string{return $r['Year'].' '.$r['ManufacturerName'].' '.$r['ModelName'];}
const CAR_PLACEHOLDER='assets/sedan-161d25b26b91/car-placeholder.png';
function has_photo($r):bool{return !empty($r['PhotoListingID']);}
function car_image($r):string{return has_photo($r)?'photo.php?id='.(int)$r['ListingID']:CAR_PLACEHOLDER;}
function car_image_alt($r):string{return has_photo($r)?'Seller-uploaded photo of '.carname($r):'Generic vehicle illustration, not listing photo';}
function listing_photo_upload():?array{
 $f=$_FILES['photo']??null;
 if(!$f||($f['error']??null)===UPLOAD_ERR_NO_FILE)return null;
 if(($f['error']??null)!==UPLOAD_ERR_OK||!is_string($f['tmp_name']??null)||!is_uploaded_file($f['tmp_name']))fail('Photo upload failed. Choose an image no larger than 2 MB.');
 $size=filesize($f['tmp_name']);if(!$size||$size>2*1024*1024)fail('Photo must be no larger than 2 MB.');
 $info=@getimagesize($f['tmp_name']);$mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
 if(!$info||!in_array($mime,['image/jpeg','image/png','image/webp'],true)||$mime!==($info['mime']??null)||$info[0]<1||$info[1]<1||$info[0]>6000||$info[1]>6000||$info[0]*$info[1]>24000000)fail('Choose a valid JPEG, PNG or WebP photo (maximum 6000 pixels per side and 24 megapixels).');
 $data=file_get_contents($f['tmp_name']);if($data===false)fail('Unable to read the uploaded photo.');return [$mime,$data];
}
function statuslabel($v):string{return $v===null||$v===''?'Imported · availability unverified':$v;}
const CAR_FROM=' FROM listing l JOIN vehicle v ON v.VehicleID=l.VehicleID JOIN vehiclemodelyear y ON y.VehicleModelYearID=v.VehicleModelYearID JOIN model m ON m.ModelID=y.ModelID JOIN manufacturer a ON a.ManufacturerID=m.ManufacturerID JOIN seller s ON s.SellerID=l.SellerID LEFT JOIN site_listing_extra x ON x.ListingID=l.ListingID LEFT JOIN site_listing_photo ph ON ph.ListingID=l.ListingID ';
const CAR_SELECT='SELECT l.*,v.Mileage,v.EngineDescription,v.Transmission,v.Drivetrain,v.ExteriorColor,v.InteriorColor,v.AccidentOrDamageReported,v.OneOwner,v.FuelCategory,v.VehicleModelYearID,v.EPAVehicleID,y.Year,y.DriverRating,y.DriverReviewsNum,m.ModelName,a.ManufacturerName,s.SellerName,s.AccountID AS OwnerID,s.Email AS SellerEmail,s.PhoneNumber,s.SellerRating,x.Location,x.Description,ph.ListingID AS PhotoListingID ';
const PUBLIC_STATUS="(l.ListingStatus IS NULL OR l.ListingStatus='' OR l.ListingStatus='Active')";
function listing($id):?array{return one(CAR_SELECT.CAR_FROM.' WHERE l.ListingID=?',[$id]);}
function owner_listing($id):array{$r=listing($id);if(!$r||!uid()||(int)$r['OwnerID']!==uid())fail('Listing not found or not yours.');return $r;}
function public_listing($id):array{$r=listing($id);if(!$r||(!in_array($r['ListingStatus'],[null,'','Active'],true)&&(!uid()||(int)$r['OwnerID']!==uid())))fail('Listing not available.');return $r;}
function field($name,$label,$value='',$type='text',$attrs=''):void{echo '<label>'.e($label).'<input name="'.e($name).'" type="'.e($type).'" value="'.e($value).'" '.$attrs.'></label>';}
function selectfield($name,$label,$options,$value='',$empty='Any'):void{echo '<label>'.e($label).'<select name="'.e($name).'"><option value="">'.e($empty).'</option>';foreach($options as $k=>$v){echo '<option value="'.e($k).'"'.((string)$k===(string)$value?' selected':'').'>'.e($v).'</option>';}echo '</select></label>';}
function hidden($name,$value):string{return '<input type="hidden" name="'.e($name).'" value="'.e($value).'">';}
function postform($action,$id=null,$multipart=false):string{return '<form method="post" action="index.php"'.($multipart?' enctype="multipart/form-data"':'').'>'.token().hidden('action',$action).($id===null?'':hidden('id',$id));}
function options($rows,$key,$label):array{return array_column($rows,$label,$key);}
function card($r):void{?><article class="car"><a class="car-art" href="<?=e(url('detail',['id'=>$r['ListingID']]))?>" aria-label="View <?=e(carname($r))?>"><img src="<?=e(car_image($r))?>" alt="<?=e(car_image_alt($r))?>" data-listing-photo loading="lazy"><span><?=e(statuslabel($r['ListingStatus']))?></span></a><div class="car-body"><p class="eyebrow"><?=e($r['ManufacturerName'])?> · <?=e($r['FuelCategory']?:'Fuel unknown')?></p><h3><a href="<?=e(url('detail',['id'=>$r['ListingID']]))?>"><?=e(carname($r))?></a></h3><div class="price"><?=e(money($r['Price']))?></div><div class="specs"><span><?=e(miles($r['Mileage']))?></span><span><?=e($r['Transmission']?:'Transmission unknown')?></span></div><p class="muted"><?=e($r['SellerName']?:'Seller not specified')?><?= $r['Location']?' · '.e($r['Location']):''?></p><a class="button secondary" href="<?=e(url('detail',['id'=>$r['ListingID']]))?>">View details →</a></div></article><?php }
