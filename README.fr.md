[English](README.md) | [Español](README.es.md) | **Français** | [Deutsch](README.de.md)

# Trusteed AgenticTools pour PrestaShop

Vérifiez d'abord votre boutique : <https://trusteed.xyz/en/audit> · Agences et intégrateurs : <https://trusteed.xyz/en/partners> (en anglais)

Les agents d'IA commencent à acheter pour le compte des personnes. Ce module vous permet de décider ce qu'un agent peut faire dans votre boutique PrestaShop et conserve une trace de ce qu'il a fait.

- **Vous fixez les limites.** Activez les règles de checkout adaptées à votre boutique : montant maximal de commande, pays, horaires d'ouverture, catégories ou produits bloqués, achats qui attendent votre approbation, et plus.
- **Vous gardez la trace.** Les achats d'agents menés à terme par les points d'accès MCP de Trusteed peuvent produire un reçu signé de ce que l'agent a fait. Vous le consultez et le téléchargez depuis votre back office.
- **Vous voyez qui agit.** Le panneau montre quels agents interagissent avec votre boutique, et vous pouvez bloquer ou autoriser un agent précis.
- **Vos autres clients ne sont pas pris au piège.** Si Trusteed est injoignable, un client qui achète sans agent n'est pas bloqué pour cette raison.

Trusteed ne manipule pas votre argent et ne reçoit jamais de numéros de carte : les paiements continuent de passer par votre propre prestataire de paiement.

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

Les achats d'agents menés à terme par les points d'accès MCP de Trusteed peuvent produire un reçu de confiance signé, un enregistrement dans lequel toute modification ultérieure est détectée, listé sous **Mis ventas → AI Sales** (Mes ventes → Ventes IA). Cliquez sur une ligne pour voir le détail : ID de l'agent, outil appelé, empreintes d'entrée et de sortie, JWS. Vous pouvez aussi télécharger le reçu au format ZIP et le conserver comme votre propre trace de ce que l'agent a fait. Le reçu est signé avec un JWS Ed25519 : toute modification ultérieure de son contenu peut donc être détectée. Ce n'est pas une signature ni un cachet électroniques qualifiés : aucun certificat émis par un PSCQ ni aucun horodatage qualifié ne le soutient aujourd'hui, il ne bénéficie donc pas à lui seul d'une présomption de validité juridique. Les autres voies d'achat (ACP REST, WebMCP, paiement dans le navigateur) sont mesurées à part. La couverture est mesurée et publiée sur [https://trusteed.xyz/status](https://trusteed.xyz/status) et [https://api.trusteed.xyz/api/v1/health](https://api.trusteed.xyz/api/v1/health) (`trust_receipt_coverage`).

## Fonctionnalités

Trusteed AgenticTools réunit règles de checkout, gestion des agents, reçus signés et outils optionnels pour agents dans un seul module PrestaShop.

### Disponible dès que votre boutique est connectée

