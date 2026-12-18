<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Limpia el HTML que escribe el personal con el editor de texto (descripción larga de productos).
 * Deja solo formato básico (párrafos, negritas, listas, títulos, tablas, enlaces seguros) y elimina
 * scripts, eventos (onclick…), estilos, iframes y atributos peligrosos. Así una descripción nunca puede
 * ejecutar código en el navegador de un cliente.
 */
class HtmlSeguro
{
    private const PERMITIDAS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'blockquote', 'hr',
        'h2', 'h3', 'h4', 'h5', 'ul', 'ol', 'li',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'figure', 'figcaption', 'span', 'div', 'a',
    ];

    /** Se eliminan junto con todo su contenido. */
    private const PROHIBIDAS = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select',
        'svg', 'math', 'link', 'meta', 'noscript', 'template', 'base', 'frame', 'frameset', 'applet', 'img', 'video', 'audio', 'source',
    ];

    public static function limpiar(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previo = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previo);

        $raiz = $dom->getElementsByTagName('div')->item(0);
        if (! $raiz) {
            return e(strip_tags($html));
        }

        self::limpiarNodo($raiz);

        $salida = '';
        foreach ($raiz->childNodes as $hijo) {
            $salida .= $dom->saveHTML($hijo);
        }

        return trim($salida);
    }

    private static function limpiarNodo(DOMNode $padre): void
    {
        // Se recorre una copia porque el árbol cambia mientras se limpia.
        foreach (iterator_to_array($padre->childNodes) as $nodo) {
            if ($nodo instanceof DOMElement) {
                $etiqueta = strtolower($nodo->tagName);

                if (in_array($etiqueta, self::PROHIBIDAS, true)) {
                    $padre->removeChild($nodo);
                    continue;
                }

                self::limpiarNodo($nodo);

                if (! in_array($etiqueta, self::PERMITIDAS, true)) {
                    // Etiqueta desconocida: se conserva su contenido sin la etiqueta.
                    while ($nodo->firstChild) {
                        $padre->insertBefore($nodo->firstChild, $nodo);
                    }
                    $padre->removeChild($nodo);
                    continue;
                }

                self::limpiarAtributos($nodo, $etiqueta);
            } elseif ($nodo->nodeType !== XML_TEXT_NODE) {
                // Comentarios, instrucciones de proceso, CDATA…
                $padre->removeChild($nodo);
            }
        }
    }

    private static function limpiarAtributos(DOMElement $nodo, string $etiqueta): void
    {
        $href = $etiqueta === 'a' ? trim($nodo->getAttribute('href')) : '';

        foreach (iterator_to_array($nodo->attributes) as $atributo) {
            $nodo->removeAttributeNode($atributo);
        }

        if ($etiqueta === 'a' && preg_match('#^(https?://|mailto:|tel:)#i', $href)) {
            $nodo->setAttribute('href', $href);
            $nodo->setAttribute('target', '_blank');
            $nodo->setAttribute('rel', 'noopener noreferrer nofollow');
        }
    }
}
