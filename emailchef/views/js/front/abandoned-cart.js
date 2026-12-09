/*
 * *
 *  2017 dueclic
 *
 *  NOTICE OF LICENSE
 *
 *  This source file is subject to the Academic Free License (AFL 3.0)
 *  that is bundled with this package in the file LICENSE.txt.
 *  It is also available through the world-wide-web at this URL:
 *  http://opensource.org/licenses/afl-3.0.php
 *
 *     @author    dueclic <info@dueclic.com>
 *     @copyright 2017 dueclic
 *     @license   https://www.gnu.org/licenses/gpl-3.0.html  GNU General Public License (GPL 3.0)
 * /
 */

/* Dependency free (no jQuery): the script can be printed before the theme bundle. */
(function () {

    function sync() {
        if (typeof emailchef_abandoned_url === 'undefined' || !emailchef_abandoned_url) {
            return;
        }

        try {
            var xhr = new XMLHttpRequest();
            xhr.open('POST', emailchef_abandoned_url, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.send('ajax=1&action=emailchefabandonedcart');
        } catch (e) {
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', sync);
    } else {
        sync();
    }

})();
