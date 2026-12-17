import assert from 'node:assert/strict';
import test from 'node:test';
import DOMPurify from 'isomorphic-dompurify';
import { sanitizeHtmlDocument } from './dangerouslySetHtml';

const REPORT = '<!DOCTYPE html><html><head><style>.email-body{color:#111}</style></head>' +
	'<body class="email-body"><table style="width:100%"><tr><td>Pageviews</td><td>12</td></tr></table></body></html>';

test( 'an inline image handler is removed', () => {
	const clean = sanitizeHtmlDocument( '<img src=x onerror="window.__burstXss=1">' + REPORT );
	assert.doesNotMatch( clean, /onerror/i );
});

test( 'an svg onload handler is removed', () => {
	assert.doesNotMatch( sanitizeHtmlDocument( '<svg onload="alert(1)"><circle r="1"></circle></svg>' ), /onload/i );
});

test( 'a javascript link loses its href', () => {
	assert.doesNotMatch( sanitizeHtmlDocument( '<a href="javascript:alert(1)">Open</a>' ), /javascript:/i );
});

test( 'a script tag is removed', () => {
	assert.doesNotMatch( sanitizeHtmlDocument( '<p>Hi</p><script>alert(1)</script>' ), /<script/i );
});

test( 'form fields are removed so no fake login can be drawn', () => {
	const clean = sanitizeHtmlDocument( '<form action="https://evil.example"><input name="pwd"><textarea></textarea><select></select></form>' );
	assert.doesNotMatch( clean, /<(form|input|textarea|select)\b/i );
});

test( 'popover attributes are removed so nothing opens above the page', () => {
	const clean = sanitizeHtmlDocument( '<div popover="manual" id="p">x</div><button popovertarget="p" popovertargetaction="show" command="show-popover" commandfor="p">b</button>' );
	assert.doesNotMatch( clean, /popover|command/i );
});

test( 'the report keeps its head style, table and inline styles', () => {
	const clean = sanitizeHtmlDocument( REPORT );
	assert.match( clean, /<style>\.email-body\{color:#111\}<\/style>/ );
	assert.match( clean, /<table style="width:100%">/ );
	assert.match( clean, /class="email-body"/ );
	assert.match( clean, /<td>Pageviews<\/td>/ );
});

test( 'a block fragment keeps its markup', () => {
	assert.match( sanitizeHtmlDocument( '<p><strong>Traffic is up</strong> this week.</p>' ), /<p><strong>Traffic is up<\/strong> this week\.<\/p>/ );
});

test( 'a style element loads no remote css or images', () => {
	const clean = sanitizeHtmlDocument( '<style>@import url(https://evil.example/a.css);@import "https://evil.example/b.css";p{background:url(https://evil.example/p.gif)}.x{background:u\\72l(https://evil.example/q.gif)}.y{background-image:image-set("https://evil.example/r.png" 1x)}</style><p>x</p>' );
	assert.doesNotMatch( clean, /@import|url\(|u\\72l|image-set\(/i );
	assert.match( clean, /<p>x<\/p>/ );
});

test( 'a style attribute loads no remote image', () => {
	const clean = sanitizeHtmlDocument( '<div style="color:#111;background:url(https://evil.example/p.gif)">x</div>' );
	assert.doesNotMatch( clean, /url\(/i );
	assert.match( clean, /color:#111/ );
});

test( 'every link opens in a new tab without access to the dashboard window', () => {
	const clean = sanitizeHtmlDocument( '<a href="https://evil.example" target="_top">a</a><a href="https://evil.example" target="_BLANK">b</a><a href="https://evil.example">c</a><svg><a href="https://evil.example"><text>d</text></a><a xlink:href="https://evil.example" target="_top"><text>e</text></a></svg>' );
	assert.equal( clean.match( /target="_blank" rel="noopener noreferrer"/g )?.length, 5 );
	assert.doesNotMatch( clean, /_top|_BLANK/ );
});

test( 'an svg style element loads no remote css', () => {
	assert.doesNotMatch( sanitizeHtmlDocument( '<svg><style>@import url(https://evil.example/a.css);p{background:url(https://evil.example/b.gif)}</style></svg>' ), /@import|url\(/i );
});

test( 'svg presentation attributes load no remote files', () => {
	const clean = sanitizeHtmlDocument( '<svg><rect fill="url(https://evil.example/f.svg#a)" mask="url(https://evil.example/m.svg#a)" filter="url(https://evil.example/x.svg#a)" clip-path="url(https://evil.example/c.svg#a)" marker-start="url(https://evil.example/k.svg#a)"></rect></svg>' );
	assert.doesNotMatch( clean, /url\(/i );
});

test( 'a link url keeps its text', () => {
	assert.match( sanitizeHtmlDocument( '<a href="https://example.com/?q=url(x)">a</a>' ), /href="https:\/\/example\.com\/\?q=url\(x\)"/ );
});

test( 'the hooks do not leak into later sanitize calls', () => {
	sanitizeHtmlDocument( '<p>x</p>' );
	assert.match( DOMPurify.sanitize( '<a href="https://example.com" target="_top">a</a>', { ADD_ATTR: [ 'target' ] }), /target="_top"/ );
});
