<?php
$page_title = 'Patient History';
require __DIR__ . '/header.php';
?>

<h1>Patient History</h1>

<section class="card">
    <form method="get" action="index.php">
        <input type="hidden" name="action" value="patientHistory">
        <label>Patient ID
            <input type="number" name="patient_id" min="1" required value="<?= e($_GET['patient_id'] ?? '') ?>">
        </label>
        <button type="submit" class="btn">Search</button>
    </form>
</section>

<?php if ($history !== null): ?>
<section class="card">
    <h2>Prescriptions for patient <?= (int) $patientId ?></h2>

    <?php if (empty($history)): ?>
        <p class="muted">No prescriptions found for this patient.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Rx ID</th><th>Medication</th><th>Dosage</th><th>Date</th><th>Instructions</th><th>Quantity</th><th>Refills</th></tr></thead>
        <tbody>
        <?php foreach ($history as $h): ?>
            <tr>
                <td><?= (int) $h['prescriptionId'] ?></td>
                <td><?= e($h['medicationName']) ?></td>
                <td><?= e($h['dosage']) ?></td>
                <td><?= e($h['prescribedDate']) ?></td>
                <td><?= e($h['dosageInstructions']) ?></td>
                <td><?= (int) $h['quantity'] ?></td>
                <td><?= (int) $h['refillCount'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
