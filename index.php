<?php
require_once __DIR__.'/includes/auth.php';
header('Location: '.(user() ? dashboard_url(user()['role']) : BASE_URL.'/auth/login.php'));
