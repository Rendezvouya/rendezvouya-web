<?php $basePath = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/'); ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?= $basePath ?>/assets/js/validation.js?v=4"></script>
<script src="<?= $basePath ?>/assets/js/map.js?v=2"></script>
<script src="<?= $basePath ?>/assets/js/slots.js?v=2"></script>
</body>
</html>
