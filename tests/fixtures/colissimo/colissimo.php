<?php

/**
 * Stands for the official module: the same name, a real version and the columns that Shiplico reads.
 */
class Colissimo extends Module
{
    public function __construct()
    {
        $this->name = 'colissimo';
        $this->version = '2.0.0';
        $this->author = 'Test';
        parent::__construct();
        $this->displayName = 'Colissimo (test)';
        $this->description = 'Test';
    }

    public function install()
    {
        return parent::install()
            && Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS '._DB_PREFIX_.'colissimo_order (id_colissimo_order INT AUTO_INCREMENT PRIMARY KEY, id_order INT, id_colissimo_pickup_point INT)')
            && Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS '._DB_PREFIX_.'colissimo_pickup_point (id_colissimo_pickup_point INT AUTO_INCREMENT PRIMARY KEY, colissimo_id VARCHAR(8))')
            && Db::getInstance()->insert('colissimo_order', ['id_order' => 2, 'id_colissimo_pickup_point' => 1])
            && Db::getInstance()->insert('colissimo_pickup_point', ['colissimo_id' => '767600']);
    }
}
