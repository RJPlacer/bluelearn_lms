<?php
// Read theme through the configured database connection, never a second hardcoded root login.
require_once __DIR__.'/backend_security.php';
if(!isset($conn)||!($conn instanceof mysqli)){require __DIR__.'/connection.php';}
else{try{$bl_theme_thread=$conn->thread_id;}catch(Throwable $e){require __DIR__.'/connection.php';}}
$bl_theme=$conn->query("SELECT * FROM bgcolor WHERE type='normal' LIMIT 1")->fetch_assoc()??[];
$bl_theme_defaults=['heading'=>'#ffffff','content'=>'#ffffff','footer'=>'#ffffff','sidenav'=>'#01377D','article'=>'#ffffff','labels'=>'#000000','subtitle'=>'#000000','text'=>'#000000','input'=>'#ffffff','body'=>'#ffffff','title'=>'#000000','img_border'=>'#cccccc','input_txt'=>'#000000','file_txt'=>'#000000','submit_txt'=>'#ffffff','filebtn'=>'#ffffff','submitbtn'=>'#01377D','header_bshadow'=>'#cccccc'];
foreach($bl_theme_defaults as $bl_theme_key=>$bl_theme_default){$bl_theme_value=bl_backend_color($bl_theme[$bl_theme_key]??null,$bl_theme_default);$bl_theme_var=$bl_theme_key==='header_bshadow'?'bshadow':($bl_theme_key==='submitbtn'?'submittxt':$bl_theme_key);$$bl_theme_var=$bl_theme_value;}
unset($bl_theme,$bl_theme_defaults,$bl_theme_key,$bl_theme_default,$bl_theme_value,$bl_theme_var,$bl_theme_thread);
