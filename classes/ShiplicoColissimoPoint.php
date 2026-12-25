<?php

/**
 * A pickup point, as the official Colissimo module stores it. Its address is left out, because Shiplico does not need it.
 */
class ShiplicoColissimoPoint extends ObjectModel
{
    public $colissimo_id;

    public static $definition = [
        'table' => 'colissimo_pickup_point',
        'primary' => 'id_colissimo_pickup_point',
        'fields' => [
            'colissimo_id' => ['type' => self::TYPE_STRING],
        ],
    ];

    protected $webserviceParameters = [
        'objectsNodeName' => 'shiplico_colissimo_points',
        'objectNodeName' => 'shiplico_colissimo_point',
        'fields' => [],
    ];
}
