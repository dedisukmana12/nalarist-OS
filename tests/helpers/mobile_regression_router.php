<?php
define('NOS_SAAS_ENABLED', 'false');
define('NOS_DEFAULT_DB', (string)getenv('NOS_TEST_DB'));
define('NOS_TENANT_CODE', 'mobile_regression');
require dirname(__DIR__, 2) . '/index.php';
