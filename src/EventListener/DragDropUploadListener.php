<?php

declare(strict_types=1);

/**
 * @copyright  Softleister 2026
 * @package    contao-dragdrop-upload-bundle
 * @license    LGPL-3.0-or-later
 * @see        https://github.com/do-while/contao-dragdrop-upload-bundle
 */

namespace Softleister\DragDropUploadBundle\EventListener;

use Contao\CoreBundle\Exception\ResponseException;
use Contao\CoreBundle\Framework\ContaoFramework;
use Softleister\DragDropUploadBundle\Form\FormDragDropUpload;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;

//-------------------------------------------------------------------
//  Fängt AJAX-Upload-Anfragen ab, bevor der normale Contao-Request-Zyklus greift.
// 
//  Erkennungsmerkmal:
//    POST + X-Requested-With: XMLHttpRequest + action=dragdropUpload
//-------------------------------------------------------------------
class DragDropUploadListener
{
    public function __construct( private readonly ContaoFramework $framework, private readonly string $projectDir )
    {
    }

    public function onKernelRequest( RequestEvent $event ): void
    {
        $objRequest = $event->getRequest( );

        if( !$this->isUploadRequest( $objRequest ) ) return;

        // CSRF-Validierung via HMAC-SHA256 (Session-ID als Secret, unabhängig von MemoryTokenStorage)
        $strToken    = $objRequest->request->getString( 'REQUEST_TOKEN' );
        $strWidgetId = $objRequest->request->getString( 'widgetId' );
        $strExpected = hash_hmac( 'sha256', 'dragdrop_upload_' . $strWidgetId, $objRequest->getSession( )->getId( ) );

        if( !hash_equals( $strExpected, $strToken ) ) {
            throw new ResponseException( new JsonResponse( ['error' => 'Invalid CSRF token'], 403 ) );
        }


        $this->framework->initialize( );                // Framework initialisieren (für Widget-Instanz, Dateiverarbeitung, Session-Zugriff)
        $strWidgetId  = $objRequest->request->getString( 'widgetId' );
        $strConfigRaw = $objRequest->request->getString( 'widgetConfig', '{}' );
        $arrConfig    = json_decode( $strConfigRaw, true ) ?? [];

        $objFile = $objRequest->files->get( 'file' );

        if( null === $objFile ) {
            throw new ResponseException( new JsonResponse( ['error' => $GLOBALS['TL_LANG']['ERR']['dragdrop_nofile'] ?? 'No file received.'], 400 ) );
        }

        // Widget-Instanz für Validierung und Temp-Upload aufbauen.
        // Nur Validierungsparameter nötig – Zielordner und doNotOverwrite
        // werden erst in validate() beim Form-Submit ausgewertet.
        $objWidget = new FormDragDropUpload( );
        $objWidget->id = $strWidgetId;

        if( !empty( $arrConfig['maxSize'] ) ) {
            $objWidget->ddMaxSize = (int) $arrConfig['maxSize'];
        }

        if( !empty( $arrConfig['extensions'] ) ) {
            $objWidget->extensions = \is_array( $arrConfig['extensions'] ) ? implode( ',', $arrConfig['extensions'] ) : (string) $arrConfig['extensions'];
        }

        $arrResult = $objWidget->processSingleUpload( $objFile );

        throw new ResponseException( new JsonResponse( $arrResult ) );
    }


    private function isUploadRequest( Request $objRequest ): bool
    {
        return $objRequest->isMethod( 'POST' ) && $objRequest->isXmlHttpRequest( ) && $objRequest->request->getString( 'action' ) === 'dragdropUpload';
    }

}
