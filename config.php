<?php
declare(strict_types=1);
define('DB_DSN', getenv('NESL_DB_DSN') ?: 'mysql:host=127.0.0.1;dbname=nesl_pulse;charset=utf8mb4');
define('DB_USER', getenv('NESL_DB_USER') !== false ? getenv('NESL_DB_USER') : 'root');
define('DB_PASS', getenv('NESL_DB_PASS') !== false ? getenv('NESL_DB_PASS') : '');

define('GEMINI_API_KEY', getenv('NESL_GEMINI_KEY') ?: 'AQ.Ab8RN6LmrMYd33PECiHC6e949PRwiWwMvFb_atVSX3VPczPNqA');
define('GEMINI_MODEL', getenv('NESL_GEMINI_MODEL') ?: 'gemini-3.5-flash-lite');

define('MAX_QUANTITY', 10);
define('VAT_RATE_PERCENT', 20);
define('MAX_FAILED_LOGINS', 5);
define('LOCK_MINUTES', 15);
define('MIN_GROUP_SIZE', 10);
define('MAX_QUESTION_LENGTH', 300);
define('MAX_COMMENTARY_LENGTH', 280);
define('GEMINI_TIMEOUT_SECONDS', 8);

date_default_timezone_set('Europe/London');
