# Shiplico for PrestaShop

[![CI](https://github.com/Shiplico/shiplico-prestashop/actions/workflows/ci.yml/badge.svg)](https://github.com/Shiplico/shiplico-prestashop/actions/workflows/ci.yml)

This module lets [Shiplico](https://github.com/Shiplico) read the pickup points of your PrestaShop orders.

## About

Shiplico reads the orders of a shop through the web service of PrestaShop. The web service does not show the pickup points that the official Mondial Relay and Colissimo modules save. This module makes them readable.

The module writes nothing to the shop. It adds no table, no page and no script to the checkout, so the shop keeps selling if Shiplico is stopped.

Without the module, Shiplico still reads the orders, but the pickup points are missing.

## Compatibility

| | Versions |
|---|---|
| PrestaShop | 1.7.8 to 9 |
| PHP | 7.1.3 or later |
| Mondial Relay module (`mondialrelay`) | 3.0.0 or later |
| Colissimo module (`colissimo`) | 1.0.0 or later |

The tests run on PrestaShop 1.7.8, 8.2 and 9.0. They use small stand-ins for the two official modules, with the same tables. Try the module on a copy of your shop before you install it in production.

## Multistore compatibility

The module has no setting, so it works the same way in each shop of a multistore. The key of the web service decides which shops Shiplico can read.

## Installation

1. Download `shiplico.zip` from the [last release](https://github.com/Shiplico/shiplico-prestashop/releases).
2. Import the archive in **Modules > Module Manager > Upload a module**.
3. Enable the web service in **Advanced Parameters > Webservice**.
4. Create a key with the permissions of the next section.
5. In Shiplico, click **Add a shop**, choose **PrestaShop**, then give the address of the shop and the key.

## Permissions of the key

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

Uninstall the module and delete the key. There is no data to clean in the shop. The official modules are not changed.

## Development

Build the archive that PrestaShop imports:

```bash
make zip
```

Start a new shop with Docker, install the module in it and read the points:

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
