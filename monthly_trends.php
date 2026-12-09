<?php

// Prevent direct access
if (!isset($pdo, $user_id, $start_date, $end_date)) {
    http_response_code(403);
    exit("Access denied.");
}

// Get the previous six-month period
$trend_start = date(
    "Y-m-d",
    strtotime($start_date . " -5 months")
);

// Get monthly income and expenses
$trend_sql = "
    SELECT
        DATE_FORMAT(t.transaction_date, '%Y-%m') AS month,

        SUM(CASE
            WHEN c.category_type = 'income'
            THEN t.amount ELSE 0
        END) AS income,

        SUM(CASE
            WHEN c.category_type = 'expense'
            THEN t.amount ELSE 0
        END) AS expenses

    FROM transactions t

    JOIN categories c
        ON t.category_id = c.category_id

    WHERE t.user_id = ?
    AND t.transaction_date >= ?
    AND t.transaction_date < ?

    GROUP BY DATE_FORMAT(t.transaction_date, '%Y-%m')

    ORDER BY month
";

$trend_stmt = $pdo->prepare($trend_sql);

$trend_stmt->execute([
    $user_id,
    $trend_start,
    $end_date
]);

$trend_results = $trend_stmt->fetchAll();

// Store results by month
$trend_data = [];

foreach ($trend_results as $record) {

    $trend_data[$record["month"]] = [
        "income" => (float) $record["income"],
        "expenses" => (float) $record["expenses"]
    ];
}

// Prepare chart data
$trend_labels = [];
$trend_income = [];
$trend_expenses = [];
$trend_savings = [];

$trend_total_income = 0;
$trend_total_expenses = 0;

// Include all six months
for ($i = 0; $i < 6; $i++) {

    $month_date = strtotime(
        $trend_start . " +" . $i . " months"
    );

    $month_key = date("Y-m", $month_date);

    $income = $trend_data[$month_key]["income"] ?? 0;

    $expenses = $trend_data[$month_key]["expenses"] ?? 0;

    $savings = $income - $expenses;

    $trend_labels[] = date("M Y", $month_date);

    $trend_income[] = $income;

    $trend_expenses[] = $expenses;

    $trend_savings[] = $savings;

    $trend_total_income += $income;

    $trend_total_expenses += $expenses;
}

// Calculate total savings
$trend_total_savings =
    $trend_total_income - $trend_total_expenses;

// Calculate savings rate
$trend_savings_rate = null;

if ($trend_total_income > 0) {

    $trend_savings_rate = (
        $trend_total_savings / $trend_total_income
    ) * 100;
}

?>

