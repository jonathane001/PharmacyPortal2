<?php
$page_title = 'Low Stock';
require __DIR__ . '/header.php';
?>

<h1>Low Stock</h1>

<section class="card">
    <form method="get" action="index.php">
        <input type="hidden" name="action" value="lowStock">
        <label>Threshold
            <input type="number" name="threshold" min="0" required value="<?= e($threshold ?? 10) ?>">
        </label>
        <button type="submit" class="btn">Show</button>
    </form>
</section>

<?php if ($threshold !== null): ?>
<section class="card">
    <h2>Medications with <?= (int) $threshold ?> or fewer in stock</h2>

    <?php if (empty($rows)): ?>
        <p class="muted">No medications are at or below this number.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>ID</th><th>Medication</th><th>Dosage</th><th>Manufacturer</th><th>In Stock</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= (int) $r['medicationId'] ?></td>
                <td><?= e($r['medicationName']) ?></td>
                <td><?= e($r['dosage']) ?></td>
                <td><?= e($r['manufacturer']) ?></td>
                <td><?= (int) $r['quantityAvailable'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
