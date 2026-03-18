<?php

declare(strict_types=1);

/**
 * @copyright  Softleister 2026
 * @package    contao-dragdrop-upload-bundle
 * @license    LGPL-3.0-or-later
 * @see        https://github.com/do-while/contao-dragdrop-upload-bundle
 */

namespace Softleister\DragDropUploadBundle\Form;

use Contao\Config;
use Contao\Dbafs;
use Contao\FilesModel;
use Contao\FormUpload;
use Contao\FrontendUser;
use Contao\StringUtil;
use Contao\System;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Session\SessionInterface;


//-----------------------------------------------------------------------
//  Drag-&-Drop-Upload-Widget für den Contao-5-Formular-Generator.
// 
//  Registrierung via:
//    $GLOBALS['TL_FFL']['dragDropUpload'] = FormDragDropUpload::class;
// 
//  DCA-eval-Optionen (eigene Felder):
//    ddMaxFiles    int     Max. Dateianzahl, 0 = unbegrenzt (default: 0)
//                          → blnMultiple wird daraus abgeleitet (≠ 1 = multiple)
//    ddMaxSize     int     Max. Dateigröße in Bytes, 0 = PHP-Limit (default: 0)
// 
//  DCA-eval-Optionen (vom Core bereitgestellt via storeFile-Subpalette):
//    extensions    string  Kommaseparierte Dateiendungen (default: Contao-Config)
//    mandatory     bool    Pflichtfeld (default: false)
//    storeFile     bool    true = Datei in uploadFolder speichern + Link in Mail
//                          false = Datei als E-Mail-Anhang, nicht in Dateiverwaltung
//    uploadFolder  string  Zielordner als UUID (default: files/uploads)
//    useHomeDir    bool    Heimverzeichnis des Mitglieds als Zielordner (default: false)
//    doNotOverwrite bool   Bestehende Dateien nicht überschreiben (default: true)
// 
//  Upload-Ablauf (2-stufig):
//    1. AJAX-Upload → Datei landet im Temp-Ordner (var/dragdrop_temp/)
//    2. Form-Submit → validate() verschiebt von Temp nach Final, registriert im DBAFS
//-----------------------------------------------------------------------
class FormDragDropUpload extends FormUpload
{
    protected $strTemplate = 'form_dragdropupload';     /** @var string Contao-Template-Name */
    protected int $intMaxSize = 0;                      /** @var int Maximale Dateigröße in Bytes (0 = PHP-Limit) */
    protected int $intMaxFiles = 0;                     /** @var int Maximale Dateianzahl (0 = unbegrenzt) */
    protected bool $blnMultiple = false;                /** @var bool Mehrere Dateien erlauben – wird aus intMaxFiles abgeleitet */
    protected array $arrUploadedFiles = [];             /** @var list<string> Pfade der hochgeladenen Dateien nach validate() */


    //-------------------------------------------------------------------
    // Konstruktor
    //-------------------------------------------------------------------
    public function __construct( $arrAttributes = null )
    {
        parent::__construct( $arrAttributes );

        $this->intMaxSize  = (int) ( $this->arrConfiguration['ddMaxSize']  ?? 0 ) ?: $this->getPhpUploadLimit( );
        $this->intMaxFiles = (int) ( $this->arrConfiguration['ddMaxFiles'] ?? 0 );

        $this->blnMultiple = ($this->intMaxFiles !== 1);    // multiple aus maxFiles ableiten: alles außer "genau 1" erlaubt Mehrfach-Upload

        // Fallback auf Contao-Standardtypen, wenn keine Extensions konfiguriert
        if( empty( $this->extensions ) ) {
            $this->extensions = Config::get( 'uploadTypes' );
        }
    }


