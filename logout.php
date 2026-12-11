
<?php
session_start();
 
$_SESSION = [];
 
$params = session_get_cookie_params();
 
if (ini_get("session.use_cookies")) {
    setcookie(
        session_name(),
        "",
        time() - 3600,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}
 
session_destroy();
 
header("Location: login.php");
exit;
