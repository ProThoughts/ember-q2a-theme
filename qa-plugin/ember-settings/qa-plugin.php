<?php
/*
	Ember settings plugin for Question2Answer: settings page for the Ember theme.

	Author: ProThoughts, https://github.com/prothoughts
	License: GPLv2 or later
*/

if (!defined('QA_VERSION')) { // don't allow this page to be requested directly from browser
	header('Location: ../../');
	exit;
}

qa_register_plugin_module('process', 'ember-settings.php', 'ember_settings', 'ember settings');
