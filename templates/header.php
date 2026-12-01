<?php
// Top of every page. $page_title is the page title.
$current = $_GET['action'] ?? 'home';

function nav_link($action, $label, $current)
{
    $class = $action === $current ? ' class="active"' : '';
    echo '<a href="index.php?action=' . $action . '"' . $class . '>' . $label . '</a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title ?? 'Pharmacy Portal') ?> | Pharmacy Portal 2.0</title>
    <style>
        /* Pharmacy Portal styles */

        :root {
            --bg: #f4f6f8;
            --card: #ffffff;
            --text: #222222;
            --muted: #6b7385;
            --border: #dde2e8;
            --primary: #ad230a;
            --green: #1f9d55;
            --green-bg: #e3f6eb;
            --red: #d64545;
            --red-bg: #fbe7e7;
        }

        body { margin: 0; font-family: Arial, sans-serif; background: var(--bg); color: var(--text); }
        h1 { font-size: 1.5rem; margin: 0 0 1rem; text-align: center; }
        h2 { font-size: 1.1rem; margin: 0 0 .8rem; text-align: center; }
        .muted { color: var(--muted); }

        /* Top bar */
        .topbar { background: var(--primary); color: #fff; padding: .7rem 1.5rem; }
        .brand { font-weight: bold; margin-bottom: .4rem; text-align: center; }
        .topbar nav { text-align: center; }
        .topbar nav a { color: #fff; text-decoration: none; margin-right: 1rem; }
        .topbar nav a.active { text-decoration: underline; }

        /* Layout */
        .container { max-width: 1000px; margin: 0 auto; padding: 1.5rem; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 8px; padding: 1.25rem; margin-bottom: 1.25rem; }
        .footer { text-align: center; color: var(--muted); font-size: .85rem; padding: 2rem 0; }

        /* Tables */
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: .5rem; border-bottom: 1px solid var(--border); }
        th { background: #f8f9fb; }

        /* Forms */
        label { display: block; margin-bottom: .8rem; font-weight: bold; }
        input, select, textarea { display: block; width: 100%; max-width: 400px; padding: .4rem; margin-top: .3rem; font: inherit; }
        .btn { padding: .5rem 1rem; border: 0; border-radius: 6px; background: var(--primary); color: #fff; cursor: pointer; }

        /* Alerts */
        .alert { padding: .75rem 1rem; border-radius: 6px; margin-bottom: 1rem; }
        .alert-success { background: var(--green-bg); border: 1px solid var(--green); }
        .alert-error { background: var(--red-bg); border: 1px solid var(--red); }
    </style>
</head>
<body>
<header class="topbar">
    <div class="brand">Pharmacy Portal 2.0</div>
    <nav>
        <?php
        nav_link('home', 'Home', $current);
        nav_link('addUser', 'Add User', $current);
        nav_link('addPrescription', 'Add Prescription', $current);
        nav_link('viewPrescription', 'Prescriptions', $current);
        nav_link('patientHistory', 'Patient History', $current);
        nav_link('viewInventory', 'Inventory', $current);
        nav_link('lowStock', 'Low Stock', $current);
        nav_link('processSale', 'Process Sale', $current);
        ?>
    </nav>
</header>

<main class="container">
<?php
// Flash message is shown once, then removed
if (!empty($_SESSION['flash'])) {
    $f = $_SESSION['flash'];
    echo '<div class="alert alert-' . e($f['type']) . '">' . e($f['message']) . '</div>';
    unset($_SESSION['flash']);
}
?>
<?php foreach (($errors ?? []) as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
<?php endforeach; ?>
