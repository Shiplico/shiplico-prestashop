<?php

/**
 * Turns the web service on and gives a key that can read the three resources of the module.
 */
require '/var/www/html/config/config.inc.php';

// PrestaShop writes the author of a key in its log.
Context::getContext()->employee = new Employee(1);
Configuration::updateValue('PS_WEBSERVICE', 1);
$key = new WebserviceKey();
$key->key = strtoupper(bin2hex(random_bytes(16)));
$key->description = 'Test';
$key->active = true;
$key->add();
WebserviceKey::setPermissionForAccount($key->id, array_fill_keys(['shiplico_mondial_relay', 'shiplico_colissimo_orders', 'shiplico_colissimo_points'], ['GET' => 1, 'PUT' => 1]));

echo $key->key;
