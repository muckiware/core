<?php declare(strict_types=1);
/**
 * @category   Muckidrive Component
 * @package    Core
 * @copyright  Copyright (c) 2026 by Muckiware
 * @license    MIT
 * @author     Muckiware
 *
 */

use Muckiware\Core\Helper;
use Shopware\Core\Content\Content;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * Imports the admin API controllers of the Shopware Content bundle that are supported on Muckidrive.
 * Store API routes (SalesChannel) and shop-related controllers (Product, Newsletter, ProductExport, Seo...) are
 * intentionally not imported.
 */
return function (RoutingConfigurator $routes): void {
    $contentDir = Helper::getFolderByClassName(Content::class, 'content');

    $routes->import($contentDir . '/MailTemplate/**/*Controller.php', 'attribute');
    $routes->import($contentDir . '/Media/Api/*Controller.php', 'attribute');
    $routes->import($contentDir . '/Flow/**/*Controller.php', 'attribute');
    $routes->import($contentDir . '/ImportExport/Controller/*Controller.php', 'attribute');
};
