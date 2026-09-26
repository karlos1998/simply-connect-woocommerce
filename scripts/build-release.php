<?php

$root = dirname( __DIR__ );
$target = $root . '/build/simply-connect-sms-for-woocommerce';
$zip = $root . '/build/simply-connect-sms-for-woocommerce.zip';

if ( is_dir( $target ) ) {
	$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $target, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
	foreach ( $iterator as $item ) {
		$item->isDir() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );
	}
	rmdir( $target );
}
@mkdir( $target, 0777, true );

$included = array( 'simply-connect-sms-for-woocommerce.php', 'uninstall.php', 'readme.txt', 'LICENSE', 'src', 'views' );
foreach ( $included as $relative ) {
	$source = $root . '/' . $relative;
	if ( is_dir( $source ) ) {
		@mkdir( $target . '/' . $relative, 0777, true );
		$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $source, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::SELF_FIRST );
		foreach ( $iterator as $item ) {
			$dest = $target . '/' . $relative . '/' . $iterator->getSubPathName();
			$item->isDir() ? @mkdir( $dest, 0777, true ) : copy( $item->getPathname(), $dest );
		}
	} elseif ( is_file( $source ) ) {
		@mkdir( dirname( $target . '/' . $relative ), 0777, true );
		copy( $source, $target . '/' . $relative );
	}
}

file_put_contents(
	$target . '/autoload.php',
    "<?php\n\ndefined('ABSPATH') || exit;\n\nspl_autoload_register(static function (string \$class): void {\n    \$prefix = 'SimplyConnect\\\\WooCommerce\\\\';\n    if (str_starts_with(\$class, \$prefix)) {\n        \$path = __DIR__ . '/src/' . str_replace('\\\\', '/', substr(\$class, strlen(\$prefix))) . '.php';\n        if (is_readable(\$path)) { require_once \$path; }\n    }\n});\n"
);

@unlink( $zip );
$archive = new ZipArchive();
$archive->open( $zip, ZipArchive::CREATE );
$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( dirname( $target ), FilesystemIterator::SKIP_DOTS ) );
foreach ( $iterator as $item ) {
	if ( $item->isFile() && str_starts_with( $item->getPathname(), $target ) ) {
		$archive->addFile( $item->getPathname(), substr( $item->getPathname(), strlen( dirname( $target ) ) + 1 ) );
	}
}
$archive->close();
echo $zip . PHP_EOL;
