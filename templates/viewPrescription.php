<?php
$page_title = 'All Prescriptions';
require __DIR__ . '/header.php';
?>

<h1>All Prescriptions</h1>

<section class="card">
    <?php if (empty($prescriptions)): ?>
        <p class="muted">No prescriptions found.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>ID</th><th>Patient ID</th><th>Medication ID</th><th>Medication</th><th>Date</th><th>Instructions</th><th>Quantity</th><th>Refills</th></tr></thead>
        <tbody>
        <?php foreach ($prescriptions as $p): ?>
            <tr>
                <td><?= (int) $p['prescriptionId'] ?></td>
                <td><?= (int) $p['userId'] ?></td>
                <td><?= (int) $p['medicationId'] ?></td>
                <td><?= e($p['medicationName']) ?></td>
                <td><?= e($p['prescribedDate']) ?></td>
                <td><?= e($p['dosageInstructions']) ?></td>
                <td><?= (int) $p['quantity'] ?></td>
                <td><?= (int) $p['refillCount'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/footer.php'; ?>
