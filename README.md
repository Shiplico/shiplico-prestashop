# Module PrestaShop

Shiplico lit les commandes avec le service web de PrestaShop. Ce service ne montre pas les points relais
enregistrés par les modules officiels Mondial Relay et Colissimo. Le module `shiplico` les rend lisibles.

Le module n'écrit rien dans la boutique. Il n'ajoute ni table, ni page, ni script au tunnel de commande : la
boutique continue de vendre si Shiplico est arrêté.

## Installation

1. Compressez le dossier `shiplico` en ZIP, puis importez-le dans **Modules > Gestionnaire de modules**.
2. Activez le service web dans **Paramètres avancés > Service web**.
3. Créez une clé avec la seule permission **Afficher (GET)** sur ces ressources :
   `addresses`, `carriers`, `configurations`, `countries`, `customers`, `order_carriers`, `order_states`, `orders`,
   `shiplico_mondial_relay`, `shiplico_colissimo_orders`, `shiplico_colissimo_points`.
4. Pour renvoyer le numéro de suivi, ajoutez la permission **Modifier (PUT)** sur `order_carriers`.

## Compatibilité

Testez le module sur une copie de la boutique avant la production. Notez le résultat de chaque version dans la
matrice de compatibilité de Shiplico (`/compatibility`).

Tables lues : `mondialrelay_selected_relay`, `colissimo_order` et `colissimo_pickup_point`.

## Retour arrière

Désinstallez le module. Aucune donnée n'est à nettoyer. Les modules officiels ne sont pas modifiés.
