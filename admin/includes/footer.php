            </main>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="<?= baseUrl('assets/js/language.js') ?>?v=<?= filemtime(__DIR__ . '/../../assets/js/language.js') ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>window.APP_PROCESS_URL = '<?= baseUrl('api/process_reminders.php') ?>';</script>
    <script src="<?= baseUrl('assets/js/app.js') ?>?v=<?= filemtime(__DIR__ . '/../../assets/js/app.js') ?>"></script>
    <?php if (isset($extraScripts)): ?>
        <?= $extraScripts ?>
    <?php endif; ?>
</body>
</html>
