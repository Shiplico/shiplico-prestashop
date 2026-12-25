<?php

/**
 * Stands for the official module: the same name, a real version and the columns that Shiplico reads.
 */
class MondialRelay extends Module
{
    public function __construct()
    {
        $this->name = 'mondialrelay';
        $this->version = '4.3.1';
        $this->author = 'Test';
        parent::__construct();
        $this->displayName = 'Mondial Relay (test)';
        $this->description = 'Test';
    }

    public function install()
    {
        return parent::install()
            && Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS '._DB_PREFIX_.'mondialrelay_selected_relay (id_mondialrelay_selected_relay INT AUTO_INCREMENT PRIMARY KEY, id_order INT, selected_relay_num VARCHAR(6))')
            && Db::getInstance()->insert('mondialrelay_selected_relay', ['id_order' => 1, 'selected_relay_num' => '012345']);
    }
}
