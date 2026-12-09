<?php
/**
 * *
 *  2017 dueclic
 *
 *  NOTICE OF LICENSE
 *
 *  This source file is subject to the Academic Free License (AFL 3.0)
 *  that is bundled with this package in the file LICENSE.txt.
 *  It is also available through the world-wide-web at this URL:
 *  http://opensource.org/licenses/afl-3.0.php
 *  If you did not receive a copy of the license and are unable to
 *  obtain it through the world-wide-web, please send an email
 *  to license@prestashop.com so we can send you a copy immediately.
 *
 *  DISCLAIMER
 *
 *  Do not edit or add to this file if you wish to upgrade PrestaShop to newer
 *  versions in the future. If you wish to customize PrestaShop for your
 *  needs please refer to http://www.prestashop.com for more information.
 *
 * @author    dueclic <info@dueclic.com>
 * @copyright 2017 dueclic
 * @license   https://www.gnu.org/licenses/gpl-3.0.html  GNU General Public License (GPL 3.0)
 * /
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 2.1.0
 *  - PrestaShop 9 compatibility
 *  - hooks moved to their canonical names (display*)
 *  - AJAX endpoint moved from ajax.php to the AdminEmailchef controller
 *  - Httpful dependency replaced by native cURL
 *
 * @param Emailchef $module
 *
 * @return bool
 */
function upgrade_module_2_1_0($module)
{
    foreach (array('backOfficeHeader', 'backOfficeFooter', 'footer') as $legacyHook) {
        $module->unregisterHook($legacyHook);
    }

    foreach ($module->getHooksList() as $hook) {
        if (!$module->isRegisteredInHook($hook)) {
            $module->registerHook($hook);
        }
    }

    // Files removed in 2.1.0: ajax.php in particular was a public, unauthenticated endpoint.
    $dir = _PS_MODULE_DIR_ . $module->name . '/';
    foreach (array(
        'ajax.php',
        'unsubscribe.php',
        'verification.php',
        'js/plugins/emailchef/jquery.emailchef.abandoned.js',
        'lib/composer.json',
        'lib/composer.lock',
    ) as $file) {
        if (file_exists($dir . $file)) {
            @unlink($dir . $file);
        }
    }

    foreach (array('lib/vendor', 'js') as $folder) {
        if (is_dir($dir . $folder)) {
            Tools::deleteDirectory($dir . $folder, true);
        }
    }

    return $module->installTab();
}
