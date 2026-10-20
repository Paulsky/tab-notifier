module.exports = {
	slug: 'tab-return-notifier',
	pluginFile: 'wdevs-tab-notifier.php',
	versionConstant: 'WDEVS_TAB_NOTIFIER_VERSION',
	directories: [ 'admin', 'build', 'includes', 'languages', 'public' ],
	files: [ 'index.php', 'uninstall.php', 'README.txt', 'LICENSE.txt' ],
	versionFiles: [],
	requiredBuildFiles: [
		'build/wdevs-tab-notifier-admin.js',
		'build/wdevs-tab-notifier-admin.asset.php',
		'build/wdevs-tab-notifier-public.js',
		'build/wdevs-tab-notifier-public.asset.php',
		'build/wdevs-tab-notifier-shared.js',
		'build/wdevs-tab-notifier-shared.asset.php',
		'build/emoji-picker-element-data/en/emojibase/data.json',
	],
};
