<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$expense_id = $_GET['id'];

// Secure parameters fetch pipeline extraction matching active workspace profiles
$stmt = mysqli_prepare($conn, "SELECT type, title, category, amount, expense_date FROM expenses WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $expense_id, $user_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $r_type, $r_title, $r_category, $r_amount, $r_date);

if (!mysqli_stmt_fetch($stmt)) {
    mysqli_stmt_close($stmt);
    header("Location: dashboard.php");
    exit();
}

$expense = [
    'type' => $r_type,
    'title' => $r_title,
    'category' => $r_category,
    'amount' => $r_amount,
    'expense_date' => $r_date
];
mysqli_stmt_close($stmt);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_transaction'])) {
    $type = $_POST['type'];
    $title = trim($_POST['title']);
    $category = $_POST['category'];
    $amount = trim($_POST['amount']);
    $expense_date = $_POST['expense_date'];

    if (empty($type) || empty($title) || empty($category) || empty($amount) || empty($expense_date)) {
        $error = "All update parameters fields are required!";
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $error = "Enter a genuine positive numeric amount entry!";
    } else {
        // FIXED LOGIC: Changed type binding definition string format directly to "sssddii" matching 7 inputs variables fields
        $up_stmt = mysqli_prepare($conn, "UPDATE expenses SET type = ?, title = ?, category = ?, amount = ?, expense_date = ? WHERE id = ? AND user_id = ?");
        mysqli_stmt_bind_param($up_stmt, "sssddii", $type, $title, $category, $amount, $expense_date, $expense_id, $user_id);
        
        if (mysqli_stmt_execute($up_stmt)) {
            $success = "Ledger log modified successfully! Syncing back dashboard view frames...";
            header("refresh:2;url=dashboard.php");
        } else { 
            $error = "Server framework operational update failure. Check constraints pipeline."; 
        }
        mysqli_stmt_close($up_stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modify Entry Parameters - Console Panel</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="auth-container" style="max-width: 550px; margin-top: 80px;">
        <h2>Modify Transaction Log</h2>
        
        <?php if(!empty($error)): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
        <?php if(!empty($success)): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>

        <form action="edit_expense.php?id=<?php echo $expense_id; ?>" method="POST">
            <input type="hidden" name="update_transaction" value="1">
            
            <div class="form-group">
                <label>Flow Management Type</label>
                <select name="type" class="form-control" required>
                    <option value="expense" <?php if($expense['type'] == 'expense') echo 'selected'; ?>>Expense (Outflow)</option>
                    <option value="income" <?php if($expense['type'] == 'income') echo 'selected'; ?>>Income (Inflow)</option>
                </select>
            </div>
            <div class="form-group"><label>Item Description Title</label><input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($expense['title']); ?>" required></div>
            <div class="form-group">
                <label>Category Group</label>
                <select name="category" class="form-control" required>
                    <option value="Food" <?php if($expense['category'] == 'Food') echo 'selected'; ?>>Food</option>
                    <option value="Travel" <?php if($expense['category'] == 'Travel') echo 'selected'; ?>>Travel</option>
                    <option value="Shopping" <?php if($expense['category'] == 'Shopping') echo 'selected'; ?>>Shopping</option>
                    <option value="Education" <?php if($expense['category'] == 'Education') echo 'selected'; ?>>Education</option>
                    <option value="Bills" <?php if($expense['category'] == 'Bills') echo 'selected'; ?>>Bills</option>
                    <option value="Health" <?php if($expense['category'] == 'Health') echo 'selected'; ?>>Health</option>
                    <option value="Others" <?php if($expense['category'] == 'Others') echo 'selected'; ?>>Others</option>
                </select>
            </div>
            <div class="form-group"><label>Cost Value Base (₹)</label><input type="number" step="0.01" name="amount" class="form-control" value="<?php echo htmlspecialchars($expense['amount']); ?>" required></div>
            <div class="form-group"><label>Transaction Logging Date</label><input type="date" name="expense_date" class="form-control" value="<?php echo htmlspecialchars($expense['expense_date']); ?>" required></div>
            <button type="submit" class="btn">Update Ledger Entry</button>
            <p class="center-link"><a href="dashboard.php" style="color: var(--text-muted);">Discard Modifications</a></p>
        </form>
    </div>
</body>
</html>