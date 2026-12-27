<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__.'/classes/ShiplicoMondialRelay.php';
require_once __DIR__.'/classes/ShiplicoColissimoOrder.php';
require_once __DIR__.'/classes/ShiplicoColissimoPoint.php';
require_once __DIR__.'/classes/ShiplicoApiException.php';
require_once __DIR__.'/classes/ShiplicoApi.php';
require_once __DIR__.'/classes/ShiplicoDeliveryModes.php';
require_once __DIR__.'/classes/ShiplicoWebhook.php';

/**
 * Shows the delivery modes of Shiplico at the checkout, and makes the pickup points of the official modules readable
 * through the web service of PrestaShop.
 *
 * The checkout reads the prices in the shop, so the shop never depends on Shiplico to sell.
 */
class Shiplico extends CarrierModule
{
    public const SETTING_WEBHOOK_ID = 'SHIPLICO_WEBHOOK_ID';
    public const SETTING_WEBHOOK_SECRET = 'SHIPLICO_WEBHOOK_SECRET';

    /** The units that a merchant types in PrestaShop, in grams. */
    private const GRAMS = ['g' => 1, 'kg' => 1000, 'lb' => 453.59237, 'lbs' => 453.59237, 'oz' => 28.349523125];

    /** @var int the carrier whose price PrestaShop asks */
    public $id_carrier;

    private const RESOURCES = [
        'shiplico_mondial_relay' => ['class' => 'ShiplicoMondialRelay', 'module' => 'mondialrelay', 'since' => '3.0.0', 'description' => 'Points of the Mondial Relay module (read only)'],
        'shiplico_colissimo_orders' => ['class' => 'ShiplicoColissimoOrder', 'module' => 'colissimo', 'since' => '1.0.0', 'description' => 'Orders of the Colissimo module (read only)'],
        'shiplico_colissimo_points' => ['class' => 'ShiplicoColissimoPoint', 'module' => 'colissimo', 'since' => '1.0.0', 'description' => 'Points of the Colissimo module (read only)'],
    ];

    public function __construct()
    {
        $this->name = 'shiplico';
        $this->tab = 'shipping_logistics';
        $this->version = '0.1.0';
        $this->author = 'Shiplico';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '1.7.8.0', 'max' => '9.99.99'];

        parent::__construct();