    //-------------------------------------------------------------------
    //  AJAX-Upload-Handling (wird vom EventListener aufgerufen)
    //
    //  Verarbeitet eine einzelne Datei und speichert sie im Temp-Ordner.
    //  Öffentlich, damit der DragDropUploadListener darauf zugreifen kann.
    // 
    //  Die Datei wird erst beim Form-Submit in validate() an den endgültigen
    //  Zielort verschoben (→ Entkopplung AJAX-Upload von Zielordner-Konfiguration).
    // 
    //  @param UploadedFile $file Die hochgeladene Datei
    // 
    //  @return array{success?: true, filename: string, path: string, size: int, extension: string}
    //              |array{error: string}
    //-------------------------------------------------------------------
    public function processSingleUpload( UploadedFile $file ): array
    {
        if( $file->getSize( ) > $this->intMaxSize ) {                                       // 1. Dateigröße prüfen
            return [
                'error' => sprintf(
                    $GLOBALS['TL_LANG']['MSC']['dragdrop_maxsize'] ?? 'The file "%s" exceeds the maximum size of %s.',
                    $file->getClientOriginalName( ),
                    $this->formatBytes( $this->intMaxSize )
                ),
            ];
        }

        $strExtension  = strtolower( $file->getClientOriginalExtension( ) );                // 2. Dateityp prüfen
        $arrAllowedExt = StringUtil::trimsplit( ',', strtolower( (string) $this->extensions ) );

        if( !empty( $arrAllowedExt ) && !\in_array( $strExtension, $arrAllowedExt, true ) ) {
            return [
                'error' => sprintf(
                    $GLOBALS['TL_LANG']['MSC']['dragdrop_type'] ?? 'The file type ".%s" is not allowed.',
                    $strExtension
                ),
            ];
        }

        $strProjectDir = System::getContainer( )->getParameter( 'kernel.project_dir' );     // 3. Temp-Ordner vorbereiten
        $strTempDir    = $strProjectDir . '/var/dragdrop_temp';

        if( !is_dir( $strTempDir ) && !mkdir( $strTempDir, 0777, true ) && !is_dir( $strTempDir ) ) {
            return ['error' => $GLOBALS['TL_LANG']['ERR']['dragdrop_tempdir'] ?? 'The temp directory could not be created.'];
        }

        $strSafeName  = $this->sanitizeFileName( $file->getClientOriginalName( ) );         // 4. Dateinamen sanitieren; eindeutiger Präfix verhindert Kollisionen im Temp-Ordner
        $strTempName  = uniqid( 'ddup_', true ) . '_' . $strSafeName;

        try {                                                                               // 5. Datei in Temp-Ordner verschieben
            $file->move( $strTempDir, $strTempName );
        }
        catch( \Exception $e ) {
            return ['error' => sprintf( $GLOBALS['TL_LANG']['ERR']['dragdrop_upload'] ?? 'Upload failed: %s', $e->getMessage( ) )];
        }

        $strRelTemp = 'var/dragdrop_temp/' . $strTempName;                                  // 6. Temp-Pfad + Originalname in Session merken (bis zum Submit)
        $this->addToSession( $strRelTemp, $strSafeName );

        return [
            'success'   => true,
            'filename'  => $strSafeName,
            'path'      => $strRelTemp,
            'size'      => (int) filesize( $strTempDir . '/' . $strTempName ),
            'extension' => $strExtension,
        ];
    }


