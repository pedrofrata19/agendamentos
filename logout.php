<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

logout_usuario();
redirecionar('login.php?saiu=1');