        $this->displayName = 'Shiplico';
        $this->description = $this->l('Shows your carriers with their prices at the checkout, and lets Shiplico read the pickup points of the orders.');
    }

    public function install()
    {
        return parent::install() && $this->registerHook('addWebserviceResources');
    }

    public function uninstall()
    {
        $this->disconnect();

        return parent::uninstall();
    }

    /**
     * The page with the key.
     */
    public function getContent()
    {
        $messages = Tools::isSubmit('submitShiplico') ? $this->saveKey(trim((string) Tools::getValue(ShiplicoDeliveryModes::SETTING_KEY))) : '';
        if ((float) Configuration::get('PS_SHIPPING_FREE_PRICE') > 0 || (float) Configuration::get('PS_SHIPPING_FREE_WEIGHT') > 0) {
            $messages .= $this->displayWarning($this->l('Set the free shipping of Shipping > Preferences to 0. Each delivery mode has its own free amount in Shiplico.'));
        }

        $form = new HelperForm();
        $form->module = $this;
        $form->submit_action = 'submitShiplico';
        $form->currentIndex = AdminController::$currentIndex.'&configure='.$this->name;
        $form->token = Tools::getAdminTokenLite('AdminModules');
        $form->default_form_language = (int) $this->context->language->id;
        // PrestaShop never shows the value of a password again.
        $form->fields_value = [ShiplicoDeliveryModes::SETTING_KEY => ''];

        return $messages.$form->generateForm([['form' => [
            'legend' => ['title' => $this->l('Carriers at the checkout')],
            'description' => Configuration::getGlobalValue(ShiplicoDeliveryModes::SETTING_KEY)
                ? $this->l('The shop is connected to Shiplico. Save an empty key to remove the delivery modes from the checkout.')
                : $this->l('In Shiplico, open "API keys" and create a key for this shop only.'),
            'input' => [['type' => 'password', 'name' => ShiplicoDeliveryModes::SETTING_KEY, 'label' => $this->l('API key')]],
            'submit' => ['title' => $this->l('Save')],
        ]]]);
    }

    /**
     * Gives the price of a delivery mode without the taxes, because PrestaShop adds the ones of the carrier.
     *
     * @param Cart  $cart
     * @param array $products the products of this parcel
     *
     * @return float|false nothing hides the carrier
     */
    public function getPackageShippingCost($cart, $shippingCost, $products)
    {
        $mode = ShiplicoDeliveryModes::find((int) $this->id_carrier);
        $currency = Currency::getCurrencyInstance((int) $cart->id_currency);
        if (!$mode || $mode['currency'] !== $currency->iso_code) {
            return false;
        }

        $address = new Address((int) $cart->id_address_delivery);
        $country = Validate::isLoadedObject($address) ? new Country((int) $address->id_country) : $this->context->country;
        $unit = self::GRAMS[Tools::strtolower((string) Configuration::get('PS_WEIGHT_UNIT'))] ?? 1000;
        $price = ShiplicoDeliveryModes::price(
            $mode,
            (string) $country->iso_code,
            (string) $address->postcode,
            round($cart->getTotalWeight($products) * $unit, 3),
            (int) round($cart->getOrderTotal(true, Cart::BOTH_WITHOUT_SHIPPING, $products, $this->id_carrier) * 100)
        );
        if (null === $price) {
            return false;
        }

        // With this setting, PrestaShop finds the price without the taxes itself.
        $rate = Configuration::get('PS_ATCP_SHIPWRAP') ? 0 : (new Carrier((int) $this->id_carrier))->getTaxesRate(
            Address::initialize((int) $cart->{Configuration::get('PS_TAX_ADDRESS_TYPE') ?: 'id_address_delivery'})
        );

        return $price / 100 / (1 + $rate / 100);
    }

    public function getOrderShippingCost($cart, $shippingCost)
    {
        return $this->getPackageShippingCost($cart, $shippingCost, $cart->getProducts());
    }

    public function getOrderShippingCostExternal($cart)
    {
        return $this->getOrderShippingCost($cart, 0);
    }

    /**
     * Only the resources of an installed module: a shop can use one of the two official modules.
     */
    public function hookAddWebserviceResources($params)
    {
        $resources = [];
        foreach (self::RESOURCES as $name => $resource) {
            $module = Module::isInstalled($resource['module']) ? Module::getInstanceByName($resource['module']) : null;
            if ($module && version_compare($module->version, $resource['since'], '>=')) {
                $resources[$name] = [
                    'description' => $resource['description'],
                    'class' => $resource['class'],
                    'forbidden_method' => ['POST', 'PUT', 'PATCH', 'DELETE'],
                ];
            }
        }

        return $resources;
    }

    /**
     * @return string the messages for the merchant
     */
    private function saveKey(string $key): string
    {
        if ('' === $key) {
            $this->disconnect();

            return $this->displayConfirmation($this->l('The delivery modes of Shiplico are not at the checkout.'));
        }

        $old = (string) Configuration::getGlobalValue(ShiplicoDeliveryModes::SETTING_KEY);
        Configuration::updateGlobalValue(ShiplicoDeliveryModes::SETTING_KEY, $key);
        try {
            $refused = ShiplicoDeliveryModes::refresh();
            $messages = $this->displayConfirmation($this->l('The shop is connected to Shiplico.'));
            if ($refused) {
                $messages .= $this->displayWarning(sprintf($this->l('PrestaShop does not accept these names, because they are longer than 64 characters or have one of < > ; = # { }: %s'), implode(', ', array_map('htmlspecialchars', $refused))));
            }

            return $messages.$this->connectWebhook(new ShiplicoApi($key, $this->context->language->iso_code));
        } catch (ShiplicoApiException $exception) {
            Configuration::updateGlobalValue(ShiplicoDeliveryModes::SETTING_KEY, $old);

            return $this->displayError($this->l('The connection to Shiplico does not work.').' '.htmlspecialchars($exception->getMessage()));
        }
    }

    /**
     * Asks Shiplico to tell the shop when the delivery modes change.
     *
     * @throws ShiplicoApiException
     */
    private function connectWebhook(ShiplicoApi $api): string
    {
        $url = $this->context->link->getModuleLink($this->name, 'webhook', [], true);
        if (0 !== strpos($url, 'https://')) {
            return $this->displayWarning($this->l('The shop reads the delivery modes once a day: to read them after each change, the address of the shop must start with https://.'));
        }

        $id = (string) Configuration::getGlobalValue(self::SETTING_WEBHOOK_ID);
        if ($id) {
            try {
                $api->updateWebhook($id, $url, [ShiplicoDeliveryModes::EVENT]);

                return '';
            } catch (ShiplicoApiException $exception) {
                // The address was deleted in Shiplico, or the key opens another shop.
                if (404 !== $exception->getCode()) {
                    throw $exception;
                }
            }
        }
        $endpoint = $api->createWebhook($url, [ShiplicoDeliveryModes::EVENT]);
        Configuration::updateGlobalValue(self::SETTING_WEBHOOK_ID, $endpoint['id']);
        Configuration::updateGlobalValue(self::SETTING_WEBHOOK_SECRET, $endpoint['secret']);

        return '';
    }

    private function disconnect(): void
    {
        $id = (string) Configuration::getGlobalValue(self::SETTING_WEBHOOK_ID);
        if ($id) {
            try {
                (new ShiplicoApi((string) Configuration::getGlobalValue(ShiplicoDeliveryModes::SETTING_KEY)))->deleteWebhook($id);
            } catch (ShiplicoApiException $exception) {
                // The merchant can delete the address in Shiplico.
            }
        }
        ShiplicoDeliveryModes::deleteAll();
        foreach ([ShiplicoDeliveryModes::SETTING_KEY, self::SETTING_WEBHOOK_ID, self::SETTING_WEBHOOK_SECRET] as $name) {
            Configuration::deleteByName($name);
        }
    }
}
