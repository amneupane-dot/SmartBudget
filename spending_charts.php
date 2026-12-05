<?php

// Prevent direct access
if (!isset($pdo, $user_id, $start_date, $end_date)) {
    http_response_code(403);
    exit("Access denied.");
}


// ===================================
// 1. Get spending by category
// ===================================

$chart_sql = "SELECT
                c.category_name,
                SUM(t.amount) AS total_spent

              FROM transactions t

              INNER JOIN categories c
                ON t.category_id = c.category_id

              WHERE t.user_id = ?
              AND c.category_type = 'expense'
              AND t.transaction_date >= ?
              AND t.transaction_date < ?

              GROUP BY c.category_id, c.category_name

              ORDER BY total_spent DESC";

$chart_stmt = $pdo->prepare($chart_sql);

$chart_stmt->execute([
    $user_id,
    $start_date,
    $end_date
]);

$chart_categories = $chart_stmt->fetchAll();


// ===================================
// 2. Prepare chart data
// ===================================

$chart_labels = [];
$chart_amounts = [];

$chart_total = 0;

foreach ($chart_categories as $chart_category) {

    $chart_labels[] =
        $chart_category["category_name"];

    $chart_amounts[] =
        (float)$chart_category["total_spent"];

    $chart_total +=
        (float)$chart_category["total_spent"];
}


// ===================================
// 3. Chart colors
// ===================================

$chart_colors = [
    "#2563eb",
    "#16a34a",
    "#f59e0b",
    "#8b5cf6",
    "#ec4899",
    "#06b6d4",
    "#dc2626",
    "#64748b"
];

?>

<!-- Spending Charts Section -->

<section class="dashboard-panel spending-chart-section">

    <h3>Spending by Category</h3>

    <p class="chart-description">
        Understand where your money is going
        during the selected month.
    </p>


    <?php if ($chart_total <= 0): ?>

        <div class="chart-empty">

            <p>
                No expense transactions found
                for this month.
            </p>

            <a href="add_transaction.php?type=expense"
               class="dashboard-link">

                Add an Expense

            </a>

        </div>

    <?php else: ?>


        <!-- Total Spending -->

        <div class="chart-total">

            <span>Total Monthly Spending</span>

            <h2>
                $<?php echo number_format(
                    $chart_total, 2
                ); ?>
            </h2>

        </div>


        <!-- Charts -->

        <div class="spending-chart-grid">


            <!-- Doughnut Chart -->

            <div class="spending-chart-card">

                <h4>Expense Distribution</h4>

                <div class="chart-canvas-container">

                    <canvas id="expenseDoughnutChart"
                            role="img"
                            aria-label="Expense distribution by category">
                    </canvas>

                </div>

            </div>


            <!-- Bar Chart -->

            <div class="spending-chart-card">

                <h4>Spending Comparison</h4>

                <div class="chart-canvas-container">

                    <canvas id="expenseBarChart"
                            role="img"
                            aria-label="Spending comparison by category">
                    </canvas>

                </div>

            </div>

        </div>


        <!-- Category Breakdown Table -->

        <div class="spending-breakdown">

            <h4>Category Breakdown</h4>

            <div class="table-wrapper">

                <table class="transaction-table">

                    <thead>

                        <tr>
                            <th>Category</th>
                            <th>Total Spent</th>
                            <th>Percentage</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach (
                        $chart_categories as $index => $chart_category
                    ): ?>

                        <?php

                        $category_amount =
                            (float)$chart_category["total_spent"];

                        $category_percentage =
                            ($category_amount / $chart_total) * 100;

                        $category_color =
                            $chart_colors[
                                $index % count($chart_colors)
                            ];

                        ?>

                        <tr>

                            <td>

                                <span class="chart-color-dot"

                                      style="background-color:
                                      <?php echo $category_color; ?>;">

                                </span>

                                <?php echo htmlspecialchars(
                                    $chart_category["category_name"]
                                ); ?>

                            </td>

                            <td>

                                $<?php echo number_format(
                                    $category_amount, 2
                                ); ?>

                            </td>

                            <td>

                                <?php echo number_format(
                                    $category_percentage, 1
                                ); ?>%

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                    <tfoot>

                        <tr class="chart-total-row">

                            <td>Total</td>

                            <td>

                                $<?php echo number_format(
                                    $chart_total, 2
                                ); ?>

                            </td>

                            <td>100%</td>

                        </tr>

                    </tfoot>

                </table>

            </div>

        </div>


        <p id="chartLoadError"
           class="chart-description"
           hidden>

            Charts could not load.
            You can still view your spending
            in the table above.

        </p>


        <!-- Load Chart.js -->

        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>


        <script>

        (function () {

            // Check if Chart.js loaded

            if (typeof Chart === "undefined") {

                document.getElementById(
                    "chartLoadError"
                ).hidden = false;

                return;
            }


            // Get data from PHP

            const labels = <?php echo json_encode(
                $chart_labels,
                JSON_HEX_TAG |
                JSON_HEX_AMP |
                JSON_HEX_APOS |
                JSON_HEX_QUOT
            ); ?>;

            const amounts = <?php echo json_encode(
                $chart_amounts
            ); ?>;

            const colors = <?php echo json_encode(
                $chart_colors
            ); ?>;


            // Format currency

            function formatMoney(amount) {

                return "$" + Number(amount).toLocaleString(
                    "en-CA",
                    {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    }
                );
            }


            // ===================================
            // 4. Doughnut Chart
            // ===================================

            new Chart(

                document.getElementById(
                    "expenseDoughnutChart"
                ),

                {
                    type: "doughnut",

                    data: {

                        labels: labels,

                        datasets: [{

                            data: amounts,

                            backgroundColor: colors,

                            borderColor: "#ffffff",

                            borderWidth: 3,

                            hoverOffset: 8

                        }]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        cutout: "65%",

                        plugins: {

                            legend: {
                                position: "bottom"
                            },

                            tooltip: {

                                callbacks: {

                                    label: function(context) {

                                        const total = amounts.reduce(
                                            (sum, value) => sum + value,
                                            0
                                        );

                                        const percentage =
                                            (context.raw / total) * 100;

                                        return context.label +
                                            ": " +
                                            formatMoney(context.raw) +
                                            " (" +
                                            percentage.toFixed(1) +
                                            "%)";
                                    }

                                }

                            }

                        }

                    }

                }

            );


            // ===================================
            // 5. Bar Chart
            // ===================================

            new Chart(

                document.getElementById(
                    "expenseBarChart"
                ),

                {
                    type: "bar",

                    data: {

                        labels: labels,

                        datasets: [{

                            label: "Amount Spent",

                            data: amounts,

                            backgroundColor: colors,

                            borderRadius: 6,

                            borderSkipped: false

                        }]

                    },

                    options: {

                        indexAxis: "y",

                        responsive: true,

                        maintainAspectRatio: false,

                        plugins: {

                            legend: {
                                display: false
                            },

                            tooltip: {

                                callbacks: {

                                    label: function(context) {

                                        return formatMoney(
                                            context.raw
                                        );
                                    }

                                }

                            }

                        },

                        scales: {

                            x: {

                                beginAtZero: true,

                                ticks: {

                                    callback: function(value) {

                                        return "$" + value;
                                    }

                                }

                            },

                            y: {

                                grid: {
                                    display: false
                                }

                            }

                        }

                    }

                }

            );

        })();

        </script>

    <?php endif; ?>

</section>
