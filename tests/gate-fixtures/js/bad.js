/**
 * Gate fixture (ESLint, @wordpress/scripts): unused variable and eval. Must FAIL.
 */
function dextoraFixtureRun( code ) {
	const unused = 1;
	return eval( code );
}

dextoraFixtureRun( '1 + 1' );
