<?php
session_start();
require_once "db.php";

// Check if user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Only allow POST requests
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: budgets.php");
    exit;
}

// Check security token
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

// Get user ID and budget ID
$user_id = $_SESSION["user_id"];

$budget_id = filter_input(
    INPUT_POST,
    "budget_id",
    FILTER_VALIDATE_INT
);

// Check if budget ID is valid
if (!$budget_id || $budget_id <= 0) {
    exit("Invalid budget ID.");
}

// Delete budget belonging to this user
$sql = "DELETE FROM budgets
        WHERE budget_id = ?
        AND user_id = ?";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $budget_id,
    $user_id
]);

// Check if deletion was successful
if ($stmt->rowCount() > 0) {

    header("Location: budgets.php?deleted=1");
    exit;
}

// Budget does not exist or belongs to another user
http_response_code(404);
exit("Budget not found.");
