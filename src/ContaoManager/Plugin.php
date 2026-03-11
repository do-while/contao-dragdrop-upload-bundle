<?php

declare(strict_types=1);

/**
 * @copyright  Softleister 2026
 * @package    contao-dragdrop-upload-bundle
 * @license    LGPL-3.0-or-later
 * @see        https://github.com/do-while/contao-dragdrop-upload-bundle
 */

namespace Softleister\DragDropUploadBundle\ContaoManager;

use Contao\CoreBundle\ContaoCoreBundle;
use Contao\ManagerPlugin\Bundle\BundlePluginInterface;
use Contao\ManagerPlugin\Bundle\Config\BundleConfig;
use Contao\ManagerPlugin\Bundle\Parser\ParserInterface;
use Contao\ManagerPlugin\Config\ConfigPluginInterface;
use Softleister\DragDropUploadBundle\DragDropUploadBundle;
use Symfony\Component\Config\Loader\LoaderInterface;


class Plugin implements BundlePluginInterface, ConfigPluginInterface
{
    public function getBundles( ParserInterface $parser ): array
    {
        return [
            BundleConfig::create( DragDropUploadBundle::class )
                ->setLoadAfter( [ContaoCoreBundle::class] ),
        ];
    }

    public function registerContainerConfiguration( LoaderInterface $loader, array $config ): void
    {
        $loader->load( __DIR__ . '/../../config/services.yaml' );
    }
}
