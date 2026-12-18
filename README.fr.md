[English](README.md) | [Español](README.es.md) | **Français** | [Deutsch](README.de.md)

# Trusteed AgenticTools pour PrestaShop

Les agents IA sont un nouveau type d'acheteur en ligne. Avec Trusteed, le réseau qui met en relation les entreprises et les agents, ils peuvent acheter dans votre boutique selon vos conditions.

- Définissez vos règles métier : qui peut acheter, jusqu'à quel montant, quelles catégories vous ne proposez pas aux agents, des limites de prix, des niveaux de stock qui vous protègent des agents frauduleux, et plus encore.
- Recevez des reçus signés. Chaque achat qu'un agent effectue par MCP via Trusteed génère un reçu signé cryptographiquement et vérifiable, dans lequel toute modification ultérieure de son contenu est détectée. Il enregistre ce que l'agent a fait ; à lui seul, ce n'est pas une signature ni un horodatage électroniques qualifiés, il n'est donc pas une preuve de litige prête à être présentée à une banque ou à un tribunal.
- Voyez ce que font les agents : combien ils dépensent, ce qu'ils achètent et à quelle fréquence.
- Bloquez les agents qui semblent dangereux ou qui posent problème.
- Acceptez des achats en monnaies numériques grâce au protocole X402.
- Laissez agents et marchands échanger directement, de pair à pair.
- Vérifiez si les agents peuvent réellement acheter aujourd'hui dans votre boutique : le tableau de bord Agent Readiness affiche trois vues indépendantes (ce que disent les autres, ce que vous promettez par rapport à ce que vous faites, et ce que nous avons observé) et ne les fusionne jamais en un seul score.

## Guide vidéo

Présentation du module : installation, connexion de votre boutique et utilisation de chaque panneau (vidéo en anglais).

