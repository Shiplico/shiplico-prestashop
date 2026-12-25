# Shiplico for PrestaShop

[![CI](https://github.com/Shiplico/shiplico-prestashop/actions/workflows/ci.yml/badge.svg)](https://github.com/Shiplico/shiplico-prestashop/actions/workflows/ci.yml)

This module lets [Shiplico](https://github.com/Shiplico) read the pickup points of your PrestaShop orders.

## About

Shiplico reads the orders of a shop through the web service of PrestaShop. The web service does not show the pickup points that the official Mondial Relay and Colissimo modules save. This module makes them readable.

The module writes nothing to the shop. It adds no table, no page and no script to the checkout, so the shop keeps selling if Shiplico is stopped.

Without the module, Shiplico still reads the orders, but the pickup points are missing.
