# Changelog

All notable changes to `muckiware/core` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). Versions follow the
`version` field in `composer.json` (release tag `v<version>`).

## [Unreleased]

### Added
- `Muckiware\Core\Framework\Event\BusinessEventRegistry` replaces the Shopware business event registry.
  Of the Shopware Core events only `user.recovery.request` and the `mail.*` events are kept, so the
  shop triggers (customer, order, document, newsletter, contact form, review, product export,
  revocation request) are no longer offered in the flow builder or as hookable webhook events.
  Events registered by plugins and bundles are not affected.
- `Muckiware\Core\Framework\DependencyInjection\CompilerPass\MigrationDirectoryCompilerPass` adds
  the migrations in `Migration/V6_x/` (namespace `Muckiware\Core\Migration\V6_x`) to the Shopware
  core migration sources. They run with `system:update:finish` / `database:migrate core --all` and,
  via `MigrationCollectionFactory`, in the web installer.
- `Muckiware\Core\Content\Mail\MailTemplateTypeRemover` removes mail template types by technical name,
  together with their mail templates, the `action.mail.send` flow actions using them and the flows
  left without any action by that.
- `Muckiware\Core\Content\Flow\FlowSequenceRemover` removes flow actions by action name or mail
  template and the flows left without any action by that (remaining conditions do not keep a flow).
- `Muckiware\Core\Content\Rule\RuleRemover` removes rules by name plus a condition type they must
  contain. It sets nullable rule references (payment/shipping methods, shipping prices, tax providers)
  to NULL, removes flow conditions using the rules and the flows left without any action; rules still
  used by product prices are kept. `FlowSequenceRemover::removeConditions()` removes flow conditions
  by rule.
- `Muckiware\Core\System\SalesChannel\UnusedSalesChannelMethodRemover` removes payment and shipping
  methods that no sales channel uses as default, no order uses and (payment methods) no plugin owns.
- `Muckiware\Core\Content\Flow\FlowTemplateRemover` removes all flow templates except the ones for
  given event names. Flows created from a template are not touched.

### Removed
- The release workflow no longer triggers the MuckiSafe image build (`muckidrive-core-release` dispatch); the
  `MUCKISAFE_DISPATCH_TOKEN` secret is no longer used
- Unused legacy files left over from the former XML-copy approach (before the Shopware 6.7.15 port); the
  bundles load the Shopware definitions and compiler passes from vendor:
  - `Framework/Api/Controller/InfoController`, `Framework/Sso/Controller/SsoController`,
    `Framework/Webhook/Service/WebhookManager`, `System/CustomEntity/CustomEntityLifecycleService` and
    `System/DependencyInjection/DependencyInjectionException` (not wired in any service definition)
  - XML service definitions in `Content/DependencyInjection/` and `System/DependencyInjection/` (except
    `overrides.xml` and `product-search.xml`), `Framework/DependencyInjection/in-app-purchase.xml` and
    `System/Resources/config/basicInformation.xml`
  - copies of Shopware compiler passes in `Framework/DependencyInjection/CompilerPass/` and
    `System/DependencyInjection/CompilerPass/`; only the Muckiware passes `LenientDefinitionRegistryPass`,
    `MigrationDirectoryCompilerPass`, `RemoveCheckoutDependentServicesPass` and
    `RemoveCurrencyServicesCompilerPass` remain
- Mail templates of the shop context (migration `Migration1796720399RemoveShopMailTemplates`): order
  confirmation, double opt-in for guest orders and registrations, order state mails (cancelled,
  completed, in progress, open) and delivery state mails (cancelled, partially returned, returned,
  partially shipped, shipped). The flow actions that sent these mails are removed as well, and so
  are the flows left without any action (e.g. "Order placed", "Shipment enters status shipped").
- Further mail templates of the shop context (migration `Migration1796721514RemoveShopMailTemplatesPart2`):
  payment state mails (cancelled, authorized, paid, reminded, refunded, failed, open, chargeback,
  partially paid, partially refunded, unconfirmed), invoice, credit note, cancellation invoice,
  delivery note, digital product delivery, customer registration, customer password changed, customer
  group registration and change (accepted/declined), newsletter double opt-in and registration,
  product review, revocation request (customer/merchant) and payment method changed, including the
  flow actions sending them and the flows left without any action.
