<?php
session_start();
require_once "db.php";

// Check if the user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$error = "";
 
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
 
$transaction_id = (int)($_GET["id"] ?? 0);
 
$sql = "SELECT * FROM transactions
        WHERE transaction_id = ?
        AND user_id = ?";

$stmt = $pdo->prepare($sql);
$stmt->execute([$transaction_id, $user_id]);

$transaction = $stmt->fetch();
 
if (!$transaction) {
    http_response_code(404);
    exit("Transaction not found.");
}
 
$sql = "SELECT * FROM categories
        ORDER BY category_type, category_name";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$categories = $stmt->fetchAll();
 
if ($_SERVER["REQUEST_METHOD"] == "POST") {
 
    if (!hash_equals(
        $_SESSION["csrf_token"],
        $_POST["csrf_token"] ?? ""
    )) {
        exit("Invalid request.");
    }

    $category_id = (int)($_POST["category_id"] ?? 0);
    $amount = trim($_POST["amount"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $date = $_POST["transaction_date"] ?? "";
 
    $stmt = $pdo->prepare(
        "SELECT category_id FROM categories
         WHERE category_id = ?"
    );

    $stmt->execute([$category_id]);
    $valid_category = $stmt->fetch();
 
    $date_object = DateTime::createFromFormat(
        "!Y-m-d", $date
    );
 
    if (!$valid_category) {

        $error = "Please select a valid category.";

    } elseif (
        !is_numeric($amount) ||
        (float)$amount <= 0 ||
        (float)$amount > 99999999.99 ||
        !preg_match('/^\d+(\.\d{1,2})?$/', $amount)
    ) {

        $error = "Please enter a valid positive amount.";

    } elseif (
        !$date_object ||
        $date_object->format("Y-m-d") != $date
    ) {

        $error = "Please enter a valid date.";

    } elseif (strlen($description) > 255) {

        $error = "Description is too long.";

    } else {
 
        $sql = "UPDATE transactions
                SET category_id = ?,
                    amount = ?,
                    description = ?,
                    transaction_date = ?
                WHERE transaction_id = ?
                AND user_id = ?";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $category_id,
            $amount,
            $description,
            $date,
            $transaction_id,
            $user_id
        ]);
 
        header("Location: transactions.php?updated=1");
        exit;
    }
 
    $transaction["category_id"] = $category_id;
    $transaction["amount"] = $amount;
    $transaction["description"] = $description;
    $transaction["transaction_date"] = $date;
}
?>

x
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Transaction - SmartBudget</title>

    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="modern.css">
</head>

<body class="modern-body">

<?php require __DIR__ . "/sidebar.php"; ?>

<main class="modern-main">

    <div class="modern-topbar">

        <div>
            <p class="modern-breadcrumb">
                SmartBudget / Transactions / Edit
            </p>

            <h1 class="modern-page-title">
                Edit Transaction
            </h1>

            <p class="modern-page-description">
                Update your existing transaction details.
            </p>
        </div>

    </div>

    <div class="modern-form-panel">

        <div class="modern-form-heading">

            <h2>Transaction Details</h2>

            <p>Update your transaction information below.</p>

        </div>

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
                    Category
                </label>

                <select name="category_id"
                        id="category_id"
                        required>

                    <?php foreach ($categories as $category): ?>

                        <option
                            value="<?php
                                echo (int)$category["category_id"];
                            ?>"

                            <?php
                            if (
                                $category["category_id"] ==
                                $transaction["category_id"]
                            ) {
                                echo "selected";
                            }
                            ?>
                        >

                            <?php echo htmlspecialchars(
                                ucfirst($category["category_type"]) .
                                " - " .
                                $category["category_name"]
                            ); ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="modern-field">

                <label for="amount">
                    Amount ($)
                </label>

                <input type="number"
                       name="amount"
                       id="amount"
                       min="0.01"
                       max="99999999.99"
                       step="0.01"
                       value="<?php echo htmlspecialchars(
                           (string)$transaction["amount"]
                       ); ?>"
                       required>

            </div>

            <div class="modern-field">

                <label for="transaction_date">
                    Transaction Date
                </label>

                <input type="date"
                       name="transaction_date"
                       id="transaction_date"
                       value="<?php echo htmlspecialchars(
                           $transaction["transaction_date"]
                       ); ?>"
                       required>

            </div>


            <div class="modern-field">

                <label for="description">
                    Description (Optional)
                </label>

                <input type="text"
                       name="description"
                       id="description"
                       maxlength="255"
                       placeholder="Example: Groceries"
                       value="<?php echo htmlspecialchars(
                           $transaction["description"] ?? ""
                       ); ?>">

            </div>

            <div class="modern-form-actions">

                <a href="transactions.php"
                   class="modern-cancel-btn">
                    Cancel
                </a>

                <button type="submit"
                        class="modern-save-btn">
                    Update Transaction
                </button>

            </div>

        </form>

    </div>

</main>

</body>
</html>
