<?php

// Preserve the legacy employee URL while serving the static frontend page.
require __DIR__ . '/auth.php';

header('Location: dashboard.html', true, 302);
exit;
