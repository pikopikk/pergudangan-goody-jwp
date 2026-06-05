<?php
require_once 'config.php';
if (isLoggedIn()) {
    header("Location: /pergudangan-goody-jwp/pages/dashboard.php");
} else {
    header("Location: /pergudangan-goody-jwp/auth/login.php");
}
exit();
?>
