<?php

session_start();
require_once "db.php";

date_default_timezone_set("America/Toronto");

// Only logged-in users can access this page
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

$message = "";
$error = "";

// Default form values
$category_id = "";
$amount = "";
$description = "";
$date = date("Y-m-d");

// Get the selected transaction type
$selected_type = $_GET["type"] ?? "expense";

// Only allow income or expense
if ($selected_type != "income" && $selected_type != "expense") {
    $selected_type = "expense";
}

// Create security token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}


// ===================================
// Save Transaction
// ===================================

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $type = $_POST["type"] ?? "";
    $category_id = $_POST["category_id"] ?? "";
    $amount = trim($_POST["amount"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $date = $_POST["transaction_date"] ?? "";

    // Keep the selected type after an error
    if ($type == "income" || $type == "expense") {
        $selected_type = $type;
    }

    // Check security token
    if (!hash_equals(
        $_SESSION["csrf_token"],
        $_POST["csrf_token"] ?? ""
    )) {

        $error = "Invalid request. Please try again.";

    } elseif (
        ($type != "income" && $type != "expense") ||
        $category_id == "" ||
        $amount == "" ||
        $date == ""
    ) {

        $error = "Please fill in all required fields.";

    } elseif (
        !is_numeric($amount) ||
        !is_finite((float)$amount) ||
        (float)$amount <= 0 ||
        (float)$amount > 99999999.99 ||
        !preg_match('/^\d+(\.\d{1,2})?$/', $amount)
    ) {

        $error = "Enter a valid positive amount with up to 2 decimal places.";

    } elseif (strlen($description) > 255) {

        $error = "Description must not exceed 255 characters.";

    } else {

        // Validate the date
        $date_object = DateTime::createFromFormat(
            "!Y-m-d",
            $date
        );

        if (
            !$date_object ||
            $date_object->format("Y-m-d") != $date
        ) {

            $error = "Please enter a valid date.";

        } else {

            // Check that the category matches the type
            $sql = "SELECT category_id FROM categories
                    WHERE category_id = ?
                    AND category_type = ?";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $category_id,
                $type
            ]);

            $valid_category = $stmt->fetch();

            if (!$valid_category) {

                $error = "Please select a valid category.";

            } else {

                // Insert transaction into MySQL
                $sql = "INSERT INTO transactions
                        (user_id, category_id, amount,
                         description, transaction_date)
                        VALUES (?, ?, ?, ?, ?)";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    $user_id,
                    $category_id,
                    $amount,
                    $description,
                    $date
                ]);

                // Prevent duplicate submission
                header(
                    "Location: add_transaction.php?success=1&type="
                    . $selected_type
                );

                exit;
            }
        }
    }
}


// ===================================
// Get Categories
// ===================================

$sql = "SELECT * FROM categories
        WHERE category_type = ?
        ORDER BY category_name";

$stmt = $pdo->prepare($sql);

$stmt->execute([$selected_type]);

$categories = $stmt->fetchAll();


