<?php
require_once 'aws-autoloader.php';
$cfg = require '/var/www/app-config.php';
try {
    $client = new Aws\SecretsManager\SecretsManagerClient([
        'version' => 'latest',
        'region'  => $cfg['region'],
    ]);
    $secret = $client->getSecretValue(['SecretId' => $cfg['secret']]);
    $login  = json_decode($secret['SecretString'], true);
    $ep = $cfg['endpoint'];
    $db = 'countries';
    $un = $login['username'];
    $pw = $login['password'];
} catch (Exception $e) {
    error_log('Could not load database settings');
    $ep = $db = $un = $pw = '';
}
?>
