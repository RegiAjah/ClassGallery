<?php
require_once __DIR__ . '/includes/auth.php';
wajib_post();          // logout lewat POST + CSRF
logout_user();
redirect('login.php?logout=1');
