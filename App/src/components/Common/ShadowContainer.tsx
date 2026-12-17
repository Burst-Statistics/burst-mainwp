import { useRef, useEffect } from 'react';
import { sanitizeHtmlDocument } from '@/utils/dangerouslySetHtml';

interface ShadowContainerProps {
	html: string;
	className?: string;
}

const ShadowContainer = ({ html, className = '' }: ShadowContainerProps ) => {
	const containerRef = useRef<HTMLDivElement>( null );

	useEffect( () => {
		if ( ! containerRef.current ) {
			return;
		}
		let shadow = containerRef.current.shadowRoot;
		if ( ! shadow ) {
			shadow = containerRef.current.attachShadow({ mode: 'open' });
		}

		// A shadow root does not isolate scripts: an inline handler in remote HTML would run in this page.
		shadow.innerHTML = sanitizeHtmlDocument( html );
	}, [ html ]);

	// Outside the shadow root, so its styles cannot undo it: fixed positioning in remote HTML stays in this box instead of covering the page.
	// Paint containment clips at this box, so wide content (a fixed-width email table) scrolls sideways instead of being cut off.
	return (
		<div style={ { contain: 'paint', overflowX: 'auto' } }>
			<div ref={ containerRef } className={ className } />
		</div>
	);
};

export default ShadowContainer;
