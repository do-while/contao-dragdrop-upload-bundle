<?php

declare(strict_types=1);

/**
 * @copyright  Softleister 2026
 * @package    contao-dragdrop-upload-bundle
 * @license    LGPL-3.0-or-later
 * @see        https://github.com/do-while/contao-dragdrop-upload-bundle
 */


// Backend labels for custom DCA fields
$GLOBALS['TL_LANG']['tl_form_field']['ddMaxFiles']     = ['Maximum number of files', 'Enter the maximum number of files allowed. 0 means unlimited.'];
$GLOBALS['TL_LANG']['tl_form_field']['ddMaxSize']      = ['Maximum file size (bytes)', 'Enter the maximum file size in bytes. 0 uses the PHP limit (upload_max_filesize).'];
$GLOBALS['TL_LANG']['tl_form_field']['dragDropUpload'] = ['Drag & Drop Upload', 'A file upload field with drag-and-drop support and AJAX processing.'];
