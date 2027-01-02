/* jshint es3: false, esversion: 9 */
/**
 * Internal dependencies
 */
const { normalizeJoin, baseConfig, baseDir, camelCaseDash } = require( './shared' );
const { dependencies } = require( '../../package' );

module.exports = function( env ) {
	if ( ! env.buildTarget || typeof env.buildTarget !== 'string' ) {
		throw new Error(
			'packages config: `buildTarget` is required.'
		);
	}

	env = { environment: 'production', minify: false, ...env };

	const suffix = env.minify === true ? '.min' : '';
	let buildTarget = env.buildTarget + '/wp-includes';

	const WORDPRESS_NAMESPACE = '@wordpress/';
	const packages = Object.keys( dependencies )
		.filter( ( packageName ) =>
 			packageName.startsWith( WORDPRESS_NAMESPACE )
 		)
		.map( ( packageName ) => packageName.replace( WORDPRESS_NAMESPACE, '' ) );

	return {
		...baseConfig( env ),
		entry: Object.fromEntries( packages.map( ( packageName ) => [
			packageName,
			{
				import: normalizeJoin( baseDir, `node_modules/@wordpress/${ packageName }` ),
				library: {
					name: ['wp', camelCaseDash( packageName ) ],
					type: 'window'
				}
			}
		] ) ),
		output: {
			devtoolNamespace: 'wp',
			filename: `[name]${ suffix }.js`,
			path: normalizeJoin( baseDir, `${ buildTarget }/js/dist` ),
			environment: {
				arrowFunction: env.minify,
				const: env.minify
			}
		}
	};
};
