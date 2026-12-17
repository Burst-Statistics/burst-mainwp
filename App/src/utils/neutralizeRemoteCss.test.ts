import assert from 'node:assert/strict';
import test from 'node:test';
import { neutralizeRemoteCss } from './neutralizeRemoteCss';

test( 'url, image-set and src functions become invalid', () => {
	const css = neutralizeRemoteCss( 'a{background:url(x)}b{background:-webkit-image-set(url(y) 1x)}c{background:image-set("z" 1x)}@font-face{src:src("f")}' );
	assert.doesNotMatch( css, /url\(|image-set\(|src\(/i );
});

test( 'escaped names are decoded before matching', () => {
	assert.doesNotMatch( neutralizeRemoteCss( 'a{background:u\\72 l(x)}b{background:\\75\\72\\6c(y)}c{background:u\\rl(z)}' ), /url\(/i );
	assert.doesNotMatch( neutralizeRemoteCss( '@\\69mport "x";' ), /@import/i );
});

test( 'an escaped quote stays escaped', () => {
	assert.equal( neutralizeRemoteCss( 'p::before{content:"\\22 a"}' ), 'p::before{content:"\\22 a"}' );
});

test( 'css without remote resources is unchanged', () => {
	const css = '.email-body{color:#111;padding:16px}table{width:100%}';
	assert.equal( neutralizeRemoteCss( css ), css );
});
