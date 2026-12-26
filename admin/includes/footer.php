<?php
/**
 * SOUND Admin — closes the layout and loads scripts.
 */
declare(strict_types=1);
$admin = $admin ?? current_admin();
?>
    </main>

    <footer class="adm-foot">
        <span>&copy; <?= date('Y') ?> SOUND Entertainment. Admin panel.</span>
        <?php if ($admin): ?><span>Signed in as <?= e($admin['name']) ?> · <?= e(admin_role_label($admin['role'])) ?></span><?php endif; ?>
    </footer>
</div>

<script src="<?= asset('vendor/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= admin_asset('js/admin.js') ?>"></script>
</body>
</html>
