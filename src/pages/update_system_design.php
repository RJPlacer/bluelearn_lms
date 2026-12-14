<?php
require_once __DIR__.'/admin_security.php';bl_auth_session();require __DIR__.'/connection.php';$admin=bl_admin_guard($conn);bl_admin_post();
try{$conn->begin_transaction();$conn->query("UPDATE system_design SET header_bg='#ffffff',left_menu_bg='#01377D',right_menu_bg='#ffffff',body_bg='#ffffff',title_color='#000000',font_color='#ffffff',right_font_color='#000000' WHERE id=2");$conn->commit();bl_admin_log((int)$admin['id'],'design_reset');bl_admin_notice('Original design restored.');}catch(Throwable $e){$conn->rollback();bl_admin_abort(503,'Design reset unavailable.');}