// Success message
if (isset($_GET["success"]) && $_GET["success"] == "1") {

    $message = "Transaction added successfully!";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Add Transaction - SmartBudget</title>

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="modern.css">

</head>

<body class="modern-body">

    <!-- Sidebar -->

    <?php require __DIR__ . "/sidebar.php"; ?>


    <!-- Main Content -->

    <main class="modern-main">

        <div class="dashboard-container">


            <!-- Page Header -->

            <div class="modern-topbar">

                <div>

                    <p class="modern-breadcrumb">
                        SmartBudget / Add Transaction
                    </p>

                    <h1 class="modern-page-title">
                        Add Transaction
                    </h1>

                    <p class="modern-page-description">
                        Record your income and daily expenses.
                    </p>

                </div>

                <div class="modern-date">

                    <?php echo date("F j, Y"); ?>

                </div>

            </div>


            <!-- Transaction Form -->

            <section class="modern-form-panel">

                <div class="modern-form-heading">

                    <h2>Transaction Details</h2>

                    <p>
                        Enter the information for your new transaction.
                    </p>

                </div>


                <!-- Success Message -->

                <?php if ($message != ""): ?>

                    <div class="modern-success" role="status">

                        <?php echo htmlspecialchars($message); ?>

                    </div>

                <?php endif; ?>


                <!-- Error Message -->

                <?php if ($error != ""): ?>

                    <div class="modern-error" role="alert">

                        <?php echo htmlspecialchars($error); ?>

                    </div>

                <?php endif; ?>


                <!-- Transaction Type Buttons -->

                <label class="modern-field-label">
                    Transaction Type
                </label>

                <div class="transaction-type-selector">

                    <a href="add_transaction.php?type=income"

                       class="type-option type-income <?php
                           echo $selected_type == "income"
                               ? "type-active" : "";
                       ?>">

                        <span class="type-symbol">+</span>

                        <div>

                            <strong>Income</strong>

                            <small>Money coming in</small>

                        </div>

                    </a>


                    <a href="add_transaction.php?type=expense"

                       class="type-option type-expense <?php
                           echo $selected_type == "expense"
                               ? "type-active" : "";
                       ?>">

                        <span class="type-symbol">−</span>

                        <div>

                            <strong>Expense</strong>

                            <small>Money going out</small>

                        </div>

                    </a>

                </div>


                <!-- Form -->

                <form method="POST" class="modern-form">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?php echo htmlspecialchars(
                               $_SESSION["csrf_token"]
                           ); ?>">

                    <input type="hidden"
                           name="type"
                           value="<?php echo htmlspecialchars(
                               $selected_type
                           ); ?>">


                    <div class="modern-form-grid">


                        <!-- Category -->

                        <div class="modern-field">

                            <label for="category_id">
                                Category
                            </label>

                            <select name="category_id"
                                    id="category_id"
                                    required>

                                <option value="">
                                    Select Category
                                </option>

                                <?php foreach ($categories as $category): ?>

                                    <option

                                        value="<?php echo
                                            (int)$category["category_id"];
                                        ?>"

                                        <?php echo
                                            $category_id == $category["category_id"]
                                            ? "selected" : "";
                                        ?>
                                    >

                                        <?php echo htmlspecialchars(
                                            $category["category_name"]
                                        ); ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- Amount -->

                        <div class="modern-field">

                            <label for="amount">
                                Amount ($)
                            </label>

                            <input
                                type="number"
                                name="amount"
                                id="amount"
                                min="0.01"
                                max="99999999.99"
                                step="0.01"
                                placeholder="Example: 50.00"
                                value="<?php echo htmlspecialchars(
                                    $amount
                                ); ?>"
                                required
                            >

                        </div>


                        <!-- Date -->

                        <div class="modern-field full-width">

                            <label for="transaction_date">
                                Transaction Date
                            </label>

                            <input
                                type="date"
                                name="transaction_date"
                                id="transaction_date"
                                value="<?php echo htmlspecialchars(
                                    $date
                                ); ?>"
                                required
                            >

                        </div>


                        <!-- Description -->

                        <div class="modern-field full-width">

                            <label for="description">

                                Description

                                <span class="optional-label">
                                    (Optional)
                                </span>

                            </label>

                            <input
                                type="text"
                                name="description"
                                id="description"
                                maxlength="255"
                                placeholder="Example: Groceries"
                                value="<?php echo htmlspecialchars(
                                    $description
                                ); ?>"
                            >

                        </div>

                    </div>


                    <!-- Form Buttons -->

                    <div class="modern-form-actions">

                        <a href="dashboard.php"
                           class="modern-secondary-btn">

                            Cancel

                        </a>

                        <button type="submit"
                                class="modern-primary-btn">

                            Save Transaction

                        </button>

                    </div>

                </form>

            </section>


            <!-- Information Panel -->

            <div class="modern-info-panel">

                <h3>Keep track of your finances</h3>

                <p>
                    Recording your transactions regularly helps
                    SmartBudget calculate your monthly spending,
                    monitor your budgets and identify unusual
                    spending patterns.
                </p>

                <a href="transactions.php">
                    View Transaction History
                </a>

            </div>


            <!-- Footer -->

            <footer class="dashboard-footer">

                <p>
                    SmartBudget | Personal Expense and Budget Tracker
                </p>

            </footer>

        </div>

    </main>

</body>

  </html>