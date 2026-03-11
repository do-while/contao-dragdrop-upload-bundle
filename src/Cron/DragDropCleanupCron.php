<?php

declare(strict_types=1);

/**
 * @copyright  Softleister 2026
 * @package    contao-dragdrop-upload-bundle
 * @license    LGPL-3.0-or-later
 * @see        https://github.com/do-while/contao-dragdrop-upload-bundle
 */

namespace Softleister\DragDropUploadBundle\Cron;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCronjob;

//-------------------------------------------------------------------
// Bereinigt verwaiste Temp-Dateien im Drag-&-Drop-Upload-Temp-Ordner.
//
// Läuft stündlich. Löscht Dateien, die älter als das konfigurierte Mindestalter
// sind (Standard: 24 Stunden oder doppeltes session.gc_maxlifetime, je nachdem
// welcher Wert größer ist).
//
// Dateien entstehen, wenn ein Benutzer nach dem AJAX-Upload die Seite verlässt,
// ohne das Formular abzuschicken. Das Cron-Job verhindert, dass sich diese Dateien
// im Temp-Ordner ansammeln.
//-------------------------------------------------------------------
#[AsCronjob('hourly')]
class DragDropCleanupCron
{
    /**
     * Mindestalter einer Temp-Datei in Sekunden bevor sie gelöscht wird.
     * Mindestens 24 Stunden (86 400 s), um laufende Sessions nicht zu stören.
     */
    private const MIN_AGE_SECONDS = 86_400;

    public function __construct( private readonly string $projectDir )
    {
    }

    public function __invoke( ): void
    {
        $strTempDir = $this->projectDir . '/var/dragdrop_temp';

        if( !is_dir( $strTempDir ) ) return;

        $intSessionLifetime = (int) ini_get( 'session.gc_maxlifetime' );            // Maximalzeit = max(24h, 2 × session.gc_maxlifetime)
        $intMaxAge          = max( self::MIN_AGE_SECONDS, $intSessionLifetime * 2 );
        $intNow             = time( );

        foreach( new \DirectoryIterator( $strTempDir ) as $objFile ) {
            if( $objFile->isDot( ) || !$objFile->isFile( ) ) continue;

            if( ( $intNow - $objFile->getMTime( ) ) > $intMaxAge ) {
                @unlink( $objFile->getPathname( ) );
            }
        }
    }
}
