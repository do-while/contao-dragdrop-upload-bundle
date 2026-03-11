<?php

declare(strict_types=1);

/**
 * @copyright  Softleister 2026
 * @package    contao-dragdrop-upload-bundle
 * @license    LGPL-3.0-or-later
 * @see        https://github.com/do-while/contao-dragdrop-upload-bundle
 */


$GLOBALS['TL_LANG']['tl_form_field']['ddMaxFiles'] = ['Maximale Dateianzahl', 'Geben Sie die maximale Anzahl der erlaubten Dateien ein. 0 bedeutet unbegrenzt.'];
$GLOBALS['TL_LANG']['tl_form_field']['ddMaxSize']  = ['Maximale Dateigröße (Bytes)', 'Geben Sie die maximale Dateigröße in Bytes ein. 0 verwendet das PHP-Limit (upload_max_filesize).'];

$GLOBALS['TL_LANG']['tl_form_field']['dragDropUpload'] = ['Drag & Drop Upload', 'Ein Datei-Upload-Feld mit Drag-&-Drop-Unterstützung und AJAX-Verarbeitung.'];

$GLOBALS['TL_LANG']['MSC']['dragdrop_drop']      = 'Dateien hier ablegen oder <span>klicken zum Auswählen</span>';
$GLOBALS['TL_LANG']['MSC']['dragdrop_uploading'] = 'Wird hochgeladen …';
$GLOBALS['TL_LANG']['MSC']['dragdrop_remove']    = 'Entfernen';
$GLOBALS['TL_LANG']['MSC']['dragdrop_error']     = 'Fehler beim Upload';
$GLOBALS['TL_LANG']['MSC']['dragdrop_maxfiles']  = 'Maximale Dateianzahl (%d) erreicht.';
$GLOBALS['TL_LANG']['MSC']['dragdrop_maxsize']   = 'Die Datei „%s" überschreitet die maximale Größe von %s.';
$GLOBALS['TL_LANG']['MSC']['dragdrop_type']      = 'Der Dateityp „.%s" ist nicht erlaubt.';

$GLOBALS['TL_LANG']['ERR']['ddMaxFiles'] = 'Es dürfen maximal %d Datei(en) hochgeladen werden.';
