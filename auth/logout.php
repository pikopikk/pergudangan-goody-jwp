<?php
require_once '../config.php';
session_destroy();
header("Location: /pergudangan-goody-jwp/auth/login.php");
exit();
?>
