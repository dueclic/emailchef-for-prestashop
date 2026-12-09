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

require_once(dirname(__FILE__) . '/../../lib/emailchef/class-emailchef-ajax.php');

/**
 * Front office endpoint used to export abandoned carts to Emailchef.
 * It only triggers the export and never returns customer data.
 */
class EmailchefAbandonedcartModuleFrontController extends ModuleFrontController
{
    public $ajax = true;

    public function postProcess()
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!isset($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            header('HTTP/1.1 405 Method Not Allowed');
            header('Allow: POST');
            die(json_encode(array('status' => 'error')));
        }

        $handler = new PS_Emailchef_Ajax($this->module);
        $response = $handler->route(
            'emailchefabandonedcart',
            array(),
            PS_Emailchef_Ajax::FRONT_ACTIONS
        );

        die(json_encode(array(
            'status' => isset($response['status']) ? $response['status'] : 'error',
        )));
    }
}
