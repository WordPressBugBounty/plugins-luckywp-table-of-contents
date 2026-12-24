<?php

namespace luckywp\tableOfContents\plugin\dom;

use DOMDocument;
use luckywp\tableOfContents\core\helpers\ValueHelper;

class Dom
{

    const BODY_ID = 'LuckyWPDomDocumentTableOfContentsBody';
    const ENCODED_DATA_MARKER = 'lwptocEncodedData';

    /**
     * @var array
     */
    protected static $encodedData = [];

    /**
     * @param string $content
     * @return DOMDocument|false
     */
    public static function make($content)
    {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        if (!$dom->loadHTML('<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body id="' . static::BODY_ID . '">' . static::prepareHtmlIn($content) . '</body></html>')) {
            return false;
        }
        libxml_clear_errors();
        return $dom;
    }

    /**
     * @param DOMDocument $dom
     * @return string
     */
    public static function getBody($dom)
    {
        $content = '';
        foreach ($dom->getElementById(static::BODY_ID)->childNodes as $node) {
            $content .= $dom->saveHTML($node);
        }
        return static::prepareHtmlOut($content);
    }

    /**
     * @param \DOMNode $node
     * @return string
     */
    public static function getInnerHtml($node)
    {
        $html = '';
        foreach ($node->childNodes as $child) {
            $html .= $node->ownerDocument->saveHTML($child);
        }
        return static::prepareHtmlOut($html);
    }

    /**
     * @param \DOMNode $node
     * @param string $shortcode
     */
    public static function beforeNodeInsertShortcode($node, $shortcode)
    {
        static::nodeInsertShortcode($node, $shortcode, true);
    }

    /**
     * @param \DOMNode $node
     * @param string $shortcode
     */
    public static function afterNodeInsertShortcode($node, $shortcode)
    {
        static::nodeInsertShortcode($node, $shortcode, false);
    }

    /**
     * @param \DOMNode $node
     * @param string $shortcode
     * @param bool $before
     */
    protected static function nodeInsertShortcode($node, $shortcode, $before)
    {
        $dom = static::make(static::makeEncodedComment($shortcode));
        if ($dom !== false) {
            foreach ($dom->getElementById(static::BODY_ID)->childNodes as $newNode) {
                $node->parentNode->insertBefore($node->ownerDocument->importNode($newNode, true), $before ? $node : $node->nextSibling);
            }
        }
    }

    /**
     * @param string $content
     * @return string
     */
    protected static function prepareHtmlIn($content)
    {
        // HTML-сущности
        $content = strtr($content, static::getEntitiesReplacePairs());

        // CDATA
        $content = static::encode('#<!\[CDATA\[.*?\]\]>#imsu', $content);

        // Условные комментарии
        $content = static::encode('#<!--\s*\[\s*if.*?endif\s*\]\s*-->#imsu', $content);

        // Скрипты
        $content = static::encode('#<\s*script[^>]*>.*?</script\s*>#imsu', $content);

        // Стили
        $content = static::encode('#<\s*style[^>]*>.*?</style\s*>#imsu', $content);

        return $content;
    }

    /**
     * @param string $pattern
     * @param string $content
     * @return string
     */
    protected static function encode($pattern, $content)
    {
        return preg_replace_callback($pattern, function ($matches) {
            return static::makeEncodedComment($matches[0]);
        }, $content);
    }

    /**
     * @param string $s
     * @return string
     */
    protected static function makeEncodedComment($s)
    {
        $token = ValueHelper::randomToken();
        static::$encodedData[$token] = $s;
        return '<!-- ' . static::ENCODED_DATA_MARKER . ' ' . $token . ' -->';
    }

    /**
     * @param string $content
     * @return string
     */
    protected static function prepareHtmlOut($content)
    {
        $content = preg_replace_callback(
            '#<!-- ' . preg_quote(static::ENCODED_DATA_MARKER, '#') . ' ([A-Za-z0-9]+) -->#',
            function ($matches) {
                return array_key_exists($matches[1], static::$encodedData) ? static::$encodedData[$matches[1]] : $matches[0];
            },
            $content
        );

        // HTML-сущности
        $content = strtr($content, array_flip(static::getEntitiesReplacePairs()));

        return $content;
    }

    /**
     * @return array
     */
    private static function getEntitiesReplacePairs()
    {
        static $pairs;
        if ($pairs === null) {
            $entities = include(__DIR__ . '/entities.php');
            $token = ValueHelper::randomToken();
            $pairs = [];
            foreach ($entities as $index => $entity) {
                $pairs[$entity] = '--LWPDOM--' . $token . '--' . $index . '--LWPDOM--';
            }
        }
        return $pairs;
    }
}