- **Panneau du back office** : Inicio (Accueil), Mis ventas (Mes ventes : commandes et reçus signés, téléchargeables en ZIP), Agentes (bloquer ou autoriser un agent précis), Mis reglas (Mes règles), Métodos de pago (Moyens de paiement), Confianza (Confiance : score de confiance, clés de signature, journal d'audit) et Ajustes (Paramètres).
- **Auto-enregistrement en libre-service** : un clic connecte votre boutique à Trusteed et renseigne le Merchant ID, la clé serveur à serveur, l'Installation ID et la clé de signature. Si l'adresse de votre boutique était déjà enregistrée, le module prouve de lui-même que vous contrôlez le domaine, avec un fichier à usage unique. Vous pouvez aussi saisir vos identifiants à la main.
- **Événements de commande pour votre historique** : expéditions, livraisons et remboursements sont envoyés signés à Trusteed.
- **Soupape de sécurité hors ligne** : quand Trusteed ne répond pas, le module applique en local vos règles universelles (montant maximal de commande, pays bloqués, horaires d'ouverture, adresses de boîte postale, plafond des cartes cadeaux) à partir de la dernière copie signée de vos règles.
- **Avertissements, pas blocages** : le panneau vous avertit si l'add-on officiel PrestaShop MCP Server fonctionne sans authentification, ou si une commande est écrite via le Webservice sans passer par Trusteed.

### Règles de checkout (désactivées tant que vous ne les activez pas)

| Réglage | Ce qu'il fait | Par défaut |
| --- | --- | --- |
| **Protect my checkout** (Protéger mon checkout) | Applique vos règles au checkout. Les règles pour agents s'appliquent aux agents ; celles marquées pour tous ou pour les personnes s'appliquent aussi à vos autres clients. Nécessite que la boutique soit connectée. | Désactivé |
| **Require your approval for agent checkouts** (règle dans Mis reglas : exiger votre approbation pour les checkouts d'agent) | Un achat d'agent est retenu jusqu'à ce que vous l'approuviez. Vous le trouvez sous Mis ventas → To approve (À approuver). | Désactivé |
| **If Trusteed does not answer** (Si Trusteed ne répond pas) | Uniquement pour les checkouts d'agents : *Strict* les bloque, *Balanced* les laisse passer (seule une ligne est écrite dans le journal (log) de la boutique), *Permissive* les laisse passer. Un client sans agent n'est jamais bloqué parce que Trusteed est indisponible, quel que soit le mode. Dans tous les modes, un checkout d'agent est retenu si vos règles signées ne peuvent pas être chargées ou si leur signature ne correspond pas. | Balanced |
| **Signature of browser agents** (Signature des agents de navigateur) | Vérifie la signature (Web Bot Auth, RFC 9421) que le navigateur d'un agent peut joindre. *Observe* se contente de la vérifier et de l'enregistrer. *Enforce* reconnaît en plus un agent vérifié et traite une signature falsifiée comme un agent anonyme. | Observe |
| **Checkout tools for browser agents** (Outils de checkout pour agents de navigateur) | Depuis la page de commande, un agent qui parcourt votre boutique peut lire et mettre à jour le panier et demander à finaliser le checkout. Il ne passe jamais la commande : c'est l'acheteur qui la confirme. Un panier traité ainsi compte comme un checkout d'agent pour vos règles. | Désactivé |

### Découverte et données que vous pouvez partager (désactivées tant que vous ne les activez pas)

| Réglage | Ce qu'il fait | Par défaut |
| --- | --- | --- |
| **Discovery by AI agents** (Découverte par les agents d'IA) | Publie `/llms.txt` et les fichiers de découverte sous `/.well-known/` sur votre propre domaine pour que les agents sachent comment acheter chez vous. Nécessite des URL simplifiées, que `/.well-known/` arrive jusqu'à PrestaShop et que la boutique soit connectée. | Désactivé |
| **Let Trusteed read your catalogue** (Laisser Trusteed lire votre catalogue) | Crée une clé Webservice en lecture seule (un bouton, révocable) pour que Trusteed compare ce qui est dit aux agents avec votre catalogue réel (prix, stocks, déclinaisons, taxes). | Rien tant que vous n'appuyez pas sur le bouton |
| **PayPal** | Sous Métodos de pago, vous pouvez connecter votre propre compte PayPal ou envoyer à Trusteed le compte du module PayPal de PrestaShop. Trusteed reçoit alors le Client ID et le Secret de cette app PayPal. Les paiements vont sur votre propre compte PayPal. | Désactivé tant que vous ne le connectez pas |
| **Returns and withdrawal page** (Page de retours et de rétractation) | Indique à Trusteed l'adresse de la page contenant votre politique de retours, avec celle de vos conditions générales. | Rien si vous ne choisissez aucune page |

### Avec accompagnement (pas encore d'interrupteur dans le panneau)

Ces fonctions restent désactivées après l'installation ou la mise à jour. Trusteed les active avec vous lors de la mise en route.

- **Devis réel de livraison et de taxes pour les agents** : Trusteed demande à votre boutique, par une requête signée, combien coûterait un panier avec livraison et taxes. Le panier et l'adresse temporaires utilisés pour le calcul sont supprimés.
- **Outils d'achat en lecture seule sur votre vitrine** : recherche de produits et détail de produit (WebMCP) sur l'accueil, les catégories et la fiche produit. Aucune écriture.
- **Pont WebMCP de Trusteed** : permet aux agents de navigateur sans WebMCP natif d'utiliser ces outils. Le module charge depuis `trusteed.xyz` une version figée et contrôlée par empreinte d'intégrité ; voyez la note des clés de configuration sur ce qu'il envoie.

### Facultatif : add-on PrestaShop MCP Server

Le panneau et la protection du checkout fonctionnent sans lui. Si vous installez l'add-on officiel (marketplace ID 96617), le module ajoute pour les agents l'outil `verify_agent_signature`. Un outil de paiement x402 est également inclus : il est en test (sans argent réel) et désactivé par défaut.

Les outils dont le nom commence par `trusteed_` sont des outils de back-office pour le commerçant : un employé de la boutique les utilise via l'add-on, et ils exigent un employé connecté et le secret serveur à serveur du module. Ce ne sont pas des outils pour les agents acheteurs, qui achètent via les points d'accès MCP de Trusteed et, si vous les activez, via les outils WebMCP de votre vitrine. Deux d'entre eux (la signature des reçus et le paiement AP2) sont Prévus et ne sont pas encore proposés.

## Compatibilité

| Composant  | Plage déclarée                                               | Vérifié sur                                      |
| ---------- | ------------------------------------------------------------ | ------------------------------------------------ |
| PrestaShop | 8.0.0 – 9.99.99 (`ps_versions_compliancy` dans `trusteed.php`) | 8.2.0 (de bout en bout ; toutes les captures de ce README) et 9.2.2 (2026-12-18 : installation, activation, hooks, checkout par étapes et mode panne ; pas encore le flux d'approbation de l'agent) |
| PHP        | 8.1+                                                         | 8.1, 8.2                                         |

La plage 8.0.0–9.99.99 est ce que le module _déclare_ au gestionnaire de modules de PrestaShop. Les vérifications de bout en bout réalisées jusqu'ici l'ont été sur 8.2.0 ; sur 9.2.2, le module s'installe et s'active sur une boutique vierge et le checkout se termine avec le module actif (testé le 2026-12-18).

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

1. Connectez-vous au **Back Office** de PrestaShop.
2. Allez dans **Modules → Trusteed AgenticTools → Configurer**.
3. Cliquez sur **Auto-enregistrer cette boutique** (Auto-register this store). Cela connecte votre boutique à Trusteed et renseigne le Merchant ID, le secret serveur à serveur, l'Installation ID et la clé de signature. Ou collez à la main votre **Store ID in Trusteed** (Merchant ID) et votre **S2S secret** depuis [trusteed.xyz/dashboard/settings](https://trusteed.xyz/dashboard/settings).
4. Activez **Protect my checkout** et choisissez vos règles sous **Mis reglas**.
5. Enregistrez. Les valeurs sont validées (endpoint HTTPS, secret de 64 caractères hex) et stockées. Enregistrer ne contacte **pas** Trusteed ; **Auto-enregistrer cette boutique** et les autres boutons de la page de réglages, si.

Lors d'une mise à jour, téléversez le nouveau zip puis appuyez sur **Mettre à jour** dans le gestionnaire de modules.

### Clés de configuration

| Clé | Par défaut | Rôle |
| --- | --- | --- |
| `TRUSTEED_API_BASE` | `https://api.trusteed.xyz` | Endpoint du backend Trusteed |
| `TRUSTEED_CEL_MERCHANT_ID` | _(vide)_ | Merchant ID émis par Trusteed |
| `TRUSTEED_EMBED_S2S_SECRET` | _(vide)_ | Secret serveur à serveur pour l'API embed/enforcement |
| `TRUSTEED_BOOTSTRAP_TOKEN` | _(vide)_ | Ancien jeton embed-bootstrap (remplacé par l'auto-enregistrement) |
| `TRUSTEED_CEL_ENABLED` | `0` | Interrupteur général de l'enforcement du checkout (« Protect my checkout »). Tant qu'il vaut `0`, aucune règle n'est évaluée sur aucun checkout |
| `TRUSTEED_CEL_INSTALLATION_ID` | _(vide)_ | ID d'installation pour la copie signée des règles |
| `TRUSTEED_CEL_HMAC_SECRET` | _(vide)_ | Secret HMAC pour les appels de copie des règles et d'évaluation |
| `TRUSTEED_CEL_FALLBACK_MODE` | `balanced` | Ce qui arrive à un checkout d'AGENT quand Trusteed ne répond pas mais qu'une copie vérifiée de vos règles existe : `strict` le bloque, `balanced` le laisse passer (seule une ligne est écrite dans le journal (log) de la boutique), `permissive` le laisse passer. Un client sans agent n'est jamais bloqué par une panne |

Ajoutées en 2.3.18, toutes désactivées par défaut :

| Clé | Par défaut | Rôle |
| --- | --- | --- |
| `TRUSTEED_AGENT_QUOTE_ENABLED` | `0` | Devis de livraison signé pour les agents (répond 404 tant qu'il est désactivé) |
| `TRUSTEED_AGENT_DISCOVERY_ENABLED` | `0` | Documents de découverte et `/llms.txt` sur votre domaine (nécessite des URL simplifiées et que `/.well-known/` arrive jusqu'à PrestaShop) |
| `TRUSTEED_WEBMCP_STOREFRONT_TOOLS` | `0` | Outils WebMCP en lecture seule sur l'accueil, les catégories et la fiche produit |
| `TRUSTEED_STORE_SLUG` | — | Nom court de la boutique ; renseigné par Trusteed |

Autres réglages :

| Clé | Par défaut | Rôle |
| --- | --- | --- |
| `TRUSTEED_WEBMCP_CHECKOUT_TOOLS` | `off` | Outils de checkout pour agents de navigateur (`off` ou `on`) |
| `TRUSTEED_BROWSER_SIGNATURE_MODE` | `observe` | Signature des agents de navigateur : `off`, `observe` ou `enforce` |
| `TRUSTEED_UCP_WELLKNOWN_ENABLED` | `0` | Ancien interrupteur qui publie seulement `/.well-known/ucp` |
| `TRUSTEED_POLICY_RETURNS_CMS_ID` | _(vide)_ | Page choisie comme politique de retours et de rétractation |
| `TRUSTEED_PAYPAL_SYNC_ENABLED` | _(vide)_ | Activé quand vous connectez à Trusteed le compte du module PayPal de PrestaShop |
| `TRUSTEED_TOOL_VERIFY_SIG` | on | Outil `verify_agent_signature` (uniquement avec l'add-on MCP Server) |
| `TRUSTEED_TOOL_PAY_X402` | off | Outil de paiement x402, en test (sans argent réel) |

Ajouté dans la 2.3.19, désactivé par défaut : `TRUSTEED_WEBMCP_BRIDGE_ENABLED` (`0`). Avec `1` et la boutique connectée, la boutique charge depuis `trusteed.xyz` le pont WebMCP de Trusteed (version 0.3.6, empreinte d’intégrité fixée) : les navigateurs des visiteurs demandent ce script externe, qui envoie à `trusteed.xyz` des événements d’usage (nom de l’outil, mode d’enregistrement, version du pont, durée ou code d’erreur, user agent, nom court de la boutique ; ni compte, ni panier, ni contenu de page), sauf si le navigateur envoie Do Not Track ou Global Privacy Control. Comme pour toute requête, `trusteed.xyz` reçoit l’adresse IP du visiteur. Il n’y a pas d’interrupteur distinct pour cette télémétrie. Pour l’activer, utilisez l’interrupteur « Pont WebMCP » de la page de réglages du module (désactivé par défaut, avec son propre bouton d’enregistrement).

Optionnel, désactivé par défaut : `TRUSTEED_WEBMCP_NETWORK_TOOLS` (`0` ; s’il est absent, il compte comme désactivé, sans étape de mise à jour). C’est le réglage « Catalogue et score pour agents de navigateur » de la page de réglages du module ; il n’a d’effet que tant que le pont WebMCP (le réglage « Pont WebMCP » juste au-dessus) est activé. Nécessite que le pont WebMCP soit activé et que le service Trusteed prenne en charge votre boutique ; d’ici là, les requêtes des agents vers Trusteed échoueront. Avec `1`, le `<script>` du pont reçoit `data-network-tools="true"` et, pour répondre aux agents d’IA qui parcourent votre boutique, le navigateur du visiteur se connecte directement à Trusteed (`trusteed.xyz`) : Trusteed reçoit l’adresse IP et le navigateur du visiteur, l’adresse de votre boutique et ce que l’agent recherche. Aucun cookie, donnée de panier ni donnée de compte du visiteur n’est envoyé, et les réponses ne contiennent que votre catalogue public et votre score public. Avec le réglage désactivé, le pont n’effectue aucune de ces requêtes de catalogue ou de score. Mentionnez-le dans la politique de confidentialité de votre boutique si vous l’activez. Le module signale à Trusteed (rapport de capacités signé, chaque jour et lorsque vous enregistrez ces réglages) si ce réglage est activé ; Trusteed n'active le service de catalogue pour votre boutique que tant qu'il est activé et que le rapport est récent (72 h). Si l’horloge du serveur de votre boutique est décalée de plus de 10 minutes, Trusteed n’active pas ce réglage tant que l’heure n’est pas corrigée ; la désactivation s’applique toujours. (Traduction sans relecture par un locuteur natif.)

L'enforcement reste totalement inerte tant que `TRUSTEED_CEL_ENABLED` ne vaut pas `1` **et** que les trois clés `TRUSTEED_CEL_MERCHANT_ID`, `TRUSTEED_CEL_INSTALLATION_ID` et `TRUSTEED_CEL_HMAC_SECRET` ne sont pas renseignées. Si l'une manque, le module laisse passer tous les checkouts sans évaluer la moindre règle.

## Pages d'administration

Après l'installation, un menu **Trusteed** apparaît dans la barre latérale du Back Office PrestaShop. Seul l'anglais dispose de libellés traduits : dans toutes les autres langues, y compris le français, la barre latérale affiche les libellés espagnols reproduits ci-dessous.

| Page                         | Description                                                                 |
| ---------------------------- | --------------------------------------------------------------------------- |
| Inicio                       | Aperçu de la réputation et de l'activité récente                              |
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

**Quelles données sont envoyées ?** Uniquement ce qu'exigent l'enregistrement, les règles et les reçus. À l'enregistrement : l'URL de votre boutique, son nom, l'e-mail de l'administrateur et les versions de PrestaShop et du module. Au checkout, protection activée : les produits du panier (ID, prix, quantités, catégories), montants, codes de réduction, moyen de paiement, pays et informations sur l'agent. Événements de commande (expédiée, livrée, remboursée : référence de la commande, montant, devise, dates). Paiements échoués et codes de réduction refusés (le code et le motif). Tous les jours, à l'enregistrement des réglages du pont WebMCP ou des agents de navigateur, et à chaque changement de version du module : la version du module, les signaux de panier que votre boutique peut fournir et si le réglage des agents de navigateur est activé. Si l'horloge du serveur de votre boutique est décalée de plus de 10 minutes, Trusteed n'active pas ce réglage tant que l'heure n'est pas corrigée ; la désactivation s'applique toujours. [traduction sans relecture native] Seulement si vous les activez : votre catalogue (clé en lecture seule), les adresses de vos pages de conditions et les identifiants de votre app PayPal. Aucune donnée de carte de paiement ne transite par Trusteed. Toute la communication utilise HTTPS.

**Quels agents sont pris en charge ?** Les agents arrivent sur votre boutique par les points d'accès MCP de Trusteed et, si vous les activez, par les outils WebMCP de votre vitrine. L'add-on PrestaShop MCP Server (marketplace ID 96617) est facultatif : il ajoute seulement l'outil supplémentaire `verify_agent_signature`.

**Quand le module contacte-t-il Trusteed ?** À l'enregistrement d'un panier, à la validation d'une commande, quand une commande est expédiée, livrée ou remboursée, quand un paiement échoue ou qu'un code de réduction est refusé, quand une requête porte des en-têtes de signature d'agent (plafonné à 1,5 seconde), quand vous appuyez sur un bouton de la page de réglages et pour l'avis périodique décrit ci-dessus. Si Trusteed ne répond pas, la solution de repli locale décrite dans Fonctionnalités s'applique.

**Que se passe-t-il si je le désinstalle ?** Le module supprime la clé Webservice en lecture seule qu'il avait créée et demande à Trusteed de l'oublier, signale la désinstallation à Trusteed et supprime ses réglages de connexion.

## Le tableau de bord de préparation agentique

**Can AI agents buy here?** (Les agents IA peuvent-ils acheter ici ?) est une page de votre panneau d'administration. Elle répond à une seule question : quand un agent d'achat IA visite votre boutique, trouve-t-il ce que vous pensez qu'il trouve ?

La page n'affiche jamais un score unique. Elle comporte trois vues et ne les moyenne jamais, car elles répondent à des questions différentes et peuvent se contredire :

| Vue | Ce que c'est |
| --- | --- |
| **Ce que disent les autres** | L'analyse d'outils indépendants comme Cloudflare ou isagentready.com, telle qu'ils la publient, avec sa date et un lien vers la source. Nous ne la convertissons jamais en une échelle à nous |
| **Ce qu'affirme votre boutique** | Chaque promesse faite à un agent, comparée à ce que votre boutique répond réellement. Ce qui n'a pas pu être vérifié est signalé comme tel et ne compte pas comme réussi |
| **Ce que nous avons observé** | Le trafic réel d'agents sur la fenêtre choisie : quels agents sont venus, quels outils ils ont utilisés et où ils ont échoué |

Si un point n'a pas pu être vérifié, la page le dit et donne le motif. Il n'est jamais omis ni compté comme réussi. Les vérifications s'exécutent une fois par jour et la page affiche chaque résultat avec sa date : le verdict d'hier ressemble à celui d'hier.

## Historique des versions

### 2.3.22

- Corrigé : le panneau du module et les deux scripts de la vitrine, que la 2.3.21 a publiés dans un état ancien. Les compteurs indiquent que des achats ont nécessité une approbation ; la suppression des identifiants de paiement enregistrés demande confirmation ; les outils WebMCP de paiement (désactivés par défaut) s’enregistrent désormais correctement.
- Ajouté : colonne « Nom déclaré » des agents dans les ventes et les agents invités (déclaré par l’agent, non vérifié par Trusteed). Les URL des scripts de la vitrine portent la version du module.
- Après la mise à jour, utilisez « Mettre à niveau » dans l’administration PrestaShop. Aucune étape de base de données.

### 2.3.21

- Ajouté, désactivé par défaut : un interrupteur « Pont WebMCP » dans la page de réglages du module (auparavant, il ne s’activait que dans la table `configuration`) et le réglage optionnel « Catalogue et score pour agents de navigateur » (`TRUSTEED_WEBMCP_NETWORK_TOOLS`). Aucune étape de mise à jour : les boutiques qui ont déjà le module restent désactivées.
- Modifié : le pont WebMCP que charge la vitrine passe à la version 0.3.6 (version et hash d’intégrité fixés dans le module). Le module indique à Trusteed, avec signature, si le réglage pour les agents de navigateur est actif : chaque jour au lieu de chaque semaine, et à l’enregistrement de ces réglages.
- Modifié : le `/llms.txt` servi sur votre domaine (avec la découverte activée) indique les identifiants selon le type de boutique, renvoie vers le guide d’achat pour les agents et, avec des outils WebMCP actifs, ajoute une section pour les agents de navigateur. Le texte d’aide du mode Balanced décrit désormais ce qui se passe vraiment : seule une ligne est écrite dans le journal de la boutique.
- Après la mise à jour, utilisez « Mettre à niveau » dans l’administration PrestaShop. Aucune étape de base de données.

### 2.3.20

- Modifié : les textes du panneau du module sur les reçus indiquent maintenant que le reçu est émis lorsque l’achat passe par le checkout de Trusteed avec la protection activée ; x402 et ACP sont indiqués en test, sans argent réel ; moins de jargon dans les descriptions des règles.
- Interne : textes, plus un interrupteur réservé aux tests dans le code, pour que le test du disjoncteur ne dépende plus de la présence d’APCu. Le module se comporte comme avant.
- Après la mise à jour, utilisez « Mettre à niveau » dans l’administration PrestaShop. Aucune étape de base de données.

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

- Issues GitHub : [github.com/Trusteedxyz/agentic-commerce-prestashop/issues](https://github.com/Trusteedxyz/agentic-commerce-prestashop/issues)
- Plus d'informations sur [trusteed.xyz](https://trusteed.xyz)

## Licence

MIT. Voir [LICENSE](LICENSE) pour le texte complet.