    //-------------------------------------------------------------------
    //  Contao-Widget-Interface
    //
    //  Validierung beim Formular-Submit.
    //
    //  1. Liest Temp-Pfade aus der Session
    //  2. Bestimmt den Zielordner (inkl. useHomeDir)
    //  3. Verschiebt jede Temp-Datei an den Zielort (doNotOverwrite beachten)
    //  4. Registriert jede Datei im DBAFS (tl_files)
    //  5. Befüllt $this->varValue mit der File-Info-Struktur für Form.php
    //-------------------------------------------------------------------
    public function validate( ): void
    {
        $arrEntries = $this->getSessionFiles( );

        if( $this->mandatory && empty( $arrEntries ) ) {                                        // Pflichtfeld
            $this->addError( sprintf( $GLOBALS['TL_LANG']['ERR']['mandatory'], $this->label ) );
            return;
        }

        if( $this->intMaxFiles > 0 && \count( $arrEntries ) > $this->intMaxFiles ) {            // Maximale Dateianzahl
            $this->addError( sprintf( $GLOBALS['TL_LANG']['ERR']['ddMaxFiles'] ?? 'A maximum of %d file(s) may be uploaded.', $this->intMaxFiles ) );
            return;
        }

        $strProjectDir = System::getContainer( )->getParameter( 'kernel.project_dir' );

        $strFinalRelDir = '';                   // Zielordner nur auflösen und anlegen, wenn Dateien gespeichert werden sollen
        $strFinalAbsDir = '';
        if( !empty( $this->storeFile ) ) {
            $strFinalRelDir = $this->resolveUploadFolder( );
            $strFinalAbsDir = $strProjectDir . '/' . $strFinalRelDir;

            if( !is_dir( $strFinalAbsDir ) && !mkdir( $strFinalAbsDir, 0777, true ) && !is_dir( $strFinalAbsDir ) ) {
                $this->addError( $GLOBALS['TL_LANG']['ERR']['dragdrop_targetdir'] ?? 'The target directory could not be created.' );
                return;
            }
        }

        $arrSessionFiles = [];

        foreach( $arrEntries as $arrEntry ) {
            // Rückwärtskompatibilität: ältere Sessions können Plain-Strings enthalten
            if( \is_string( $arrEntry ) ) {
                $strTempAbs = $strProjectDir . '/' . ltrim( $arrEntry, '/\\' );
                $strName    = basename( $arrEntry );
            }
            else {
                $strTempAbs = $strProjectDir . '/' . ltrim( (string) ( $arrEntry['temp'] ?? '' ), '/\\' );
                $strName    = (string) ( $arrEntry['name'] ?? basename( $arrEntry['temp'] ?? '' ) );
            }

            if( empty( $strName ) || !file_exists( $strTempAbs ) ) continue;

            if( !empty( $this->storeFile ) ) {              // ---- storeFile = true: Temp → Zielordner verschieben + DBAFS ----
                // Kollision auflösen wenn doNotOverwrite aktiv
                $strTargetName = !empty( $this->doNotOverwrite ) ? $this->resolveNameConflict( $strFinalAbsDir, $strName ) : $strName;

                $strFinalAbs = $strFinalAbsDir . '/' . $strTargetName;
                $strFinalRel = $strFinalRelDir . '/' . $strTargetName;

                // rename ist atomar; Fallback copy+unlink bei cross-device
                if( !rename( $strTempAbs, $strFinalAbs ) ) {
                    if( !copy( $strTempAbs, $strFinalAbs ) ) {
                        continue;
                    }
                    @unlink( $strTempAbs );
                }

                // DBAFS-Registrierung: Datei in tl_files eintragen
                try {
                    Dbafs::addResource( $strFinalRel );
                }
                catch( \Exception ) {
                    // DBAFS-Fehler ist nicht kritisch; Datei wurde trotzdem gespeichert
                }

                $arrSessionFiles[] = [
                    'name'     => $strTargetName,
                    'type'     => mime_content_type( $strFinalAbs ) ?: 'application/octet-stream',
                    'tmp_name' => $strFinalAbs,    // absoluter Pfad der gespeicherten Datei
                    'error'    => false,           // UPLOAD_ERR_OK – immer false, da nur erfolgreich verschobene Dateien hier landen
                    'size'     => (int) filesize( $strFinalAbs ),
                    'uploaded' => true,
                ];
            }
            else {                                          // ---- storeFile = false: Datei bleibt in Temp → als E-Mail-Anhang ----
                // 'uploaded' darf NICHT gesetzt werden:
                //   - uploaded = true  → Form.php fügt einen Datei-Link ein (Dateiverwaltung)
                //   - uploaded = false → Form.php hängt die Datei als Anhang an die E-Mail
                // Der Cron räumt die Temp-Datei später ab.
                $arrSessionFiles[] = [
                    'name'     => $strName,
                    'type'     => mime_content_type( $strTempAbs ) ?: 'application/octet-stream',
                    'tmp_name' => $strTempAbs,     // absoluter Pfad im Temp-Ordner
                    'error'    => false,           // UPLOAD_ERR_OK – immer false, da nur erfolgreich hochgeladene Dateien hier landen
                    'size'     => (int) filesize( $strTempAbs ),
                    'uploaded' => false,
                ];
            }
        }

        $this->arrUploadedFiles = $arrSessionFiles;

        if( !empty( $arrSessionFiles ) ) {                      // Form.php prüft: array_key_exists('name', $files) → Einzeldatei vs. Array
            $varFileData = \count( $arrSessionFiles ) === 1 ? $arrSessionFiles[0] : $arrSessionFiles;

            $_SESSION['FILES'][$this->name] = $varFileData;     // $_SESSION['FILES'] für Legacy-Kompatibilität
            $this->varValue = $varFileData;                     // varValue: so liest Form.php (Contao 5) die Anhänge korrekt aus
        }
        else {
            $this->varValue = '';
        }

        $this->clearSession( );                                 // Eigene Session nach erfolgreichem Verarbeiten leeren
    }

