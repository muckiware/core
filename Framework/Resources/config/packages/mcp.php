<?php declare(strict_types=1);
/**
 * @category   Muckidrive Component
 * @package    Core
 * @copyright  Copyright (c) 2026 by Muckiware
 * @license    MIT
 * @author     Muckiware
 *
 */

use Shopware\Core\Framework\Mcp\McpServerInstructions;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

/**
 * Admin API MCP server (/api/_mcp) for Muckidrive.
 *
 * Mirrors shopware/core's Resources/config/packages/mcp.php without the Store API server, which needs a
 * sales channel context. Plugin capabilities are appended by McpToolDiscoveryCompilerPass.
 *
 * @codeCoverageIgnore
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    if (!$builder->hasExtension('mcp')) {
        return;
    }

    // Every answer is private, because the server answers per caller (allowlist, ?toolsets=).
    $listTtlMs = 60_000;
    $cache = [
        'ttl_ms' => 0,
        'scope' => 'private',
        'methods' => [
            'server/discover' => ['ttl_ms' => $listTtlMs, 'scope' => 'private'],
            'tools/list' => ['ttl_ms' => $listTtlMs, 'scope' => 'private'],
            'prompts/list' => ['ttl_ms' => $listTtlMs, 'scope' => 'private'],
            'resources/list' => ['ttl_ms' => $listTtlMs, 'scope' => 'private'],
            'resources/templates/list' => ['ttl_ms' => $listTtlMs, 'scope' => 'private'],
        ],
    ];

    $container->extension('mcp', [
        'servers' => [
            'admin' => [
                'name' => 'Muckidrive',
                'version' => '1.0.0',
                'description' => 'Muckidrive MCP server providing tools for entity management and system configuration.',
                'instructions' => McpServerInstructions::ADMIN,
                // Routed by Shopware's McpServerController (api.mcp.endpoint), which applies authentication,
                // rate limiting and the capability allowlist. The bundle's controller stays switched off.
                'transports' => ['http' => false, 'stdio' => false],
                'registry' => ['Shopware\\Core\\Framework\\Mcp\\'],
                'cache' => $cache,
            ],
        ],
    ]);
};
