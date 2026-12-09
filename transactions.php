<?php
session_start();
require_once "db.php";

// Check if user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

// Create security token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Get user's transactions
$sql = "SELECT
            t.transaction_id,
            t.amount,
            t.description,
            t.transaction_date,
            c.category_name,
            c.category_type
        FROM transactions t
        INNER JOIN categories c
            ON t.category_id = c.category_id
        WHERE t.user_id = ?
        ORDER BY t.transaction_date DESC,
                 t.transaction_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);

$transactions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Transaction History - SmartBudget</title>

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="modern.css">
</head>

<body class="modern-body">

<?php require __DIR__ . "/sidebar.php"; ?>

<main class="modern-main">

<div class="modern-topbar">
    <div>
        <p class="modern-breadcrumb">
            SmartBudget / Transactions
        </p>

        <h1 class="modern-page-title">
            Transaction History
        </h1>

        <p class="modern-page-description">
            View and manage your income and expenses.
        </p>
    </div>
</div>

<div class="container history-container">

    <h1>SmartBudget</h1>

    <h2>Transaction History</h2>

    <p>View and manage your income and expenses.</p>

    <?php if (isset($_GET["updated"])): ?>

        <p class="success">
            Transaction updated successfully!
        </p>

    <?php endif; ?>

    <?php if (isset($_GET["deleted"])): ?>

        <p class="success">
            Transaction deleted successfully!
        </p>

    <?php endif; ?>

    <?php if (count($transactions) == 0): ?>

        <p>You have no transactions yet.</p>

    <?php else: ?>

        <div class="table-wrapper">

            <table class="transaction-table">

                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Amount</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($transactions as $transaction): ?>

                    <tr>

                        <td>
                            <?php echo htmlspecialchars(
                                $transaction["transaction_date"]
                            ); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars(
                                ucfirst($transaction["category_type"])
                            ); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars(
                                $transaction["category_name"]
                            ); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars(
                                $transaction["description"] ?? ""
                            ); ?>
                        </td>

                        <td class="<?php
                            echo $transaction["category_type"] == "income"
                                ? "income-amount"
                                : "expense-amount";
                        ?>">

                            <?php
                            echo $transaction["category_type"] == "income"
                                ? "+" : "-";

                            echo "$" . number_format(
                                (float)$transaction["amount"], 2
                            );
                            ?>

                        </td>

                        <td>

                            <!-- Edit button -->

                            <a class="edit-btn"
                               href="edit_transaction.php?id=<?php
                                   echo (int)$transaction["transaction_id"];
                               ?>">
                                Edit
                            </a>

                            <!-- Delete button -->

                            <button
                                type="button"
                                class="delete-btn"
                                onclick="openDeleteModal(
                                    <?php echo (int)$transaction["transaction_id"]; ?>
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

    <p>
        <a href="add_transaction.php">
            Add New Transaction
        </a>
    </p>

    <p>
        <a href="dashboard.php">
            Back to Dashboard
        </a>
    </p>

</div>


<!-- Custom Delete Confirmation -->

<dialog id="deleteModal"
        class="delete-modal"
        aria-labelledby="deleteTitle"
        aria-describedby="deleteDescription">

    <div class="delete-icon">!</div>

    <h2 id="deleteTitle">
        Delete Transaction?
    </h2>

    <p id="deleteDescription">
        Are you sure you want to delete this transaction?
        This action cannot be undone.
    </p>

    <form action="delete_transaction.php" method="POST">

        <input type="hidden"
               name="transaction_id"
               id="deleteTransactionId">

        <input type="hidden"
               name="csrf_token"
               value="<?php echo htmlspecialchars(
                   $_SESSION["csrf_token"]
               ); ?>">

        <div class="modal-buttons">

            <button type="button"
                    class="cancel-btn"
                    onclick="closeDeleteModal()"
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


<!-- JavaScript for the confirmation window -->

<script>

    const deleteModal =
        document.getElementById("deleteModal");

    function openDeleteModal(transactionId) {

        document.getElementById(
            "deleteTransactionId"
        ).value = transactionId;

        deleteModal.showModal();
    }

    function closeDeleteModal() {

        deleteModal.close();
    }

</script>
</main>
</body>
</html>