    //-------------------------------------------------------------------
    //  Template-Variablen vorbereiten und Widget rendern.
    //  Upload::parse() ruft generate() nicht auf – deshalb hier überschreiben
    //  und die Config direkt in $this->arrConfiguration eintragen, bevor
    //  parent::parse() das Template mit setData() befüllt.
    //-------------------------------------------------------------------
    public function parse( $arrAttributes = null ): string
    {
        $objRequest = System::getContainer( )->get( 'request_stack' )->getCurrentRequest( );
        $strCsrfToken = hash_hmac( 'sha256', 'dragdrop_upload_' . $this->id, $objRequest->getSession( )->getId( ) );

        $arrAllowedExt = StringUtil::trimsplit( ',', strtolower( (string) $this->extensions ) );
        $strAccept     = implode( ',', array_map( static fn( string $e ) => '.' . trim( $e ), $arrAllowedExt ) );

        $arrInfoParts = [];
        if( !empty( $arrAllowedExt ) ) {
            $arrInfoParts[] = strtoupper( implode( ', ', $arrAllowedExt ) );
        }
        $arrInfoParts[] = 'max. ' . $this->formatBytes( $this->intMaxSize );
        if( $this->intMaxFiles > 0 ) {
            $arrInfoParts[] = 'max. ' . $this->intMaxFiles . ' ' . ( $this->intMaxFiles === 1 ? ( $GLOBALS['TL_LANG']['MSC']['dragdrop_file'] ?? 'file' ) : ( $GLOBALS['TL_LANG']['MSC']['dragdrop_files'] ?? 'files' ) );
        }

        $arrConfig = [
            'widgetId'   => $this->id,
            'multiple'   => $this->blnMultiple,
            'maxFiles'   => $this->intMaxFiles,
            'maxSize'    => $this->intMaxSize,
            'extensions' => $arrAllowedExt,
            'accept'     => $strAccept,
            'csrfToken'  => $strCsrfToken,
            'uploadUrl'  => $objRequest?->getRequestUri( ) ?? '',
            'labels'     => [
                'drop'      => $GLOBALS['TL_LANG']['MSC']['dragdrop_drop']      ?? 'Drop files here or click to select',
                'uploading' => $GLOBALS['TL_LANG']['MSC']['dragdrop_uploading'] ?? 'Uploading …',
                'remove'    => $GLOBALS['TL_LANG']['MSC']['dragdrop_remove']    ?? 'Remove',
                'error'     => $GLOBALS['TL_LANG']['MSC']['dragdrop_error']     ?? 'Upload error',
                'maxFiles'  => sprintf( $GLOBALS['TL_LANG']['MSC']['dragdrop_maxfiles'] ?? 'Maximum number of files (%d) reached.', $this->intMaxFiles ),
                'maxSize'   => $GLOBALS['TL_LANG']['MSC']['dragdrop_maxsize']   ?? 'File too large.',
                'wrongType' => $GLOBALS['TL_LANG']['MSC']['dragdrop_type']      ?? 'File type not allowed.',
            ],
        ];

        // In arrConfiguration eintragen, damit parent::parse() → setData() sie ins Template bringt
        $this->arrConfiguration['widgetConfig']  = htmlspecialchars( json_encode( $arrConfig, JSON_THROW_ON_ERROR ), ENT_QUOTES, 'UTF-8' );
        $this->arrConfiguration['hintLabel']     = $arrConfig['labels']['drop'];
        $this->arrConfiguration['infoLabel']     = !empty( $arrInfoParts ) ? implode( ' · ', $arrInfoParts ) : '';
        $this->arrConfiguration['accept']        = $strAccept;
        $this->arrConfiguration['multipleFiles'] = $this->blnMultiple;

        return parent::parse( $arrAttributes );
    }


