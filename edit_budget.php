<?php
session_start();
require_once "db.php";
 
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$error = "";
 
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
 
$budget_id = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$budget_id || $budget_id <= 0) {
    exit("Invalid budget ID.");
}
 
$sql = "SELECT * FROM budgets
        WHERE budget_id = ?
        AND user_id = ?";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $budget_id,
    $user_id
]);

$budget = $stmt->fetch();
 
if (!$budget) {
    http_response_code(404);
    exit("Budget not found.");
}
 
$sql = "SELECT * FROM categories
        WHERE category_type = 'expense'
        ORDER BY category_name";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$categories = $stmt->fetchAll();
 
if ($_SERVER["REQUEST_METHOD"] == "POST") {
 
    if (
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

    $category_id = filter_input(
        INPUT_POST,
        "category_id",
        FILTER_VALIDATE_INT
    );

    $month = is_string($_POST["budget_month"] ?? null)
        ? $_POST["budget_month"] : "";

    $amount = is_string($_POST["budget_amount"] ?? null)
        ? trim($_POST["budget_amount"]) : "";

    $budget_month = $month . "-01";

    $stmt = $pdo->prepare(
        "SELECT category_id FROM categories
         WHERE category_id = ?
         AND category_type = 'expense'"
    );

    $stmt->execute([$category_id]);
    $valid_category = $stmt->fetch();
 
    if (!$valid_category) {

        $error = "Please select an expense category.";

    } elseif (
        !preg_match(
            '/^[1-9]\d{3}-(0[1-9]|1[0-2])$/',
            $month
        )
    ) {

        $error = "Please select a valid month.";

    } elseif (
        !preg_match('/^\d+(\.\d{1,2})?$/', $amount) ||
        (float)$amount <= 0 ||
        (float)$amount > 99999999.99
    ) {

        $error = "Please enter a valid budget amount.";

    } else {
 
        $sql = "SELECT budget_id FROM budgets
                WHERE user_id = ?
                AND category_id = ?
                AND budget_month = ?
                AND budget_id != ?";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $user_id,
            $category_id,
            $budget_month,
            $budget_id
        ]);

        if ($stmt->fetch()) {

            $error = "A budget already exists for this category and month.";

        } else {
 
            $sql = "UPDATE budgets
                    SET category_id = ?,
                        budget_month = ?,
                        budget_amount = ?
                    WHERE budget_id = ?
                    AND user_id = ?";

            $stmt = $pdo->prepare($sql);

            try {

                $stmt->execute([
                    $category_id,
                    $budget_month,
                    $amount,
                    $budget_id,
                    $user_id
                ]);

                header("Location: budgets.php?updated=1");
                exit;

            } catch (PDOException $e) {

                if (($e->errorInfo[1] ?? 0) == 1062) {
                    $error = "This budget already exists.";
                } else {
                    throw $e;
                }
            }
        }
    }
 
    $budget["category_id"] = $category_id;
    $budget["budget_month"] = $budget_month;
    $budget["budget_amount"] = $amount;
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Budget - SmartBudget</title>

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="modern.css">
</head>

<body class="dashboard-body modern-body">

<?php require __DIR__ . "/sidebar.php"; ?>

<main class="modern-main">

    <div class="dashboard-container">

        <div class="modern-topbar">
            <div>
                <h1>Edit Budget</h1>
                <p>Manage your monthly spending limit.</p>
            </div>
        </div>

        <div class="modern-form-panel edit-budget-panel">

            <div class="modern-form-heading">
                <h2>Update Budget</h2>
                <p>Change your existing budget details below.</p>
            </div>

            <?php if ($error != ""): ?>

                <p class="error">
                    <?php echo htmlspecialchars($error); ?>
                </p>

            <?php endif; ?>

            <form method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?php echo htmlspecialchars(
                           $_SESSION["csrf_token"]
                       ); ?>">

                <div class="modern-field">

                    <label for="category_id">
                        Expense Category
                    </label>

                    <select name="category_id"
                            id="category_id"
                            required>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?php
                                    echo (int)$category["category_id"];
                                ?>"

                                <?php
                                if (
                                    $category["category_id"] ==
                                    $budget["category_id"]
                                ) {
                                    echo "selected";
                                }
                                ?>
                            >

                                <?php echo htmlspecialchars(
                                    $category["category_name"]
                                ); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="modern-field">

                    <label for="budget_month">
                        Budget Month
                    </label>

                    <input type="month"
                           name="budget_month"
                           id="budget_month"
                           value="<?php echo htmlspecialchars(
                               substr($budget["budget_month"], 0, 7)
                           ); ?>"
                           required>

                </div>

                <div class="modern-field">

                    <label for="budget_amount">
                        Budget Amount ($)
                    </label>

                    <input type="number"
                           name="budget_amount"
                           id="budget_amount"
                           min="0.01"
                           max="99999999.99"
                           step="0.01"
                           value="<?php echo htmlspecialchars(
                               (string)$budget["budget_amount"]
                           ); ?>"
                           required>

                </div>

                <div class="edit-budget-actions">

                    <a href="budgets.php"
                       class="edit-budget-cancel">
                        Cancel
                    </a>

                    <button type="submit"
                            class="edit-budget-save">
                        Update Budget
                    </button>

                </div>

            </form>

        </div>

        <div class="edit-budget-note">

            <h3>About your budget</h3>

            <p>
                Updating your budget changes your monthly
                spending limit. Your existing transactions
                will not be affected.
            </p>

        </div>

    </div>

</main>

</body>
</html>
