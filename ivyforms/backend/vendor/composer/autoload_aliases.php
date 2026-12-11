<?php

// Functions and constants

namespace {

}
namespace DI {
    if(!function_exists('\\DI\\value')){
        function value(...$args) {
            return \IvyForms\Vendor\DI\value(...func_get_args());
        }
    }
    if(!function_exists('\\DI\\create')){
        function create(...$args) {
            return \IvyForms\Vendor\DI\create(...func_get_args());
        }
    }
    if(!function_exists('\\DI\\autowire')){
        function autowire(...$args) {
            return \IvyForms\Vendor\DI\autowire(...func_get_args());
        }
    }
    if(!function_exists('\\DI\\factory')){
        function factory(...$args) {
            return \IvyForms\Vendor\DI\factory(...func_get_args());
        }
    }
    if(!function_exists('\\DI\\decorate')){
        function decorate(...$args) {
            return \IvyForms\Vendor\DI\decorate(...func_get_args());
        }
    }
    if(!function_exists('\\DI\\get')){
        function get(...$args) {
            return \IvyForms\Vendor\DI\get(...func_get_args());
        }
    }
    if(!function_exists('\\DI\\env')){
        function env(...$args) {
            return \IvyForms\Vendor\DI\env(...func_get_args());
        }
    }
    if(!function_exists('\\DI\\add')){
        function add(...$args) {
            return \IvyForms\Vendor\DI\add(...func_get_args());
        }
    }
    if(!function_exists('\\DI\\string')){
        function string(...$args) {
            return \IvyForms\Vendor\DI\string(...func_get_args());
        }
    }
}


namespace IvyForms\Vendor {

    class AliasAutoloader
    {
        private string $includeFilePath;

