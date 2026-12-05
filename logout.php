<?php
// Mematikan session dan mengarahkan kembali ke halaman login.
session_start();
$_SESSION = [];
session_destroy();
header('Location: login.php');
exit;
