<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_transaction'])) {
    $type = $_POST['type'];
    $title = trim($_POST['title']);
    $category = $_POST['category'];
    $amount = trim($_POST['amount']);
    $expense_date = $_POST['expense_date'];

    if (empty($type) || empty($title) || empty($category) || empty($amount) || empty($expense_date)) {
        $error = "All transactional fields are mandatory!";
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $error = "Amount parameter values must be positive numbers!";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO expenses (user_id, type, title, category, amount, expense_date) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "isssds", $user_id, $type, $title, $category, $amount, $expense_date);
        if (mysqli_stmt_execute($stmt)) { 
            $success = "Transaction logged successfully!"; 
        } else { 
            $error = "Database insertion fault."; 
        }
        mysqli_stmt_close($stmt);
    }
}

// 1. Total Income Calculation
$t_inc_stmt = mysqli_prepare($conn, "SELECT SUM(amount) AS total FROM expenses WHERE user_id = ? AND type = 'income'");
mysqli_stmt_bind_param($t_inc_stmt, "i", $user_id);
mysqli_stmt_execute($t_inc_stmt);
mysqli_stmt_bind_result($t_inc_stmt, $total_income_res);
mysqli_stmt_fetch($t_inc_stmt);
$total_income = $total_income_res ?? 0.00;
mysqli_stmt_close($t_inc_stmt);

// 2. Total Expense Calculation
$t_exp_stmt = mysqli_prepare($conn, "SELECT SUM(amount) AS total FROM expenses WHERE user_id = ? AND type = 'expense'");
mysqli_stmt_bind_param($t_exp_stmt, "i", $user_id);
mysqli_stmt_execute($t_exp_stmt);
mysqli_stmt_bind_result($t_exp_stmt, $total_expense_res);
mysqli_stmt_fetch($t_exp_stmt);
$total_expense = $total_expense_res ?? 0.00;
mysqli_stmt_close($t_exp_stmt);

$net_balance = $total_income - $total_expense;

// 3. Chart Analytics Metrics Query
$chart_stmt = mysqli_prepare($conn, "SELECT category, SUM(amount) as cat_total FROM expenses WHERE user_id = ? AND type = 'expense' GROUP BY category");
mysqli_stmt_bind_param($chart_stmt, "i", $user_id);
mysqli_stmt_execute($chart_stmt);
mysqli_stmt_bind_result($chart_stmt, $cat_name, $cat_sum);

$chart_categories = []; 
$chart_amounts = [];
while(mysqli_stmt_fetch($chart_stmt)) {
    $chart_categories[] = $cat_name;
    $chart_amounts[] = (float)$cat_sum;
}
mysqli_stmt_close($chart_stmt);

// 4. Ledger Table Records Retrieval Pipeline
$l_stmt = mysqli_prepare($conn, "SELECT id, type, title, category, amount, expense_date FROM expenses WHERE user_id = ? ORDER BY expense_date DESC");
mysqli_stmt_bind_param($l_stmt, "i", $user_id);
mysqli_stmt_execute($l_stmt);
mysqli_stmt_bind_result($l_stmt, $r_id, $r_type, $r_title, $r_category, $r_amount, $r_date);

