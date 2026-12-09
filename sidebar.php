<?php

if (!isset($_SESSION["user_id"])) {
    http_response_code(403);
    exit("Access denied.");
}

$current_page = basename($_SERVER["PHP_SELF"]);

$sidebar_name = $_SESSION["full_name"] ?? "User";

?>

<aside class="modern-sidebar">

    <a href="dashboard.php" class="sidebar-brand">
        <span class="brand-icon">S</span>
        <span>SmartBudget</span>
    </a>

    <p class="sidebar-subtitle">
        PERSONAL FINANCE
    </p>

    <p class="sidebar-label">WORKSPACE</p>

    <nav class="sidebar-navigation">

        <a href="dashboard.php"
           class="<?php echo $current_page == 'dashboard.php'
               ? 'active' : ''; ?>">

            <span class="nav-icon">⌂</span>
            Overview

        </a>

        <a href="add_transaction.php"
           class="<?php echo $current_page == 'add_transaction.php'
               ? 'active' : ''; ?>">

            <span class="nav-icon">＋</span>
            Add Transaction

        </a>

        <a href="transactions.php"
           class="<?php echo in_array($current_page,
               ['transactions.php', 'edit_transaction.php'])
               ? 'active' : ''; ?>">

            <span class="nav-icon">⇄</span>
            Transactions

        </a>

        <a href="budgets.php"
           class="<?php echo in_array($current_page,
               ['budgets.php', 'edit_budget.php'])
               ? 'active' : ''; ?>">

            <span class="nav-icon">$</span>
            Manage Budgets

        </a>

    </nav>

    <p class="sidebar-label">ANALYTICS</p>

    <nav class="sidebar-navigation">

        <a href="dashboard.php#budget-analysis">
            <span class="nav-icon">▤</span>
            Budget Analysis
        </a>

        <a href="dashboard.php#spending-charts">
            <span class="nav-icon">◉</span>
            Spending Charts
        </a>

        <a href="dashboard.php#average-spending">
            <span class="nav-icon">≋</span>
            Monthly Average
        </a>

        <a href="dashboard.php#spending-alerts">
            <span class="nav-icon">!</span>
            Spending Alerts
        </a>

        <a href="dashboard.php#monthly-trends">
            <span class="nav-icon">↗</span>
            Financial Trends
        </a>

    </nav>

    <div class="sidebar-account">

        <div class="account-avatar">

            <?php echo htmlspecialchars(
                strtoupper(substr($sidebar_name, 0, 1))
            ); ?>

        </div>

        <div class="account-details">

            <strong>
                <?php echo htmlspecialchars($sidebar_name); ?>
            </strong>

            <span>Personal Account</span>

        </div>

    </div>

    <a href="logout.php" class="sidebar-logout">
        Log Out
    </a>

</aside>