<?php

// Prevent direct access to this file
if (!isset($pdo, $user_id, $start_date, $end_date)) {
    http_response_code(403);
    exit("Access denied.");
}

// Get the previous three months
$history_start = date("Y-m-d", strtotime($start_date . " -3 months"));

// Get historical expense records
$history_sql = "
    SELECT COUNT(DISTINCT DATE_FORMAT(t.transaction_date, '%Y-%m')) AS months
    FROM transactions t
    JOIN categories c ON t.category_id = c.category_id
    WHERE t.user_id = ?
    AND c.category_type = 'expense'
    AND t.transaction_date >= ?
    AND t.transaction_date < ?
";

$history_stmt = $pdo->prepare($history_sql);
$history_stmt->execute([$user_id, $history_start, $start_date]);

$history_months = (int) $history_stmt->fetchColumn();

// Get spending by category
$average_sql = "
    SELECT
        c.category_name,

        COALESCE(SUM(CASE
            WHEN t.transaction_date >= ?
            AND t.transaction_date < ?
            THEN t.amount ELSE 0
        END), 0) AS previous_spending,

        COALESCE(SUM(CASE
            WHEN t.transaction_date >= ?
            AND t.transaction_date < ?
            THEN t.amount ELSE 0
        END), 0) AS current_spending

    FROM categories c

    LEFT JOIN transactions t
        ON c.category_id = t.category_id
        AND t.user_id = ?
        AND t.transaction_date >= ?
        AND t.transaction_date < ?

    WHERE c.category_type = 'expense'

    GROUP BY c.category_id, c.category_name
    ORDER BY c.category_name
";

$average_stmt = $pdo->prepare($average_sql);

$average_stmt->execute([
    $history_start,
    $start_date,
    $start_date,
    $end_date,
    $user_id,
    $history_start,
    $end_date
]);

$average_categories = $average_stmt->fetchAll();

$average_total = 0;
$current_total = 0;

foreach ($average_categories as $category) {
    $average_total += $category["previous_spending"] / 3;
    $current_total += $category["current_spending"];
}

?>

<section class="dashboard-panel average-section">

    <div class="panel-heading">
        <h2>Average Monthly Spending</h2>
    </div>

    <p class="average-description">
        Compare your current expenses with your spending
        from the previous three months.
    </p>

    <p class="average-period">
        Historical period:
        <?php echo date("F Y", strtotime($history_start)); ?>
        -
        <?php echo date("F Y", strtotime($start_date . " -1 month")); ?>
    </p>

    <?php if ($history_months < 3): ?>

        <div class="average-notice">
            <strong>Not enough spending history</strong>

            <p>
                You have expense records in
                <?php echo $history_months; ?>
                of the previous 3 months.
                Record more expenses to see your monthly average.
            </p>
        </div>

    <?php else: ?>

        <div class="average-summary-grid">

            <div class="average-summary-card">
                <p>Average Monthly Expenses</p>

                <h3>
                    $<?php echo number_format($average_total, 2); ?>
                </h3>
            </div>

            <div class="average-summary-card">
                <p>Current Month Expenses</p>

                <h3>
                    $<?php echo number_format($current_total, 2); ?>
                </h3>
            </div>

            <div class="average-summary-card">
                <p>Difference</p>

                <?php
                $difference = $current_total - $average_total;
                ?>

                <h3 class="<?php echo $difference > 0
                    ? 'average-higher' : 'average-lower'; ?>">

                    <?php echo $difference > 0 ? "+" : ""; ?>

                    $<?php echo number_format($difference, 2); ?>

                </h3>
            </div>

        </div>

        <h3 class="average-table-title">
            Spending Comparison by Category
        </h3>

        <div class="table-wrapper">

            <table class="transaction-table average-table">

                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Monthly Average</th>
                        <th>Current Spending</th>
                        <th>Change</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($average_categories as $category): ?>

                    <?php

                    $category_average =
                        $category["previous_spending"] / 3;

                    $category_current =
                        (float) $category["current_spending"];

                    // Skip unused categories
                    if ($category_average == 0 && $category_current == 0) {
                        continue;
                    }

                    $change = 0;

                    if ($category_average > 0) {
                        $change = (
                            ($category_current - $category_average)
                            / $category_average
                        ) * 100;
                    }

                    if ($category_average == 0) {
                        $status = "New Spending";
                        $status_class = "average-neutral";
                    } elseif ($category_current > $category_average) {
                        $status = "Above Average";
                        $status_class = "average-higher";
                    } elseif ($category_current < $category_average) {
                        $status = "Below Average";
                        $status_class = "average-lower";
                    } else {
                        $status = "Same as Average";
                        $status_class = "average-neutral";
                    }

                    ?>

                    <tr>

                        <td>
                            <?php echo htmlspecialchars(
                                $category["category_name"]
                            ); ?>
                        </td>

                        <td>
                            $<?php echo number_format(
                                $category_average, 2
                            ); ?>
                        </td>

                        <td>
                            $<?php echo number_format(
                                $category_current, 2
                            ); ?>
                        </td>

                        <td class="<?php echo $status_class; ?>">

                            <?php if ($category_average > 0): ?>

                                <?php echo $change > 0 ? "+" : ""; ?>

                                <?php echo number_format($change, 1); ?>%

                            <?php else: ?>

                                N/A

                            <?php endif; ?>

                        </td>

                        <td>
                            <span class="average-status <?php
                                echo $status_class;
                            ?>">
                                <?php echo $status; ?>
                            </span>
                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <p class="average-note">
            Current spending may represent an incomplete month,
            while historical averages use full calendar months.
        </p>

    <?php endif; ?>

</section>