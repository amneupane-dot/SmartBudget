<?php

// Check that historical spending data is available
if (!isset($average_categories, $history_months)) {
    http_response_code(403);
    exit("Access denied.");
}

// Store spending alerts
$spending_alerts = [];
$new_spending = [];

$high_risk_count = 0;
$warning_count = 0;
$normal_count = 0;

// Only analyse spending when enough history exists
if ($history_months >= 3) {

    foreach ($average_categories as $category) {

        $name = $category["category_name"];

        $average = $category["previous_spending"] / 3;

        $current = (float) $category["current_spending"];

        // Skip unused categories
        if ($average == 0 && $current == 0) {
            continue;
        }

        // Check for new spending categories
        if ($average == 0 && $current > 0) {

            $new_spending[] = [
                "name" => $name,
                "current" => $current
            ];

            continue;
        }

        // Calculate percentage increase
        $increase = (($current - $average) / $average) * 100;

        // Determine risk level
        if ($increase >= 100) {

            $risk = "High Risk";
            $risk_class = "alert-high";

            $high_risk_count++;

        } elseif ($increase >= 50) {

            $risk = "Warning";
            $risk_class = "alert-warning";

            $warning_count++;

        } else {

            $normal_count++;

            continue;
        }

        // Save the alert
        $spending_alerts[] = [
            "name" => $name,
            "average" => $average,
            "current" => $current,
            "increase" => $increase,
            "difference" => $current - $average,
            "risk" => $risk,
            "risk_class" => $risk_class
        ];
    }
}

// Sort alerts from highest to lowest increase
usort($spending_alerts, function ($a, $b) {
    return $b["increase"] <=> $a["increase"];
});

?>

<section class="dashboard-panel spending-alert-section">

    <div class="panel-heading">
        <h2>Smart Spending Alerts</h2>
    </div>

    <p class="alert-description">
        Identify unusual spending patterns by comparing
        current expenses with your historical monthly average.
    </p>

    <?php if ($history_months < 3): ?>

        <div class="alert-information">

            <strong>Not enough spending history</strong>

            <p>
                Expense records from three previous months
                are required to detect unusual spending.
            </p>

        </div>

    <?php else: ?>

        <!-- Alert summary -->

        <div class="alert-summary-grid">

            <div class="alert-summary alert-summary-high">

                <p>High Risk</p>

                <h3>
                    <?php echo $high_risk_count; ?>
                </h3>

            </div>

            <div class="alert-summary alert-summary-warning">

                <p>Warnings</p>

                <h3>
                    <?php echo $warning_count; ?>
                </h3>

            </div>

            <div class="alert-summary alert-summary-normal">

                <p>Normal Categories</p>

                <h3>
                    <?php echo $normal_count; ?>
                </h3>

            </div>

            <div class="alert-summary alert-summary-new">

                <p>New Spending</p>

                <h3>
                    <?php echo count($new_spending); ?>
                </h3>

            </div>

        </div>

        <!-- Spending alerts -->

        <?php if (empty($spending_alerts)): ?>

            <div class="alert-no-problem">

                <strong>No unusual increases detected!</strong>

                <p>
                    No categories are currently 50% or more
                    above their historical monthly average.
                </p>

            </div>

        <?php else: ?>

            <?php foreach ($spending_alerts as $alert): ?>

                <div class="spending-alert-card <?php
                    echo $alert["risk_class"];
                ?>">

                    <div class="spending-alert-header">

                        <h3>
                            <?php echo htmlspecialchars(
                                $alert["name"]
                            ); ?>
                        </h3>

                        <span class="spending-risk-label">

                            <?php echo $alert["risk"]; ?>

                        </span>

                    </div>

                    <div class="alert-details-grid">

                        <div>

                            <p>Monthly Average</p>

                            <strong>
                                $<?php echo number_format(
                                    $alert["average"], 2
                                ); ?>
                            </strong>

                        </div>

                        <div>

                            <p>Current Spending</p>

                            <strong>
                                $<?php echo number_format(
                                    $alert["current"], 2
                                ); ?>
                            </strong>

                        </div>

                        <div>

                            <p>Additional Spending</p>

                            <strong>
                                +$<?php echo number_format(
                                    $alert["difference"], 2
                                ); ?>
                            </strong>

                        </div>

                        <div>

                            <p>Percentage Increase</p>

                            <strong>
                                +<?php echo number_format(
                                    $alert["increase"], 1
                                ); ?>%
                            </strong>

                        </div>

                    </div>

                    <p class="alert-recommendation">

                        Your spending in this category is

                        <?php echo number_format(
                            $alert["increase"], 1
                        ); ?>%

                        above your monthly average.

                        Review your transactions to understand
                        the increase.

                    </p>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

        <!-- New spending categories -->

        <?php if (!empty($new_spending)): ?>

            <div class="new-spending-section">

                <h3>New Spending Categories</h3>

                <p>
                    These categories have expenses this month
                    but no spending in the previous three months.
                </p>

                <?php foreach ($new_spending as $item): ?>

                    <div class="new-spending-row">

                        <span>
                            <?php echo htmlspecialchars(
                                $item["name"]
                            ); ?>
                        </span>

                        <strong>
                            $<?php echo number_format(
                                $item["current"], 2
                            ); ?>
                        </strong>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <p class="spending-alert-note">
            Alerts are based on historical spending patterns.
            They do not necessarily mean that a budget has
            been exceeded. The current month may be incomplete.
        </p>

    <?php endif; ?>

</section>
