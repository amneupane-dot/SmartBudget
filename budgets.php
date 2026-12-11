<?php
session_start();
require_once "db.php";

// Check if user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$error = "";


if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
 
$sql = "SELECT * FROM categories
        WHERE category_type = 'expense'
        ORDER BY category_name";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$categories = $stmt->fetchAll();
 
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Check security token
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
                AND budget_month = ?";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $user_id,
            $category_id,
            $budget_month
        ]);

        if ($stmt->fetch()) {

            $error = "A budget already exists for this category and month.";

        } else {
 
            $sql = "INSERT INTO budgets
                    (user_id, category_id,
                     budget_month, budget_amount)
                    VALUES (?, ?, ?, ?)";

            $stmt = $pdo->prepare($sql);

            try {

                $stmt->execute([
                    $user_id,
                    $category_id,
                    $budget_month,
                    $amount
                ]);

                header("Location: budgets.php?success=1");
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
}
 
$sql = "SELECT
            b.budget_id,
            b.budget_month,
            b.budget_amount,
            c.category_name
        FROM budgets b
        INNER JOIN categories c
            ON b.category_id = c.category_id
        WHERE b.user_id = ?
        ORDER BY b.budget_month DESC,
                 c.category_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);

$budgets = $stmt->fetchAll();
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Monthly Budgets - SmartBudget</title>

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="modern.css">
</head>

<body class="modern-body">

<?php require __DIR__ . "/sidebar.php"; ?>

<main class="modern-main">


    <div class="modern-topbar">
        <div>
            <p class="modern-breadcrumb">
                SmartBudget / Budgets
            </p>

            <h1 class="modern-page-title">
                Monthly Budget Management
            </h1>

            <p class="modern-page-description">
                Set spending limits for your expense categories.
            </p>
        </div>
    </div>


    <div class="modern-form-panel budget-create-panel">

        <div class="modern-form-heading">

            <h2>Create a Budget</h2>

            <p>Choose a category and set your monthly spending limit.</p>

        </div>

        <?php if (isset($_GET["success"])): ?>

            <p class="success">
                Budget created successfully!
            </p>

        <?php endif; ?>

        <?php if (isset($_GET["updated"])): ?>

            <p class="success">
                Budget updated successfully!
            </p>

        <?php endif; ?>

        <?php if (isset($_GET["deleted"])): ?>

            <p class="success">
                Budget deleted successfully!
            </p>

        <?php endif; ?>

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

                    <option value="">
                        Select Category
                    </option>

                    <?php foreach ($categories as $category): ?>

                        <option value="<?php
                            echo (int)$category["category_id"];
                        ?>">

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
                       value="<?php echo date('Y-m'); ?>"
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
                       placeholder="Example: 350.00"
                       required>

            </div>


            <div class="modern-form-actions">

                <a href="dashboard.php"
                   class="modern-cancel-btn">
                    Cancel
                </a>

                <button type="submit"
                        class="modern-save-btn">
                    Save Budget
                </button>

            </div>

        </form>

    </div>


    <div class="budget-list-panel">

        <div class="modern-form-heading">

            <h2>Your Monthly Budgets</h2>

            <p>View, edit or delete your existing budgets.</p>

        </div>

        <?php if (count($budgets) == 0): ?>

            <p>You have not created any budgets yet.</p>

        <?php else: ?>

            <div class="table-wrapper">

                <table class="transaction-table">

                    <thead>

                        <tr>
                            <th>Month</th>
                            <th>Category</th>
                            <th>Budget Amount</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($budgets as $budget): ?>

                        <tr>

                            <td>
                                <?php echo date(
                                    "F Y",
                                    strtotime($budget["budget_month"])
                                ); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars(
                                    $budget["category_name"]
                                ); ?>
                            </td>

                            <td class="budget-amount">

                                $<?php echo number_format(
                                    (float)$budget["budget_amount"],
                                    2
                                ); ?>

                            </td>

                            <td>

                                <a class="edit-btn"
                                   href="edit_budget.php?id=<?php
                                       echo (int)$budget["budget_id"];
                                   ?>">
                                    Edit
                                </a>

                                <button type="button"
                                        class="delete-btn"
                                        onclick="openBudgetDeleteModal(
                                            <?php echo (int)$budget["budget_id"]; ?>
                                        )">
                                    Delete
                                </button>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>
 

    <dialog id="budgetDeleteModal"
            class="delete-modal"
            aria-labelledby="budgetDeleteTitle"
            aria-describedby="budgetDeleteDescription">

        <div class="delete-icon">!</div>

        <h2 id="budgetDeleteTitle">
            Delete Budget?
        </h2>

        <p id="budgetDeleteDescription">
            Are you sure you want to delete this budget?
            This action cannot be undone.
            Your transactions will not be deleted.
        </p>

        <form action="delete_budget.php" method="POST">

            <input type="hidden"
                   name="budget_id"
                   id="deleteBudgetId">

            <input type="hidden"
                   name="csrf_token"
                   value="<?php echo htmlspecialchars(
                       $_SESSION["csrf_token"]
                   ); ?>">

            <div class="modal-buttons">

                <button type="button"
                        class="cancel-btn"
                        onclick="closeBudgetDeleteModal()"
                        autofocus>
                    Cancel
                </button>

                <button type="submit"
                        class="confirm-delete-btn">
                    Yes, Delete
                </button>

            </div>

        </form>

    </dialog>

    <script>

        const budgetDeleteModal =
            document.getElementById("budgetDeleteModal");

        function openBudgetDeleteModal(budgetId) {

            document.getElementById(
                "deleteBudgetId"
            ).value = budgetId;

            budgetDeleteModal.showModal();
        }

        function closeBudgetDeleteModal() {

            budgetDeleteModal.close();
        }

    </script>

</main>

</body>
</html>