[![Voir le guide vidéo (en anglais)](https://img.youtube.com/vi/cJAefKjvIn4/maxresdefault.jpg)](https://youtu.be/cJAefKjvIn4)

[Anglais (English)](https://youtu.be/cJAefKjvIn4)

## Captures d'écran

| Accueil                                       | Score de confiance                                 | Merchant Center: Commandes                             |
| --------------------------------------------- | -------------------------------------------------- | ------------------------------------------------------- |
| ![Accueil](screenshots/01-home-dashboard.png) | ![Score](screenshots/02-trust-score-breakdown.png) | ![Commandes](screenshots/03-merchant-center-orders.png) |

| Merchant Center: Moyens de paiement                       | Merchant Center: Certifications                                     | Mes Ventes                                        |
| ---------------------------------------------------------- | -------------------------------------------------------------------- | ------------------------------------------------- |
| ![Paiements](screenshots/03b-merchant-center-payments.png) | ![Certifications](screenshots/04-merchant-center-certifications.png) | ![Mes Ventes](screenshots/05-my-sales-orders.png) |

| Reçus de confiance (Mes Ventes → Ventes IA)       | Agents                               |
| ------------------------------------------------- | ------------------------------------ |
| ![Reçus](screenshots/06-my-sales-ai-receipts.png) | ![Agents](screenshots/07-agents.png) |

| Détail du reçu: téléchargement en ZIP                                  | Agent Readiness                                        |
| ----------------------------------------------------------------------- | ------------------------------------------------------ |
| ![Téléchargement du reçu](screenshots/08-my-sales-receipt-download.png) | ![Agent Readiness](screenshots/09-agent-readiness.png) |

Chaque achat qu'un agent effectue par MCP via Trusteed génère un reçu de confiance signé, un enregistrement dans lequel toute modification ultérieure est détectée, répertorié sous **Mes Ventes → Ventes IA**. Cliquez sur une ligne pour voir le détail : ID de l'agent, outil appelé, hachages d'entrée et de sortie, JWS. Vous pouvez aussi télécharger le reçu au format ZIP et le conserver comme votre propre preuve de ce que l'agent a fait. Le reçu est signé par un JWS Ed25519, de sorte que toute modification ultérieure de son contenu reste détectable. Ce n'est pas une signature ni un cachet électronique qualifié : aucun certificat délivré par un QTSP ni horodatage qualifié ne se trouve derrière lui aujourd'hui, il ne bénéficie donc à lui seul d'aucune présomption de validité juridique. Les autres voies d'achat (ACP REST, WebMCP, paiement dans le navigateur) sont mesurées séparément. La couverture mesurée est publiée sur /status et /api/v1/health (`trust_receipt_coverage`).

## Fonctionnalités

Trusteed AgenticTools réunit Trust Center, Merchant Center, les outils agentiques MCP et l'application des règles au checkout dans un seul module PrestaShop.

- Trust Center : reçus de confiance signés, clés de signature, journal d'audit, détail du score de confiance.
- Merchant Center : commandes, moyens de paiement, agents, règles de checkout, statut de certification et NLWeb.
- 5 outils MCP natifs pour l'extension PrestaShop MCP Server (marketplace ID 96617) : `trusteed_sign_trust_receipt`, `trusteed_verify_agent_signature`, `trusteed_dispatch_payment_acp`, `trusteed_dispatch_payment_ap2`, `trusteed_dispatch_payment_x402`. Les agents (Claude Desktop et d'autres) peuvent signer des reçus et déclencher des paiements directement depuis PrestaShop.
- Application des règles au checkout : les règles du marchand (montant maximal, pays bloqués, horaires d'ouverture et plus) s'appliquent à chaque checkout, qu'il vienne d'un agent ou d'un humain.
- Évaluateur de soupape de sécurité hors ligne : applique localement les mêmes règles universelles lorsque l'API distante des règles est inaccessible, au lieu d'un repli général qui autorise ou bloque tout.
- Auto-enregistrement en libre-service : enregistrement de la boutique auprès de Trusteed en un clic. Vous pouvez aussi saisir vos identifiants manuellement.
- Comportement configurable en cas de panne : lorsque l'API de règles est injoignable et qu'aucun instantané local récent n'existe, le module est livré en mode `balanced`. Il laisse passer le checkout et journalise cette décision. Réglez `TRUSTEED_CEL_FALLBACK_MODE` sur `strict` pour le bloquer à la place.

## Compatibilité

| Composant  | Plage déclarée                                                 | Réellement vérifié sur                                                                                       |
| ---------- | -------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------ |
| PrestaShop | 8.0.0 – 9.99.99 (`ps_versions_compliancy` dans `trusteed.php`) | 8.2.0 (toutes les captures d'écran de ce README ; pas encore de tests E2E automatisés sur d'autres versions) |
| PHP        | 8.1+                                                           | 8.1, 8.2                                                                                                     |

La plage 8.0.0–9.99.99 est ce que le module _déclare_ au gestionnaire de modules de
PrestaShop. Elle n'a pas été testée de bout en bout au-delà de 8.2.0. Il n'existe pas
encore de CI exécutant PHPUnit sur plusieurs versions de PrestaShop ; considérez le support
de la 9.x comme non vérifié jusqu'à ce que ce soit le cas.

## Prérequis

- PrestaShop 8.0.0 ou supérieur
- PHP 8.1 ou supérieur
- Un compte Trusteed ([inscrivez-vous gratuitement sur trusteed.xyz](https://trusteed.xyz))

## Installation

### Téléversement manuel

1. **Téléchargez le `.zip` installable** depuis la dernière Release GitHub :
   [**⬇ Télécharger la dernière version**](https://github.com/Trusteedxyz/agentic-commerce-prestashop/releases/latest)
   ou parcourez toutes les versions sur la [page des Releases](https://github.com/Trusteedxyz/agentic-commerce-prestashop/releases).
2. Dans votre **Back Office** PrestaShop : **Modules → Gestionnaire de modules → Téléverser un module**.
3. Sélectionnez le `.zip` téléchargé et cliquez sur **Téléverser ce module**.
4. Cliquez sur **Configurer**.

### Depuis les sources (compiler le zip vous-même)

```bash
git clone https://github.com/Trusteedxyz/agentic-commerce-prestashop.git
cd agentic-commerce-prestashop
bash bin/build-zip.sh   # génère dist/trusteed-agentic-commerce-prestashop-<version>.zip
```

Le module intègre un autoloader PSR-4 de secours pour l'espace de noms `Trusteed\`, il fonctionne donc même sans dossier `vendor/`. Le script de build n'en inclut pas, et `composer install` est facultatif.

### Via Composer (facultatif, pour l'outillage IDE / le développement local)

```bash
git clone https://github.com/Trusteedxyz/agentic-commerce-prestashop.git trusteed
cd trusteed
composer install --no-dev --optimize-autoloader
```

Téléversez ensuite le dossier `trusteed/` obtenu sous forme de `.zip`, comme décrit plus haut. Vous pouvez l'ignorer pour une installation de production, voir la note sur l'autoloader de secours ci-dessus.

## Configuration

1. Connectez-vous à votre **Back Office** PrestaShop.
2. Allez dans **Modules → Trusteed AgenticTools → Configurer**.
3. Cliquez sur **Auto-enregistrer cette boutique** (enregistrement en un clic qui remplit automatiquement le Merchant ID et le secret), ou saisissez manuellement votre **Merchant ID** et votre **secret S2S** depuis [trusteed.xyz/dashboard/settings](https://trusteed.xyz/dashboard/settings).
4. Enregistrez. Les valeurs sont validées (point de terminaison HTTPS, secret de 64 caractères hexadécimaux) puis stockées. Enregistrer ne contacte **pas** Trusteed ; seul **Auto-enregistrer cette boutique** effectue un appel réel.

### Clés de configuration

| Clé                            | Par défaut                 | Rôle                                                                                                                                                                                                              |
| ------------------------------ | -------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `TRUSTEED_API_BASE`            | `https://api.trusteed.xyz` | Point de terminaison du backend Trusteed                                                                                                                                                                          |
| `TRUSTEED_CEL_MERCHANT_ID`     | _(vide)_                   | Merchant ID délivré par Trusteed                                                                                                                                                                                  |
| `TRUSTEED_EMBED_S2S_SECRET`    | _(vide)_                   | Secret serveur-à-serveur pour l'API embed/enforcement                                                                                                                                                             |
| `TRUSTEED_BOOTSTRAP_TOKEN`     | _(vide)_                   | Jeton embed-bootstrap hérité (remplacé par l'auto-enregistrement)                                                                                                                                                 |
| `TRUSTEED_CEL_ENABLED`         | `0`                        | Interrupteur général de l'application des règles au checkout. Tant qu'il vaut `0`, aucune règle n'est évaluée sur aucun checkout                                                                                  |
| `TRUSTEED_CEL_INSTALLATION_ID` | _(vide)_                   | ID d'installation pour l'instantané signé des règles                                                                                                                                                              |
| `TRUSTEED_CEL_HMAC_SECRET`     | _(vide)_                   | Secret HMAC pour les appels d'instantané et d'évaluation des règles                                                                                                                                               |
| `TRUSTEED_CEL_FALLBACK_MODE`   | `balanced`                 | Comportement lorsque l'API de règles est injoignable et qu'aucun instantané local n'existe : `balanced` et `permissive` laissent passer le checkout et journalisent l'autorisation par défaut, `strict` le bloque |

Ajoutés dans la 2.3.18, tous désactivés par défaut :

| Clé                                | Par défaut | Rôle                                                                                                                                |
| ---------------------------------- | ---------- | ----------------------------------------------------------------------------------------------------------------------------------- |
| `TRUSTEED_AGENT_QUOTE_ENABLED`     | `0`        | Devis de livraison signé pour les agents                                                                                            |
| `TRUSTEED_AGENT_DISCOVERY_ENABLED` | `0`        | Documents de découverte et `/llms.txt` sur votre domaine (nécessite les URL simplifiées et que `/.well-known/` arrive à PrestaShop) |
| `TRUSTEED_WEBMCP_STOREFRONT_TOOLS` | `0`        | Outils WebMCP en lecture seule sur la page d’accueil, les pages de catégorie et la fiche produit                                                            |
| `TRUSTEED_STORE_SLUG`              | —          | Nom court de la boutique, renseigné par Trusteed                                                                                    |

Ajouté dans la 2.3.19, désactivé par défaut : `TRUSTEED_WEBMCP_BRIDGE_ENABLED` (`0`). Avec `1`, la boutique charge depuis `trusteed.xyz` le pont WebMCP de Trusteed (version 0.3.5, empreinte d’intégrité fixée) : les navigateurs des visiteurs demandent ce script externe, qui envoie à `trusteed.xyz` des événements d’usage (nom de l’outil, mode d’enregistrement, version du pont, durée ou code d’erreur, user agent, nom court de la boutique ; ni compte, ni panier, ni contenu de page), sauf si le navigateur envoie Do Not Track ou Global Privacy Control. Il n’y a pas d’interrupteur distinct pour cette télémétrie. Pour l’activer, mettez `1` dans la table `configuration` et videz le cache ; cette version n’a pas d’interrupteur pour lui dans la page de réglages du module.

L'application des règles reste totalement inerte jusqu'à ce que `TRUSTEED_CEL_ENABLED` vaille `1` **et** que les trois clés `TRUSTEED_CEL_MERCHANT_ID`, `TRUSTEED_CEL_INSTALLATION_ID` et `TRUSTEED_CEL_HMAC_SECRET` soient renseignées. S'il en manque une, le module laisse passer tous les checkouts sans évaluer une seule règle.

## Pages d'administration

Après l'installation, un menu **Trusteed** apparaît dans la barre latérale du Back Office PrestaShop. Seul l'anglais dispose de libellés traduits : dans toutes les autres langues, y compris le français, la barre latérale affiche les libellés espagnols reproduits ci-dessous.

| Page                         | Description                                                                 |
| ---------------------------- | --------------------------------------------------------------------------- |
| Inicio                       | Aperçu de la réputation et des ventes récentes                              |
| Mis ventas                   | Liste des commandes et reçus de confiance IA                                |
| Agentes                      | Identités des agents connectés                                              |
| Mis reglas                   | Règles d'application au checkout                                            |
| Métodos de pago              | Moyens de paiement que les agents peuvent utiliser au checkout              |
| Confianza                    | Score de confiance, reçus signés, clés de signature, journal d'audit        |
| Ajustes                      | Paramètres du module et auto-enregistrement                                 |
| Centro de comercio           | Hors du menu : commandes, moyens de paiement, agents, certifications, NLWeb |
| Seguridad                    | Hors du menu : journal d'audit et alertes d'anomalies                       |
| ¿Pueden comprar los agentes? | Hors du menu : si les agents peuvent réellement acheter dans cette boutique |

## FAQ

**Quelles données sont envoyées ?** Uniquement ce dont ont besoin les règles d'application et les reçus de confiance : montants des commandes, pays et identité de l'agent. Aucune donnée de carte bancaire ne transite jamais par Trusteed. Toutes les communications passent par HTTPS.

**Quels agents sont pris en charge ?** Tout agent connecté via l'extension PrestaShop MCP Server (marketplace ID 96617), y compris Claude Desktop et d'autres clients compatibles MCP.

**Cela ralentit-il ma boutique ?** Non. L'application des règles au checkout ne s'exécute de façon synchrone qu'à la validation de la commande, avec un repli local hors ligne lorsque l'API distante est inaccessible.

## Le tableau de bord de préparation agentique

**Les agents me trouvent-ils ?** est une page de votre panneau
d'administration. Elle répond à une seule question : lorsqu'un agent d'achat IA
visite votre boutique, trouve-t-il ce que vous croyez qu'il trouve ?

La page n'affiche jamais de note unique. Elle a trois colonnes et ne les moyenne
pas, car elles répondent à des questions différentes et peuvent se contredire :

| Colonne                                                    | Ce que c'est                                                                                                                                                                                |
| ---------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Ce que dit un tiers**                                    | Le verdict d'un scanner externe, cité tel quel. Nous ne le convertissons jamais dans une échelle à nous, car convertir la note d'un autre reviendrait à corriger notre propre copie            |
| **Ce que vous dites correspond-il à ce que vous faites ?** | 16 vérifications qui confrontent ce que votre boutique **annonce** à ce qu'elle **répond réellement**. Aucun scanner externe ne peut faire cette partie, car elle exige vos identifiants |
| **Ce que nous avons vu passer**                            | Le trafic agentique réel sur la période choisie : quels agents sont venus, quels outils ils ont utilisés, jusqu'où ils sont allés et où ils ont échoué                                      |

Si une vérification n'a pas pu être faite, la page la signale comme **non
vérifiée** et en donne le motif. Elle n'est jamais écartée ni comptée comme
réussie. « Nous n'avons pas pu regarder » et « nous avons regardé et tout allait
bien » sont deux réponses distinctes, et la page vous dit laquelle vous lisez.

### Ce que vérifie chaque contrôle

| Contrôle | Ce qu'il détecte                                                                  |
| -------- | --------------------------------------------------------------------------------- |
| C1       | Vous annoncez des outils que votre boutique ne sert pas                           |
| C2       | Vous annoncez un protocole de paiement dont le point de terminaison ne répond pas |
| C3       | Le prix du catalogue n'est pas le prix facturé                                    |
| C4       | Annoncé disponible alors que ce n'est pas le cas                                  |
| C5       | Votre politique de retour dit des choses différentes selon la source              |
| C6       | Vous annoncez comme disponible quelque chose qui est désactivé                    |
| C7       | Des règles activées qui ne peuvent pas agir faute de données                      |
| C8       | Vos règles observent mais ne bloquent pas                                         |
| C9       | La méthode d'identification que vous annoncez ne fonctionne pas                   |
| C10      | Un agent peut acheter n'importe quel montant sans votre confirmation              |
| C11      | Le point de vente utilise des règles expirées                                     |
| C12      | Des opérations sans reçu signé                                                    |
| C13      | Des adresses annoncées qui ne fonctionnent pas                                    |
| C14      | Les agents voient des données périmées de votre boutique                          |
| C15      | Des justificatifs d'identité sur le point d'expirer                               |
| C16      | Le délai de livraison promis n'est pas celui que vous tenez                       |

Certains contrôles ont besoin de plus que vos réglages, et la page le dit au lieu
de laisser un vide :

- Nécessite une boutique connectée (C3, C4, C5, C14). Ces contrôles comparent
  avec votre catalogue réel, et sans identifiants il n'y a rien à comparer.
- Nécessite des commandes livrées (C16). Il compare ce que vous promettez à ce
  que vous avez tenu, ce qui exige un historique.
- Rien à comparer cette fois. C12, par exemple, n'a rien à vérifier tant qu'un
  agent n'a pas finalisé un achat. Ce n'est pas un échec.

Les contrôles s'exécutent une fois par jour et la page affiche chaque résultat
avec sa date, pour qu'un verdict d'hier ressemble à un verdict d'hier. Un « tout va
bien » mis en cache et présenté comme actuel serait exactement l'auto-illusion
que cette page existe pour débusquer.

## Historique des versions

### 2.3.19

- Ajouté, désactivé par défaut : pont WebMCP de Trusteed optionnel sur la boutique (`TRUSTEED_WEBMCP_BRIDGE_ENABLED`, version 0.3.5, chargé depuis `trusteed.xyz` avec une empreinte d’intégrité fixée). Pas d’interrupteur dans la page de réglages dans cette version.
- Modifié : les outils WebMCP en lecture seule fonctionnent aussi sur les pages de catégorie ; les scripts d’outils fournis s’enregistrent dans `window.toolManager` si le navigateur l’expose, et sinon dans `modelContext`.
- Modifié : le `/llms.txt` servi sur votre domaine (avec la découverte activée) décrit maintenant les étapes d’achat de l’agent : achat invité, aperçu et caractère définitif du total, options de paiement et lien d’approbation de l’acheteur.
- Après la mise à jour, utilisez « Mettre à niveau » dans l’administration PrestaShop. Aucune étape de base de données.

### 2.3.18

- Ajouté, désactivé par défaut : devis de livraison signé pour les agents, documents de découverte sur votre domaine et outils WebMCP en lecture seule sur la page d’accueil et la fiche produit.
- La découverte s’active dans les réglages du module, sous « Discovery by AI agents ».
- Modifié : la clé Webservice en lecture seule lit aussi les langues de la boutique (`languages`, GET uniquement) ; la mise à niveau ajoute cette permission à une clé existante.
- Corrigé : `/.well-known/ucp` trouve désormais votre boutique.
- Après la mise à jour, utilisez « Mettre à niveau » dans l’administration PrestaShop.

### 2.3.17

- Sécurité : la mise à niveau remplace désormais la surcharge de paiement que les mises à jour précédentes laissaient inchangée (GHSA-2j2x-5q52-g48m).
- Si le paiement ou la mise à niveau échoue avec `Declaration of PaymentModule::validateOrder(...) must be compatible` (surcharge de la 2.3.6 ou antérieure), supprimez d'abord `override/classes/PaymentModule.php` (si d'autres modules l'utilisent, seulement les méthodes marquées `module: trusteed`) et `var/cache/*/class_index.php`.
- Corrigé : l'installation neuve des versions 2.3.15 et 2.3.16 s'arrêtait sur une erreur SQL.
- Après avoir mis à jour les fichiers du module, cliquez sur Mettre à niveau dans le back-office PrestaShop, puis consultez Paramètres avancés > Logs.

### 2.3.16

- Ajouté : onglet « Agences avec accès » dans les Réglages du panneau : vous voyez quelles agences peuvent consulter les données de votre boutique, quand chacune y a accédé pour la dernière fois et son journal d'accès. Vous pouvez confirmer un accès en attente ou le retirer à tout moment.
- Ajouté : « Ventes par agent » : les ventes réalisées par des agents ces 30 derniers jours, par agent et par canal. Affiché lorsque Trusteed dispose des données.
- Ajouté : un sélecteur du niveau de confiance de vos règles pour les agents, et la possibilité de bloquer ou d'autoriser un agent précis.
- Modifié : les montants des règles s'affichent dans la devise de la boutique et non en centimes ; l'avertissement de champ obligatoire n'apparaît que si le champ manque.
- Modifié : lorsqu'un chiffre ne peut pas être mesuré, le panneau affiche « non mesuré » au lieu de 0.
- Modifié : textes plus clairs pour les actions des agents dans les reçus et dans les écrans de niveaux de confiance et d'agents.
- Aucun changement de base de données ni de réglages : rien à exécuter après la mise à jour.

### 2.3.15

- Modifié : nettoyage de la marque. Les métadonnées Composer utilisent désormais le nom Trusteed. Aucun changement de base de données ni de configuration : rien à exécuter après la mise à jour. Cette version contient aussi la 2.3.14.

### 2.3.14

- Ajouté : si le navigateur d'un agent signe ses requêtes vers votre boutique (RFC 9421 / Web Bot Auth) et que Trusteed vérifie la signature, le module la mémorise sur le serveur pendant 30 minutes et reconnaît encore la commande de l'agent si elle est envoyée sans signature. Après la mise à jour, utilisez Mettre à jour dans l'administration de PrestaShop.

Historique complet des changements : [CHANGELOG.md](CHANGELOG.md).

## Support

- E-mail support : support@trusteed.xyz
- Issues GitHub : [github.com/Trusteedxyz/agentic-commerce-prestashop/issues](https://github.com/Trusteedxyz/agentic-commerce-prestashop/issues)

## Licence

MIT. Voir [LICENSE](LICENSE) pour le texte complet.