        private array $autoloadAliases = array (
  'Dompdf\\Cpdf' => 
  array (
    'type' => 'class',
    'classname' => 'Cpdf',
    'isabstract' => false,
    'namespace' => 'Dompdf',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Cpdf',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Adapter\\CPDF' => 
  array (
    'type' => 'class',
    'classname' => 'CPDF',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Adapter',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Adapter\\CPDF',
    'implements' => 
    array (
      0 => 'Dompdf\\Canvas',
    ),
  ),
  'Dompdf\\Adapter\\GD' => 
  array (
    'type' => 'class',
    'classname' => 'GD',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Adapter',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Adapter\\GD',
    'implements' => 
    array (
      0 => 'Dompdf\\Canvas',
    ),
  ),
  'Dompdf\\Adapter\\PDFLib' => 
  array (
    'type' => 'class',
    'classname' => 'PDFLib',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Adapter',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Adapter\\PDFLib',
    'implements' => 
    array (
      0 => 'Dompdf\\Canvas',
    ),
  ),
  'Dompdf\\CanvasFactory' => 
  array (
    'type' => 'class',
    'classname' => 'CanvasFactory',
    'isabstract' => false,
    'namespace' => 'Dompdf',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\CanvasFactory',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Cellmap' => 
  array (
    'type' => 'class',
    'classname' => 'Cellmap',
    'isabstract' => false,
    'namespace' => 'Dompdf',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Cellmap',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Css\\AttributeTranslator' => 
  array (
    'type' => 'class',
    'classname' => 'AttributeTranslator',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Css',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Css\\AttributeTranslator',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Css\\Color' => 
  array (
    'type' => 'class',
    'classname' => 'Color',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Css',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Css\\Color',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Css\\Content\\Attr' => 
  array (
    'type' => 'class',
    'classname' => 'Attr',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Css\\Content',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Css\\Content\\Attr',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Css\\Content\\CloseQuote' => 
  array (
    'type' => 'class',
    'classname' => 'CloseQuote',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Css\\Content',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Css\\Content\\CloseQuote',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Css\\Content\\ContentPart' => 
  array (
    'type' => 'class',
    'classname' => 'ContentPart',
    'isabstract' => true,
    'namespace' => 'Dompdf\\Css\\Content',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Css\\Content\\ContentPart',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Css\\Content\\Counter' => 
  array (
    'type' => 'class',
    'classname' => 'Counter',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Css\\Content',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Css\\Content\\Counter',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Css\\Content\\Counters' => 
  array (
    'type' => 'class',
    'classname' => 'Counters',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Css\\Content',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Css\\Content\\Counters',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Css\\Content\\NoCloseQuote' => 
  array (
    'type' => 'class',
    'classname' => 'NoCloseQuote',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Css\\Content',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Css\\Content\\NoCloseQuote',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Css\\Content\\NoOpenQuote' => 
  array (
    'type' => 'class',
    'classname' => 'NoOpenQuote',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Css\\Content',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Css\\Content\\NoOpenQuote',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Css\\Content\\OpenQuote' => 
  array (
    'type' => 'class',
    'classname' => 'OpenQuote',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Css\\Content',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Css\\Content\\OpenQuote',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Css\\Content\\StringPart' => 
  array (
    'type' => 'class',
    'classname' => 'StringPart',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Css\\Content',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Css\\Content\\StringPart',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Css\\Content\\Url' => 
  array (
    'type' => 'class',
    'classname' => 'Url',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Css\\Content',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Css\\Content\\Url',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Css\\Style' => 
  array (
    'type' => 'class',
    'classname' => 'Style',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Css',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Css\\Style',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Css\\Stylesheet' => 
  array (
    'type' => 'class',
    'classname' => 'Stylesheet',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Css',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Css\\Stylesheet',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Dompdf' => 
  array (
    'type' => 'class',
    'classname' => 'Dompdf',
    'isabstract' => false,
    'namespace' => 'Dompdf',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Dompdf',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Exception\\ImageException' => 
  array (
    'type' => 'class',
    'classname' => 'ImageException',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Exception',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Exception\\ImageException',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FontMetrics' => 
  array (
    'type' => 'class',
    'classname' => 'FontMetrics',
    'isabstract' => false,
    'namespace' => 'Dompdf',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FontMetrics',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Frame\\Factory' => 
  array (
    'type' => 'class',
    'classname' => 'Factory',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Frame',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Frame\\Factory',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Frame\\FrameListIterator' => 
  array (
    'type' => 'class',
    'classname' => 'FrameListIterator',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Frame',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Frame\\FrameListIterator',
    'implements' => 
    array (
      0 => 'Iterator',
    ),
  ),
  'Dompdf\\Frame\\FrameTree' => 
  array (
    'type' => 'class',
    'classname' => 'FrameTree',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Frame',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Frame\\FrameTree',
    'implements' => 
    array (
      0 => 'IteratorAggregate',
    ),
  ),
  'Dompdf\\Frame\\FrameTreeIterator' => 
  array (
    'type' => 'class',
    'classname' => 'FrameTreeIterator',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Frame',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Frame\\FrameTreeIterator',
    'implements' => 
    array (
      0 => 'Iterator',
    ),
  ),
  'Dompdf\\FrameDecorator\\AbstractFrameDecorator' => 
  array (
    'type' => 'class',
    'classname' => 'AbstractFrameDecorator',
    'isabstract' => true,
    'namespace' => 'Dompdf\\FrameDecorator',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameDecorator\\AbstractFrameDecorator',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameDecorator\\Block' => 
  array (
    'type' => 'class',
    'classname' => 'Block',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameDecorator',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameDecorator\\Block',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameDecorator\\Image' => 
  array (
    'type' => 'class',
    'classname' => 'Image',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameDecorator',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameDecorator\\Image',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameDecorator\\Inline' => 
  array (
    'type' => 'class',
    'classname' => 'Inline',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameDecorator',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameDecorator\\Inline',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameDecorator\\ListBullet' => 
  array (
    'type' => 'class',
    'classname' => 'ListBullet',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameDecorator',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameDecorator\\ListBullet',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameDecorator\\ListBulletImage' => 
  array (
    'type' => 'class',
    'classname' => 'ListBulletImage',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameDecorator',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameDecorator\\ListBulletImage',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameDecorator\\NullFrameDecorator' => 
  array (
    'type' => 'class',
    'classname' => 'NullFrameDecorator',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameDecorator',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameDecorator\\NullFrameDecorator',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameDecorator\\Page' => 
  array (
    'type' => 'class',
    'classname' => 'Page',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameDecorator',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameDecorator\\Page',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameDecorator\\Table' => 
  array (
    'type' => 'class',
    'classname' => 'Table',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameDecorator',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameDecorator\\Table',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameDecorator\\TableCell' => 
  array (
    'type' => 'class',
    'classname' => 'TableCell',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameDecorator',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameDecorator\\TableCell',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameDecorator\\TableRow' => 
  array (
    'type' => 'class',
    'classname' => 'TableRow',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameDecorator',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameDecorator\\TableRow',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameDecorator\\TableRowGroup' => 
  array (
    'type' => 'class',
    'classname' => 'TableRowGroup',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameDecorator',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameDecorator\\TableRowGroup',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameDecorator\\Text' => 
  array (
    'type' => 'class',
    'classname' => 'Text',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameDecorator',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameDecorator\\Text',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameReflower\\AbstractFrameReflower' => 
  array (
    'type' => 'class',
    'classname' => 'AbstractFrameReflower',
    'isabstract' => true,
    'namespace' => 'Dompdf\\FrameReflower',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameReflower\\AbstractFrameReflower',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameReflower\\Block' => 
  array (
    'type' => 'class',
    'classname' => 'Block',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameReflower',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameReflower\\Block',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameReflower\\Image' => 
  array (
    'type' => 'class',
    'classname' => 'Image',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameReflower',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameReflower\\Image',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameReflower\\Inline' => 
  array (
    'type' => 'class',
    'classname' => 'Inline',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameReflower',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameReflower\\Inline',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameReflower\\ListBullet' => 
  array (
    'type' => 'class',
    'classname' => 'ListBullet',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameReflower',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameReflower\\ListBullet',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameReflower\\NullFrameReflower' => 
  array (
    'type' => 'class',
    'classname' => 'NullFrameReflower',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameReflower',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameReflower\\NullFrameReflower',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameReflower\\Page' => 
  array (
    'type' => 'class',
    'classname' => 'Page',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameReflower',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameReflower\\Page',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameReflower\\Table' => 
  array (
    'type' => 'class',
    'classname' => 'Table',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameReflower',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameReflower\\Table',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameReflower\\TableCell' => 
  array (
    'type' => 'class',
    'classname' => 'TableCell',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameReflower',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameReflower\\TableCell',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameReflower\\TableRow' => 
  array (
    'type' => 'class',
    'classname' => 'TableRow',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameReflower',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameReflower\\TableRow',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameReflower\\TableRowGroup' => 
  array (
    'type' => 'class',
    'classname' => 'TableRowGroup',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameReflower',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameReflower\\TableRowGroup',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\FrameReflower\\Text' => 
  array (
    'type' => 'class',
    'classname' => 'Text',
    'isabstract' => false,
    'namespace' => 'Dompdf\\FrameReflower',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\FrameReflower\\Text',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Helpers' => 
  array (
    'type' => 'class',
    'classname' => 'Helpers',
    'isabstract' => false,
    'namespace' => 'Dompdf',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Helpers',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Image\\Cache' => 
  array (
    'type' => 'class',
    'classname' => 'Cache',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Image',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Image\\Cache',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\JavascriptEmbedder' => 
  array (
    'type' => 'class',
    'classname' => 'JavascriptEmbedder',
    'isabstract' => false,
    'namespace' => 'Dompdf',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\JavascriptEmbedder',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\LineBox' => 
  array (
    'type' => 'class',
    'classname' => 'LineBox',
    'isabstract' => false,
    'namespace' => 'Dompdf',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\LineBox',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Options' => 
  array (
    'type' => 'class',
    'classname' => 'Options',
    'isabstract' => false,
    'namespace' => 'Dompdf',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Options',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\PhpEvaluator' => 
  array (
    'type' => 'class',
    'classname' => 'PhpEvaluator',
    'isabstract' => false,
    'namespace' => 'Dompdf',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\PhpEvaluator',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Positioner\\Absolute' => 
  array (
    'type' => 'class',
    'classname' => 'Absolute',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Positioner',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Positioner\\Absolute',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Positioner\\AbstractPositioner' => 
  array (
    'type' => 'class',
    'classname' => 'AbstractPositioner',
    'isabstract' => true,
    'namespace' => 'Dompdf\\Positioner',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Positioner\\AbstractPositioner',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Positioner\\Block' => 
  array (
    'type' => 'class',
    'classname' => 'Block',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Positioner',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Positioner\\Block',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Positioner\\Fixed' => 
  array (
    'type' => 'class',
    'classname' => 'Fixed',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Positioner',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Positioner\\Fixed',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Positioner\\Inline' => 
  array (
    'type' => 'class',
    'classname' => 'Inline',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Positioner',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Positioner\\Inline',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Positioner\\ListBullet' => 
  array (
    'type' => 'class',
    'classname' => 'ListBullet',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Positioner',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Positioner\\ListBullet',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Positioner\\NullPositioner' => 
  array (
    'type' => 'class',
    'classname' => 'NullPositioner',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Positioner',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Positioner\\NullPositioner',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Positioner\\TableCell' => 
  array (
    'type' => 'class',
    'classname' => 'TableCell',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Positioner',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Positioner\\TableCell',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Positioner\\TableRow' => 
  array (
    'type' => 'class',
    'classname' => 'TableRow',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Positioner',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Positioner\\TableRow',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Renderer\\AbstractRenderer' => 
  array (
    'type' => 'class',
    'classname' => 'AbstractRenderer',
    'isabstract' => true,
    'namespace' => 'Dompdf\\Renderer',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Renderer\\AbstractRenderer',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Renderer\\Block' => 
  array (
    'type' => 'class',
    'classname' => 'Block',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Renderer',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Renderer\\Block',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Renderer\\Image' => 
  array (
    'type' => 'class',
    'classname' => 'Image',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Renderer',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Renderer\\Image',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Renderer\\Inline' => 
  array (
    'type' => 'class',
    'classname' => 'Inline',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Renderer',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Renderer\\Inline',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Renderer\\ListBullet' => 
  array (
    'type' => 'class',
    'classname' => 'ListBullet',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Renderer',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Renderer\\ListBullet',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Renderer\\TableCell' => 
  array (
    'type' => 'class',
    'classname' => 'TableCell',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Renderer',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Renderer\\TableCell',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Renderer\\TableRow' => 
  array (
    'type' => 'class',
    'classname' => 'TableRow',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Renderer',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Renderer\\TableRow',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Renderer\\TableRowGroup' => 
  array (
    'type' => 'class',
    'classname' => 'TableRowGroup',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Renderer',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Renderer\\TableRowGroup',
    'implements' => 
    array (
    ),
  ),
  'Dompdf\\Renderer\\Text' => 
  array (
    'type' => 'class',
    'classname' => 'Text',
    'isabstract' => false,
    'namespace' => 'Dompdf\\Renderer',
    'extends' => 'IvyForms\\Vendor\\Dompdf\\Renderer\\Text',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\AdobeFontMetrics' => 
  array (
    'type' => 'class',
    'classname' => 'AdobeFontMetrics',
    'isabstract' => false,
    'namespace' => 'FontLib',
    'extends' => 'IvyForms\\Vendor\\FontLib\\AdobeFontMetrics',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\BinaryStream' => 
  array (
    'type' => 'class',
    'classname' => 'BinaryStream',
    'isabstract' => false,
    'namespace' => 'FontLib',
    'extends' => 'IvyForms\\Vendor\\FontLib\\BinaryStream',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\EOT\\File' => 
  array (
    'type' => 'class',
    'classname' => 'File',
    'isabstract' => false,
    'namespace' => 'FontLib\\EOT',
    'extends' => 'IvyForms\\Vendor\\FontLib\\EOT\\File',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\EOT\\Header' => 
  array (
    'type' => 'class',
    'classname' => 'Header',
    'isabstract' => false,
    'namespace' => 'FontLib\\EOT',
    'extends' => 'IvyForms\\Vendor\\FontLib\\EOT\\Header',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\EncodingMap' => 
  array (
    'type' => 'class',
    'classname' => 'EncodingMap',
    'isabstract' => false,
    'namespace' => 'FontLib',
    'extends' => 'IvyForms\\Vendor\\FontLib\\EncodingMap',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Exception\\FontNotFoundException' => 
  array (
    'type' => 'class',
    'classname' => 'FontNotFoundException',
    'isabstract' => false,
    'namespace' => 'FontLib\\Exception',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Exception\\FontNotFoundException',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Font' => 
  array (
    'type' => 'class',
    'classname' => 'Font',
    'isabstract' => false,
    'namespace' => 'FontLib',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Font',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Glyph\\Outline' => 
  array (
    'type' => 'class',
    'classname' => 'Outline',
    'isabstract' => false,
    'namespace' => 'FontLib\\Glyph',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Glyph\\Outline',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Glyph\\OutlineComponent' => 
  array (
    'type' => 'class',
    'classname' => 'OutlineComponent',
    'isabstract' => false,
    'namespace' => 'FontLib\\Glyph',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Glyph\\OutlineComponent',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Glyph\\OutlineComposite' => 
  array (
    'type' => 'class',
    'classname' => 'OutlineComposite',
    'isabstract' => false,
    'namespace' => 'FontLib\\Glyph',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Glyph\\OutlineComposite',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Glyph\\OutlineSimple' => 
  array (
    'type' => 'class',
    'classname' => 'OutlineSimple',
    'isabstract' => false,
    'namespace' => 'FontLib\\Glyph',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Glyph\\OutlineSimple',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Header' => 
  array (
    'type' => 'class',
    'classname' => 'Header',
    'isabstract' => true,
    'namespace' => 'FontLib',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Header',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\OpenType\\File' => 
  array (
    'type' => 'class',
    'classname' => 'File',
    'isabstract' => false,
    'namespace' => 'FontLib\\OpenType',
    'extends' => 'IvyForms\\Vendor\\FontLib\\OpenType\\File',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\OpenType\\TableDirectoryEntry' => 
  array (
    'type' => 'class',
    'classname' => 'TableDirectoryEntry',
    'isabstract' => false,
    'namespace' => 'FontLib\\OpenType',
    'extends' => 'IvyForms\\Vendor\\FontLib\\OpenType\\TableDirectoryEntry',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Table\\DirectoryEntry' => 
  array (
    'type' => 'class',
    'classname' => 'DirectoryEntry',
    'isabstract' => false,
    'namespace' => 'FontLib\\Table',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Table\\DirectoryEntry',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Table\\Table' => 
  array (
    'type' => 'class',
    'classname' => 'Table',
    'isabstract' => false,
    'namespace' => 'FontLib\\Table',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Table\\Table',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Table\\Type\\cmap' => 
  array (
    'type' => 'class',
    'classname' => 'cmap',
    'isabstract' => false,
    'namespace' => 'FontLib\\Table\\Type',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Table\\Type\\cmap',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Table\\Type\\cvt' => 
  array (
    'type' => 'class',
    'classname' => 'cvt',
    'isabstract' => false,
    'namespace' => 'FontLib\\Table\\Type',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Table\\Type\\cvt',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Table\\Type\\fpgm' => 
  array (
    'type' => 'class',
    'classname' => 'fpgm',
    'isabstract' => false,
    'namespace' => 'FontLib\\Table\\Type',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Table\\Type\\fpgm',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Table\\Type\\glyf' => 
  array (
    'type' => 'class',
    'classname' => 'glyf',
    'isabstract' => false,
    'namespace' => 'FontLib\\Table\\Type',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Table\\Type\\glyf',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Table\\Type\\head' => 
  array (
    'type' => 'class',
    'classname' => 'head',
    'isabstract' => false,
    'namespace' => 'FontLib\\Table\\Type',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Table\\Type\\head',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Table\\Type\\hhea' => 
  array (
    'type' => 'class',
    'classname' => 'hhea',
    'isabstract' => false,
    'namespace' => 'FontLib\\Table\\Type',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Table\\Type\\hhea',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Table\\Type\\hmtx' => 
  array (
    'type' => 'class',
    'classname' => 'hmtx',
    'isabstract' => false,
    'namespace' => 'FontLib\\Table\\Type',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Table\\Type\\hmtx',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Table\\Type\\kern' => 
  array (
    'type' => 'class',
    'classname' => 'kern',
    'isabstract' => false,
    'namespace' => 'FontLib\\Table\\Type',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Table\\Type\\kern',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Table\\Type\\loca' => 
  array (
    'type' => 'class',
    'classname' => 'loca',
    'isabstract' => false,
    'namespace' => 'FontLib\\Table\\Type',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Table\\Type\\loca',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Table\\Type\\maxp' => 
  array (
    'type' => 'class',
    'classname' => 'maxp',
    'isabstract' => false,
    'namespace' => 'FontLib\\Table\\Type',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Table\\Type\\maxp',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Table\\Type\\name' => 
  array (
    'type' => 'class',
    'classname' => 'name',
    'isabstract' => false,
    'namespace' => 'FontLib\\Table\\Type',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Table\\Type\\name',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Table\\Type\\nameRecord' => 
  array (
    'type' => 'class',
    'classname' => 'nameRecord',
    'isabstract' => false,
    'namespace' => 'FontLib\\Table\\Type',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Table\\Type\\nameRecord',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Table\\Type\\os2' => 
  array (
    'type' => 'class',
    'classname' => 'os2',
    'isabstract' => false,
    'namespace' => 'FontLib\\Table\\Type',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Table\\Type\\os2',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Table\\Type\\post' => 
  array (
    'type' => 'class',
    'classname' => 'post',
    'isabstract' => false,
    'namespace' => 'FontLib\\Table\\Type',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Table\\Type\\post',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\Table\\Type\\prep' => 
  array (
    'type' => 'class',
    'classname' => 'prep',
    'isabstract' => false,
    'namespace' => 'FontLib\\Table\\Type',
    'extends' => 'IvyForms\\Vendor\\FontLib\\Table\\Type\\prep',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\TrueType\\Collection' => 
  array (
    'type' => 'class',
    'classname' => 'Collection',
    'isabstract' => false,
    'namespace' => 'FontLib\\TrueType',
    'extends' => 'IvyForms\\Vendor\\FontLib\\TrueType\\Collection',
    'implements' => 
    array (
      0 => 'Iterator',
      1 => 'Countable',
    ),
  ),
  'FontLib\\TrueType\\File' => 
  array (
    'type' => 'class',
    'classname' => 'File',
    'isabstract' => false,
    'namespace' => 'FontLib\\TrueType',
    'extends' => 'IvyForms\\Vendor\\FontLib\\TrueType\\File',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\TrueType\\Header' => 
  array (
    'type' => 'class',
    'classname' => 'Header',
    'isabstract' => false,
    'namespace' => 'FontLib\\TrueType',
    'extends' => 'IvyForms\\Vendor\\FontLib\\TrueType\\Header',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\TrueType\\TableDirectoryEntry' => 
  array (
    'type' => 'class',
    'classname' => 'TableDirectoryEntry',
    'isabstract' => false,
    'namespace' => 'FontLib\\TrueType',
    'extends' => 'IvyForms\\Vendor\\FontLib\\TrueType\\TableDirectoryEntry',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\WOFF\\File' => 
  array (
    'type' => 'class',
    'classname' => 'File',
    'isabstract' => false,
    'namespace' => 'FontLib\\WOFF',
    'extends' => 'IvyForms\\Vendor\\FontLib\\WOFF\\File',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\WOFF\\Header' => 
  array (
    'type' => 'class',
    'classname' => 'Header',
    'isabstract' => false,
    'namespace' => 'FontLib\\WOFF',
    'extends' => 'IvyForms\\Vendor\\FontLib\\WOFF\\Header',
    'implements' => 
    array (
    ),
  ),
  'FontLib\\WOFF\\TableDirectoryEntry' => 
  array (
    'type' => 'class',
    'classname' => 'TableDirectoryEntry',
    'isabstract' => false,
    'namespace' => 'FontLib\\WOFF',
    'extends' => 'IvyForms\\Vendor\\FontLib\\WOFF\\TableDirectoryEntry',
    'implements' => 
    array (
    ),
  ),
  'Svg\\CssLength' => 
  array (
    'type' => 'class',
    'classname' => 'CssLength',
    'isabstract' => false,
    'namespace' => 'Svg',
    'extends' => 'IvyForms\\Vendor\\Svg\\CssLength',
    'implements' => 
    array (
    ),
  ),
  'Svg\\DefaultStyle' => 
  array (
    'type' => 'class',
    'classname' => 'DefaultStyle',
    'isabstract' => false,
    'namespace' => 'Svg',
    'extends' => 'IvyForms\\Vendor\\Svg\\DefaultStyle',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Document' => 
  array (
    'type' => 'class',
    'classname' => 'Document',
    'isabstract' => false,
    'namespace' => 'Svg',
    'extends' => 'IvyForms\\Vendor\\Svg\\Document',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Gradient\\Stop' => 
  array (
    'type' => 'class',
    'classname' => 'Stop',
    'isabstract' => false,
    'namespace' => 'Svg\\Gradient',
    'extends' => 'IvyForms\\Vendor\\Svg\\Gradient\\Stop',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Style' => 
  array (
    'type' => 'class',
    'classname' => 'Style',
    'isabstract' => false,
    'namespace' => 'Svg',
    'extends' => 'IvyForms\\Vendor\\Svg\\Style',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Surface\\CPdf' => 
  array (
    'type' => 'class',
    'classname' => 'CPdf',
    'isabstract' => false,
    'namespace' => 'Svg\\Surface',
    'extends' => 'IvyForms\\Vendor\\Svg\\Surface\\CPdf',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Surface\\SurfaceCpdf' => 
  array (
    'type' => 'class',
    'classname' => 'SurfaceCpdf',
    'isabstract' => false,
    'namespace' => 'Svg\\Surface',
    'extends' => 'IvyForms\\Vendor\\Svg\\Surface\\SurfaceCpdf',
    'implements' => 
    array (
      0 => 'Svg\\Surface\\SurfaceInterface',
    ),
  ),
  'Svg\\Surface\\SurfacePDFLib' => 
  array (
    'type' => 'class',
    'classname' => 'SurfacePDFLib',
    'isabstract' => false,
    'namespace' => 'Svg\\Surface',
    'extends' => 'IvyForms\\Vendor\\Svg\\Surface\\SurfacePDFLib',
    'implements' => 
    array (
      0 => 'Svg\\Surface\\SurfaceInterface',
    ),
  ),
  'Svg\\Tag\\AbstractTag' => 
  array (
    'type' => 'class',
    'classname' => 'AbstractTag',
    'isabstract' => true,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\AbstractTag',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\Anchor' => 
  array (
    'type' => 'class',
    'classname' => 'Anchor',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\Anchor',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\Circle' => 
  array (
    'type' => 'class',
    'classname' => 'Circle',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\Circle',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\ClipPath' => 
  array (
    'type' => 'class',
    'classname' => 'ClipPath',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\ClipPath',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\Ellipse' => 
  array (
    'type' => 'class',
    'classname' => 'Ellipse',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\Ellipse',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\Group' => 
  array (
    'type' => 'class',
    'classname' => 'Group',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\Group',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\Image' => 
  array (
    'type' => 'class',
    'classname' => 'Image',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\Image',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\Line' => 
  array (
    'type' => 'class',
    'classname' => 'Line',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\Line',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\LinearGradient' => 
  array (
    'type' => 'class',
    'classname' => 'LinearGradient',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\LinearGradient',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\Path' => 
  array (
    'type' => 'class',
    'classname' => 'Path',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\Path',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\Polygon' => 
  array (
    'type' => 'class',
    'classname' => 'Polygon',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\Polygon',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\Polyline' => 
  array (
    'type' => 'class',
    'classname' => 'Polyline',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\Polyline',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\RadialGradient' => 
  array (
    'type' => 'class',
    'classname' => 'RadialGradient',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\RadialGradient',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\Rect' => 
  array (
    'type' => 'class',
    'classname' => 'Rect',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\Rect',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\Shape' => 
  array (
    'type' => 'class',
    'classname' => 'Shape',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\Shape',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\Stop' => 
  array (
    'type' => 'class',
    'classname' => 'Stop',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\Stop',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\StyleTag' => 
  array (
    'type' => 'class',
    'classname' => 'StyleTag',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\StyleTag',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\Symbol' => 
  array (
    'type' => 'class',
    'classname' => 'Symbol',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\Symbol',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\Text' => 
  array (
    'type' => 'class',
    'classname' => 'Text',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\Text',
    'implements' => 
    array (
    ),
  ),
  'Svg\\Tag\\UseTag' => 
  array (
    'type' => 'class',
    'classname' => 'UseTag',
    'isabstract' => false,
    'namespace' => 'Svg\\Tag',
    'extends' => 'IvyForms\\Vendor\\Svg\\Tag\\UseTag',
    'implements' => 
    array (
    ),
  ),
  'Laravel\\SerializableClosure\\Exceptions\\InvalidSignatureException' => 
  array (
    'type' => 'class',
    'classname' => 'InvalidSignatureException',
    'isabstract' => false,
    'namespace' => 'Laravel\\SerializableClosure\\Exceptions',
    'extends' => 'IvyForms\\Vendor\\Laravel\\SerializableClosure\\Exceptions\\InvalidSignatureException',
    'implements' => 
    array (
    ),
  ),
  'Laravel\\SerializableClosure\\Exceptions\\MissingSecretKeyException' => 
  array (
    'type' => 'class',
    'classname' => 'MissingSecretKeyException',
    'isabstract' => false,
    'namespace' => 'Laravel\\SerializableClosure\\Exceptions',
    'extends' => 'IvyForms\\Vendor\\Laravel\\SerializableClosure\\Exceptions\\MissingSecretKeyException',
    'implements' => 
    array (
    ),
  ),
  'Laravel\\SerializableClosure\\Exceptions\\PhpVersionNotSupportedException' => 
  array (
    'type' => 'class',
    'classname' => 'PhpVersionNotSupportedException',
    'isabstract' => false,
    'namespace' => 'Laravel\\SerializableClosure\\Exceptions',
    'extends' => 'IvyForms\\Vendor\\Laravel\\SerializableClosure\\Exceptions\\PhpVersionNotSupportedException',
    'implements' => 
    array (
    ),
  ),
  'Laravel\\SerializableClosure\\SerializableClosure' => 
  array (
    'type' => 'class',
    'classname' => 'SerializableClosure',
    'isabstract' => false,
    'namespace' => 'Laravel\\SerializableClosure',
    'extends' => 'IvyForms\\Vendor\\Laravel\\SerializableClosure\\SerializableClosure',
    'implements' => 
    array (
    ),
  ),
  'Laravel\\SerializableClosure\\Serializers\\Native' => 
  array (
    'type' => 'class',
    'classname' => 'Native',
    'isabstract' => false,
    'namespace' => 'Laravel\\SerializableClosure\\Serializers',
    'extends' => 'IvyForms\\Vendor\\Laravel\\SerializableClosure\\Serializers\\Native',
    'implements' => 
    array (
      0 => 'Laravel\\SerializableClosure\\Contracts\\Serializable',
    ),
  ),
  'Laravel\\SerializableClosure\\Serializers\\Signed' => 
  array (
    'type' => 'class',
    'classname' => 'Signed',
    'isabstract' => false,
    'namespace' => 'Laravel\\SerializableClosure\\Serializers',
    'extends' => 'IvyForms\\Vendor\\Laravel\\SerializableClosure\\Serializers\\Signed',
    'implements' => 
    array (
      0 => 'Laravel\\SerializableClosure\\Contracts\\Serializable',
    ),
  ),
  'Laravel\\SerializableClosure\\Signers\\Hmac' => 
  array (
    'type' => 'class',
    'classname' => 'Hmac',
    'isabstract' => false,
    'namespace' => 'Laravel\\SerializableClosure\\Signers',
    'extends' => 'IvyForms\\Vendor\\Laravel\\SerializableClosure\\Signers\\Hmac',
    'implements' => 
    array (
      0 => 'Laravel\\SerializableClosure\\Contracts\\Signer',
    ),
  ),
  'Laravel\\SerializableClosure\\Support\\ClosureScope' => 
  array (
    'type' => 'class',
    'classname' => 'ClosureScope',
    'isabstract' => false,
    'namespace' => 'Laravel\\SerializableClosure\\Support',
    'extends' => 'IvyForms\\Vendor\\Laravel\\SerializableClosure\\Support\\ClosureScope',
    'implements' => 
    array (
    ),
  ),
  'Laravel\\SerializableClosure\\Support\\ClosureStream' => 
  array (
    'type' => 'class',
    'classname' => 'ClosureStream',
    'isabstract' => false,
    'namespace' => 'Laravel\\SerializableClosure\\Support',
    'extends' => 'IvyForms\\Vendor\\Laravel\\SerializableClosure\\Support\\ClosureStream',
    'implements' => 
    array (
    ),
  ),
  'Laravel\\SerializableClosure\\Support\\ReflectionClosure' => 
  array (
    'type' => 'class',
    'classname' => 'ReflectionClosure',
    'isabstract' => false,
    'namespace' => 'Laravel\\SerializableClosure\\Support',
    'extends' => 'IvyForms\\Vendor\\Laravel\\SerializableClosure\\Support\\ReflectionClosure',
    'implements' => 
    array (
    ),
  ),
  'Laravel\\SerializableClosure\\Support\\SelfReference' => 
  array (
    'type' => 'class',
    'classname' => 'SelfReference',
    'isabstract' => false,
    'namespace' => 'Laravel\\SerializableClosure\\Support',
    'extends' => 'IvyForms\\Vendor\\Laravel\\SerializableClosure\\Support\\SelfReference',
    'implements' => 
    array (
    ),
  ),
  'Laravel\\SerializableClosure\\UnsignedSerializableClosure' => 
  array (
    'type' => 'class',
    'classname' => 'UnsignedSerializableClosure',
    'isabstract' => false,
    'namespace' => 'Laravel\\SerializableClosure',
    'extends' => 'IvyForms\\Vendor\\Laravel\\SerializableClosure\\UnsignedSerializableClosure',
    'implements' => 
    array (
    ),
  ),
  'Masterminds\\HTML5\\Elements' => 
  array (
    'type' => 'class',
    'classname' => 'Elements',
    'isabstract' => false,
    'namespace' => 'Masterminds\\HTML5',
    'extends' => 'IvyForms\\Vendor\\Masterminds\\HTML5\\Elements',
    'implements' => 
    array (
    ),
  ),
  'Masterminds\\HTML5\\Entities' => 
  array (
    'type' => 'class',
    'classname' => 'Entities',
    'isabstract' => false,
    'namespace' => 'Masterminds\\HTML5',
    'extends' => 'IvyForms\\Vendor\\Masterminds\\HTML5\\Entities',
    'implements' => 
    array (
    ),
  ),
  'Masterminds\\HTML5\\Exception' => 
  array (
    'type' => 'class',
    'classname' => 'Exception',
    'isabstract' => false,
    'namespace' => 'Masterminds\\HTML5',
    'extends' => 'IvyForms\\Vendor\\Masterminds\\HTML5\\Exception',
    'implements' => 
    array (
    ),
  ),
  'Masterminds\\HTML5\\Parser\\CharacterReference' => 
  array (
    'type' => 'class',
    'classname' => 'CharacterReference',
    'isabstract' => false,
    'namespace' => 'Masterminds\\HTML5\\Parser',
    'extends' => 'IvyForms\\Vendor\\Masterminds\\HTML5\\Parser\\CharacterReference',
    'implements' => 
    array (
    ),
  ),
  'Masterminds\\HTML5\\Parser\\DOMTreeBuilder' => 
  array (
    'type' => 'class',
    'classname' => 'DOMTreeBuilder',
    'isabstract' => false,
    'namespace' => 'Masterminds\\HTML5\\Parser',
    'extends' => 'IvyForms\\Vendor\\Masterminds\\HTML5\\Parser\\DOMTreeBuilder',
    'implements' => 
    array (
      0 => 'Masterminds\\HTML5\\Parser\\EventHandler',
    ),
  ),
  'Masterminds\\HTML5\\Parser\\FileInputStream' => 
  array (
    'type' => 'class',
    'classname' => 'FileInputStream',
    'isabstract' => false,
    'namespace' => 'Masterminds\\HTML5\\Parser',
    'extends' => 'IvyForms\\Vendor\\Masterminds\\HTML5\\Parser\\FileInputStream',
    'implements' => 
    array (
      0 => 'Masterminds\\HTML5\\Parser\\InputStream',
    ),
  ),
  'Masterminds\\HTML5\\Parser\\ParseError' => 
  array (
    'type' => 'class',
    'classname' => 'ParseError',
    'isabstract' => false,
    'namespace' => 'Masterminds\\HTML5\\Parser',
    'extends' => 'IvyForms\\Vendor\\Masterminds\\HTML5\\Parser\\ParseError',
    'implements' => 
    array (
    ),
  ),
  'Masterminds\\HTML5\\Parser\\Scanner' => 
  array (
    'type' => 'class',
    'classname' => 'Scanner',
    'isabstract' => false,
    'namespace' => 'Masterminds\\HTML5\\Parser',
    'extends' => 'IvyForms\\Vendor\\Masterminds\\HTML5\\Parser\\Scanner',
    'implements' => 
    array (
    ),
  ),
  'Masterminds\\HTML5\\Parser\\StringInputStream' => 
  array (
    'type' => 'class',
    'classname' => 'StringInputStream',
    'isabstract' => false,
    'namespace' => 'Masterminds\\HTML5\\Parser',
    'extends' => 'IvyForms\\Vendor\\Masterminds\\HTML5\\Parser\\StringInputStream',
    'implements' => 
    array (
      0 => 'Masterminds\\HTML5\\Parser\\InputStream',
    ),
  ),
  'Masterminds\\HTML5\\Parser\\Tokenizer' => 
  array (
    'type' => 'class',
    'classname' => 'Tokenizer',
    'isabstract' => false,
    'namespace' => 'Masterminds\\HTML5\\Parser',
    'extends' => 'IvyForms\\Vendor\\Masterminds\\HTML5\\Parser\\Tokenizer',
    'implements' => 
    array (
    ),
  ),
  'Masterminds\\HTML5\\Parser\\TreeBuildingRules' => 
  array (
    'type' => 'class',
    'classname' => 'TreeBuildingRules',
    'isabstract' => false,
    'namespace' => 'Masterminds\\HTML5\\Parser',
    'extends' => 'IvyForms\\Vendor\\Masterminds\\HTML5\\Parser\\TreeBuildingRules',
    'implements' => 
    array (
    ),
  ),
  'Masterminds\\HTML5\\Parser\\UTF8Utils' => 
  array (
    'type' => 'class',
    'classname' => 'UTF8Utils',
    'isabstract' => false,
    'namespace' => 'Masterminds\\HTML5\\Parser',
    'extends' => 'IvyForms\\Vendor\\Masterminds\\HTML5\\Parser\\UTF8Utils',
    'implements' => 
    array (
    ),
  ),
  'Masterminds\\HTML5\\Serializer\\OutputRules' => 
  array (
    'type' => 'class',
    'classname' => 'OutputRules',
    'isabstract' => false,
    'namespace' => 'Masterminds\\HTML5\\Serializer',
    'extends' => 'IvyForms\\Vendor\\Masterminds\\HTML5\\Serializer\\OutputRules',
    'implements' => 
    array (
      0 => 'Masterminds\\HTML5\\Serializer\\RulesInterface',
    ),
  ),
  'Masterminds\\HTML5\\Serializer\\Traverser' => 
  array (
    'type' => 'class',
    'classname' => 'Traverser',
    'isabstract' => false,
    'namespace' => 'Masterminds\\HTML5\\Serializer',
    'extends' => 'IvyForms\\Vendor\\Masterminds\\HTML5\\Serializer\\Traverser',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Collectors\\BaseCollector' => 
  array (
    'type' => 'class',
    'classname' => 'BaseCollector',
    'isabstract' => true,
    'namespace' => 'Melograno\\UsageTracker\\Collectors',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Collectors\\BaseCollector',
    'implements' => 
    array (
      0 => 'Melograno\\UsageTracker\\Collectors\\PluginCollectorInterface',
    ),
  ),
  'Melograno\\UsageTracker\\Collectors\\Common\\ActivationCollector' => 
  array (
    'type' => 'class',
    'classname' => 'ActivationCollector',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Collectors\\Common',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Collectors\\Common\\ActivationCollector',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Collectors\\Common\\WpEnvironmentCollector' => 
  array (
    'type' => 'class',
    'classname' => 'WpEnvironmentCollector',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Collectors\\Common',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Collectors\\Common\\WpEnvironmentCollector',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Collectors\\Plugin\\AmeliaCollector' => 
  array (
    'type' => 'class',
    'classname' => 'AmeliaCollector',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Collectors\\Plugin',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Collectors\\Plugin\\AmeliaCollector',
    'implements' => 
    array (
      0 => 'Melograno\\UsageTracker\\Collectors\\ConsentNoticeCollectorInterface',
    ),
  ),
  'Melograno\\UsageTracker\\Collectors\\Plugin\\AmeliaFeatureTelemetry' => 
  array (
    'type' => 'class',
    'classname' => 'AmeliaFeatureTelemetry',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Collectors\\Plugin',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Collectors\\Plugin\\AmeliaFeatureTelemetry',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Collectors\\Plugin\\AmeliaStayCollector' => 
  array (
    'type' => 'class',
    'classname' => 'AmeliaStayCollector',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Collectors\\Plugin',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Collectors\\Plugin\\AmeliaStayCollector',
    'implements' => 
    array (
      0 => 'Melograno\\UsageTracker\\Collectors\\ConsentNoticeCollectorInterface',
    ),
  ),
  'Melograno\\UsageTracker\\Collectors\\Plugin\\AmeliaStayFeatureTelemetry' => 
  array (
    'type' => 'class',
    'classname' => 'AmeliaStayFeatureTelemetry',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Collectors\\Plugin',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Collectors\\Plugin\\AmeliaStayFeatureTelemetry',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Collectors\\Plugin\\IvyFormsCollector' => 
  array (
    'type' => 'class',
    'classname' => 'IvyFormsCollector',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Collectors\\Plugin',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Collectors\\Plugin\\IvyFormsCollector',
    'implements' => 
    array (
      0 => 'Melograno\\UsageTracker\\Collectors\\ConsentNoticeCollectorInterface',
    ),
  ),
  'Melograno\\UsageTracker\\Collectors\\Plugin\\IvyFormsFeatureTelemetry' => 
  array (
    'type' => 'class',
    'classname' => 'IvyFormsFeatureTelemetry',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Collectors\\Plugin',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Collectors\\Plugin\\IvyFormsFeatureTelemetry',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Collectors\\Plugin\\IvyFormsPaymentTelemetry' => 
  array (
    'type' => 'class',
    'classname' => 'IvyFormsPaymentTelemetry',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Collectors\\Plugin',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Collectors\\Plugin\\IvyFormsPaymentTelemetry',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Collectors\\Plugin\\WpDataTablesCollector' => 
  array (
    'type' => 'class',
    'classname' => 'WpDataTablesCollector',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Collectors\\Plugin',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Collectors\\Plugin\\WpDataTablesCollector',
    'implements' => 
    array (
      0 => 'Melograno\\UsageTracker\\Collectors\\ConsentNoticeCollectorInterface',
    ),
  ),
  'Melograno\\UsageTracker\\Collectors\\Plugin\\WpDataTablesFeatureTelemetry' => 
  array (
    'type' => 'class',
    'classname' => 'WpDataTablesFeatureTelemetry',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Collectors\\Plugin',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Collectors\\Plugin\\WpDataTablesFeatureTelemetry',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Core\\Anonymizer' => 
  array (
    'type' => 'class',
    'classname' => 'Anonymizer',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Core',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Core\\Anonymizer',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Core\\ConsentManager' => 
  array (
    'type' => 'class',
    'classname' => 'ConsentManager',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Core',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Core\\ConsentManager',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Core\\ConsentNoticeService' => 
  array (
    'type' => 'class',
    'classname' => 'ConsentNoticeService',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Core',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Core\\ConsentNoticeService',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Core\\HttpClient' => 
  array (
    'type' => 'class',
    'classname' => 'HttpClient',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Core',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Core\\HttpClient',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Core\\NoticeManager' => 
  array (
    'type' => 'class',
    'classname' => 'NoticeManager',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Core',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Core\\NoticeManager',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Core\\UsageTracker' => 
  array (
    'type' => 'class',
    'classname' => 'UsageTracker',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Core',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Core\\UsageTracker',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\AmeliaCollectorTest' => 
  array (
    'type' => 'class',
    'classname' => 'AmeliaCollectorTest',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\AmeliaCollectorTest',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\AmeliaFeatureTelemetryTest' => 
  array (
    'type' => 'class',
    'classname' => 'AmeliaFeatureTelemetryTest',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\AmeliaFeatureTelemetryTest',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\AmeliaStayCollectorTest' => 
  array (
    'type' => 'class',
    'classname' => 'AmeliaStayCollectorTest',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\AmeliaStayCollectorTest',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\AmeliaStayFeatureTelemetryTest' => 
  array (
    'type' => 'class',
    'classname' => 'AmeliaStayFeatureTelemetryTest',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\AmeliaStayFeatureTelemetryTest',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\AnonymizerTest' => 
  array (
    'type' => 'class',
    'classname' => 'AnonymizerTest',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\AnonymizerTest',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\ConsentManagerTest' => 
  array (
    'type' => 'class',
    'classname' => 'ConsentManagerTest',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\ConsentManagerTest',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\ConsentNoticeServiceTest' => 
  array (
    'type' => 'class',
    'classname' => 'ConsentNoticeServiceTest',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\ConsentNoticeServiceTest',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\IvyFormsCollectorTest' => 
  array (
    'type' => 'class',
    'classname' => 'IvyFormsCollectorTest',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\IvyFormsCollectorTest',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\IvyFormsFeatureTelemetryTest' => 
  array (
    'type' => 'class',
    'classname' => 'IvyFormsFeatureTelemetryTest',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\IvyFormsFeatureTelemetryTest',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\IvyFormsPaymentTelemetryTest' => 
  array (
    'type' => 'class',
    'classname' => 'IvyFormsPaymentTelemetryTest',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\IvyFormsPaymentTelemetryTest',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\NoticeManagerTest' => 
  array (
    'type' => 'class',
    'classname' => 'NoticeManagerTest',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\NoticeManagerTest',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\Stubs\\AmeliaContainerStub' => 
  array (
    'type' => 'class',
    'classname' => 'AmeliaContainerStub',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests\\Stubs',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\Stubs\\AmeliaContainerStub',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\Stubs\\AmeliaConnectionStub' => 
  array (
    'type' => 'class',
    'classname' => 'AmeliaConnectionStub',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests\\Stubs',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\Stubs\\AmeliaConnectionStub',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\Stubs\\AmeliaFeatureTelemetryStubLoader' => 
  array (
    'type' => 'class',
    'classname' => 'AmeliaFeatureTelemetryStubLoader',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests\\Stubs',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\Stubs\\AmeliaFeatureTelemetryStubLoader',
    'implements' => 
    array (
    ),
  ),
  'AmeliaBooking\\Infrastructure\\Licence\\LicenceConstants' => 
  array (
    'type' => 'class',
    'classname' => 'LicenceConstants',
    'isabstract' => false,
    'namespace' => 'AmeliaBooking\\Infrastructure\\Licence',
    'extends' => 'IvyForms\\Vendor\\AmeliaBooking\\Infrastructure\\Licence\\LicenceConstants',
    'implements' => 
    array (
    ),
  ),
  'AmeliaBooking\\Infrastructure\\Licence\\Licence' => 
  array (
    'type' => 'class',
    'classname' => 'Licence',
    'isabstract' => false,
    'namespace' => 'AmeliaBooking\\Infrastructure\\Licence',
    'extends' => 'IvyForms\\Vendor\\AmeliaBooking\\Infrastructure\\Licence\\Licence',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\Stubs\\AmeliaSettingsServiceStub' => 
  array (
    'type' => 'class',
    'classname' => 'AmeliaSettingsServiceStub',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests\\Stubs',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\Stubs\\AmeliaSettingsServiceStub',
    'implements' => 
    array (
    ),
  ),
  'WDTMCP\\Infrastructure\\WP\\MCP\\WdtmcpFeatureGate' => 
  array (
    'type' => 'class',
    'classname' => 'WdtmcpFeatureGate',
    'isabstract' => false,
    'namespace' => 'WDTMCP\\Infrastructure\\WP\\MCP',
    'extends' => 'IvyForms\\Vendor\\WDTMCP\\Infrastructure\\WP\\MCP\\WdtmcpFeatureGate',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\UsageTrackerMultiPluginTest' => 
  array (
    'type' => 'class',
    'classname' => 'UsageTrackerMultiPluginTest',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\UsageTrackerMultiPluginTest',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\UsageTrackerSchedulingTest' => 
  array (
    'type' => 'class',
    'classname' => 'UsageTrackerSchedulingTest',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\UsageTrackerSchedulingTest',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\UsageTrackerSettingsTest' => 
  array (
    'type' => 'class',
    'classname' => 'UsageTrackerSettingsTest',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\UsageTrackerSettingsTest',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\WpDataTablesCollectorTest' => 
  array (
    'type' => 'class',
    'classname' => 'WpDataTablesCollectorTest',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\WpDataTablesCollectorTest',
    'implements' => 
    array (
    ),
  ),
  'Melograno\\UsageTracker\\Tests\\WpDataTablesFeatureTelemetryTest' => 
  array (
    'type' => 'class',
    'classname' => 'WpDataTablesFeatureTelemetryTest',
    'isabstract' => false,
    'namespace' => 'Melograno\\UsageTracker\\Tests',
    'extends' => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Tests\\WpDataTablesFeatureTelemetryTest',
    'implements' => 
    array (
    ),
  ),
  'AmeliaBooking\\Infrastructure\\WP\\Translations\\BackendStrings' => 
  array (
    'type' => 'class',
    'classname' => 'BackendStrings',
    'isabstract' => false,
    'namespace' => 'AmeliaBooking\\Infrastructure\\WP\\Translations',
    'extends' => 'IvyForms\\Vendor\\AmeliaBooking\\Infrastructure\\WP\\Translations\\BackendStrings',
    'implements' => 
    array (
    ),
  ),
  'Invoker\\CallableResolver' => 
  array (
    'type' => 'class',
    'classname' => 'CallableResolver',
    'isabstract' => false,
    'namespace' => 'Invoker',
    'extends' => 'IvyForms\\Vendor\\Invoker\\CallableResolver',
    'implements' => 
    array (
    ),
  ),
  'Invoker\\Exception\\InvocationException' => 
  array (
    'type' => 'class',
    'classname' => 'InvocationException',
    'isabstract' => false,
    'namespace' => 'Invoker\\Exception',
    'extends' => 'IvyForms\\Vendor\\Invoker\\Exception\\InvocationException',
    'implements' => 
    array (
    ),
  ),
  'Invoker\\Exception\\NotCallableException' => 
  array (
    'type' => 'class',
    'classname' => 'NotCallableException',
    'isabstract' => false,
    'namespace' => 'Invoker\\Exception',
    'extends' => 'IvyForms\\Vendor\\Invoker\\Exception\\NotCallableException',
    'implements' => 
    array (
    ),
  ),
  'Invoker\\Exception\\NotEnoughParametersException' => 
  array (
    'type' => 'class',
    'classname' => 'NotEnoughParametersException',
    'isabstract' => false,
    'namespace' => 'Invoker\\Exception',
    'extends' => 'IvyForms\\Vendor\\Invoker\\Exception\\NotEnoughParametersException',
    'implements' => 
    array (
    ),
  ),
  'Invoker\\Invoker' => 
  array (
    'type' => 'class',
    'classname' => 'Invoker',
    'isabstract' => false,
    'namespace' => 'Invoker',
    'extends' => 'IvyForms\\Vendor\\Invoker\\Invoker',
    'implements' => 
    array (
      0 => 'Invoker\\InvokerInterface',
    ),
  ),
  'Invoker\\ParameterResolver\\AssociativeArrayResolver' => 
  array (
    'type' => 'class',
    'classname' => 'AssociativeArrayResolver',
    'isabstract' => false,
    'namespace' => 'Invoker\\ParameterResolver',
    'extends' => 'IvyForms\\Vendor\\Invoker\\ParameterResolver\\AssociativeArrayResolver',
    'implements' => 
    array (
      0 => 'Invoker\\ParameterResolver\\ParameterResolver',
    ),
  ),
  'Invoker\\ParameterResolver\\Container\\ParameterNameContainerResolver' => 
  array (
    'type' => 'class',
    'classname' => 'ParameterNameContainerResolver',
    'isabstract' => false,
    'namespace' => 'Invoker\\ParameterResolver\\Container',
    'extends' => 'IvyForms\\Vendor\\Invoker\\ParameterResolver\\Container\\ParameterNameContainerResolver',
    'implements' => 
    array (
      0 => 'Invoker\\ParameterResolver\\ParameterResolver',
    ),
  ),
  'Invoker\\ParameterResolver\\Container\\TypeHintContainerResolver' => 
  array (
    'type' => 'class',
    'classname' => 'TypeHintContainerResolver',
    'isabstract' => false,
    'namespace' => 'Invoker\\ParameterResolver\\Container',
    'extends' => 'IvyForms\\Vendor\\Invoker\\ParameterResolver\\Container\\TypeHintContainerResolver',
    'implements' => 
    array (
      0 => 'Invoker\\ParameterResolver\\ParameterResolver',
    ),
  ),
  'Invoker\\ParameterResolver\\DefaultValueResolver' => 
  array (
    'type' => 'class',
    'classname' => 'DefaultValueResolver',
    'isabstract' => false,
    'namespace' => 'Invoker\\ParameterResolver',
    'extends' => 'IvyForms\\Vendor\\Invoker\\ParameterResolver\\DefaultValueResolver',
    'implements' => 
    array (
      0 => 'Invoker\\ParameterResolver\\ParameterResolver',
    ),
  ),
  'Invoker\\ParameterResolver\\NumericArrayResolver' => 
  array (
    'type' => 'class',
    'classname' => 'NumericArrayResolver',
    'isabstract' => false,
    'namespace' => 'Invoker\\ParameterResolver',
    'extends' => 'IvyForms\\Vendor\\Invoker\\ParameterResolver\\NumericArrayResolver',
    'implements' => 
    array (
      0 => 'Invoker\\ParameterResolver\\ParameterResolver',
    ),
  ),
  'Invoker\\ParameterResolver\\ResolverChain' => 
  array (
    'type' => 'class',
    'classname' => 'ResolverChain',
    'isabstract' => false,
    'namespace' => 'Invoker\\ParameterResolver',
    'extends' => 'IvyForms\\Vendor\\Invoker\\ParameterResolver\\ResolverChain',
    'implements' => 
    array (
      0 => 'Invoker\\ParameterResolver\\ParameterResolver',
    ),
  ),
  'Invoker\\ParameterResolver\\TypeHintResolver' => 
  array (
    'type' => 'class',
    'classname' => 'TypeHintResolver',
    'isabstract' => false,
    'namespace' => 'Invoker\\ParameterResolver',
    'extends' => 'IvyForms\\Vendor\\Invoker\\ParameterResolver\\TypeHintResolver',
    'implements' => 
    array (
      0 => 'Invoker\\ParameterResolver\\ParameterResolver',
    ),
  ),
  'Invoker\\Reflection\\CallableReflection' => 
  array (
    'type' => 'class',
    'classname' => 'CallableReflection',
    'isabstract' => false,
    'namespace' => 'Invoker\\Reflection',
    'extends' => 'IvyForms\\Vendor\\Invoker\\Reflection\\CallableReflection',
    'implements' => 
    array (
    ),
  ),
  'DI\\Annotation\\Inject' => 
  array (
    'type' => 'class',
    'classname' => 'Inject',
    'isabstract' => false,
    'namespace' => 'DI\\Annotation',
    'extends' => 'IvyForms\\Vendor\\DI\\Annotation\\Inject',
    'implements' => 
    array (
    ),
  ),
  'DI\\Annotation\\Injectable' => 
  array (
    'type' => 'class',
    'classname' => 'Injectable',
    'isabstract' => false,
    'namespace' => 'DI\\Annotation',
    'extends' => 'IvyForms\\Vendor\\DI\\Annotation\\Injectable',
    'implements' => 
    array (
    ),
  ),
  'DI\\CompiledContainer' => 
  array (
    'type' => 'class',
    'classname' => 'CompiledContainer',
    'isabstract' => true,
    'namespace' => 'DI',
    'extends' => 'IvyForms\\Vendor\\DI\\CompiledContainer',
    'implements' => 
    array (
    ),
  ),
  'DI\\Compiler\\Compiler' => 
  array (
    'type' => 'class',
    'classname' => 'Compiler',
    'isabstract' => false,
    'namespace' => 'DI\\Compiler',
    'extends' => 'IvyForms\\Vendor\\DI\\Compiler\\Compiler',
    'implements' => 
    array (
    ),
  ),
  'DI\\Compiler\\ObjectCreationCompiler' => 
  array (
    'type' => 'class',
    'classname' => 'ObjectCreationCompiler',
    'isabstract' => false,
    'namespace' => 'DI\\Compiler',
    'extends' => 'IvyForms\\Vendor\\DI\\Compiler\\ObjectCreationCompiler',
    'implements' => 
    array (
    ),
  ),
  'DI\\Compiler\\RequestedEntryHolder' => 
  array (
    'type' => 'class',
    'classname' => 'RequestedEntryHolder',
    'isabstract' => false,
    'namespace' => 'DI\\Compiler',
    'extends' => 'IvyForms\\Vendor\\DI\\Compiler\\RequestedEntryHolder',
    'implements' => 
    array (
      0 => 'DI\\Factory\\RequestedEntry',
    ),
  ),
  'DI\\Container' => 
  array (
    'type' => 'class',
    'classname' => 'Container',
    'isabstract' => false,
    'namespace' => 'DI',
    'extends' => 'IvyForms\\Vendor\\DI\\Container',
    'implements' => 
    array (
      0 => 'Psr\\Container\\ContainerInterface',
      1 => 'DI\\FactoryInterface',
      2 => 'Invoker\\InvokerInterface',
    ),
  ),
  'DI\\ContainerBuilder' => 
  array (
    'type' => 'class',
    'classname' => 'ContainerBuilder',
    'isabstract' => false,
    'namespace' => 'DI',
    'extends' => 'IvyForms\\Vendor\\DI\\ContainerBuilder',
    'implements' => 
    array (
    ),
  ),
  'DI\\Definition\\ArrayDefinition' => 
  array (
    'type' => 'class',
    'classname' => 'ArrayDefinition',
    'isabstract' => false,
    'namespace' => 'DI\\Definition',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\ArrayDefinition',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Definition',
    ),
  ),
  'DI\\Definition\\ArrayDefinitionExtension' => 
  array (
    'type' => 'class',
    'classname' => 'ArrayDefinitionExtension',
    'isabstract' => false,
    'namespace' => 'DI\\Definition',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\ArrayDefinitionExtension',
    'implements' => 
    array (
      0 => 'DI\\Definition\\ExtendsPreviousDefinition',
    ),
  ),
  'DI\\Definition\\AutowireDefinition' => 
  array (
    'type' => 'class',
    'classname' => 'AutowireDefinition',
    'isabstract' => false,
    'namespace' => 'DI\\Definition',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\AutowireDefinition',
    'implements' => 
    array (
    ),
  ),
  'DI\\Definition\\DecoratorDefinition' => 
  array (
    'type' => 'class',
    'classname' => 'DecoratorDefinition',
    'isabstract' => false,
    'namespace' => 'DI\\Definition',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\DecoratorDefinition',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Definition',
      1 => 'DI\\Definition\\ExtendsPreviousDefinition',
    ),
  ),
  'DI\\Definition\\Dumper\\ObjectDefinitionDumper' => 
  array (
    'type' => 'class',
    'classname' => 'ObjectDefinitionDumper',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Dumper',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Dumper\\ObjectDefinitionDumper',
    'implements' => 
    array (
    ),
  ),
  'DI\\Definition\\EnvironmentVariableDefinition' => 
  array (
    'type' => 'class',
    'classname' => 'EnvironmentVariableDefinition',
    'isabstract' => false,
    'namespace' => 'DI\\Definition',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\EnvironmentVariableDefinition',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Definition',
    ),
  ),
  'DI\\Definition\\Exception\\InvalidAnnotation' => 
  array (
    'type' => 'class',
    'classname' => 'InvalidAnnotation',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Exception',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Exception\\InvalidAnnotation',
    'implements' => 
    array (
    ),
  ),
  'DI\\Definition\\Exception\\InvalidDefinition' => 
  array (
    'type' => 'class',
    'classname' => 'InvalidDefinition',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Exception',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Exception\\InvalidDefinition',
    'implements' => 
    array (
      0 => 'Psr\\Container\\ContainerExceptionInterface',
    ),
  ),
  'DI\\Definition\\FactoryDefinition' => 
  array (
    'type' => 'class',
    'classname' => 'FactoryDefinition',
    'isabstract' => false,
    'namespace' => 'DI\\Definition',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\FactoryDefinition',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Definition',
    ),
  ),
  'DI\\Definition\\Helper\\AutowireDefinitionHelper' => 
  array (
    'type' => 'class',
    'classname' => 'AutowireDefinitionHelper',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Helper',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Helper\\AutowireDefinitionHelper',
    'implements' => 
    array (
    ),
  ),
  'DI\\Definition\\Helper\\CreateDefinitionHelper' => 
  array (
    'type' => 'class',
    'classname' => 'CreateDefinitionHelper',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Helper',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Helper\\CreateDefinitionHelper',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Helper\\DefinitionHelper',
    ),
  ),
  'DI\\Definition\\Helper\\FactoryDefinitionHelper' => 
  array (
    'type' => 'class',
    'classname' => 'FactoryDefinitionHelper',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Helper',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Helper\\FactoryDefinitionHelper',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Helper\\DefinitionHelper',
    ),
  ),
  'DI\\Definition\\InstanceDefinition' => 
  array (
    'type' => 'class',
    'classname' => 'InstanceDefinition',
    'isabstract' => false,
    'namespace' => 'DI\\Definition',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\InstanceDefinition',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Definition',
    ),
  ),
  'DI\\Definition\\ObjectDefinition\\MethodInjection' => 
  array (
    'type' => 'class',
    'classname' => 'MethodInjection',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\ObjectDefinition',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\ObjectDefinition\\MethodInjection',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Definition',
    ),
  ),
  'DI\\Definition\\ObjectDefinition\\PropertyInjection' => 
  array (
    'type' => 'class',
    'classname' => 'PropertyInjection',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\ObjectDefinition',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\ObjectDefinition\\PropertyInjection',
    'implements' => 
    array (
    ),
  ),
  'DI\\Definition\\Reference' => 
  array (
    'type' => 'class',
    'classname' => 'Reference',
    'isabstract' => false,
    'namespace' => 'DI\\Definition',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Reference',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Definition',
      1 => 'DI\\Definition\\SelfResolvingDefinition',
    ),
  ),
  'DI\\Definition\\Resolver\\ArrayResolver' => 
  array (
    'type' => 'class',
    'classname' => 'ArrayResolver',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Resolver',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Resolver\\ArrayResolver',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Resolver\\DefinitionResolver',
    ),
  ),
  'DI\\Definition\\Resolver\\DecoratorResolver' => 
  array (
    'type' => 'class',
    'classname' => 'DecoratorResolver',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Resolver',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Resolver\\DecoratorResolver',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Resolver\\DefinitionResolver',
    ),
  ),
  'DI\\Definition\\Resolver\\EnvironmentVariableResolver' => 
  array (
    'type' => 'class',
    'classname' => 'EnvironmentVariableResolver',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Resolver',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Resolver\\EnvironmentVariableResolver',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Resolver\\DefinitionResolver',
    ),
  ),
  'DI\\Definition\\Resolver\\FactoryResolver' => 
  array (
    'type' => 'class',
    'classname' => 'FactoryResolver',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Resolver',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Resolver\\FactoryResolver',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Resolver\\DefinitionResolver',
    ),
  ),
  'DI\\Definition\\Resolver\\InstanceInjector' => 
  array (
    'type' => 'class',
    'classname' => 'InstanceInjector',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Resolver',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Resolver\\InstanceInjector',
    'implements' => 
    array (
    ),
  ),
  'DI\\Definition\\Resolver\\ObjectCreator' => 
  array (
    'type' => 'class',
    'classname' => 'ObjectCreator',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Resolver',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Resolver\\ObjectCreator',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Resolver\\DefinitionResolver',
    ),
  ),
  'DI\\Definition\\Resolver\\ParameterResolver' => 
  array (
    'type' => 'class',
    'classname' => 'ParameterResolver',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Resolver',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Resolver\\ParameterResolver',
    'implements' => 
    array (
    ),
  ),
  'DI\\Definition\\Resolver\\ResolverDispatcher' => 
  array (
    'type' => 'class',
    'classname' => 'ResolverDispatcher',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Resolver',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Resolver\\ResolverDispatcher',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Resolver\\DefinitionResolver',
    ),
  ),
  'DI\\Definition\\Source\\AnnotationBasedAutowiring' => 
  array (
    'type' => 'class',
    'classname' => 'AnnotationBasedAutowiring',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Source',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Source\\AnnotationBasedAutowiring',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Source\\DefinitionSource',
      1 => 'DI\\Definition\\Source\\Autowiring',
    ),
  ),
  'DI\\Definition\\Source\\DefinitionArray' => 
  array (
    'type' => 'class',
    'classname' => 'DefinitionArray',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Source',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Source\\DefinitionArray',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Source\\DefinitionSource',
      1 => 'DI\\Definition\\Source\\MutableDefinitionSource',
    ),
  ),
  'DI\\Definition\\Source\\DefinitionFile' => 
  array (
    'type' => 'class',
    'classname' => 'DefinitionFile',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Source',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Source\\DefinitionFile',
    'implements' => 
    array (
    ),
  ),
  'DI\\Definition\\Source\\DefinitionNormalizer' => 
  array (
    'type' => 'class',
    'classname' => 'DefinitionNormalizer',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Source',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Source\\DefinitionNormalizer',
    'implements' => 
    array (
    ),
  ),
  'DI\\Definition\\Source\\NoAutowiring' => 
  array (
    'type' => 'class',
    'classname' => 'NoAutowiring',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Source',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Source\\NoAutowiring',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Source\\Autowiring',
    ),
  ),
  'DI\\Definition\\Source\\ReflectionBasedAutowiring' => 
  array (
    'type' => 'class',
    'classname' => 'ReflectionBasedAutowiring',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Source',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Source\\ReflectionBasedAutowiring',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Source\\DefinitionSource',
      1 => 'DI\\Definition\\Source\\Autowiring',
    ),
  ),
  'DI\\Definition\\Source\\SourceCache' => 
  array (
    'type' => 'class',
    'classname' => 'SourceCache',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Source',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Source\\SourceCache',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Source\\DefinitionSource',
      1 => 'DI\\Definition\\Source\\MutableDefinitionSource',
    ),
  ),
  'DI\\Definition\\Source\\SourceChain' => 
  array (
    'type' => 'class',
    'classname' => 'SourceChain',
    'isabstract' => false,
    'namespace' => 'DI\\Definition\\Source',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\Source\\SourceChain',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Source\\DefinitionSource',
      1 => 'DI\\Definition\\Source\\MutableDefinitionSource',
    ),
  ),
  'DI\\Definition\\StringDefinition' => 
  array (
    'type' => 'class',
    'classname' => 'StringDefinition',
    'isabstract' => false,
    'namespace' => 'DI\\Definition',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\StringDefinition',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Definition',
      1 => 'DI\\Definition\\SelfResolvingDefinition',
    ),
  ),
  'DI\\Definition\\ValueDefinition' => 
  array (
    'type' => 'class',
    'classname' => 'ValueDefinition',
    'isabstract' => false,
    'namespace' => 'DI\\Definition',
    'extends' => 'IvyForms\\Vendor\\DI\\Definition\\ValueDefinition',
    'implements' => 
    array (
      0 => 'DI\\Definition\\Definition',
      1 => 'DI\\Definition\\SelfResolvingDefinition',
    ),
  ),
  'DI\\DependencyException' => 
  array (
    'type' => 'class',
    'classname' => 'DependencyException',
    'isabstract' => false,
    'namespace' => 'DI',
    'extends' => 'IvyForms\\Vendor\\DI\\DependencyException',
    'implements' => 
    array (
      0 => 'Psr\\Container\\ContainerExceptionInterface',
    ),
  ),
  'DI\\Invoker\\DefinitionParameterResolver' => 
  array (
    'type' => 'class',
    'classname' => 'DefinitionParameterResolver',
    'isabstract' => false,
    'namespace' => 'DI\\Invoker',
    'extends' => 'IvyForms\\Vendor\\DI\\Invoker\\DefinitionParameterResolver',
    'implements' => 
    array (
      0 => 'Invoker\\ParameterResolver\\ParameterResolver',
    ),
  ),
  'DI\\Invoker\\FactoryParameterResolver' => 
  array (
    'type' => 'class',
    'classname' => 'FactoryParameterResolver',
    'isabstract' => false,
    'namespace' => 'DI\\Invoker',
    'extends' => 'IvyForms\\Vendor\\DI\\Invoker\\FactoryParameterResolver',
    'implements' => 
    array (
      0 => 'Invoker\\ParameterResolver\\ParameterResolver',
    ),
  ),
  'DI\\NotFoundException' => 
  array (
    'type' => 'class',
    'classname' => 'NotFoundException',
    'isabstract' => false,
    'namespace' => 'DI',
    'extends' => 'IvyForms\\Vendor\\DI\\NotFoundException',
    'implements' => 
    array (
      0 => 'Psr\\Container\\NotFoundExceptionInterface',
    ),
  ),
  'DI\\Proxy\\ProxyFactory' => 
  array (
    'type' => 'class',
    'classname' => 'ProxyFactory',
    'isabstract' => false,
    'namespace' => 'DI\\Proxy',
    'extends' => 'IvyForms\\Vendor\\DI\\Proxy\\ProxyFactory',
    'implements' => 
    array (
    ),
  ),
  'PhpDocReader\\AnnotationException' => 
  array (
    'type' => 'class',
    'classname' => 'AnnotationException',
    'isabstract' => false,
    'namespace' => 'PhpDocReader',
    'extends' => 'IvyForms\\Vendor\\PhpDocReader\\AnnotationException',
    'implements' => 
    array (
    ),
  ),
  'PhpDocReader\\PhpDocReader' => 
  array (
    'type' => 'class',
    'classname' => 'PhpDocReader',
    'isabstract' => false,
    'namespace' => 'PhpDocReader',
    'extends' => 'IvyForms\\Vendor\\PhpDocReader\\PhpDocReader',
    'implements' => 
    array (
    ),
  ),
  'PhpDocReader\\PhpParser\\TokenParser' => 
  array (
    'type' => 'class',
    'classname' => 'TokenParser',
    'isabstract' => false,
    'namespace' => 'PhpDocReader\\PhpParser',
    'extends' => 'IvyForms\\Vendor\\PhpDocReader\\PhpParser\\TokenParser',
    'implements' => 
    array (
    ),
  ),
  'PhpDocReader\\PhpParser\\UseStatementParser' => 
  array (
    'type' => 'class',
    'classname' => 'UseStatementParser',
    'isabstract' => false,
    'namespace' => 'PhpDocReader\\PhpParser',
    'extends' => 'IvyForms\\Vendor\\PhpDocReader\\PhpParser\\UseStatementParser',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\CSSList\\AtRuleBlockList' => 
  array (
    'type' => 'class',
    'classname' => 'AtRuleBlockList',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\CSSList',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\CSSList\\AtRuleBlockList',
    'implements' => 
    array (
      0 => 'Sabberworm\\CSS\\Property\\AtRule',
    ),
  ),
  'Sabberworm\\CSS\\CSSList\\CSSBlockList' => 
  array (
    'type' => 'class',
    'classname' => 'CSSBlockList',
    'isabstract' => true,
    'namespace' => 'Sabberworm\\CSS\\CSSList',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\CSSList\\CSSBlockList',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\CSSList\\CSSList' => 
  array (
    'type' => 'class',
    'classname' => 'CSSList',
    'isabstract' => true,
    'namespace' => 'Sabberworm\\CSS\\CSSList',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\CSSList\\CSSList',
    'implements' => 
    array (
      0 => 'Sabberworm\\CSS\\CSSElement',
      1 => 'Sabberworm\\CSS\\CSSList\\CSSListItem',
      2 => 'Sabberworm\\CSS\\Position\\Positionable',
    ),
  ),
  'Sabberworm\\CSS\\CSSList\\Document' => 
  array (
    'type' => 'class',
    'classname' => 'Document',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\CSSList',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\CSSList\\Document',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\CSSList\\KeyFrame' => 
  array (
    'type' => 'class',
    'classname' => 'KeyFrame',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\CSSList',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\CSSList\\KeyFrame',
    'implements' => 
    array (
      0 => 'Sabberworm\\CSS\\Property\\AtRule',
    ),
  ),
  'Sabberworm\\CSS\\Comment\\Comment' => 
  array (
    'type' => 'class',
    'classname' => 'Comment',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Comment',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Comment\\Comment',
    'implements' => 
    array (
      0 => 'Sabberworm\\CSS\\Position\\Positionable',
      1 => 'Sabberworm\\CSS\\Renderable',
    ),
  ),
  'Sabberworm\\CSS\\OutputFormat' => 
  array (
    'type' => 'class',
    'classname' => 'OutputFormat',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\OutputFormat',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\OutputFormatter' => 
  array (
    'type' => 'class',
    'classname' => 'OutputFormatter',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\OutputFormatter',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Parser' => 
  array (
    'type' => 'class',
    'classname' => 'Parser',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Parser',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Parsing\\Anchor' => 
  array (
    'type' => 'class',
    'classname' => 'Anchor',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Parsing',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Parsing\\Anchor',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Parsing\\OutputException' => 
  array (
    'type' => 'class',
    'classname' => 'OutputException',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Parsing',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Parsing\\OutputException',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Parsing\\ParserState' => 
  array (
    'type' => 'class',
    'classname' => 'ParserState',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Parsing',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Parsing\\ParserState',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Parsing\\SourceException' => 
  array (
    'type' => 'class',
    'classname' => 'SourceException',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Parsing',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Parsing\\SourceException',
    'implements' => 
    array (
      0 => 'Sabberworm\\CSS\\Position\\Positionable',
    ),
  ),
  'Sabberworm\\CSS\\Parsing\\UnexpectedEOFException' => 
  array (
    'type' => 'class',
    'classname' => 'UnexpectedEOFException',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Parsing',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Parsing\\UnexpectedEOFException',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Parsing\\UnexpectedTokenException' => 
  array (
    'type' => 'class',
    'classname' => 'UnexpectedTokenException',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Parsing',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Parsing\\UnexpectedTokenException',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Property\\AtRuleStatement' => 
  array (
    'type' => 'class',
    'classname' => 'AtRuleStatement',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Property',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Property\\AtRuleStatement',
    'implements' => 
    array (
      0 => 'Sabberworm\\CSS\\Property\\AtRule',
      1 => 'Sabberworm\\CSS\\Position\\Positionable',
    ),
  ),
  'Sabberworm\\CSS\\Property\\CSSNamespace' => 
  array (
    'type' => 'class',
    'classname' => 'CSSNamespace',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Property',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Property\\CSSNamespace',
    'implements' => 
    array (
      0 => 'Sabberworm\\CSS\\Property\\AtRule',
      1 => 'Sabberworm\\CSS\\Position\\Positionable',
    ),
  ),
  'Sabberworm\\CSS\\Property\\Charset' => 
  array (
    'type' => 'class',
    'classname' => 'Charset',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Property',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Property\\Charset',
    'implements' => 
    array (
      0 => 'Sabberworm\\CSS\\Property\\AtRule',
      1 => 'Sabberworm\\CSS\\Position\\Positionable',
    ),
  ),
  'Sabberworm\\CSS\\Property\\Declaration' => 
  array (
    'type' => 'class',
    'classname' => 'Declaration',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Property',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Property\\Declaration',
    'implements' => 
    array (
      0 => 'Sabberworm\\CSS\\Comment\\Commentable',
      1 => 'Sabberworm\\CSS\\CSSElement',
      2 => 'Sabberworm\\CSS\\Position\\Positionable',
    ),
  ),
  'Sabberworm\\CSS\\Property\\Import' => 
  array (
    'type' => 'class',
    'classname' => 'Import',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Property',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Property\\Import',
    'implements' => 
    array (
      0 => 'Sabberworm\\CSS\\Property\\AtRule',
      1 => 'Sabberworm\\CSS\\Position\\Positionable',
    ),
  ),
  'Sabberworm\\CSS\\Property\\KeyframeSelector' => 
  array (
    'type' => 'class',
    'classname' => 'KeyframeSelector',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Property',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Property\\KeyframeSelector',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Property\\Selector\\Combinator' => 
  array (
    'type' => 'class',
    'classname' => 'Combinator',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Property\\Selector',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Property\\Selector\\Combinator',
    'implements' => 
    array (
      0 => 'Sabberworm\\CSS\\Property\\Selector\\Component',
    ),
  ),
  'Sabberworm\\CSS\\Property\\Selector\\CompoundSelector' => 
  array (
    'type' => 'class',
    'classname' => 'CompoundSelector',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Property\\Selector',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Property\\Selector\\CompoundSelector',
    'implements' => 
    array (
      0 => 'Sabberworm\\CSS\\Property\\Selector\\Component',
    ),
  ),
  'Sabberworm\\CSS\\Property\\Selector\\SpecificityCalculator' => 
  array (
    'type' => 'class',
    'classname' => 'SpecificityCalculator',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Property\\Selector',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Property\\Selector\\SpecificityCalculator',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Rule\\Rule' => 
  array (
    'type' => 'class',
    'classname' => 'Rule',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Rule',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Rule\\Rule',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\RuleSet\\AtRuleSet' => 
  array (
    'type' => 'class',
    'classname' => 'AtRuleSet',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\RuleSet',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\RuleSet\\AtRuleSet',
    'implements' => 
    array (
      0 => 'Sabberworm\\CSS\\Property\\AtRule',
    ),
  ),
  'Sabberworm\\CSS\\RuleSet\\DeclarationBlock' => 
  array (
    'type' => 'class',
    'classname' => 'DeclarationBlock',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\RuleSet',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\RuleSet\\DeclarationBlock',
    'implements' => 
    array (
      0 => 'Sabberworm\\CSS\\CSSElement',
      1 => 'Sabberworm\\CSS\\CSSList\\CSSListItem',
      2 => 'Sabberworm\\CSS\\Position\\Positionable',
      3 => 'Sabberworm\\CSS\\RuleSet\\DeclarationList',
    ),
  ),
  'Sabberworm\\CSS\\RuleSet\\RuleSet' => 
  array (
    'type' => 'class',
    'classname' => 'RuleSet',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\RuleSet',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\RuleSet\\RuleSet',
    'implements' => 
    array (
      0 => 'Sabberworm\\CSS\\CSSElement',
      1 => 'Sabberworm\\CSS\\CSSList\\CSSListItem',
      2 => 'Sabberworm\\CSS\\Position\\Positionable',
      3 => 'Sabberworm\\CSS\\RuleSet\\DeclarationList',
    ),
  ),
  'Sabberworm\\CSS\\Settings' => 
  array (
    'type' => 'class',
    'classname' => 'Settings',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Settings',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Value\\CSSFunction' => 
  array (
    'type' => 'class',
    'classname' => 'CSSFunction',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Value',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Value\\CSSFunction',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Value\\CSSString' => 
  array (
    'type' => 'class',
    'classname' => 'CSSString',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Value',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Value\\CSSString',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Value\\CalcFunction' => 
  array (
    'type' => 'class',
    'classname' => 'CalcFunction',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Value',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Value\\CalcFunction',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Value\\CalcRuleValueList' => 
  array (
    'type' => 'class',
    'classname' => 'CalcRuleValueList',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Value',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Value\\CalcRuleValueList',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Value\\Color' => 
  array (
    'type' => 'class',
    'classname' => 'Color',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Value',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Value\\Color',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Value\\LineName' => 
  array (
    'type' => 'class',
    'classname' => 'LineName',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Value',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Value\\LineName',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Value\\PrimitiveValue' => 
  array (
    'type' => 'class',
    'classname' => 'PrimitiveValue',
    'isabstract' => true,
    'namespace' => 'Sabberworm\\CSS\\Value',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Value\\PrimitiveValue',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Value\\RuleValueList' => 
  array (
    'type' => 'class',
    'classname' => 'RuleValueList',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Value',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Value\\RuleValueList',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Value\\Size' => 
  array (
    'type' => 'class',
    'classname' => 'Size',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Value',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Value\\Size',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Value\\URL' => 
  array (
    'type' => 'class',
    'classname' => 'URL',
    'isabstract' => false,
    'namespace' => 'Sabberworm\\CSS\\Value',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Value\\URL',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Value\\Value' => 
  array (
    'type' => 'class',
    'classname' => 'Value',
    'isabstract' => true,
    'namespace' => 'Sabberworm\\CSS\\Value',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Value\\Value',
    'implements' => 
    array (
      0 => 'Sabberworm\\CSS\\CSSElement',
      1 => 'Sabberworm\\CSS\\Position\\Positionable',
    ),
  ),
  'Sabberworm\\CSS\\Value\\ValueList' => 
  array (
    'type' => 'class',
    'classname' => 'ValueList',
    'isabstract' => true,
    'namespace' => 'Sabberworm\\CSS\\Value',
    'extends' => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Value\\ValueList',
    'implements' => 
    array (
    ),
  ),
  'Sabberworm\\CSS\\Comment\\CommentContainer' => 
  array (
    'type' => 'trait',
    'traitname' => 'CommentContainer',
    'namespace' => 'Sabberworm\\CSS\\Comment',
    'use' => 
    array (
      0 => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Comment\\CommentContainer',
    ),
  ),
  'Sabberworm\\CSS\\Position\\Position' => 
  array (
    'type' => 'trait',
    'traitname' => 'Position',
    'namespace' => 'Sabberworm\\CSS\\Position',
    'use' => 
    array (
      0 => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Position\\Position',
    ),
  ),
  'Sabberworm\\CSS\\RuleSet\\LegacyDeclarationListMethods' => 
  array (
    'type' => 'trait',
    'traitname' => 'LegacyDeclarationListMethods',
    'namespace' => 'Sabberworm\\CSS\\RuleSet',
    'use' => 
    array (
      0 => 'IvyForms\\Vendor\\Sabberworm\\CSS\\RuleSet\\LegacyDeclarationListMethods',
    ),
  ),
  'Sabberworm\\CSS\\ShortClassNameProvider' => 
  array (
    'type' => 'trait',
    'traitname' => 'ShortClassNameProvider',
    'namespace' => 'Sabberworm\\CSS',
    'use' => 
    array (
      0 => 'IvyForms\\Vendor\\Sabberworm\\CSS\\ShortClassNameProvider',
    ),
  ),
  'Dompdf\\Canvas' => 
  array (
    'type' => 'interface',
    'interfacename' => 'Canvas',
    'namespace' => 'Dompdf',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Dompdf\\Canvas',
    ),
  ),
  'Svg\\Surface\\SurfaceInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'SurfaceInterface',
    'namespace' => 'Svg\\Surface',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Svg\\Surface\\SurfaceInterface',
    ),
  ),
  'Laravel\\SerializableClosure\\Contracts\\Serializable' => 
  array (
    'type' => 'interface',
    'interfacename' => 'Serializable',
    'namespace' => 'Laravel\\SerializableClosure\\Contracts',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Laravel\\SerializableClosure\\Contracts\\Serializable',
    ),
  ),
  'Laravel\\SerializableClosure\\Contracts\\Signer' => 
  array (
    'type' => 'interface',
    'interfacename' => 'Signer',
    'namespace' => 'Laravel\\SerializableClosure\\Contracts',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Laravel\\SerializableClosure\\Contracts\\Signer',
    ),
  ),
  'Masterminds\\HTML5\\InstructionProcessor' => 
  array (
    'type' => 'interface',
    'interfacename' => 'InstructionProcessor',
    'namespace' => 'Masterminds\\HTML5',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Masterminds\\HTML5\\InstructionProcessor',
    ),
  ),
  'Masterminds\\HTML5\\Parser\\EventHandler' => 
  array (
    'type' => 'interface',
    'interfacename' => 'EventHandler',
    'namespace' => 'Masterminds\\HTML5\\Parser',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Masterminds\\HTML5\\Parser\\EventHandler',
    ),
  ),
  'Masterminds\\HTML5\\Parser\\InputStream' => 
  array (
    'type' => 'interface',
    'interfacename' => 'InputStream',
    'namespace' => 'Masterminds\\HTML5\\Parser',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Masterminds\\HTML5\\Parser\\InputStream',
    ),
  ),
  'Masterminds\\HTML5\\Serializer\\RulesInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'RulesInterface',
    'namespace' => 'Masterminds\\HTML5\\Serializer',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Masterminds\\HTML5\\Serializer\\RulesInterface',
    ),
  ),
  'Melograno\\UsageTracker\\Collectors\\ConsentNoticeCollectorInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ConsentNoticeCollectorInterface',
    'namespace' => 'Melograno\\UsageTracker\\Collectors',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Collectors\\ConsentNoticeCollectorInterface',
    ),
  ),
  'Melograno\\UsageTracker\\Collectors\\PluginCollectorInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'PluginCollectorInterface',
    'namespace' => 'Melograno\\UsageTracker\\Collectors',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Melograno\\UsageTracker\\Collectors\\PluginCollectorInterface',
    ),
  ),
  'Invoker\\InvokerInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'InvokerInterface',
    'namespace' => 'Invoker',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Invoker\\InvokerInterface',
    ),
  ),
  'Invoker\\ParameterResolver\\ParameterResolver' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ParameterResolver',
    'namespace' => 'Invoker\\ParameterResolver',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Invoker\\ParameterResolver\\ParameterResolver',
    ),
  ),
  'DI\\Definition\\Definition' => 
  array (
    'type' => 'interface',
    'interfacename' => 'Definition',
    'namespace' => 'DI\\Definition',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\DI\\Definition\\Definition',
    ),
  ),
  'DI\\Definition\\ExtendsPreviousDefinition' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ExtendsPreviousDefinition',
    'namespace' => 'DI\\Definition',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\DI\\Definition\\ExtendsPreviousDefinition',
    ),
  ),
  'DI\\Definition\\Helper\\DefinitionHelper' => 
  array (
    'type' => 'interface',
    'interfacename' => 'DefinitionHelper',
    'namespace' => 'DI\\Definition\\Helper',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\DI\\Definition\\Helper\\DefinitionHelper',
    ),
  ),
  'DI\\Definition\\Resolver\\DefinitionResolver' => 
  array (
    'type' => 'interface',
    'interfacename' => 'DefinitionResolver',
    'namespace' => 'DI\\Definition\\Resolver',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\DI\\Definition\\Resolver\\DefinitionResolver',
    ),
  ),
  'DI\\Definition\\SelfResolvingDefinition' => 
  array (
    'type' => 'interface',
    'interfacename' => 'SelfResolvingDefinition',
    'namespace' => 'DI\\Definition',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\DI\\Definition\\SelfResolvingDefinition',
    ),
  ),
  'DI\\Definition\\Source\\Autowiring' => 
  array (
    'type' => 'interface',
    'interfacename' => 'Autowiring',
    'namespace' => 'DI\\Definition\\Source',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\DI\\Definition\\Source\\Autowiring',
    ),
  ),
  'DI\\Definition\\Source\\DefinitionSource' => 
  array (
    'type' => 'interface',
    'interfacename' => 'DefinitionSource',
    'namespace' => 'DI\\Definition\\Source',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\DI\\Definition\\Source\\DefinitionSource',
    ),
  ),
  'DI\\Definition\\Source\\MutableDefinitionSource' => 
  array (
    'type' => 'interface',
    'interfacename' => 'MutableDefinitionSource',
    'namespace' => 'DI\\Definition\\Source',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\DI\\Definition\\Source\\MutableDefinitionSource',
    ),
  ),
  'DI\\Factory\\RequestedEntry' => 
  array (
    'type' => 'interface',
    'interfacename' => 'RequestedEntry',
    'namespace' => 'DI\\Factory',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\DI\\Factory\\RequestedEntry',
    ),
  ),
  'DI\\FactoryInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'FactoryInterface',
    'namespace' => 'DI',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\DI\\FactoryInterface',
    ),
  ),
  'Psr\\Container\\ContainerExceptionInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ContainerExceptionInterface',
    'namespace' => 'Psr\\Container',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Psr\\Container\\ContainerExceptionInterface',
    ),
  ),
  'Psr\\Container\\ContainerInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'ContainerInterface',
    'namespace' => 'Psr\\Container',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Psr\\Container\\ContainerInterface',
    ),
  ),
  'Psr\\Container\\NotFoundExceptionInterface' => 
  array (
    'type' => 'interface',
    'interfacename' => 'NotFoundExceptionInterface',
    'namespace' => 'Psr\\Container',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Psr\\Container\\NotFoundExceptionInterface',
    ),
  ),
  'Sabberworm\\CSS\\CSSElement' => 
  array (
    'type' => 'interface',
    'interfacename' => 'CSSElement',
    'namespace' => 'Sabberworm\\CSS',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Sabberworm\\CSS\\CSSElement',
    ),
  ),
  'Sabberworm\\CSS\\CSSList\\CSSListItem' => 
  array (
    'type' => 'interface',
    'interfacename' => 'CSSListItem',
    'namespace' => 'Sabberworm\\CSS\\CSSList',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Sabberworm\\CSS\\CSSList\\CSSListItem',
    ),
  ),
  'Sabberworm\\CSS\\Comment\\Commentable' => 
  array (
    'type' => 'interface',
    'interfacename' => 'Commentable',
    'namespace' => 'Sabberworm\\CSS\\Comment',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Comment\\Commentable',
    ),
  ),
  'Sabberworm\\CSS\\Position\\Positionable' => 
  array (
    'type' => 'interface',
    'interfacename' => 'Positionable',
    'namespace' => 'Sabberworm\\CSS\\Position',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Position\\Positionable',
    ),
  ),
  'Sabberworm\\CSS\\Property\\AtRule' => 
  array (
    'type' => 'interface',
    'interfacename' => 'AtRule',
    'namespace' => 'Sabberworm\\CSS\\Property',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Property\\AtRule',
    ),
  ),
  'Sabberworm\\CSS\\Property\\Selector\\Component' => 
  array (
    'type' => 'interface',
    'interfacename' => 'Component',
    'namespace' => 'Sabberworm\\CSS\\Property\\Selector',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Property\\Selector\\Component',
    ),
  ),
  'Sabberworm\\CSS\\Renderable' => 
  array (
    'type' => 'interface',
    'interfacename' => 'Renderable',
    'namespace' => 'Sabberworm\\CSS',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Sabberworm\\CSS\\Renderable',
    ),
  ),
  'Sabberworm\\CSS\\RuleSet\\DeclarationList' => 
  array (
    'type' => 'interface',
    'interfacename' => 'DeclarationList',
    'namespace' => 'Sabberworm\\CSS\\RuleSet',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Sabberworm\\CSS\\RuleSet\\DeclarationList',
    ),
  ),
  'Sabberworm\\CSS\\RuleSet\\RuleContainer' => 
  array (
    'type' => 'interface',
    'interfacename' => 'RuleContainer',
    'namespace' => 'Sabberworm\\CSS\\RuleSet',
    'extends' => 
    array (
      0 => 'IvyForms\\Vendor\\Sabberworm\\CSS\\RuleSet\\RuleContainer',
    ),
  ),
);

        public function __construct()
        {
            $this->includeFilePath = __DIR__ . '/autoload_alias.php';
        }

        public function autoload($class)
        {
            if (!isset($this->autoloadAliases[$class])) {
                return;
            }
            switch ($this->autoloadAliases[$class]['type']) {
                case 'class':
                        $this->load(
                            $this->classTemplate(
                                $this->autoloadAliases[$class]
                            )
                        );
                    break;
                case 'interface':
                    $this->load(
                        $this->interfaceTemplate(
                            $this->autoloadAliases[$class]
                        )
                    );
                    break;
                case 'trait':
                    $this->load(
                        $this->traitTemplate(
                            $this->autoloadAliases[$class]
                        )
                    );
                    break;
                default:
                    // Never.
                    break;
            }
        }

        private function load(string $includeFile)
        {
            file_put_contents($this->includeFilePath, $includeFile);
            include $this->includeFilePath;
            file_exists($this->includeFilePath) && unlink($this->includeFilePath);
        }

        private function classTemplate(array $class): string
        {
            $abstract = $class['isabstract'] ? 'abstract ' : '';
            $classname = $class['classname'];
            if (isset($class['namespace'])) {
                $namespace = "namespace {$class['namespace']};";
                $extends = '\\' . $class['extends'];
                $implements = empty($class['implements']) ? ''
                : ' implements \\' . implode(', \\', $class['implements']);
            } else {
                $namespace = '';
                $extends = $class['extends'];
                $implements = !empty($class['implements']) ? ''
                : ' implements ' . implode(', ', $class['implements']);
            }
            return <<<EOD
                <?php
                $namespace
                $abstract class $classname extends $extends $implements {}
                EOD;
        }

        private function interfaceTemplate(array $interface): string
        {
            $interfacename = $interface['interfacename'];
            $namespace = isset($interface['namespace'])
            ? "namespace {$interface['namespace']};" : '';
            $extends = isset($interface['namespace'])
            ? '\\' . implode('\\ ,', $interface['extends'])
            : implode(', ', $interface['extends']);
            return <<<EOD
                <?php
                $namespace
                interface $interfacename extends $extends {}
                EOD;
        }
        private function traitTemplate(array $trait): string
        {
            $traitname = $trait['traitname'];
            $namespace = isset($trait['namespace'])
            ? "namespace {$trait['namespace']};" : '';
            $uses = isset($trait['namespace'])
            ? '\\' . implode(';' . PHP_EOL . '    use \\', $trait['use'])
            : implode(';' . PHP_EOL . '    use ', $trait['use']);
            return <<<EOD
                <?php
                $namespace
                trait $traitname { 
                    use $uses; 
                }
                EOD;
        }
    }

    spl_autoload_register([ new AliasAutoloader(), 'autoload' ]);
}
