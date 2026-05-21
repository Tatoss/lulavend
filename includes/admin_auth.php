<?php require_once __DIR__.'/functions.php'; if(!isLoggedIn()) redirect('../login.php'); if(!isAdmin()){http_response_code(403);die('Access denied. Admin users only.');} ?>
