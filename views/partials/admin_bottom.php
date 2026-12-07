  </main>
</div>
<script>window.ES_BASE = <?= json_encode(BASE) ?>; window.ES_TOKEN = <?= json_encode(csrf_token()) ?>;</script>
<script src="<?= asset('js/admin.js') ?>" defer></script>
</body>
</html>
