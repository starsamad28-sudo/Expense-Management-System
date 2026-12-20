<?php
// CONNECTING WITH MYSQL DATABASE
$conn = mysqli_connect("localhost", "root", "", "expense_db");
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

$message = "";

// ADD NEW EXPENSE OR UPDATE AN OLD ONE
if (isset($_POST['save_expense'])) {
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? "");
    $category = $_POST['category'] ?? "";
    $amount = (float)($_POST['amount'] ?? 0);
    $expense_date = $_POST['expense_date'] ?? "";
    $description = trim($_POST['description'] ?? "");

    if ($title != "" && $category != "" && $amount > 0 && $expense_date != "") {
        if ($id > 0) {
            // UPDATE EXPENSE
            $sql = "UPDATE expenses SET title=?, category=?, amount=?, expense_date=?, description=? WHERE id=?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ssdssi", $title, $category, $amount, $expense_date, $description, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            header("Location: index.php?message=updated");
            exit;
        } else {
            // INSERT NEW EXPENSE
            $sql = "INSERT INTO expenses (title, category, amount, expense_date, description) VALUES (?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ssdss", $title, $category, $amount, $expense_date, $description);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            header("Location: index.php?message=added");
            exit;
        }
    } else {
        $message = "Please fill all required fields. Amount must be greater than zero.";
    }
}

// DELETE EXPENSE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id > 0) {
        $stmt = mysqli_prepare($conn, "DELETE FROM expenses WHERE id=?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    header("Location: index.php?message=deleted");
    exit;
}

// GET RECORD FOR EDITING
$edit_expense = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM expenses WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $edit_result = mysqli_stmt_get_result($stmt);
    $edit_expense = mysqli_fetch_assoc($edit_result);
    mysqli_stmt_close($stmt);
}

// SUCCESS MESSAGES
if (isset($_GET['message'])) {
    if ($_GET['message'] == "added") $message = "Expense added successfully!";
    if ($_GET['message'] == "updated") $message = "Expense updated successfully!";
    if ($_GET['message'] == "deleted") $message = "Expense deleted successfully!";
}

