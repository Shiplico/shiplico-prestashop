<?php

/**
 * The point that the buyer chose, as the official Mondial Relay module stores it.
 */
class ShiplicoMondialRelay extends ObjectModel
{
    public $id_order;
    public $selected_relay_num;

    public static $definition = [
        'table' => 'mondialrelay_selected_relay',
        'primary' => 'id_mondialrelay_selected_relay',
        'fields' => [
            'id_order' => ['type' => self::TYPE_INT],
            'selected_relay_num' => ['type' => self::TYPE_STRING],
        ],
    ];

    protected $webserviceParameters = [
        'objectsNodeName' => 'shiplico_mondial_relay',
        'objectNodeName' => 'shiplico_mondial_relay_point',
        'fields' => [],
    ];
}
