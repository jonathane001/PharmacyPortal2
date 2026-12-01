<?php
$page_title = 'Add User';
require __DIR__ . '/header.php';
?>

<h1>Add User</h1>

<section class="card">
    <form method="post" action="index.php?action=addUser">
        <label>Username
            <input name="user_name" required maxlength="45" value="<?= e($_POST['user_name'] ?? '') ?>">
        </label>
        <label>Contact
            <input name="contact_info" maxlength="200" value="<?= e($_POST['contact_info'] ?? '') ?>">
        </label>
        <label>Role
            <select name="user_type">
                <option value="patient">Patient</option>
                <option value="pharmacist" <?= ($_POST['user_type'] ?? '') === 'pharmacist' ? 'selected' : '' ?>>Pharmacist</option>
            </select>
        </label>
        <button type="submit" class="btn">Create User</button>
    </form>
</section>

<?php require __DIR__ . '/footer.php'; ?>
