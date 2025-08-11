<?php
session_start();

$db_file = __DIR__ . "/data/contactus.db";
$valid_username = "[add some user name here]";
$valid_password = "[add your own password here]";

// Handle login
if (isset($_POST['username'], $_POST['password'])) {
    if ($_POST['username'] === $valid_username && $_POST['password'] === $valid_password) {
        $_SESSION['logged_in'] = true;
    } else {
        $error = "Invalid username or password!";
    }
}

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// If not logged in, show login form
if (!isset($_SESSION['logged_in'])) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Login - Feedbacks</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                background: linear-gradient(135deg, #dfe9f3, #ffffff);
                display: flex;
                justify-content: center;
                align-items: center;
                height: 100vh;
                margin: 0;
            }
            .login-container {
                background: white;
                padding: 30px;
                border-radius: 12px;
                box-shadow: 0 4px 20px rgba(0,0,0,0.1);
                width: 300px;
            }
            h2 { text-align: center; margin-bottom: 20px; }
            input[type=text], input[type=password] {
                width: 100%;
                padding: 10px;
                margin: 8px 0;
                border: 1px solid #ccc;
                border-radius: 6px;
            }
            input[type=submit] {
                background: #4CAF50;
                color: white;
                padding: 10px;
                border: none;
                border-radius: 6px;
                cursor: pointer;
                width: 100%;
            }
            input[type=submit]:hover {
                background: #45a049;
            }
            .error { color: red; text-align: center; }
        </style>
    </head>
    <body>
        <div class="login-container">
            <h2>Admin Login</h2>
            <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>
            <form method="post">
                <input type="text" name="username" placeholder="Username" required>
                <input type="password" name="password" placeholder="Password" required>
                <input type="submit" value="Login">
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Fetch data
$pdo = new PDO("sqlite:" . $db_file);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Get filter values
$filter_bookname = $_GET['bookname'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$sort_col = $_GET['sort'] ?? 'id';
$sort_order = ($_GET['order'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

// Valid sortable columns
$sortable_columns = ['id','fullname','email','mobile','message','bookname','bookurl','created_at'];
if (!in_array($sort_col, $sortable_columns)) {
    $sort_col = 'id';
}

// Pagination
$per_page = 100;
$offset = ($page - 1) * $per_page;

// Prepare filter query
$where_sql = '';
$params = [];
if ($filter_bookname !== '') {
    $where_sql = "WHERE bookname = :bookname";
    $params[':bookname'] = $filter_bookname;
}

// Count total rows
$total_rows = $pdo->prepare("SELECT COUNT(*) FROM contactus $where_sql");
$total_rows->execute($params);
$total_rows = $total_rows->fetchColumn();
$total_pages = ceil($total_rows / $per_page);

// Get dropdown list of booknames
$booknames = $pdo->query("SELECT DISTINCT bookname FROM contactus ORDER BY bookname")->fetchAll(PDO::FETCH_COLUMN);

// Fetch records
$sql = "SELECT * FROM contactus $where_sql ORDER BY $sort_col $sort_order LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Feedbacks and Suggestions</title>
<style>
    body { font-family: Arial, sans-serif; background: #f5f6fa; margin: 0; padding: 0; }
    header, footer {
        background: #2c3e50; color: white; text-align: center; padding: 15px 0;
    }
    h1 { margin: 0; }
    table {
        border-collapse: collapse; width: 95%; margin: 20px auto; background: white;
        box-shadow: 0 4px 20px rgba(0,0,0,0.05); border-radius: 8px; overflow: hidden;
    }
    th, td {
        padding: 10px; border-bottom: 1px solid #ddd; text-align: left;
    }
    th {
        background: #34495e; color: white; cursor: pointer;
    }
    tr:hover { background: #f1f1f1; }
    .filter {
        text-align: center; margin: 20px;
    }
    select, input[type=submit] {
        padding: 6px 10px; border-radius: 4px; border: 1px solid #ccc;
    }
    .pagination {
        text-align: center; margin: 20px;
    }
    .pagination a {
        padding: 6px 12px; margin: 0 3px; border: 1px solid #ccc;
        text-decoration: none; background: white; color: #333;
    }
    .pagination a.active {
        background: #3498db; color: white; border-color: #3498db;
    }
    footer a { color: #ecf0f1; text-decoration: none; }
</style>
</head>
<body>
<header>
    <h1>Feedbacks and Suggestions</h1>
    <a href="?logout=1" style="color:#ecf0f1; text-decoration:none;">Logout</a>
</header>

<div class="filter">
    <form method="get">
        <label for="bookname">Source:</label>
        <select name="bookname" id="bookname" onchange="this.form.submit()">
            <option value="">-- All --</option>
            <?php foreach ($booknames as $bn): ?>
                <option value="<?=htmlspecialchars($bn)?>" <?= $bn === $filter_bookname ? 'selected' : '' ?>>
                    <?=htmlspecialchars($bn)?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<table>
    <tr>
        <?php foreach ($sortable_columns as $col): ?>
            <th>
                <a href="?<?=http_build_query(['bookname'=>$filter_bookname,'page'=>$page,'sort'=>$col,'order'=>($sort_col==$col && $sort_order=='ASC')?'desc':'asc'])?>" style="color:white; text-decoration:none;">
                    <?=ucfirst($col)?> <?= $sort_col==$col ? ($sort_order=='ASC'?'↑':'↓') : '' ?>
                </a>
            </th>
        <?php endforeach; ?>
    </tr>
    <?php foreach ($rows as $row): ?>
        <tr>
            <td><?=$row['id']?></td>
            <td><?=htmlspecialchars($row['fullname'])?></td>
            <td><?=htmlspecialchars($row['email'])?></td>
            <td><?=htmlspecialchars($row['mobile'])?></td>
            <td><?=htmlspecialchars($row['message'])?></td>
            <td><?=htmlspecialchars($row['bookname'])?></td>
            <td><a href="<?=htmlspecialchars($row['bookurl'])?>" target="_blank">Open</a></td>
            <td><?=htmlspecialchars($row['created_at'])?></td>
        </tr>
    <?php endforeach; ?>
</table>

<div class="pagination">
    <?php for ($p = 1; $p <= $total_pages; $p++): ?>
        <a href="?<?=http_build_query(['bookname'=>$filter_bookname,'page'=>$p,'sort'=>$sort_col,'order'=>strtolower($sort_order)])?>" class="<?= $p==$page ? 'active' : '' ?>">
            <?=$p?>
        </a>
    <?php endfor; ?>
</div>

<footer>
    <p><a href="https://wordofgod.in/" target="_blank">Word of God Ministries</a></p>
</footer>
</body>
</html>
