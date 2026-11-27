<?php

return [
    'wsdl' => ($_ENV['NEXTA_WSDL'] ?? '') ?: 'https://test.nexta.systems/Api/connect/Soap/Train/1.1.7?wsdl',
    'login' => ($_ENV['NEXTA_LOGIN'] ?? '') ?: 'test',
    'password' => ($_ENV['NEXTA_PASSWORD'] ?? '') ?: 'bYKoDO2it',
    'terminal' => ($_ENV['NEXTA_TERMINAL'] ?? '') ?: 'htk_test',
    'represent_id' => ($_ENV['NEXTA_REPRESENT_ID'] ?? '') ?: '22400',
    'language' => $_ENV['NEXTA_LANGUAGE'] ?? '',
    'currency' => $_ENV['NEXTA_CURRENCY'] ?? '',
    'timeout' => ((int) ($_ENV['NEXTA_TIMEOUT'] ?? 0)) ?: 20,
];
