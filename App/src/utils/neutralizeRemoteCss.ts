/**
 * CSS functions that make the browser fetch a resource. `none(` is no CSS
 * function, so a declaration that used one of these is dropped as invalid.
 */
const FETCHING_FUNCTIONS = /(?:-webkit-)?(?:url|image-set|src)\s*\(/gi;

/**
 * An escape that stands for a letter, digit, `-` or `_`. Only those are
 * decoded, because they can spell `url` or `import`; decoding an escaped
 * quote would change where a string ends.
 */
const NAME_ESCAPE = /\\(?:([0-9a-fA-F]{1,6})[ \t\n\r\f]?|([g-zG-Z_-]))/g;

/**
 * Decode escapes that can hide a function or at-rule name, such as `u\72l(`.
 *
 * @param css - CSS text.
 * @return The CSS with name escapes written out.
 */
const decodeNameEscapes = ( css: string ): string => css.replace( NAME_ESCAPE, ( match, hex: string | undefined, plain: string | undefined ) => {
	if ( plain ) {
		return plain;
	}

	const codePoint = parseInt( hex as string, 16 );
	const char = 0 < codePoint && 0x10FFFF >= codePoint ? String.fromCodePoint( codePoint ) : '';

	return /^[\w-]$/.test( char ) ? char : match;
});

/**
 * Remove every way for CSS from a child site to load a resource, so a
 * preview in the dashboard does not reveal the admin's IP address to a
 * hostile site: `@import` becomes an unknown at-rule and `url()`,
 * `image-set()` and `src()` make their declaration invalid.
 *
 * @param css - CSS text from a style element or style attribute.
 * @return CSS that fetches nothing.
 */
export const neutralizeRemoteCss = ( css: string ): string => decodeNameEscapes( css )
	.replace( /@import/gi, '@blocked-import' )
	.replace( FETCHING_FUNCTIONS, 'none(' );
