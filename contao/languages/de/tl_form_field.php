<?php

declare(strict_types=1);

/**
 * @copyright  Softleister 2026
 * @package    contao-dragdrop-upload-bundle
 * @license    LGPL-3.0-or-later
 * @see        https://github.com/do-while/contao-dragdrop-upload-bundle
 */


// Backend-Labels für die eigenen DCA-Felder
$GLOBALS['TL_LANG']['tl_form_field']['ddMaxFiles']     = ['Maximale Dateianzahl', 'Geben Sie die maximale Anzahl der erlaubten Dateien ein. 0 bedeutet unbegrenzt.'];
$GLOBALS['TL_LANG']['tl_form_field']['ddMaxSize']      = ['Maximale Dateigröße (Bytes)', 'Geben Sie die maximale Dateigröße in Bytes ein. 0 verwendet das PHP-Limit (upload_max_filesize).'];
$GLOBALS['TL_LANG']['tl_form_field']['dragDropUpload'] = ['Drag & Drop Upload', 'Ein Datei-Upload-Feld mit Drag-&-Drop-Unterstützung und AJAX-Verarbeitung.'];
