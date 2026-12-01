<?php
$page_title = 'Add Prescription';
require __DIR__ . '/header.php';
?>

<h1>Add Prescription</h1>

<section class="card">
    <form method="post" action="index.php?action=addPrescription">
        <label>Patient username
            <input name="patient_username" required maxlength="45" value="<?= e($_POST['patient_username'] ?? '') ?>">
        </label>
        <label>Medication ID
            <input type="number" name="medication_id" min="1" required value="<?= e($_POST['medication_id'] ?? '') ?>">
        </label>
        <label>Dosage instructions
            <textarea name="dosage_instructions" maxlength="200"><?= e($_POST['dosage_instructions'] ?? '') ?></textarea>
        </label>
        <label>Quantity
            <input type="number" name="quantity" min="1" required value="<?= e($_POST['quantity'] ?? '') ?>">
        </label>
        <button type="submit" class="btn">Add Prescription</button>
    </form>
</section>

<?php require __DIR__ . '/footer.php'; ?>
