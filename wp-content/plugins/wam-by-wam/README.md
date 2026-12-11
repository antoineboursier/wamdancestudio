# WAM by WAM

Fonctionnalités propres au site WAM Dance Studio. Ce plugin est versionné avec le dépôt et déployé avec lui (`.cpanel.yml`). Il ne doit pas dépendre du thème `wamV1`.

## Fonctionnalités

### Dossiers de la médiathèque (`includes/media-folders.php`)

Taxonomie `wam_dossier` sur les pièces jointes. Aucun fichier n'est déplacé. Création, renommage et suppression dans Médias > Dossiers.

### Paiement en espèces réservé à la boutique (`includes/cash-payment.php`)

**État : DÉSACTIVÉ** (constante `CashPayment::ENABLED = false`). Décision du 10/12/2026 : pas de paiement en espèces pour le week-end de vente au stand. Tant que l'interrupteur est à `false`, le moyen `cod` est retiré du paiement, même si « Paiement à la livraison » est coché dans WooCommerce. Une notice orange le signale dans WooCommerce > Réglages > Paiements.

**Pour le réactiver plus tard :**
1. Passer `ENABLED` à `true` dans `includes/cash-payment.php`, puis déployer le plugin (`.cpanel.yml`).
2. Dans WooCommerce > Réglages > Paiements, activer « Paiement à la livraison » et vérifier son titre (« Règlement en espèce ») et son champ « Instructions ».
3. Vérifier que les produits de la boutique sont dans la catégorie `produits-wam`.
4. En local : le garde-fou `wp-content/mu-plugins/000-wam-local-guard.php` ne laisse que le virement et le chèque. Pour tester les espèces en local, il faut y ajouter `cod` (fichier source : `.ddev/scripts/wam-local-guard.php`), après accord.
5. Tester une commande complète, puis passer la commande en « Terminée » pour vérifier la facture.

**Ce que fait le plugin (interrupteur à `true`) :** le moyen de paiement « Paiement à la livraison » de WooCommerce (identifiant `cod`), utilisé comme paiement en espèces, n'est proposé au moment de la commande **que si tous les articles du panier sont dans la catégorie `produits-wam`** (« Produits WAM »).

**Pourquoi :** une commande en espèces attend son règlement hors ligne. Elle n'est pas annulée automatiquement comme un virement. Un cours ou un stage payé en espèces bloquerait donc une place indéfiniment.

**Ce qu'il ne fait pas :**
- Il n'active pas le moyen de paiement : l'activation se fait à la main dans WooCommerce > Réglages > Paiements.
- Il ne touche pas aux commandes créées dans l'administration (Commandes > Ajouter), donc aux ventes au stand.
- Il n'affecte ni le virement, ni HelloAsso, ni les chèques.

**Où c'est affiché :** une notice est visible dans WooCommerce > Réglages > Paiements > Paiements, pour que la règle soit connue de qui configure les moyens de paiement.

**Vérification :** `ddev wp eval-file wp-content/plugins/wam-by-wam/tests/test-cash-payment.php`

**Points à connaître :**
- Le filtre compare les identifiants de produits à la catégorie. Le slug `produits-wam` doit rester identique en local et en production.
- Un panier vide ne propose pas les espèces (aucune commande possible sans article).
- La règle est vérifiée côté serveur à la validation de la commande, pas seulement à l'affichage.
