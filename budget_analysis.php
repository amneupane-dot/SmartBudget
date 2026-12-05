
<?php

// Prevent direct access to this file
if (!isset($pdo, $user_id, $start_date, $end_date)) {
    http_response_code(403);
    exit("Access denied.");
}


// ===================================
// 1. Get spending and budgets
// ===================================

$sql = "SELECT
            c.category_id,
            c.category_name,
            b.budget_amount,
            COALESCE(s.total_spent, 0) AS total_spent

        FROM categories c

        LEFT JOIN budgets b
            ON c.category_id = b.category_id
            AND b.user_id = ?
            AND b.budget_month = ?

        LEFT JOIN (
            SELECT
                category_id,
                SUM(amount) AS total_spent

            FROM transactions

            WHERE user_id = ?
            AND transaction_date >= ?
            AND transaction_date < ?

            GROUP BY category_id

        ) s ON c.category_id = s.category_id

        WHERE c.category_type = 'expense'

        ORDER BY c.category_name";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $user_id,
    $start_date,
    $user_id,
    $start_date,
    $end_date
]);

$category_analysis = $stmt->fetchAll();


// ===================================
// 2. Prepare category statistics
// ===================================

$budgeted_categories = [];
$unbudgeted_categories = [];

$within_budget_count = 0;
$near_limit_count = 0;
$over_budget_count = 0;

$total_unbudgeted_spending = 0;


// ===================================
// 3. Analyze each expense category
// ===================================

foreach ($category_analysis as $category) {

    $spent = (float)$category["total_spent"];

    // Check if a budget exists
    if (
        $category["budget_amount"] !== null &&
        (float)$category["budget_amount"] > 0
    ) {

        $limit = (float)$category["budget_amount"];

        $remaining = round($limit - $spent, 2);

        $percentage = ($spent / $limit) * 100;

        // Keep progress bar below or equal to 100%
        $bar_width = min(100, max(0, $percentage));


        // Determine spending status

        if ($remaining < 0) {

            $status = "Over Budget";
            $status_class = "analysis-danger";

            $over_budget_count++;

        } elseif ($remaining == 0) {

            $status = "Limit Reached";
            $status_class = "analysis-warning";

            $near_limit_count++;

        } elseif ($percentage >= 80) {

            $status = "Near Limit";
            $status_class = "analysis-warning";

            $near_limit_count++;

        } else {

            $status = "Within Budget";
            $status_class = "analysis-good";

            $within_budget_count++;
        }


        // Save category information

        $budgeted_categories[] = [
            "name" => $category["category_name"],
            "spent" => $spent,
            "limit" => $limit,
            "remaining" => $remaining,
            "percentage" => $percentage,
            "bar_width" => $bar_width,
            "status" => $status,
            "status_class" => $status_class
        ];

    } elseif ($spent > 0) {

        // Category has spending but no budget

        $unbudgeted_categories[] = [
            "name" => $category["category_name"],
            "spent" => $spent
        ];

        $total_unbudgeted_spending += $spent;
    }
}

?>

<!-- Spending vs. Budget Section -->

<section class="dashboard-panel">

    <div class="panel-heading">

        <h3>Spending vs. Budget</h3>

        <a href="budgets.php"
           class="dashboard-link">

            Manage Budgets

        </a>

    </div>

    <p class="analysis-description">
        Compare your actual spending with your monthly
        budget for each expense category.
    </p>


    <!-- Category Status Summary -->

    <div class="analysis-summary-grid">

        <div class="analysis-summary analysis-good">

            <h2>
                <?php echo $within_budget_count; ?>
            </h2>

            <p>Within Budget</p>

        </div>

        <div class="analysis-summary analysis-warning">

            <h2>
                <?php echo $near_limit_count; ?>
            </h2>

            <p>Near or At Limit</p>

        </div>

        <div class="analysis-summary analysis-danger">

            <h2>
                <?php echo $over_budget_count; ?>
            </h2>

            <p>Over Budget</p>

        </div>

    </div>


    <!-- Budgeted Categories -->

    <?php if (count($budgeted_categories) == 0): ?>

        <div class="analysis-empty">

            <p>
                You have not created any budgets
                for this month.
            </p>

            <a href="budgets.php"
               class="dashboard-link">

                Create a Monthly Budget

            </a>

        </div>

    <?php else: ?>

        <?php foreach ($budgeted_categories as $item): ?>

            <div class="category-analysis-item">

                <!-- Category and Amount -->

                <div class="category-analysis-header">

                    <strong>

                        <?php echo htmlspecialchars(
                            $item["name"]
                        ); ?>

                    </strong>

                    <span>

                        $<?php echo number_format(
                            $item["spent"], 2
                        ); ?>

                        /

                        $<?php echo number_format(
                            $item["limit"], 2
                        ); ?>

                    </span>

                </div>


                <!-- Category Progress Bar -->

                <div class="category-progress-track"

                     role="progressbar"

                     aria-label="<?php
                         echo htmlspecialchars(
                             $item["name"] . " budget usage"
                         );
                     ?>"

                     aria-valuemin="0"

                     aria-valuemax="100"

                     aria-valuenow="<?php
                         echo round($item["bar_width"], 1);
                     ?>">

                    <div class="category-progress-fill <?php
                        echo $item["status_class"];
                    ?>"

                         style="width: <?php
                             echo $item["bar_width"];
                         ?>%;">

                    </div>

                </div>


                <!-- Category Status -->

                <div class="category-analysis-details">

                    <span class="<?php
                        echo $item["status_class"];
                    ?>">

                        <?php if ($item["remaining"] < 0): ?>

                            $<?php echo number_format(
                                abs($item["remaining"]), 2
                            ); ?>

                            over budget

                        <?php elseif ($item["remaining"] == 0): ?>

                            Budget limit reached

                        <?php else: ?>

                            $<?php echo number_format(
                                $item["remaining"], 2
                            ); ?>

                            remaining

                        <?php endif; ?>

                    </span>

                    <span>

                        <?php echo number_format(
                            $item["percentage"], 1
                        ); ?>% used

                    </span>

                </div>


                <!-- Status Label -->

                <span class="category-status <?php
                    echo $item["status_class"];
                ?>">

                    <?php echo htmlspecialchars(
                        $item["status"]
                    ); ?>

                </span>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>


    <!-- Categories Without Budgets -->

    <?php if (count($unbudgeted_categories) > 0): ?>

        <div class="unbudgeted-section">

            <h4>Spending Without a Budget</h4>

            <p>
                You have expenses in the following
                categories without a monthly spending limit.
            </p>

            <?php foreach (
                $unbudgeted_categories as $item
            ): ?>

                <div class="unbudgeted-row">

                    <span>

                        <?php echo htmlspecialchars(
                            $item["name"]
                        ); ?>

                    </span>

                    <strong>

                        $<?php echo number_format(
                            $item["spent"], 2
                        ); ?>

                    </strong>

                </div>

            <?php endforeach; ?>

            <div class="unbudgeted-total">

                <strong>Total Unbudgeted Spending</strong>

                <strong>

                    $<?php echo number_format(
                        $total_unbudgeted_spending, 2
                    ); ?>

                </strong>

            </div>

            <a href="budgets.php"
               class="dashboard-link">

                Set Spending Limits

            </a>

        </div>

    <?php endif; ?>

</section>
