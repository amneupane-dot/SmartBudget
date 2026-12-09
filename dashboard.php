
<?php

session_start();
require_once "db.php";

date_default_timezone_set("America/Toronto");

// Check if the user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Get logged-in user information
$user_id = $_SESSION["user_id"];
$full_name = $_SESSION["full_name"] ?? "User";


// ===================================
// 1. Selected Month
// ===================================

$selected_month = $_GET["month"] ?? date("Y-m");

// Validate selected month
if (
    !is_string($selected_month) ||
    !preg_match('/^[1-9]\d{3}-(0[1-9]|1[0-2])$/', $selected_month) ||
    $selected_month > "9999-11"
) {
    $selected_month = date("Y-m");
}

// Start and end dates
$start_date = $selected_month . "-01";

$end_date = date(
    "Y-m-d",
    strtotime($start_date . " +1 month")
);

$month_name = date(
    "F Y",
    strtotime($start_date)
);


// ===================================
// 2. Calculate Income and Expenses
// ===================================

$sql = "SELECT

            COALESCE(SUM(
                CASE
                    WHEN c.category_type = 'income'
                    THEN t.amount
                    ELSE 0
                END
            ), 0) AS total_income,

            COALESCE(SUM(
                CASE
                    WHEN c.category_type = 'expense'
                    THEN t.amount
                    ELSE 0
                END
            ), 0) AS total_expenses

        FROM transactions t

        INNER JOIN categories c
            ON t.category_id = c.category_id

        WHERE t.user_id = ?
        AND t.transaction_date >= ?
        AND t.transaction_date < ?";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $user_id,
    $start_date,
    $end_date
]);

$summary = $stmt->fetch();

$total_income = (float) $summary["total_income"];
$total_expenses = (float) $summary["total_expenses"];


// ===================================
// 3. Calculate Remaining Balance
// ===================================

$balance = round(
    $total_income - $total_expenses,
    2
);


// ===================================
// 4. Calculate Monthly Budget
// ===================================

$sql = "SELECT
            COALESCE(SUM(budget_amount), 0)
            AS total_budget

        FROM budgets

        WHERE user_id = ?
        AND budget_month = ?";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $user_id,
    $start_date
]);

$budget_summary = $stmt->fetch();

$total_budget = (float) $budget_summary["total_budget"];


// ===================================
// 5. Calculate Budget Usage
// ===================================

$remaining_budget = round(
    $total_budget - $total_expenses,
    2
);

$budget_percentage = 0;

if ($total_budget > 0) {

    $budget_percentage =
        ($total_expenses / $total_budget) * 100;
}

// Keep progress bar between 0 and 100
$progress_width = min(
    100,
    max(0, $budget_percentage)
);

// Determine progress bar color
if ($remaining_budget < 0) {

    $progress_class = "progress-danger";

} elseif ($budget_percentage >= 80) {

    $progress_class = "progress-warning";

} else {

    $progress_class = "progress-normal";
}


// ===================================
// 6. Get Recent Transactions
// ===================================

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
        AND t.transaction_date >= ?
        AND t.transaction_date < ?

        ORDER BY t.transaction_date DESC,
                 t.transaction_id DESC

        LIMIT 5";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $user_id,
    $start_date,
    $end_date
]);

$recent_transactions = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard - SmartBudget</title>

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="modern.css">

</head>

