<?php

/**
 * Keeps a copy of the delivery modes in the shop, with one carrier of PrestaShop for each mode.
 */
class ShiplicoDeliveryModes
{
    public const EVENT = 'delivery_modes.updated';

    public const SETTING_KEY = 'SHIPLICO_API_KEY';
    public const SETTING_COPY = 'SHIPLICO_DELIVERY_MODES';
    public const SETTING_CARRIERS = 'SHIPLICO_CARRIERS';

    private const MAX_AGE = 86400;
    private const RETRY_DELAY = 300;

    /** PrestaShop saves no longer name for a carrier. */
    private const NAME_LENGTH = 64;

    /** A buyer can choose the country France for an overseas territory, which has its own prices. */
    private const TERRITORIES = ['97133' => 'BL', '97150' => 'MF', '971' => 'GP', '972' => 'MQ', '973' => 'GF', '974' => 'RE', '975' => 'PM', '976' => 'YT', '986' => 'WF', '987' => 'PF', '988' => 'NC'];

    /**
     * Finds the mode of a carrier. A copy older than one day is read again first.
     */
    public static function find(int $idCarrier): ?array
    {
        $copy = self::read(self::SETTING_COPY);
        if ($copy && time() >= $copy['expiresAt'] && Configuration::getGlobalValue(self::SETTING_KEY)) {
            // The other visitors use the old copy during the call, and after a failure.
            self::save(self::SETTING_COPY, ['expiresAt' => time() + self::RETRY_DELAY] + $copy);
            try {
                self::refresh();
                $copy = self::read(self::SETTING_COPY);
            } catch (ShiplicoApiException $exception) {
                PrestaShopLogger::addLog('Shiplico does not give the delivery modes. '.$exception->getMessage(), 3, $exception->getCode());
            }
        }

        $carrier = new Carrier($idCarrier);
        $id = array_search((int) $carrier->id_reference, self::read(self::SETTING_CARRIERS), true);
        foreach ($copy['modes'] ?? [] as $mode) {
            if ($mode['id'] === $id) {
                return $mode;
            }
        }

        return null;
    }

    /**
     * Reads the modes, then creates, renames and removes the carriers.
     *
     * @return string[] the names that PrestaShop does not accept
     *
     * @throws ShiplicoApiException
     */
    public static function refresh(): array
    {
        // The webhook opens one shop, but the carriers are for every shop of a multistore.
        $idShop = Shop::isFeatureActive() && Shop::CONTEXT_SHOP === Shop::getContext() ? Shop::getContextShopID() : null;
        $modes = (new ShiplicoApi((string) Configuration::getGlobalValue(self::SETTING_KEY), Context::getContext()->language->iso_code))->getDeliveryModes();
        $carriers = self::read(self::SETTING_CARRIERS);
        if ($idShop) {
            Shop::setContext(Shop::CONTEXT_ALL);
        }
        $kept = [];
        $refused = [];
        foreach ($modes as $mode) {
            if (!Validate::isCarrierName($mode['name']) || Tools::strlen($mode['name']) > self::NAME_LENGTH) {
                $refused[] = $mode['name'];
                continue;
            }
            $carrier = isset($carriers[$mode['id']]) ? Carrier::getCarrierByReference($carriers[$mode['id']]) : null;
            $kept[$mode['id']] = $carrier ? self::rename($carrier, $mode) : self::create($mode);
        }
        self::save(self::SETTING_CARRIERS, $kept);
        self::save(self::SETTING_COPY, ['modes' => $modes, 'expiresAt' => time() + self::MAX_AGE]);
        self::deleteCarriers(array_diff($carriers, $kept));
        if ($idShop) {
            Shop::setContext(Shop::CONTEXT_SHOP, $idShop);
        }

        return $refused;
    }

