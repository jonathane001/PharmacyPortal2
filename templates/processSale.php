<?php
$page_title = 'Process Sale';
require __DIR__ . '/header.php';
?>

<h1>Process Sale</h1>

<section class="card">
    <form method="post" action="index.php?action=processSale">
        <label>Prescription ID
            <input type="number" name="prescription_id" min="1" required value="<?= e($_POST['prescription_id'] ?? '') ?>">
        </label>
        <label>Quantity sold
            <input type="number" name="quantity_sold" min="1" required value="<?= e($_POST['quantity_sold'] ?? '') ?>">
        </label>
        <button type="submit" class="btn">Process Sale</button>
    </form>
    <p class="muted">Sale amount = quantity sold x medication price.</p>
</section>

<section class="card">
    <h2>Inventory</h2>
    <table>
        <thead><tr><th>ID</th><th>Medication</th><th>Dosage</th><th>In Stock</th></tr></thead>
        <tbody>
        <?php foreach ($inventory as $row): ?>
            <tr>
                <td><?= (int) $row['medicationId'] ?></td>
                <td><?= e($row['medicationName']) ?></td>
                <td><?= e($row['dosage']) ?></td>
                <td><?= (int) $row['quantityAvailable'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<section class="card">
    <h2>Recent Sales</h2>
    <?php if (empty($sales)): ?>
        <p class="muted">No sales yet.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Sale ID</th><th>Rx ID</th><th>Medication</th><th>Date</th><th>Qty Sold</th><th>Amount</th></tr></thead>
        <tbody>
        <?php foreach ($sales as $s): ?>
            <tr>
                <td><?= (int) $s['saleId'] ?></td>
                <td><?= (int) $s['prescriptionId'] ?></td>
                <td><?= e($s['medicationName']) ?></td>
                <td><?= e($s['saleDate']) ?></td>
                <td><?= (int) $s['quantitySold'] ?></td>
                <td><?= money($s['saleAmount']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/footer.php'; ?>
