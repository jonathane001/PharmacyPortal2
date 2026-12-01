<?php
$page_title = 'Inventory';
require __DIR__ . '/header.php';
?>

<h1>Medication Inventory</h1>

<section class="card">
    <?php if (empty($inventory)): ?>
        <p class="muted">No medications found.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>ID</th><th>Medication</th><th>Dosage</th><th>Manufacturer</th><th>In Stock</th></tr></thead>
        <tbody>
        <?php foreach ($inventory as $row): ?>
            <tr>
                <td><?= (int) $row['medicationId'] ?></td>
                <td><?= e($row['medicationName']) ?></td>
                <td><?= e($row['dosage']) ?></td>
                <td><?= e($row['manufacturer']) ?></td>
                <td><?= (int) $row['quantityAvailable'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/footer.php'; ?>
