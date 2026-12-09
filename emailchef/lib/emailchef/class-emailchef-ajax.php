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

/**
 * AJAX actions of the module.
 *
 * Replaces the former modules/emailchef/ajax.php entry point, which is not
 * reachable anymore on PrestaShop 9 (modules/.htaccess denies direct access to
 * PHP files) and was not authenticated. Actions are now dispatched by:
 *  - AdminEmailchefController (back office, employee authentication + token)
 *  - EmailchefAbandonedcartModuleFrontController (front office, abandoned carts only)
 */
class PS_Emailchef_Ajax
{
    const MAX_CONTACTS = 2000;

    /**
     * Actions available from the back office
     */
    const ADMIN_ACTIONS = 'emailcheflogin,emailchefaddlist,emailchefaddcustomfields,emailchefsync,emailchefdisconnect,emailchefabandonedcart';

    /**
     * Actions available from the front office (no authentication)
     */
    const FRONT_ACTIONS = 'emailchefabandonedcart';

    /**
     * @var Emailchef
     */
    private $module;

    public function __construct($module)
    {
        $this->module = $module;
        require_once(dirname(__FILE__) . '/class-emailchef-sync.php');
    }

    /**
     * Dispatch an action
     *
     * @param string $action
     * @param array $args
     * @param string $allowed comma separated list of allowed actions
     *
     * @return array
     */
    public function route($action, array $args, $allowed)
    {
        $action = (string)$action;
        $allowedActions = explode(',', $allowed);
        $method = 'ajax_' . $action;

        if (!in_array($action, $allowedActions, true) || !method_exists($this, $method)) {
            return array(
                'type' => 'error',
                'msg' => $this->module->l('Route invalid'),
            );
        }

        try {
            return call_user_func(array($this, $method), $args);
        } catch (\Exception $e) {
            return array(
                'type' => 'error',
                'msg' => $this->module->l('Error exception: ') . $e->getMessage(),
            );
        }
    }

    public function ajax_emailchefaddcustomfields($args)
    {
        $psec = $this->module->emailchef();

        $response = array(
            'type' => 'error',
            'msg' => $this->module->l('API credentials are wrong.')
        );

        if ($psec->isLogged()) {

            if (empty($args['list_id'])) {
                $response['msg'] = $this->module->l('List provided is not valid.');

                return $response;
            }

            $list_id = (int)$args['list_id'];

            $psec->upsert_integration($list_id);

            $init = $psec->initialize_custom_fields($list_id);

            if ($init) {

                $response['type'] = "success";
                $response['msg'] = $this->module->l("Custom fields created successfully.");

                $this->module->log(
                    sprintf(
                        $this->module->l('Custom fields created for list %d'),
                        $list_id
                    )
                );

                return $response;

            }

            $response['msg'] = $psec->lastError;

            $this->module->log(
                sprintf(
                    $this->module->l('Failed attempt to create custom fields for list %d'),
                    $list_id
                ),
                3
            );

        }

        return $response;
    }

    public function ajax_emailchefabandonedcart($args)
    {
        $psec = $this->module->emailchef();
        $list_id = $this->module->_getConf("list");

        if (!$psec->isLogged() || !$list_id) {

            $response = array(
                'type' => 'error',
                'msg' => $this->module->l('API credentials are wrong.')
            );

            $this->module->log(
                sprintf(
                    $this->module->l('Abandoned cart export for list %d failed. Error reason: %s'),
                    $list_id,
                    $response['msg']
                )
            );

            return $response;
        }

        $this->module->log(
            sprintf(
                $this->module->l('Started exporting abandoned carts for list %d'),
                $list_id
            )
        );

        $sync = new PS_Emailchef_Sync();
        $abandoned = $sync->getAbandonedCarts();

        $ids = array();
        $synced = 0;

        foreach ($abandoned as $cart) {

            $id_cart = (int)$cart['total'];

            if (in_array($id_cart, $ids)) {
                continue;
            }

            $ids[] = $id_cart;

            $cartob = new Cart($id_cart);

            if (!Validate::isLoadedObject($cartob) || !$cartob->date_add || !$cartob->nbProducts()) {
                continue;
            }

            $higher_product_data = $sync->getHigherProductCart($cartob);

            $customer = array(
                'first_name' => $cart['firstname'],
                'last_name' => $cart['lastname'],
                'user_email' => $cart['email'],
                'customer_id' => $cart['id_customer'],
            );

            $customer = array_merge($customer, $higher_product_data);

            $psec->upsert_customer($list_id, $customer);

            Db::getInstance()->insert(
                'emailchef_abcart_synced',
                array(
                    'id_cart' => $id_cart,
                    'date_synced' => date("Y-m-d H:i:s")
                ),
                false,
                true,
                Db::INSERT_IGNORE
            );

            $synced++;
        }

        // Never return customer data here: this action is reachable from the front office.
        return array(
            'status' => 'success',
            'msg' => $this->module->l('Abandoned cart export completed successfully.'),
            'synced' => $synced,
        );
    }