// SEARCH AND CATEGORY FILTER
$search = trim($_GET['search'] ?? "");
$filter_category = $_GET['category'] ?? "";
$sql = "SELECT * FROM expenses WHERE 1=1";
if ($search != "") $sql .= " AND (title LIKE ? OR description LIKE ?)";
if ($filter_category != "") $sql .= " AND category=?";
$sql .= " ORDER BY expense_date DESC, id DESC";
$stmt = mysqli_prepare($conn, $sql);
if ($search != "" && $filter_category != "") {
    $search_text = "%" . $search . "%";
    mysqli_stmt_bind_param($stmt, "sss", $search_text, $search_text, $filter_category);
} elseif ($search != "") {
    $search_text = "%" . $search . "%";
    mysqli_stmt_bind_param($stmt, "ss", $search_text, $search_text);
} elseif ($filter_category != "") {
    mysqli_stmt_bind_param($stmt, "s", $filter_category);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// DASHBOARD TOTALS FROM DATABASE
$total_result = mysqli_query($conn, "SELECT SUM(amount) AS total FROM expenses");
$total_row = mysqli_fetch_assoc($total_result);
$total_expenses = $total_row['total'] ?? 0;

$count_result = mysqli_query($conn, "SELECT COUNT(*) AS total_records FROM expenses");
$count_row = mysqli_fetch_assoc($count_result);
$total_records = $count_row['total_records'];

$month_result = mysqli_query($conn, "SELECT SUM(amount) AS month_total FROM expenses WHERE MONTH(expense_date)=MONTH(CURRENT_DATE()) AND YEAR(expense_date)=YEAR(CURRENT_DATE())");
$month_row = mysqli_fetch_assoc($month_result);
$month_total = $month_row['month_total'] ?? 0;

// DISPLAY TEXT SAFELY
function safe($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- MAIN HEADER -->
    <div class="header">
        <h1>Expense Management System</h1>
        <p>Manage your daily expenses easily</p>
    </div>

    <!-- DASHBOARD -->
    <div class="dashboard">
        <div class="card">
            <h3>Total Expenses</h3>
            <h2>Rs. <?php echo number_format((float)$total_expenses, 2); ?></h2>
        </div>
        <div class="card">
            <h3>Total Records</h3>
            <h2><?php echo (int)$total_records; ?></h2>
        </div>
        <div class="card">
            <h3>This Month</h3>
            <h2>Rs. <?php echo number_format((float)$month_total, 2); ?></h2>
        </div>
    </div>

    <!-- ADD OR EDIT EXPENSE FORM -->
    <div class="form-box">
        <h2><?php echo $edit_expense ? "Edit Expense" : "Add New Expense"; ?></h2>
        <?php if ($message != "") { ?>
            <p class="message"><?php echo safe($message); ?></p>
        <?php } ?>

        <form method="POST" action="index.php">
            <input type="hidden" name="id" value="<?php echo safe($edit_expense['id'] ?? ''); ?>">

            <!-- EXPENSE NAME -->
            <div class="field-div">
                <label>Expense Name:</label>
                <input type="text" name="title" placeholder="Enter Expense Name" value="<?php echo safe($edit_expense['title'] ?? ''); ?>" required>
            </div>

            <!-- CATEGORY -->
            <div class="field-div">
                <label>Category:</label>
                <select name="category" required>
                    <option value="">Select Category</option>
                    <?php
                    $categories = ["Food", "Transport", "Shopping", "Education", "Bills", "Other"];
                    foreach ($categories as $one_category) {
                        $selected = (($edit_expense['category'] ?? '') == $one_category) ? "selected" : "";
                        echo "<option value='" . safe($one_category) . "' $selected>" . safe($one_category) . "</option>";
                    }
                    ?>
                </select>
            </div>

            <!-- AMOUNT -->
            <div class="field-div">
                <label>Amount (Rs):</label>
                <input type="number" name="amount" placeholder="Enter Amount" min="0.01" step="0.01" value="<?php echo safe($edit_expense['amount'] ?? ''); ?>" required>
            </div>

            <!-- DATE -->
            <div class="field-div">
                <label>Expense Date:</label>
                <input type="date" name="expense_date" value="<?php echo safe($edit_expense['expense_date'] ?? ''); ?>" required>
            </div>

            <!-- DESCRIPTION -->
            <div class="field-div">
                <label>Description:</label>
                <textarea name="description" placeholder="Enter Description"><?php echo safe($edit_expense['description'] ?? ''); ?></textarea>
            </div>

            <!-- SAVE BUTTON -->
            <div class="field-div">
                <input type="submit" name="save_expense" value="<?php echo $edit_expense ? 'Update Expense' : 'Add Expense'; ?>">
            </div>
            <?php if ($edit_expense) { ?>
                <a class="cancel-link" href="index.php">Cancel Editing</a>
            <?php } ?>
        </form>
    </div>

    <!-- EXPENSE RECORDS -->
    <div class="records">
        <h2>Expense Records</h2>

        <!-- SEARCH AND CATEGORY FILTER -->
        <form class="search-box" method="GET" action="index.php">
            <input type="text" name="search" placeholder="Search Expense..." value="<?php echo safe($search); ?>">
            <select name="category">
                <option value="">All Categories</option>
                <?php foreach ($categories as $one_category) {
                    $selected = ($filter_category == $one_category) ? "selected" : "";
                    echo "<option value='" . safe($one_category) . "' $selected>" . safe($one_category) . "</option>";
                } ?>
            </select>
            <input type="submit" value="Search" class="search-btn">
            <a href="index.php" class="clear-btn">Clear</a>
        </form>

        <!-- TABLE SHOWS SAVED DATABASE RECORDS -->
        <div class="table-box">
            <table>
                <tr>
                    <th>ID</th>
                    <th>Expense Name</th>
                    <th>Category</th>
                    <th>Amount</th>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Action</th>
                </tr>
                <?php if (mysqli_num_rows($result) > 0) { ?>
                    <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                        <tr>
                            <td><?php echo (int)$row['id']; ?></td>
                            <td><?php echo safe($row['title']); ?></td>
                            <td><?php echo safe($row['category']); ?></td>
                            <td>Rs. <?php echo number_format((float)$row['amount'], 2); ?></td>
                            <td><?php echo safe($row['expense_date']); ?></td>
                            <td><?php echo safe($row['description']); ?></td>
                            <td class="action-cell">
                                <a class="edit-btn" href="index.php?edit=<?php echo (int)$row['id']; ?>">Edit</a>
                                <a class="delete-btn" href="index.php?delete=<?php echo (int)$row['id']; ?>" onclick="return confirm('Are you sure you want to delete this expense?');">Delete</a>
                            </td>
                        </tr>
                    <?php } ?>
                <?php } else { ?>
                    <tr><td colspan="7">No expense records found.</td></tr>
                <?php } ?>
            </table>
        </div>
    </div>

</body>
</html>
<?php
mysqli_stmt_close($stmt);
mysqli_close($conn);
?>