    //-------------------------------------------------------------------
    public function generate( ): string
    {
        return parent::generate( );
    }


    //-------------------------------------------------------------------
    private function getSession( ): SessionInterface
    {
        return System::getContainer( )->get( 'request_stack' )->getSession( );
    }


    //-------------------------------------------------------------------
    private function getSessionKey( ): string
    {
        return 'Softleister_dragdrop_' . $this->id;
    }


    //-------------------------------------------------------------------
    //  Fügt einen Temp-Pfad + Originalname zur Session hinzu.
    // 
    //  @param string $strTempPath Relativer Pfad der Temp-Datei (z. B. var/dragdrop_temp/ddup_xxx_foto.jpg)
    //  @param string $strName     Sanitierter Originalname (für Zieldatei)
    //-------------------------------------------------------------------
    private function addToSession( string $strTempPath, string $strName ): void
    {
        $arrEntries   = $this->getSession( )->get( $this->getSessionKey( ), [] );
        $arrEntries[] = ['temp' => $strTempPath, 'name' => $strName];
        $this->getSession( )->set( $this->getSessionKey( ), $arrEntries );
    }


    //-------------------------------------------------------------------
    private function getSessionFiles( ): array
    {
        return $this->getSession( )->get( $this->getSessionKey( ), [] );
    }


    //-------------------------------------------------------------------
    private function clearSession( ): void
    {
        $this->getSession( )->remove( $this->getSessionKey( ) );
    }


    //-------------------------------------------------------------------
    //  Datei-Hilfsmethoden
    //
    //  Löst uploadFolder auf:
    //    1. useHomeDir → Heimverzeichnis des eingeloggten Mitglieds
    //    2. uploadFolder als binäre UUID → Pfad via FilesModel
    //    3. uploadFolder als lesbarer Pfad-String → direkt verwenden
    //    4. Fallback: files/uploads
    //-------------------------------------------------------------------
    private function resolveUploadFolder( ): string
    {
        if( !empty( $this->useHomeDir ) ) {                         // 1. useHomeDir: Heimverzeichnis des Frontend-Mitglieds nutzen
            $objUser = FrontendUser::getInstance( );
            if( $objUser instanceof FrontendUser && !empty( $objUser->homeDir ) ) {
                $objFolder = FilesModel::findByUuid( $objUser->homeDir );
                if( $objFolder !== null ) {
                    return $objFolder->path;
                }
            }
        }

        if( empty( $this->uploadFolder ) ) {                        // 2. Kein Zielordner konfiguriert → Fallback
            return 'files/uploads';
        }

        $strRaw = (string) $this->uploadFolder;                     // 3. Bereits ein lesbarer Pfad-String (kein Null-Byte → kein binärer UUID-Wert)
        if( mb_detect_encoding( $strRaw, 'UTF-8', true ) && !str_contains( $strRaw, "\x00" ) ) {
            return ltrim( $strRaw, '/\\' );
        }

        $objFolder = FilesModel::findByUuid( $this->uploadFolder ); // 4. Binäre UUID → via FilesModel auflösen
        if( $objFolder !== null ) {
            return $objFolder->path;
        }

        return 'files/uploads';
    }


