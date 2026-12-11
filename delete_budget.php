<?php
session_start();
require_once "db.php";
 
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}
 
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: budgets.php");
    exit;
}
 
if (
    empty($_SESSION["csrf_token"]) ||
    !isset($_POST["csrf_token"]) ||
    !is_string($_POST["csrf_token"]) ||
    !hash_equals(
        $_SESSION["csrf_token"],
        $_POST["csrf_token"]
    )
) {
    http_response_code(403);
    exit("Invalid request.");
}
 
$user_id = $_SESSION["user_id"];

$budget_id = filter_input(
    INPUT_POST,
    "budget_id",
    FILTER_VALIDATE_INT
);
 
if (!$budget_id || $budget_id <= 0) {
    exit("Invalid budget ID.");
}
 
$sql = "DELETE FROM budgets
        WHERE budget_id = ?
        AND user_id = ?";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $budget_id,
    $user_id
]);
 
if ($stmt->rowCount() > 0) {

    header("Location: budgets.php?deleted=1");
    exit;
}
  
http_response_code(404);
exit("Budget not found.");
