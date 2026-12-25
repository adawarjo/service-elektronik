    </div><!-- /.page-content -->

    <footer class="app-footer">
        &copy; <?= date('Y') ?> <?= htmlspecialchars($settings['nama_usaha']) ?> &mdash; Sistem Pencatatan Service Elektronik
        <span class="text-muted">&bull; v<?= APP_VERSION ?></span>
    </footer>
</div><!-- /.main-content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset_url('/assets/js/app.js') ?>"></script>
</body>
</html>
