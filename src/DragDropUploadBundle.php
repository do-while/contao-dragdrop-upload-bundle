<?php

declare(strict_types=1);

/**
 * @copyright  Softleister 2026
 * @package    contao-dragdrop-upload-bundle
 * @license    LGPL-3.0-or-later
 * @see        https://github.com/do-while/contao-dragdrop-upload-bundle
 */

namespace Softleister\DragDropUploadBundle;

use Symfony\Component\HttpKernel\Bundle\Bundle;


class DragDropUploadBundle extends Bundle
{
    public function getPath( ): string
    {
        return \dirname( __DIR__ );
    }
}