$transactions = [];
while (mysqli_stmt_fetch($l_stmt)) {
    $transactions[] = [
        'id' => $r_id,
        'type' => $r_type,
        'title' => $r_title,
        'category' => $r_category,
        'amount' => $r_amount,
        'expense_date' => $r_date
    ];
}
mysqli_stmt_close($l_stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Hub - Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <nav class="navbar">
        <h1>Expense Tracker</h1>
        <div class="nav-right">
            <span>Logged User: <strong><?php echo htmlspecialchars($fullname); ?></strong></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </nav>

    <div class="dashboard-wrapper">
        <div class="stats-grid">
            <div class="stat-box bg-income"><h3>Total Inflow (Income)</h3><h2>₹ <?php echo number_format($total_income, 2); ?></h2></div>
            <div class="stat-box bg-expense"><h3>Total Outflow (Expense)</h3><h2>₹ <?php echo number_format($total_expense, 2); ?></h2></div>
            <div class="stat-box bg-balance"><h3>Net Available Balance</h3><h2>₹ <?php echo number_format($net_balance, 2); ?></h2></div>
        </div>

        <?php if(!empty($error)): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
        <?php if(!empty($success)): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>

        <div class="dashboard-grid">
            <div class="card">
                <h3>Log New Transaction</h3>
                <form action="dashboard.php" method="POST">
                    <input type="hidden" name="add_transaction" value="1">
                    <div class="form-group">
                        <label>Transaction Flow Type</label>
                        <select name="type" class="form-control" required>
                            <option value="expense">Expense (Outflow Entry)</option>
                            <option value="income">Income (Inflow Entry)</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Transaction Title</label><input type="text" name="title" class="form-control" required placeholder="Salary / Room Rent"></div>
                    <div class="form-group">
                        <label>Category Group</label>
                        <select name="category" class="form-control" required>
                            <option value="Food">Food</option><option value="Travel">Travel</option><option value="Shopping">Shopping</option>
                            <option value="Education">Education</option><option value="Bills">Bills</option><option value="Health">Health</option><option value="Others">Others</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Amount Value (₹)</label><input type="number" step="0.01" name="amount" class="form-control" required placeholder="0.00"></div>
                    <div class="form-group"><label>Transaction Logging Date</label><input type="date" name="expense_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required></div>
                    <button type="submit" class="btn">Record Transaction Line</button>
                </form>
            </div>

            <div class="card">
                <h3>Category-wise Outflow Analytics</h3>
                <div class="chart-container">
                    <canvas id="expenseChart" data-categories="<?php echo htmlspecialchars(json_encode($chart_categories)); ?>" data-amounts="<?php echo htmlspecialchars(json_encode($chart_amounts)); ?>"></canvas>
                </div>
            </div>
        </div>

        <div class="card" style="margin-top: 30px; margin-bottom: 50px;">
            <h3>Unified Financial Ledger Console</h3>
            <div class="controls-row">
                <input type="text" id="searchTitle" class="form-control" placeholder="Search keywords...">
                <select id="filterCategory" class="form-control">
                    <option value="">All Segment Filters</option>
                    <option value="Food">Food</option><option value="Travel">Travel</option><option value="Shopping">Shopping</option>
                    <option value="Education">Education</option><option value="Bills">Bills</option><option value="Health">Health</option><option value="Others">Others</option>
                </select>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr><th>Date</th><th>Item Description</th><th>Flow Type</th><th>Category Segment</th><th>Total Value Base</th><th>Actions Control Console</th></tr>
                    </thead>
                    <tbody id="expenseTableBody">
                        <?php if(count($transactions) > 0): ?>
                            <?php foreach($transactions as $row): ?>
                                <tr data-title="<?php echo htmlspecialchars($row['title']); ?>" data-category="<?php echo htmlspecialchars($row['category']); ?>">
                                    <td><?php echo date('d M Y', strtotime($row['expense_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($row['title']); ?></td>
                                    <td><span class="<?php echo ($row['type'] === 'income') ? 'badge-income' : 'badge-expense'; ?>"><?php echo strtoupper($row['type']); ?></span></td>
                                    <td><?php echo htmlspecialchars($row['category']); ?></td>
                                    <td style="color: <?php echo ($row['type'] === 'income') ? '#10b981' : 'inherit'; ?>;"><strong>₹ <?php echo number_format($row['amount'], 2); ?></strong></td>
                                    <td class="actions-cell">
                                        <a href="edit_expense.php?id=<?php echo $row['id']; ?>" class="btn-sm btn-edit">Edit</a>
                                        <a href="delete_expense.php?id=<?php echo $row['id']; ?>" class="btn-sm btn-danger btn-delete-confirm">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr class="no-data"><td colspan="6" style="text-align: center; color: var(--text-muted);">No records found in the tracking registry ledger.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="js/script.js"></script>
</body>
</html>