<section class="dashboard-panel monthly-trends-section">

    <div class="panel-heading">
        <h2>Monthly Financial Trends</h2>
    </div>

    <p class="trend-description">
        Track your income, expenses and net savings
        over a six-month period.
    </p>

    <p class="trend-period">

        <?php echo date(
            "F Y",
            strtotime($trend_start)
        ); ?>

        -

        <?php echo date(
            "F Y",
            strtotime($start_date)
        ); ?>

    </p>

    <?php if (empty($trend_results)): ?>

        <div class="trend-empty">

            <h3>No transaction history</h3>

            <p>
                Add income and expense transactions
                to view your financial trends.
            </p>

        </div>

    <?php else: ?>

        <!-- Financial summary -->

        <div class="trend-summary-grid">

            <div class="trend-summary-card">

                <p>Total Income</p>

                <h3 class="trend-positive">

                    $<?php echo number_format(
                        $trend_total_income, 2
                    ); ?>

                </h3>

            </div>

            <div class="trend-summary-card">

                <p>Total Expenses</p>

                <h3 class="trend-negative">

                    $<?php echo number_format(
                        $trend_total_expenses, 2
                    ); ?>

                </h3>

            </div>

            <div class="trend-summary-card">

                <p>Net Savings</p>

                <h3 class="<?php echo
                    $trend_total_savings >= 0
                    ? 'trend-positive'
                    : 'trend-negative';
                ?>">

                    $<?php echo number_format(
                        $trend_total_savings, 2
                    ); ?>

                </h3>

            </div>

            <div class="trend-summary-card">

                <p>Savings Rate</p>

                <h3>

                    <?php if ($trend_savings_rate !== null): ?>

                        <?php echo number_format(
                            $trend_savings_rate, 1
                        ); ?>%

                    <?php else: ?>

                        N/A

                    <?php endif; ?>

                </h3>

            </div>

        </div>

        <!-- Monthly line chart -->

        <div class="trend-chart-card">

            <h3>Income vs Expenses vs Savings</h3>

            <div class="trend-chart-container">

                <canvas id="monthlyTrendChart"></canvas>

            </div>

            <p id="trendChartError" hidden>
                The chart could not load.
                Please check your internet connection.
            </p>

        </div>

        <!-- Monthly breakdown table -->

        <h3 class="trend-table-title">
            Monthly Breakdown
        </h3>

        <div class="table-wrapper">

            <table class="transaction-table trend-table">

                <thead>

                    <tr>
                        <th>Month</th>
                        <th>Income</th>
                        <th>Expenses</th>
                        <th>Net Savings</th>
                    </tr>

                </thead>

                <tbody>

                    <?php for ($i = 0; $i < 6; $i++): ?>

                        <tr>

                            <td>
                                <?php echo $trend_labels[$i]; ?>
                            </td>

                            <td class="trend-positive">

                                $<?php echo number_format(
                                    $trend_income[$i], 2
                                ); ?>

                            </td>

                            <td class="trend-negative">

                                $<?php echo number_format(
                                    $trend_expenses[$i], 2
                                ); ?>

                            </td>

                            <td class="<?php echo
                                $trend_savings[$i] >= 0
                                ? 'trend-positive'
                                : 'trend-negative';
                            ?>">

                                $<?php echo number_format(
                                    $trend_savings[$i], 2
                                ); ?>

                            </td>

                        </tr>

                    <?php endfor; ?>

                </tbody>

            </table>

        </div>

        <p class="trend-note">
            Months without recorded transactions display zero.
            The selected month may be incomplete.
            Net savings represents recorded income minus expenses.
        </p>

        <script>

        (function () {

            function drawTrendChart() {

                if (typeof Chart === "undefined") {

                    document.getElementById(
                        "trendChartError"
                    ).hidden = false;

                    return;
                }

                const labels =
                    <?php echo json_encode($trend_labels); ?>;

                const income =
                    <?php echo json_encode($trend_income); ?>;

                const expenses =
                    <?php echo json_encode($trend_expenses); ?>;

                const savings =
                    <?php echo json_encode($trend_savings); ?>;

                new Chart(
                    document.getElementById("monthlyTrendChart"),
                    {
                        type: "line",

                        data: {

                            labels: labels,

                            datasets: [

                                {
                                    label: "Income",
                                    data: income,
                                    borderColor: "#16a34a",
                                    backgroundColor: "#16a34a",
                                    borderWidth: 3,
                                    tension: 0.3,
                                    pointRadius: 4
                                },

                                {
                                    label: "Expenses",
                                    data: expenses,
                                    borderColor: "#dc2626",
                                    backgroundColor: "#dc2626",
                                    borderWidth: 3,
                                    tension: 0.3,
                                    pointRadius: 4
                                },

                                {
                                    label: "Net Savings",
                                    data: savings,
                                    borderColor: "#2563eb",
                                    backgroundColor: "#2563eb",
                                    borderWidth: 3,
                                    tension: 0.3,
                                    pointRadius: 4
                                }

                            ]

                        },

                        options: {

                            responsive: true,

                            maintainAspectRatio: false,

                            interaction: {
                                mode: "index",
                                intersect: false
                            },

                            plugins: {

                                legend: {
                                    position: "bottom"
                                },

                                tooltip: {

                                    callbacks: {

                                        label: function (context) {

                                            return context.dataset.label
                                                + ": $"
                                                + Number(
                                                    context.raw
                                                ).toFixed(2);
                                        }

                                    }

                                }

                            },

                            scales: {

                                y: {

                                    beginAtZero: true,

                                    ticks: {

                                        callback: function (value) {
                                            return "$" + value;
                                        }

                                    }

                                }

                            }

                        }

                    }
                );
            }

            // Reuse Chart.js if already loaded
            if (typeof Chart !== "undefined") {

                drawTrendChart();

            } else {

                // Load Chart.js if the previous section
                // did not load it

                const script = document.createElement("script");

                script.src =
                    "https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js";

                script.onload = drawTrendChart;

                script.onerror = function () {

                    document.getElementById(
                        "trendChartError"
                    ).hidden = false;

                };

                document.head.appendChild(script);
            }

        })();

        </script>

    <?php endif; ?>

</section>