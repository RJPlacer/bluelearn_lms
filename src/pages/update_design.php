<?php
require_once __DIR__.'/admin_security.php';bl_auth_session();require __DIR__.'/connection.php';$admin=bl_admin_guard($conn);bl_admin_post();
$keys=['header_bg','left_menu_bg','right_menu_bg','body_bg','title_color','font_color','right_font_color'];
$values=[];foreach($keys as $key)$values[]=bl_admin_color($_POST[$key]??null);
try{$st=$conn->prepare('UPDATE system_design SET header_bg=?,left_menu_bg=?,right_menu_bg=?,body_bg=?,title_color=?,font_color=?,right_font_color=? WHERE id=2');$st->bind_param('sssssss',...$values);$st->execute();$st->close();bl_admin_log((int)$admin['id'],'design_update');bl_admin_notice('Design saved.');}catch(Throwable $e){bl_admin_abort(503,'Design update unavailable.');}