    public function ajax_emailchefaddlist($args)
    {
        $psec = $this->module->emailchef();

        $response = array(
            'type' => 'error',
            'msg' => $this->module->l('API credentials are wrong.')
        );

        if ($psec->isLogged()) {

            if (empty($args['list_name'])) {
                $response['msg'] = $this->module->l('Enter a name for the new list.');

                return $response;
            }

            $list_name = (string)$args['list_name'];
            $list_desc = !empty($args['list_desc']) ? (string)$args['list_desc'] : "";

            $list_id = $psec->create_list($list_name, $list_desc);

            if ($list_id !== false) {

                $response['type'] = "success";
                $response['msg'] = $this->module->l("List created successfully.");
                $response['list_id'] = $list_id;

                $this->module->log(
                    sprintf(
                        $this->module->l('List %d created (Name: %s, Description: %s)'),
                        $list_id,
                        $list_name,
                        $list_desc
                    )
                );

                return $response;

            }

            $response['msg'] = $psec->lastError;

            $this->module->log(
                sprintf(
                    $this->module->l('Failed attempt to create list %d (Name: %s, Description: %s)'),
                    0,
                    $list_name,
                    $list_desc
                ),
                3
            );

        }

        return $response;
    }

    public function ajax_emailchefdisconnect($args)
    {
        $this->module->deleteConfigurations();

        return array(
            'type' => 'success'
        );
    }

    public function ajax_emailcheflogin($args)
    {
        if (isset($args['api_user']) && isset($args['api_pass'])) {
            $psec = $this->module->emailchef($args['api_user'], $args['api_pass']);
        } else {
            $psec = $this->module->emailchef();
        }

        if ($psec->isLogged()) {

            $response = array(
                'status' => 'success',
                'msg' => $this->module->l('User logged in successfully.'),
                'policy' => $psec->get_policy(),
                'lists' => $psec->get_lists()
            );

            if (!empty($args['fetch'])) {
                $response['list'] = $this->module->_getConf('list');
            }

        } else {

            $response = array(
                'type' => 'error',
                'msg' => $this->module->l('API credentials are wrong.')
            );

        }

        return $response;
    }

    public function ajax_emailchefsync($args)
    {
        @set_time_limit(0);

        $psec = $this->module->emailchef();
        $list_id = $this->module->_getConf("list");

        $this->module->log(
            sprintf(
                $this->module->l('Initial synchronization started for list %d.'),
                $list_id
            )
        );

        if ($psec->isLogged() && $list_id) {

            $sync = new PS_Emailchef_Sync();

            $data = array();

            $start = isset($args['offset']) ? max(0, (int)$args['offset']) : 0;
            $limit = isset($args['limit']) ? max(0, (int)$args['limit']) : 0;

            if ($limit == 0) {
                $customers = Customer::getCustomers();
            } else {
                $customers = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS(
                    'SELECT `id_customer`, `email`, `firstname`, `lastname`
                    FROM `' . _DB_PREFIX_ . 'customer` ORDER BY `id_customer` ASC LIMIT ' . $limit . ' OFFSET ' . $start
                );
            }

            foreach ($customers as $customer) {

                $curCustomer = array();

                foreach ($sync->getCustomerData($customer) as $placeholder => $value) {

                    if ($placeholder == "user_email") {
                        $placeholder = "email";
                    }

                    $curCustomer[] = array(
                        "placeholder" => $placeholder,
                        "value" => $value
                    );
                }

                $data[] = $curCustomer;

                if (count($data) >= self::MAX_CONTACTS) {
                    $psec->import($list_id, $data);
                    $data = array();
                }

            }

            if (count($data) > 0) {
                $psec->import($list_id, $data);
            }

            $now = date('Y-m-d H:i:s');
            Configuration::updateValue($this->module->prefix_setting('last_sync'), $now);

            $response = array(
                'status' => 'success',
                'msg' => $this->module->l('Initial export completed successfully.'),
                'last_sync' => $this->module->formatDate($now),
            );

            $this->module->log(
                sprintf(
                    $this->module->l('Export for list %d completed successfully.'),
                    $list_id
                )
            );

        } else {

            $response = array(
                'type' => 'error',
                'msg' => $this->module->l('API credentials are wrong.')
            );

            $this->module->log(
                sprintf(
                    $this->module->l('Export for list %d failed. Error reason: %s'),
                    $list_id,
                    $response['msg']
                )
            );

        }

        return $response;
    }
}
