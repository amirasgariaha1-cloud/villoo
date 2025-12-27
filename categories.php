<?php
require_once __DIR__ . '/config.php';
$cats = $pdo->query("SELECT category_id, category_name FROM categories")->fetchAll();
?>

<?php foreach ($cats as $c): ?>
<div id="cat-<?= $c['category_id'] ?>">
    <?= htmlspecialchars($c['category_name']) ?>

    <a href="edit_category.php?id=<?= $c['category_id'] ?>">ویرایش</a>

    <button class="delete-category" data-id="<?= $c['category_id'] ?>">
        حذف
    </button>
</div>
<?php endforeach; ?>

<script>
document.querySelectorAll('.delete-category').forEach(btn => {
    btn.onclick = () => {
        if (!confirm('حذف دسته‌بندی؟')) return;

        fetch('delete_category.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'id=' + btn.dataset.id
        })
        .then(r => r.json())
        .then(res => {
            if (res.status === 'success') {
                document.getElementById('cat-' + btn.dataset.id).remove();
            }
        });
    };
});
</script>
