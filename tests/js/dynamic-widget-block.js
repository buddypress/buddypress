/**
 * Run with node tests/js/dynamic-widget-block.js after building the block assets.
 */
const assert = require( 'assert' ).strict;
const { readFileSync } = require( 'fs' );
const { join } = require( 'path' );
const { runInNewContext } = require( 'vm' );
const { selectOne } = require( 'css-select' );
const { parseDOM, DomUtils } = require( 'htmlparser2' );
const lodash = require( 'lodash' );

const read = ( file ) => readFileSync( join( __dirname, '../../src', file ), 'utf8' );

// Run the distributed helper with the script dependencies supplied by WordPress.
let nodes;
const document = {
	querySelector( selector ) {
		const element = selectOne( selector, nodes );
		return element && { innerHTML: DomUtils.getInnerHTML( element ) };
	},
};
const context = { document, lodash, wp: { url: {} } };
context.window = context;
runInNewContext( read( 'bp-core/blocks/dynamic-widget-block/index.js' ), context );
const widget = new context.bp.dynamicWidgetBlock.dynamicWidgetBlock( {}, [] );

for ( const pack of [ 'bp-nouveau', 'bp-legacy' ] ) {
	for ( const block of [ 'dynamic-members', 'dynamic-groups', 'friends' ] ) {
		const name = 'bp-' + block + '-item';
		const label = pack + ' ' + block;
		const item = { name: 'Example', link: '/example/', avatar_urls: { thumb: '/avatar/' } };
		const markup = read( 'bp-templates/' + pack + '/buddypress/assets/widgets/' + block + '.php' );
		const render = () => widget.useTemplate( name )( item );

		// Check both template packs and preserve the supported template script types.
		nodes = parseDOM( markup );
		const expected = render();
		assert.ok( expected.includes( 'Example' ), label + ' renders the item' );
		nodes = parseDOM( markup.replace( 'html/template', 'text/html' ) );
		assert.equal( render(), expected, label + ' supports a template override' );

		for ( const tag of [ 'a', 'span' ] ) {
			// A harmless assignment detects whether page content is executed.
			const content = '<' + tag + ' id="tmpl-' + name + '">' +
				'{{{ ( data.untrusted = true, "Page content" ) }}}' +
				'</' + tag + '>';

			// Cover content present at startup and inserted before a later render.
			nodes = parseDOM( content + markup );
			assert.equal( render(), expected, label + ' ignores a matching ' + tag );
			assert.equal( item.untrusted, undefined, label + ' does not execute page content' );

			nodes = parseDOM( markup );
			assert.equal( render(), expected, label + ' renders before content is inserted' );
			nodes.unshift( ...parseDOM( content ) );
			assert.equal( render(), expected, label + ' ignores a later matching ' + tag );

			nodes = parseDOM( content );
			assert.equal( render(), '', label + ' requires a template script' );
			assert.equal( item.untrusted, undefined, label + ' does not compile a fallback element' );
		}

		nodes = [];
		assert.equal( render(), '', label + ' handles a missing template' );
	}
}
console.log( 'Dynamic widget templates passed for both template packs and all three blocks.' );