- Remaining mail templates of the shop context (migration `Migration1796721595RemoveShopMailTemplatesPart3`):
  customer password recovery and change, storefront contact form, stock warning and SEPA
  authorization, plus all `action.grant.download.access` flow actions (flow "Deliver ordered product
  downloads"). Flows left without any action are removed (e.g. "Contact form sent").
- Rules of the shop context (migration `Migration1796721978RemoveShopRules`): "Cart >= 0" and
  "Shopping cart / Order with digital products". Their cart conditions belong to the Checkout bundle,
  which Muckidrive does not load. Shipping methods using "Cart >= 0" lose their availability rule.
  "Always valid (Default)" is kept.
- Payment and shipping methods of the shop context (migration
  `Migration1796722444RemoveUnusedPaymentAndShippingMethods`). The default payment and shipping method
  of the sales channels stay as technical placeholders, since Shopware requires them; methods used by
  orders or owned by plugins are kept as well.
- Flow templates of the shop context (migration `Migration1796723377RemoveShopFlowTemplates`): all
  templates of the flow builder except "User recovery request sent" (`user.recovery.request`).

### Changed
- Replaced Shopware's `StoreClient` with `Muckiware\Core\Framework\Store\Services\StoreClient`.
  The extension listing (`/api/_action/extension/installed`) and the store API endpoints
  (`/api/_action/store/updates`, `/license-violations`, `/plugin/search`) no longer send the
  installed extensions to `api.shopware.com` (`/swplatform/pluginupdates`,
  `/swplatform/licenseenvironment`, `/swplatform/environmentinformation`).
- Replaced Shopware's `StoreClientFactory` with `Muckiware\Core\Framework\Store\Services\StoreClientFactory`.
  The `shopware.store_client` and `shopware.frw_client` HTTP clients reject every request with a
  `StoreException` (`MUCKIWARE__STORE_DISABLED`, HTTP 503), so store login, plugin downloads,
  tracking and in-app purchase/JWKS lookups can no longer reach `api.shopware.com`.

### Removed
- Shopware's `InAppPurchaseUpdateTask` scheduled task and its `InAppPurchaseUpdateHandler`. The
  daily task only fetched in-app purchases from the Shopware Store. Existing installations drop the
  `in-app-purchase.update` row on the next `scheduled-task:register`.

### Fixed
- `/api/_action/system-config/schema?domain=core.userPermission` returned `SYSTEM__BUNDLE_CONFIG_NOT_FOUND`
  (users & permissions settings in the administration): `core.*` schemas are read from the `System`
  bundle, which is `Muckiware\Core\System\System` in Muckidrive. Added
  `System/Resources/config/userPermission.xml` (minimum password length of admin users).
- Same for `core.media` (media settings page, media sidebar quick info): added
  `System/Resources/config/media.xml` (default AR settings for 3D files).
- All `/api/_info/*` routes (entity schema, config, version, …) failed with HTTP 500 on Shopware 6.7.17:
  `InfoController` requires the new `VersionHistory` service from vendor `update.php`, which Muckidrive
  does not load, so `RemoveCheckoutDependentServicesPass` dropped the controller. `VersionHistory` and
  `VersionHistorySubscriber` are now registered in `Framework/DependencyInjection/overrides.xml`.
- `RemoveCheckoutDependentServicesPass` no longer removes services because of missing `nullOnInvalid()` /
  `ignoreOnInvalid()` references, and logs every removal with the missing dependency to the container
  compiler log. Dependencies that were never registered are marked with `WARNING`.
- `GET /api/_action/snippet-set/baseFile` (snippet set settings in the administration) returned HTTP 404:
  `System/Resources/config/routes.php` did not import the Shopware snippet API controllers. It now imports
  `Snippet/Api/*Controller.php`, which registers the `SnippetController` routes (`/api/_action/snippet-set`,
  `/api/_action/snippet/filter`, `/api/_action/snippet-set/baseFile`, `/api/_action/snippet-set/author`) and
  the `TranslationController` routes (`/api/_action/translation/*`). The Store API `SnippetRoute` stays
  unloaded.


## [0.1.0.1] - 2026-11-27

### Changed
- Require `shopware/core` `v6.7.16.2` (was `v6.7.16`)

### Fixed
- Added `Framework/Resources/config/routes_overwrite.php`, mirroring Shopware's route overwrites.
  `UserController` and `IntegrationController` routes are now loaded after the generic DAL API
  routes, so `api.user.update`, `api.user.create` and `api.integration.*` reach their dedicated
  controllers again. Previously, saving a user profile or editing a user in the administration
  failed with `403 API access for entity "user" not allowed.`

## [0.1.0.0] - 2026-11-11

### Added
- `KernelBootstrap` selects the front controller kernel (installer vs. application) for the
  `public/index.php` generated by the muckiware Flex recipe
- PHPUnit setup and unit tests for `KernelBootstrap` and `InstallerKernel`

### Changed
- The installer resolves the project dir explicitly or via the Composer root package
- Tests and CI config are excluded from the dist archive
- The release workflow triggers the MuckiSafe image build after a release

## [0.0.3.0] - 2026-11-10

### Changed
- Updated Composer requirements

### Removed
- `ReverseProxyCompilerPass` and `ContainerVisibilityCompilerPass` loading in the Framework bundle

## [0.0.2.0] - 2026-11-06

### Added
- Web installer (`Muckiware\Core\Installer\InstallerKernel`) showing the Muckidrive version
- README
- Release workflow (tag + GitHub release when `main` is merged into `release`)