<body class="dashboard-body modern-body">

    <!-- Sidebar Navigation -->

    <?php require __DIR__ . "/sidebar.php"; ?>


    <!-- Main Dashboard -->

    <main class="modern-main">

        <div class="dashboard-container">


            <!-- Modern Header -->

            <div class="modern-topbar">

                <div>

                    <p class="modern-breadcrumb">
                        SmartBudget / Overview
                    </p>

                    <h1 class="modern-page-title">
                        Financial Overview
                    </h1>

                    <p class="modern-page-description">

                        Welcome back,
                        <?php echo htmlspecialchars($full_name); ?>!

                        Here is your financial summary.

                    </p>

                </div>

                <div class="modern-date">

                    <?php echo date("F j, Y"); ?>

                </div>

            </div>


            <!-- Month Selection -->

            <form method="GET" class="month-filter">

                <label for="month">
                    Select Month
                </label>

                <input type="month"
                       name="month"
                       id="month"
                       value="<?php echo htmlspecialchars(
                           $selected_month
                       ); ?>"
                       required>

                <button type="submit">
                    View Month
                </button>

            </form>


            <h3 class="overview-heading">

                Financial Overview -
                <?php echo htmlspecialchars($month_name); ?>

            </h3>


            <!-- Financial Summary Cards -->

            <div class="summary-grid">


                <!-- Income Card -->

                <div class="summary-card income-card">

                    <p>Total Income</p>

                    <h2>

                        $<?php echo number_format(
                            $total_income, 2
                        ); ?>

                    </h2>

                    <span>Income this month</span>

                </div>


                <!-- Expense Card -->

                <div class="summary-card expense-card">

                    <p>Total Expenses</p>

                    <h2>

                        $<?php echo number_format(
                            $total_expenses, 2
                        ); ?>

                    </h2>

                    <span>Spending this month</span>

                </div>


                <!-- Balance Card -->

                <div class="summary-card balance-card">

                    <p>Remaining Balance</p>

                    <h2 class="<?php

                        echo $balance < 0
                            ? 'negative-balance'
                            : 'positive-balance';

                    ?>">

                        $<?php echo number_format(
                            $balance, 2
                        ); ?>

                    </h2>

                    <span>Income minus expenses</span>

                </div>


                <!-- Budget Card -->

                <div class="summary-card total-budget-card">

                    <p>Monthly Budget</p>

                    <h2>

                        $<?php echo number_format(
                            $total_budget, 2
                        ); ?>

                    </h2>

                    <span>Total planned spending</span>

                </div>

            </div>


            <!-- Monthly Budget Progress -->

            <section class="dashboard-panel">

                <h3>Monthly Budget Usage</h3>

                <?php if ($total_budget > 0): ?>

                    <div class="budget-progress-info">

                        <span>

                            $<?php echo number_format(
                                $total_expenses, 2
                            ); ?>

                            spent of

                            $<?php echo number_format(
                                $total_budget, 2
                            ); ?>

                        </span>

                        <strong>

                            <?php echo number_format(
                                $budget_percentage, 1
                            ); ?>%

                        </strong>

                    </div>


                    <!-- Progress Bar -->

                    <div class="budget-progress-track"
                         role="progressbar"
                         aria-label="Monthly budget usage"
                         aria-valuemin="0"
                         aria-valuemax="100"
                         aria-valuenow="<?php
                             echo round($progress_width, 1);
                         ?>">

                        <div class="budget-progress-fill <?php
                            echo $progress_class;
                        ?>"

                        style="width: <?php
                            echo $progress_width;
                        ?>%;">

                        </div>

                    </div>


                    <!-- Budget Status -->

                    <?php if ($remaining_budget < 0): ?>

                        <p class="budget-status-danger">

                            You are over your monthly budget by

                            $<?php echo number_format(
                                abs($remaining_budget), 2
                            ); ?>.

                        </p>

                    <?php elseif ($remaining_budget == 0): ?>

                        <p class="budget-status-warning">

                            You have reached your monthly
                            budget limit.

                        </p>

                    <?php elseif ($budget_percentage >= 80): ?>

                        <p class="budget-status-warning">

                            Warning! You have only

                            $<?php echo number_format(
                                $remaining_budget, 2
                            ); ?>

                            remaining in your budget.

                        </p>

                    <?php else: ?>

                        <p class="budget-status-good">

                            $<?php echo number_format(
                                $remaining_budget, 2
                            ); ?>

                            remaining in your monthly budget.

                        </p>

                    <?php endif; ?>

                <?php else: ?>

                    <p>
                        You have not set a budget for this month.
                    </p>

                    <a href="budgets.php" class="dashboard-link">

                        Create a Monthly Budget

                    </a>

                <?php endif; ?>

            </section>


            <!-- Quick Action Buttons -->

            <div class="dashboard-actions">

                <a href="add_transaction.php"
                   class="dashboard-action-btn">

                    Add Transaction

                </a>

                <a href="transactions.php"
                   class="dashboard-action-btn">

                    Transaction History

                </a>

                <a href="budgets.php"
                   class="dashboard-action-btn">

                    Manage Budgets

                </a>

            </div>


            <!-- Budget Analysis -->

            <div id="budget-analysis">

                <?php require __DIR__ . "/budget_analysis.php"; ?>

            </div>


            <!-- Spending Charts -->

            <div id="spending-charts">

                <?php require __DIR__ . "/spending_charts.php"; ?>

            </div>


            <!-- Average Monthly Spending -->

            <div id="average-spending">

                <?php require __DIR__ . "/average_spending.php"; ?>

            </div>


            <!-- Smart Spending Alerts -->

            <div id="spending-alerts">

                <?php require __DIR__ . "/spending_alerts.php"; ?>

            </div>


            <!-- Monthly Financial Trends -->

            <div id="monthly-trends">

                <?php require __DIR__ . "/monthly_trends.php"; ?>

            </div>


            <!-- Recent Transactions -->

            <section class="dashboard-panel">

                <div class="panel-heading">

                    <h3>Recent Transactions</h3>

                    <a href="transactions.php"
                       class="dashboard-link">

                        View All

                    </a>

                </div>


                <?php if (count($recent_transactions) == 0): ?>

                    <p>
                        No transactions found for this month.
                    </p>

                <?php else: ?>

                    <div class="table-wrapper">

                        <table class="transaction-table">

                            <thead>

                                <tr>
                                    <th>Date</th>
                                    <th>Category</th>
                                    <th>Description</th>
                                    <th>Amount</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach (
                                    $recent_transactions as $transaction
                                ): ?>

                                    <tr>

                                        <td>

                                            <?php echo htmlspecialchars(
                                                $transaction["transaction_date"]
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

                                            echo $transaction["category_type"]
                                                == "income"
                                                ? "income-amount"
                                                : "expense-amount";

                                        ?>">

                                            <?php

                                            echo $transaction["category_type"]
                                                == "income"
                                                ? "+" : "-";

                                            echo "$" . number_format(
                                                (float) $transaction["amount"],
                                                2
                                            );

                                            ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </section>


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