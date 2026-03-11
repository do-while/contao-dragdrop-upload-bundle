<?php

declare(strict_types=1);

/**
 * @copyright  Softleister 2026
 * @package    contao-dragdrop-upload-bundle
 * @license    LGPL-3.0-or-later
 * @see        https://github.com/do-while/contao-dragdrop-upload-bundle
 */


$GLOBALS['TL_DCA']['tl_form_field']['palettes']['dragDropUpload'] = '{type_legend},type,name,label;'
                                                                  . '{fconfig_legend},mandatory,extensions,ddMaxFiles,ddMaxSize;'
                                                                  . '{store_legend:hide},storeFile;'
                                                                  . '{expert_legend:hide},class,accesskey;'
                                                                  . '{template_legend:hide},customTpl;'
                                                                  . '{invisible_legend:hide},invisible';

$GLOBALS['TL_DCA']['tl_form_field']['fields']['ddMaxFiles'] = [
    'inputType' => 'text',
    'eval'      => ['rgxp' => 'natural', 'tl_class' => 'w50'],
    'sql'       => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
];

$GLOBALS['TL_DCA']['tl_form_field']['fields']['ddMaxSize'] = [
    'inputType' => 'text',
    'eval'      => ['rgxp' => 'natural', 'tl_class' => 'w50'],
    'sql'       => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
];
