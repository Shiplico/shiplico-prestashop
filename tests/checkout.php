<?php

/**
 * Buys with the delivery modes of a false Shiplico: php checkout.php <step>. Each step prints what the shell script expects.
 */
$_SERVER['REQUEST_METHOD'] = 'GET';
require '/var/www/html/config/config.inc.php';

const MODE = [
    'id' => '01a2b37d-e983-759f-9665-cf30719afbec',
    'name' => 'Tracked delivery',
    'description' => '2 working days',
    'carrier' => 'ups',
    'carrierName' => 'UPS',
    'service' => 'ups_standard',
    'freeFrom' => 100000,
];

$context = Context::getContext();
$context->employee = new Employee(1);
$module = Module::getInstanceByName('shiplico');
$currency = new Currency((int) Configuration::get('PS_CURRENCY_DEFAULT'));
$address = new Address((int) Db::getInstance()->getValue('SELECT a.id_address FROM '._DB_PREFIX_.'address a JOIN '._DB_PREFIX_.'customer c USING (id_customer) WHERE c.email = "pub@prestashop.com"'));
$country = new Country($address->id_country);
// PrestaShop 1.7 only sells to the country of the shop.
$country->active = true;
$country->update();
$country = $country->iso_code;

function offer(array ...$modes): void
{
    global $currency, $country;
    file_put_contents('/tmp/shiplico-modes.json', json_encode(array_map(static function (array $mode) use ($currency, $country) {
        return $mode + MODE + ['currency' => $currency->iso_code, 'prices' => [
            ['country' => $country, 'maxWeight' => 1000, 'amount' => 990],
            ['country' => $country, 'maxWeight' => 5000, 'amount' => 1490],
        ]];
    }, $modes)));
}

function save_key(string $key): string
{
    global $module;
    $method = new ReflectionMethod($module, 'saveKey');
    $method->setAccessible(true);

    return $method->invoke($module, $key);
}

function checkout(int $quantity): string
{
    global $context, $address, $currency;
    Cache::clean('*');
    $cart = new Cart();
    $cart->id_customer = $address->id_customer;
    $cart->id_address_delivery = $cart->id_address_invoice = $address->id;
    $cart->id_currency = $currency->id;
    $cart->id_lang = $context->language->id;
    $cart->id_shop = $context->shop->id;
    $cart->add();
    $context->cart = $cart;
    $context->currency = $currency;
    $context->customer = new Customer($address->id_customer);
    $product = new Product((int) Db::getInstance()->getValue('SELECT MIN(id_product) FROM '._DB_PREFIX_.'product'));
    $product->weight = 0.8;
    $product->update();
    StockAvailable::setProductOutOfStock($product->id, 1);
    $cart->updateQty($quantity, $product->id, Product::getDefaultAttribute($product->id));

    $found = [];
    foreach ($cart->getDeliveryOptionList(null, true) as $options) {
        foreach ($options as $option) {
            foreach ($option['carrier_list'] as $carrier) {
                if ('shiplico' === $carrier['instance']->external_module_name) {
                    $found[] = $carrier['instance']->name.' '.number_format($carrier['price_with_tax'], 2).' / '.number_format($carrier['price_without_tax'], 2);
                }
            }
        }
    }

    return $quantity.': '.($found ? implode(', ', $found) : 'nothing')."\n";
}

switch ($argv[1]) {
    case 'connect':
        offer([]);
        Configuration::updateValue('PS_SSL_ENABLED', 1);
        $context->link = new Link('https://', 'https://');
        // A stopped test can leave a connection.
        save_key('');
        echo save_key('wrong'), save_key('test-key'), file_get_contents('/tmp/shiplico-webhook.json');
        Configuration::updateValue('PS_SSL_ENABLED', 0);
        break;
    case 'prices':
        echo checkout(1), checkout(2), checkout(9);
        break;
    case 'taxes':
        $carrier = Carrier::getCarrierByReference((int) current(json_decode(Configuration::getGlobalValue('SHIPLICO_CARRIERS'), true)));
        $tax = new Tax();
        $tax->rate = 20;
        $tax->active = true;
        $tax->name = array_fill_keys(Language::getIDs(false), 'Test');
        $tax->add();
        $group = new TaxRulesGroup();
        $group->name = 'Test';
        $group->active = true;
        $group->add();
        $rule = new TaxRule();
        $rule->id_tax_rules_group = $group->id;
        $rule->id_country = $address->id_country;
        $rule->id_tax = $tax->id;
        $rule->behavior = 0;
        $rule->add();
        $carrier->setTaxRulesGroup($group->id, true);
        echo checkout(1);
        break;
    case 'rename':
        offer(['name' => 'Fast delivery'], ['id' => 'second', 'name' => 'Second'], ['id' => 'long', 'name' => str_repeat('a', 65)]);
        break;
    case 'delete':
        offer(['name' => 'Fast delivery']);
        break;
    case 'payments':
        echo (int) Db::getInstance()->getValue('SELECT COUNT(DISTINCT mc.id_module) FROM '._DB_PREFIX_.'module_carrier mc JOIN '._DB_PREFIX_.'carrier c ON c.id_reference = mc.id_reference WHERE c.external_module_name = "shiplico"') === count(PaymentModule::getInstalledPaymentModules()) ? 'same' : 'different';
        break;
    case 'expire':
        $copy = json_decode(Configuration::getGlobalValue('SHIPLICO_DELIVERY_MODES'), true);
        Configuration::updateGlobalValue('SHIPLICO_DELIVERY_MODES', json_encode(['expiresAt' => 0] + $copy));
        echo checkout(1);
        break;
    case 'left':
        echo 'carriers: ', (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM '._DB_PREFIX_.'carrier WHERE external_module_name = "shiplico" AND deleted = 0');
        echo ', settings: ', (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM '._DB_PREFIX_.'configuration WHERE name LIKE "SHIPLICO%"');
        break;
    case 'webhook':
        $body = json_encode(['type' => 'delivery_modes.updated', 'data' => []]);
        $time = time();
        $secret = base64_decode(substr($argv[2], 6));
        $curl = curl_init('http://localhost/index.php?fc=module&module=shiplico&controller=webhook');
        curl_setopt_array($curl, [CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => [
            'Host: '.$argv[3],
            'Content-Type: application/json',
            'Webhook-Id: msg_1',
            'Webhook-Timestamp: '.$time,
            'Webhook-Signature: v1,'.base64_encode(hash_hmac('sha256', "msg_1.$time.$body", $secret, true)),
        ]]);
        curl_exec($curl);
        echo curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
}
