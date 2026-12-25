<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__.'/classes/ShiplicoMondialRelay.php';
require_once __DIR__.'/classes/ShiplicoColissimoOrder.php';
require_once __DIR__.'/classes/ShiplicoColissimoPoint.php';

/**
 * Makes the pickup points of the official modules readable through the web service of PrestaShop.
 *
 * The module adds no table, no page and no script to the checkout, so the shop never depends on Shiplico to sell.
 */
class Shiplico extends Module
{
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
        $this->ps_versions_compliancy = ['min' => '1.7.8.0', 'max' => '9.99.99'];

        parent::__construct();

        $this->displayName = 'Shiplico';
        $this->description = 'Donne à Shiplico la lecture des points relais choisis par les acheteurs. N’écrit rien dans la boutique.';
    }

    public function install()
    {
        return parent::install() && $this->registerHook('addWebserviceResources');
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
}
