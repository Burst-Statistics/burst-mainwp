import DOMPurify from 'isomorphic-dompurify';
import { neutralizeRemoteCss } from './neutralizeRemoteCss';

const isLikelyHtml = ( s: string ) => /<[^>]+>/.test( s );

const PURIFY_CONFIG = {
    ADD_ATTR: [ 'target', 'rel', 'class', 'style' ]
};

/**
 * Sanitizes HTML string using DOMPurify unless a custom sanitizer is provided.
 */
const sanitizeHtml = (
    dirty: string,
    custom?: ( dirty: string ) => string
) => {
    if ( custom ) {
        return custom( dirty );
    }

    return DOMPurify.sanitize( dirty, PURIFY_CONFIG );
};

const DOCUMENT_CONFIG = {
    ...PURIFY_CONFIG,
    WHOLE_DOCUMENT: true,
    FORBID_TAGS: [ 'form', 'input', 'textarea', 'select' ],
    FORBID_ATTR: [ 'popover', 'popovertarget', 'popovertargetaction', 'command', 'commandfor' ]
};

/**
 * Attributes that hold a URL on purpose; every other attribute can be a CSS
 * value (`style`, or SVG's `fill`, `mask`, `filter`, `clip-path`, `marker-*`).
 */
const URL_ATTRIBUTES = [ 'href', 'xlink:href', 'src', 'srcset' ];

/**
 * Keep a style element, HTML or SVG, from loading remote resources.
 *
 * @param node - Element DOMPurify is about to keep.
 */
const neutralizeStyleElement = ( node: Node ): void => {
    if ( 'style' === node.nodeName.toLowerCase() && node.textContent ) {
        node.textContent = neutralizeRemoteCss( node.textContent );
    }
};

/**
 * Keep attributes from loading remote resources through CSS, and links from
 * navigating the dashboard itself: a preview has no frame of its own, so every
 * link opens in a new tab, without access to this window.
 *
 * @param node - Element whose attributes DOMPurify has sanitized.
 */
const restrictAttributes = ( node: Element ): void => {
    for ( const { name, value } of Array.from( node.attributes ) ) {
        if ( ! URL_ATTRIBUTES.includes( name.toLowerCase() ) ) {
            const neutral = neutralizeRemoteCss( value );
            if ( neutral !== value ) {
                node.setAttribute( name, neutral );
            }
        }
    }

    const isLink = [ 'a', 'area' ].includes( node.nodeName.toLowerCase() );
    if ( isLink && ( node.hasAttribute( 'href' ) || node.hasAttribute( 'xlink:href' ) ) ) {
        node.setAttribute( 'target', '_blank' );
        node.setAttribute( 'rel', 'noopener noreferrer' );
        return;
    }
    node.removeAttribute( 'target' );
};

/**
 * Sanitizes a whole HTML document, such as a report email, that arrives over
 * REST. The whole document is kept so the <style> in its head survives; a
 * shadow root ignores the html, head and body tags. A report never has form
 * fields or popovers, so they are removed: a hostile site could collect a
 * password, and a popover opens above the whole page. CSS that loads remote
 * resources and link targets other than a new tab are removed too.
 * ShadowContainer keeps the rest, fixed positioning included, inside its own
 * box.
 *
 * The hooks are added for this call only, so sanitizeHtml() is not affected.
 *
 * @param dirty - HTML received from the server or a MainWP child site.
 * @return Sanitized HTML, safe for innerHTML.
 */
export const sanitizeHtmlDocument = ( dirty: string ): string => {
    DOMPurify.addHook( 'uponSanitizeElement', neutralizeStyleElement );
    DOMPurify.addHook( 'afterSanitizeAttributes', restrictAttributes );
    try {
        return DOMPurify.sanitize( dirty, DOCUMENT_CONFIG );
    } finally {
        DOMPurify.removeHook( 'uponSanitizeElement', neutralizeStyleElement );
        DOMPurify.removeHook( 'afterSanitizeAttributes', restrictAttributes );
    }
};

/**
 * SAFE COMPONENT:
 * This component ONLY receives sanitized HTML.
 * DO NOT pass user-generated input directly into this component.
 */
const HtmlBlock = ({ html }: { html: string }) => {
    return (
        <>
            <span dangerouslySetInnerHTML={{ __html: html }} /> { /* nosemgrep */ }
        </>
    );
};

/**
 * Render either sanitized HTML or plain text.
 */
export const renderPossiblyHtml = ({
    value,
    sanitize
}: {
    value: string;
    sanitize?: ( dirty: string ) => string;
}) => {
    if ( isLikelyHtml( value ) ) {
        const clean = sanitizeHtml( value, sanitize );
        return <HtmlBlock html={clean} />;
    }

    // Return normal text safely
    return <>{value}</>;
};