    public static function deleteAll(): void
    {
        self::deleteCarriers(self::read(self::SETTING_CARRIERS));
        Configuration::deleteByName(self::SETTING_CARRIERS);
        Configuration::deleteByName(self::SETTING_COPY);
    }

    /**
     * Gives what the buyer pays, in cents, or nothing when the mode does not go to this address.
     *
     * @param float $weight in grams
     * @param int   $goods  the amount of the goods, in cents
     */
    public static function price(array $mode, string $country, string $postalCode, float $weight, int $goods): ?int
    {
        $postalCode = str_replace(' ', '', $postalCode);
        if ('FR' === $country) {
            $country = self::TERRITORIES[$postalCode] ?? self::TERRITORIES[substr($postalCode, 0, 3)] ?? $country;
        }

        $found = null;
        foreach ($mode['prices'] as $price) {
            if ($price['country'] === $country && $weight <= $price['maxWeight'] && (!$found || $price['maxWeight'] < $found['maxWeight'])) {
                $found = $price;
            }
        }
        if (!$found) {
            return null;
        }

        return isset($mode['freeFrom']) && $goods >= $mode['freeFrom'] ? 0 : (int) $found['amount'];
    }

    private static function create(array $mode): int
    {
        $carrier = new Carrier();
        $carrier->active = true;
        $carrier->is_module = true;
        $carrier->shipping_external = true;
        $carrier->external_module_name = 'shiplico';
        $carrier->need_range = true;
        $carrier->shipping_handling = false;
        $carrier->shipping_method = Carrier::SHIPPING_METHOD_WEIGHT;
        self::describe($carrier, $mode);
        $carrier->add();

        // PrestaShop hides a carrier without a range, even when a module gives its price.
        $range = new RangeWeight();
        $range->id_carrier = $carrier->id;
        $range->delimiter1 = 0;
        $range->delimiter2 = 100000;
        $range->add();
        foreach (Zone::getZones() as $zone) {
            $carrier->addZone($zone['id_zone']);
        }
        $carrier->setGroups(array_column(Group::getGroups(Context::getContext()->language->id), 'id_group'));

        // PrestaShop reads the reference in the database.
        $reference = (int) (new Carrier($carrier->id))->id_reference;
        // Without these rows, the buyer has no way to pay with this carrier.
        foreach (PaymentModule::getInstalledPaymentModules() as $payment) {
            foreach (Shop::getShops(true, null, true) as $idShop) {
                Db::getInstance()->insert('module_carrier', ['id_module' => (int) $payment['id_module'], 'id_shop' => (int) $idShop, 'id_reference' => $reference], false, true, Db::INSERT_IGNORE);
            }
        }

        return $reference;
    }

    /**
     * Keeps the other choices of the merchant, such as the logo, the groups and the taxes.
     */
    private static function rename(Carrier $carrier, array $mode): int
    {
        self::describe($carrier, $mode);
        $carrier->update();

        return (int) $carrier->id_reference;
    }

    private static function describe(Carrier $carrier, array $mode): void
    {
        $carrier->name = $mode['name'];
        $text = preg_replace('/[<>={}]/', '', (string) ($mode['description'] ?? '')) ?: $mode['carrierName'];
        $carrier->delay = array_fill_keys(Language::getIDs(false), $text);
    }

    /**
     * The old orders still need their carrier, so PrestaShop only hides it.
     *
     * @param int[] $references
     */
    private static function deleteCarriers(array $references): void
    {
        foreach ($references as $reference) {
            $carrier = Carrier::getCarrierByReference($reference);
            if ($carrier) {
                $carrier->deleted = true;
                $carrier->update();
            }
        }
    }

    private static function read(string $setting): array
    {
        return json_decode((string) Configuration::getGlobalValue($setting), true) ?: [];
    }

    private static function save(string $setting, array $value): void
    {
        // PrestaShop removes the tags of a setting.
        Configuration::updateGlobalValue($setting, json_encode($value, JSON_HEX_TAG));
    }
}
