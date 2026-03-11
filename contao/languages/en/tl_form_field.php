<?php

declare(strict_types=1);

/**
 * @copyright  Softleister 2026
 * @package    contao-dragdrop-upload-bundle
 * @license    LGPL-3.0-or-later
 * @see        https://github.com/do-while/contao-dragdrop-upload-bundle
 */


$GLOBALS['TL_LANG']['tl_form_field']['ddMaxFiles'] = ['Maximum number of files', 'Enter the maximum number of files allowed. 0 means unlimited.'];
$GLOBALS['TL_LANG']['tl_form_field']['ddMaxSize']  = ['Maximum file size (bytes)', 'Enter the maximum file size in bytes. 0 uses the PHP limit (upload_max_filesize).'];

$GLOBALS['TL_LANG']['tl_form_field']['dragDropUpload'] = ['Drag & Drop Upload', 'A file upload field with drag-and-drop support and AJAX processing.'];

$GLOBALS['TL_LANG']['MSC']['dragdrop_drop']      = 'Drop files here or <span>click to select</span>';
$GLOBALS['TL_LANG']['MSC']['dragdrop_uploading'] = 'Uploading …';
$GLOBALS['TL_LANG']['MSC']['dragdrop_remove']    = 'Remove';
$GLOBALS['TL_LANG']['MSC']['dragdrop_error']     = 'Upload error';
$GLOBALS['TL_LANG']['MSC']['dragdrop_maxfiles']  = 'Maximum number of files (%d) reached.';
$GLOBALS['TL_LANG']['MSC']['dragdrop_maxsize']   = 'The file "%s" exceeds the maximum size of %s.';
$GLOBALS['TL_LANG']['MSC']['dragdrop_type']      = 'The file type ".%s" is not allowed.';

$GLOBALS['TL_LANG']['ERR']['ddMaxFiles'] = 'A maximum of %d file(s) may be uploaded.';
