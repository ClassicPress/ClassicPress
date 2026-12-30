/* jshint node:true */
/* jshint esversion: 6 */
const path = require( 'path' );

module.exports = ( { mode = 'development' } = {} ) => {
	const isProduction = mode === 'production';

	return [ 'audiovideo', 'models', 'views' ].map(
		artifact => (
			{
				target: 'browserslist',
				mode,
				entry: path.resolve( __dirname, '../../', `src/wp-includes/js/media/${artifact}.manifest.ejs` ),
				devtool: false, // override mode defaults
				output: {
					path: path.resolve( __dirname, '../../', 'src/wp-includes/js' ),
					filename: `media-${artifact}${ isProduction ? '.min' : '' }.js`
				}
			}
		)
	);
};