    //-------------------------------------------------------------------
    private function sanitizeFileName( string $strName ): string
    {
        // Umlaute und Sonderzeichen ersetzen – Groß-/Kleinschreibung wird bewusst erhalten
        $arrReplace = [
            'ä' => 'ae', 'Ä' => 'Ae',
            'ö' => 'oe', 'Ö' => 'Oe',
            'ü' => 'ue', 'Ü' => 'Ue',
            'ß' => 'ss',
            'à' => 'a',  'á' => 'a',  'â' => 'a',  'ã' => 'a',
            'À' => 'A',  'Á' => 'A',  'Â' => 'A',  'Ã' => 'A',
            'è' => 'e',  'é' => 'e',  'ê' => 'e',
            'È' => 'E',  'É' => 'E',  'Ê' => 'E',
            'ì' => 'i',  'í' => 'i',  'î' => 'i',
            'Ì' => 'I',  'Í' => 'I',  'Î' => 'I',
            'ò' => 'o',  'ó' => 'o',  'ô' => 'o',  'õ' => 'o',
            'Ò' => 'O',  'Ó' => 'O',  'Ô' => 'O',  'Õ' => 'O',
            'ù' => 'u',  'ú' => 'u',  'û' => 'u',
            'Ù' => 'U',  'Ú' => 'U',  'Û' => 'U',
            'ñ' => 'n',  'Ñ' => 'N',
            'ç' => 'c',  'Ç' => 'C',
        ];
        $strName = strtr( $strName, $arrReplace );

        // Nur sichere Zeichen behalten – Groß- UND Kleinbuchstaben erlaubt
        $strName = preg_replace( '/[^a-zA-Z0-9._-]/', '-', $strName );
        $strName = preg_replace( '/-{2,}/', '-', $strName );

        return trim( $strName, '-' );
    }

    //-------------------------------------------------------------------
    private function resolveNameConflict( string $strDir, string $strName ): string
    {
        if( !file_exists( $strDir . '/' . $strName ) ) return $strName;

        $arrInfo    = pathinfo( $strName );
        $strBase    = $arrInfo['filename'];
        $strExt     = isset( $arrInfo['extension'] ) ? '.' . $arrInfo['extension'] : '';
        $intCounter = 1;

        do {
            $strNew = "{$strBase}-{$intCounter}{$strExt}";
            ++$intCounter;
        }
        while( file_exists( $strDir . '/' . $strNew ) );

        return $strNew;
    }


    //-------------------------------------------------------------------
    private function formatBytes( int $intBytes ): string
    {
        return match( true ) {
            $intBytes >= 1_073_741_824 => round( $intBytes / 1_073_741_824, 1 ) . ' GiB',
            $intBytes >= 1_048_576     => round( $intBytes / 1_048_576, 1 ) . ' MiB',
            $intBytes >= 1_024         => round( $intBytes / 1_024 ) . ' KiB',
            default                    => $intBytes . ' Byte',
        };
    }


    //-------------------------------------------------------------------
    private function getPhpUploadLimit( ): int
    {
        $intUpload = $this->parsePhpSize( (string) ini_get( 'upload_max_filesize' ) );
        $intPost   = $this->parsePhpSize( (string) ini_get( 'post_max_size' ) );

        return min( $intUpload, $intPost );
    }


    //-------------------------------------------------------------------
    private function parsePhpSize( string $strSize ): int
    {
        $strUnit  = strtolower( substr( $strSize, -1 ) );
        $intValue = (int) $strSize;

        return match( $strUnit ) {
            'g'     => $intValue * 1_073_741_824,
            'm'     => $intValue * 1_048_576,
            'k'     => $intValue * 1_024,
            default => $intValue,
        };
    }


    //-------------------------------------------------------------------
}
