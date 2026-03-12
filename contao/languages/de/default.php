<?php

declare(strict_types=1);

/**
 * @copyright  Softleister 2026
 * @package    contao-dragdrop-upload-bundle
 * @license    LGPL-3.0-or-later
 * @see        https://github.com/do-while/contao-dragdrop-upload-bundle
 */


$GLOBALS['TL_LANG']['FFL']['dragDropUpload'] = ['Drag&amp;Drop Upload', 'Mehrfach-Upload per Drag&amp;Drop'];

// MSC – Frontend-Labels (werden im Widget und per JS verwendet)
$GLOBALS['TL_LANG']['MSC']['dragdrop_drop']      = 'Dateien hier ablegen oder <span>klicken zum Auswählen</span>';
$GLOBALS['TL_LANG']['MSC']['dragdrop_uploading'] = 'Wird hochgeladen …';
$GLOBALS['TL_LANG']['MSC']['dragdrop_remove']    = 'Entfernen';
$GLOBALS['TL_LANG']['MSC']['dragdrop_error']     = 'Fehler beim Upload';
$GLOBALS['TL_LANG']['MSC']['dragdrop_maxfiles']  = 'Maximale Dateianzahl (%d) erreicht.';
$GLOBALS['TL_LANG']['MSC']['dragdrop_maxsize']   = 'Die Datei „%s" überschreitet die maximale Größe von %s.';
$GLOBALS['TL_LANG']['MSC']['dragdrop_type']      = 'Der Dateityp „.%s" ist nicht erlaubt.';
$GLOBALS['TL_LANG']['MSC']['dragdrop_file']      = 'Datei';
$GLOBALS['TL_LANG']['MSC']['dragdrop_files']     = 'Dateien';

// ERR – Fehlermeldungen (server-seitig, validate() und processSingleUpload())
$GLOBALS['TL_LANG']['ERR']['ddMaxFiles']         = 'Es dürfen maximal %d Datei(en) hochgeladen werden.';
$GLOBALS['TL_LANG']['ERR']['dragdrop_nofile']    = 'Keine Datei empfangen.';
$GLOBALS['TL_LANG']['ERR']['dragdrop_tempdir']   = 'Temp-Verzeichnis konnte nicht erstellt werden.';
$GLOBALS['TL_LANG']['ERR']['dragdrop_upload']    = 'Upload fehlgeschlagen: %s';
$GLOBALS['TL_LANG']['ERR']['dragdrop_targetdir'] = 'Zielverzeichnis konnte nicht erstellt werden.';
