# Shiplico for PrestaShop

[![CI](https://github.com/Shiplico/shiplico-prestashop/actions/workflows/ci.yml/badge.svg)](https://github.com/Shiplico/shiplico-prestashop/actions/workflows/ci.yml)

This module connects a PrestaShop shop to [Shiplico](https://github.com/Shiplico). It covers the two parts of a delivery:

- **At the checkout**: your buyers see the carriers of the shop, with the price for their address and the weight of their cart.
- **After the payment**: Shiplico reads the orders with their pickup points, checks the addresses and makes the labels.

## About

You write the delivery modes once, in Shiplico. The module creates one carrier of PrestaShop for each mode and gives its price for each cart. The prices are in the shop, so the shop keeps selling if Shiplico is stopped.

Shiplico reads the orders through the web service of PrestaShop. The web service does not show the pickup points that the official Mondial Relay and Colissimo modules save. This module makes them readable.

Without the module, Shiplico still reads the orders, but the delivery modes and the pickup points are missing.

## Compatibility

| | Versions |
|---|---|
| PrestaShop | 1.7.8 to 9 |
| PHP | 7.1.3 or later |
| Mondial Relay module (`mondialrelay`) | 3.0.0 or later |
| Colissimo module (`colissimo`) | 1.0.0 or later |

The tests run on PrestaShop 1.7.8, 8.2 and 9.0. They use small stand-ins for the two official modules, with the same tables. Try the module on a copy of your shop before you install it in production.

## Multistore compatibility

The module has one API key for all the shops of a multistore, so they show the same delivery modes. The key of the web service decides which shops Shiplico can read. The tests run on one shop only.

## Installation

1. Download `shiplico.zip` from the [last release](https://github.com/Shiplico/shiplico-prestashop/releases).
2. Import the archive in **Modules > Module Manager > Upload a module**.
3. Enable the web service in **Advanced Parameters > Webservice**.
4. Create a key of the web service with the [permissions below](#permissions-of-the-key-of-the-web-service).
5. In Shiplico, click **Add a shop**, choose **PrestaShop**, then give the address of the shop and the key.

## Carriers at the checkout

1. In Shiplico, open **Delivery modes** and create the modes: a name, a carrier, a delay, and a price for each country and weight.
2. Open **API keys** and create a key. The API is in the plans Pro, Business and Scale.
3. In PrestaShop, open the configuration of the module, paste the key, then save.

The module creates the carriers in **Shipping > Carriers**, for every zone, every group and every payment module. You can then change their logo, their groups and their tax rule. The name and the delay come from Shiplico, and the shop writes them again after each change. PrestaShop accepts names of at most 64 characters.

The price follows the country and the postal code of the buyer, the weight of the cart and the price of the products after the discounts. It includes the taxes: if you give a tax rule to the carrier, PrestaShop shows their amount and the total stays the same. The checkout hides a mode that has no price for the country, that does not accept the weight, or that has another currency than the cart. A product without a weight counts as zero, so give a weight to every product.

Set the free shipping of **Shipping > Preferences** to 0. Each delivery mode has its own free amount in Shiplico.

When you change a mode in Shiplico, a shop in `https://` reads the modes again after a few seconds. Another shop reads them once a day, or when you save the key again.

To remove the delivery modes from the checkout, save an empty key.

## Permissions of the key of the web service

Tick only **View (GET)** for these resources:

```text
addresses
carriers
configurations
countries
currencies
customers
order_carriers
order_details
order_states
orders
shiplico_colissimo_orders
shiplico_colissimo_points
shiplico_mondial_relay
```

The three `shiplico_*` resources come from this module. They refuse every change. A resource is absent when its official module is not installed.

`currencies` and `order_details` serve the customs declarations. Without them, type the articles of these orders in Shiplico.

To send the tracking numbers back to the shop, add **Modify (PUT)** on `order_carriers`.

## Tables read

| Resource | Table | Official module |
|---|---|---|
| `shiplico_mondial_relay` | `mondialrelay_selected_relay` | Mondial Relay |
| `shiplico_colissimo_orders` | `colissimo_order` | Colissimo |
| `shiplico_colissimo_points` | `colissimo_pickup_point` | Colissimo |

## Uninstallation

Uninstall the module and delete the two keys. The module removes its carriers and its settings. The old orders keep the name of their carrier. The official modules are not changed.

## Development

Build the archive that PrestaShop imports:

```bash
make zip
```

Start a new shop with Docker, install the module in it, read the points and buy with a delivery mode:

```bash
make test VERSION=8.2
```

The test uses the last commit, not the files that are not committed yet.

### Release

The commits follow [Conventional Commits](https://www.conventionalcommits.org/). To publish a version, merge `main` into `stable`:

```bash
git switch stable
git merge main
git push
```

GitHub runs the tests, then chooses the number from the commits: `fix` changes `0.0.1`, `feat` changes `0.1.0`, and `feat!` changes `1.0.0`. It writes the changelog and creates the release.

## Reporting issues

Open an [issue](https://github.com/Shiplico/shiplico-prestashop/issues) with the version of PrestaShop, the version of the official module and the answer of the web service. Remove the names and addresses of the buyers first.

## License

This module is released under the [Academic Free License 3.0](LICENSE.md).
