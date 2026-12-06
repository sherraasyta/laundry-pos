<?php
require 'includes/auth.php';
redirect(is_login() ? 'dashboard.php' : 'login.php');
