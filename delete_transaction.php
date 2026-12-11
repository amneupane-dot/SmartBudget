<?php
session_start();
require_once "db.php";
 
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}
 
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: transactions.php");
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

$transaction_id = filter_input(
    INPUT_POST,
    "transaction_id",
    FILTER_VALIDATE_INT
);
 
if (!$transaction_id || $transaction_id <= 0) {
    exit("Invalid transaction ID.");
}
 
$sql = "DELETE FROM transactions
        WHERE transaction_id = ?
        AND user_id = ?";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $transaction_id,
    $user_id
]);
 
if ($stmt->rowCount() > 0) {
    header("Location: transactions.php?deleted=1");
    exit;
}
 
http_response_code(404);
exit("Transaction not found.");
