<?php
$page_title = 'Home';
require __DIR__ . '/header.php';
?>

<h1>Pharmacy Portal 2.0</h1>

<section class="card">
    <p>Manage patients, prescriptions, inventory and sales.</p>
    <ul>
        <li><a href="index.php?action=addUser">Add User</a></li>
        <li><a href="index.php?action=addPrescription">Add Prescription</a></li>
        <li><a href="index.php?action=viewPrescription">View Prescriptions</a></li>
        <li><a href="index.php?action=patientHistory">Patient History</a></li>
        <li><a href="index.php?action=viewInventory">View Inventory</a></li>
        <li><a href="index.php?action=lowStock">Low Stock</a></li>
        <li><a href="index.php?action=processSale">Process Sale</a></li>
    </ul>
</section>

<?php require __DIR__ . '/footer.php'; ?>
