<?php
require_once dirname(__DIR__).'/src/app/Support/Frontend.php';
$failed=0;$count=0;
function ck($ok,$name){global $failed,$count;$count++;echo ($ok?'PASS: ':'FAIL: ').$name.PHP_EOL;if(!$ok)$failed++;}
ck(bl_ui_image_candidates('uploads/logos/logo.png','logo')===['uploads/logos/logo.png'],'legacy logo path');
ck(bl_ui_image_candidates('../uploads/logos/logo.png','logo')===['uploads/logos/logo.png'],'prefixed legacy logo');
ck(bl_ui_image_candidates('upload/img_123.456.jpg','slide')===['src/pages/upload/img_123.456.jpg','uploads/img_123.456.jpg','upload/img_123.456.jpg'],'legacy slideshow path');
ck(bl_ui_image_candidates('uploads/img_123.jpg','profile')===['uploads/img_123.jpg'],'legacy profile path');
ck(bl_ui_image_candidates('../../uploads/branding/'.str_repeat('a',48).'.png','logo')===['uploads/branding/'.str_repeat('a',48).'.png'],'new branding path');
ck(bl_ui_image_candidates('../images/profile.webp','profile')===['src/images/profile.webp'],'static profile path');
foreach(['../../../config/local.php','https://evil.test/a.png','//evil.test/a.png','uploads/student_uploads/secret.png','uploads/branding/evil.php','uploads/../logo.png','uploads/a%2f.png','uploads\\a.png'] as $v)ck(bl_ui_image_candidates($v,'slide')===[],'reject unsafe image path');
ck(bl_ui_brand_url('slide',7)==='branding_image.php?kind=slide&amp;id=7','slide route');
ck(bl_ui_brand_url('logo')==='branding_image.php?kind=logo','logo route');
ck(bl_ui_profile_url()==='profile_image.php','own profile route');
$root=sys_get_temp_dir().'/bl-ui-'.bin2hex(random_bytes(10));mkdir($root);mkdir($root.'/uploads');mkdir($root.'/upload');
file_put_contents($root.'/uploads/test.png','fixture');
ck(bl_ui_resolve('upload/test.png','slide',$root)!==null,'resolve legacy alternate directory');
file_put_contents($root.'/upload/test.png','fixture');
ck(bl_ui_resolve('upload/test.png','slide',$root)===null,'ambiguous legacy file rejected');
unlink($root.'/uploads/test.png');unlink($root.'/upload/test.png');rmdir($root.'/uploads');rmdir($root.'/upload');rmdir($root);
foreach(['bluelearn_logo_001.png','welcome_image.png','profile.webp','student_image_2.jpg'] as $name)ck(bl_ui_file(bl_ui_root(),'src/images/'.$name)!==null,'packaged asset '.$name);
echo "COMPLETE: $count frontend assertions; $failed failures\n";exit($failed?1:0);
