<?php
$pageTitle = 'Add User';
$pageIntro = 'Usernames must be unique (3-45 letters, numbers, dots, dashes or underscores).';
include __DIR__ . '/partials/header.php';
$old = $old ?? [];
?>
<form class="card form" method="post" action="index.php?action=addUser">
    <?= PharmacyPortal::csrfField() ?>
    <label>Username
        <input name="user_name" required maxlength="45" value="<?= e($old['user_name'] ?? '') ?>" placeholder="e.g. tsmith">
    </label>
    <label>Contact
        <input name="contact_info" maxlength="200" value="<?= e($old['contact_info'] ?? '') ?>" placeholder="email or phone (fictional)">
    </label>
    <label>Role
        <select name="user_type">
            <option value="patient" <?= ($old['user_type'] ?? '') === 'patient' ? 'selected' : '' ?>>Patient</option>
            <option value="pharmacist" <?= ($old['user_type'] ?? '') === 'pharmacist' ? 'selected' : '' ?>>Pharmacist</option>
        </select>
    </label>
    <button class="btn" type="submit">Create User</button>
</form>
<?php include __DIR__ . '/partials/footer.php'; ?>
