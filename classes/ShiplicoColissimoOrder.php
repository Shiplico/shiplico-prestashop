<?php

/**
 * The link between an order and a point, as the official Colissimo module stores it.
 */
class ShiplicoColissimoOrder extends ObjectModel
{
    public $id_order;
    public $id_colissimo_pickup_point;

    public static $definition = [
        'table' => 'colissimo_order',
        'primary' => 'id_colissimo_order',
        'fields' => [
            'id_order' => ['type' => self::TYPE_INT],
            'id_colissimo_pickup_point' => ['type' => self::TYPE_INT],
        ],
    ];

    protected $webserviceParameters = [
        'objectsNodeName' => 'shiplico_colissimo_orders',
        'objectNodeName' => 'shiplico_colissimo_order',
        'fields' => [],
    ];
}
