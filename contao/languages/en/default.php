<?php

declare(strict_types=1);

/**
 * @copyright  Softleister 2026
 * @package    contao-dragdrop-upload-bundle
 * @license    LGPL-3.0-or-later
 * @see        https://github.com/do-while/contao-dragdrop-upload-bundle
 */


$GLOBALS['TL_LANG']['FFL']['dragDropUpload'] = ['Drag&amp;Drop upload', 'Multiple upload via Drag&amp;Drop'];

// MSC – Frontend labels (used in widget and via JS)
$GLOBALS['TL_LANG']['MSC']['dragdrop_drop']      = 'Drop files here or <span>click to select</span>';
$GLOBALS['TL_LANG']['MSC']['dragdrop_uploading'] = 'Uploading …';
$GLOBALS['TL_LANG']['MSC']['dragdrop_remove']    = 'Remove';
$GLOBALS['TL_LANG']['MSC']['dragdrop_error']     = 'Upload error';
$GLOBALS['TL_LANG']['MSC']['dragdrop_maxfiles']  = 'Maximum number of files (%d) reached.';
$GLOBALS['TL_LANG']['MSC']['dragdrop_maxsize']   = 'The file "%s" exceeds the maximum size of %s.';
$GLOBALS['TL_LANG']['MSC']['dragdrop_type']      = 'The file type ".%s" is not allowed.';
$GLOBALS['TL_LANG']['MSC']['dragdrop_file']      = 'file';
$GLOBALS['TL_LANG']['MSC']['dragdrop_files']     = 'files';

// ERR – Error messages (server-side, validate() and processSingleUpload())
$GLOBALS['TL_LANG']['ERR']['ddMaxFiles']         = 'A maximum of %d file(s) may be uploaded.';
$GLOBALS['TL_LANG']['ERR']['dragdrop_nofile']    = 'No file received.';
$GLOBALS['TL_LANG']['ERR']['dragdrop_tempdir']   = 'The temp directory could not be created.';
$GLOBALS['TL_LANG']['ERR']['dragdrop_upload']    = 'Upload failed: %s';
$GLOBALS['TL_LANG']['ERR']['dragdrop_targetdir'] = 'The target directory could not be created.';
