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
 * Back office AJAX endpoint of the module (hidden tab).
 *
 * Requires an authenticated employee with a valid token and the permission to
 * configure the module.
 */
class AdminEmailchefController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        parent::__construct();
    }

    public function postProcess()
    {
        if (!$this->ajax) {
            Tools::redirectAdmin(
                $this->context->link->getAdminLink('AdminModules') . '&configure=' . $this->module->name
            );
        }

        if (!Module::getPermissionStatic($this->module->id, 'configure')) {
            $this->ajaxJson(array(
                'type' => 'error',
                'msg' => $this->module->l('You do not have permission to configure this module.'),
            ));
        }

        $handler = new PS_Emailchef_Ajax($this->module);

        $this->ajaxJson(
            $handler->route(
                Tools::getValue('action'),
                $_POST + $_GET,
                PS_Emailchef_Ajax::ADMIN_ACTIONS
            )
        );
    }

    private function ajaxJson(array $response)
    {
        header('Content-Type: application/json; charset=utf-8');
        die(json_encode($response));
    }
}
