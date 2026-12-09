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

class PS_Emailchef_Api {

	protected $api_url = "https://app.emailchef.com/api";
	public $lastError;
	private $consumerKey = null;
	private $consumerSecret = null;

    private $namespace = "";

	public function __construct( $consumer_key, $consumer_secret, $namespace = "" ) {
        $this->consumerKey = $consumer_key;
        $this->consumerSecret = $consumer_secret;
        $this->namespace = $namespace;
    }

    /**
     * Perform an HTTP request with cURL and return the raw response body
     * (or a JSON encoded error structure).
     *
     * @param string $url
     * @param string|null $payload JSON encoded body
     * @param string $type HTTP method
     * @param array $headers
     *
     * @return string
     */
	private function getRequest(
        $url,
        $payload,
        $type,
        $headers = array()
    ) {

		try {

            if ( ! function_exists( 'curl_init' ) ) {
                throw new \Exception( 'curl_not_available', 0 );
            }

            $type = strtoupper( $type );

            $httpHeaders = array( 'Accept: application/json' );
            foreach ( $headers as $name => $value ) {
                $httpHeaders[] = $name . ': ' . $value;
            }

            $ch = curl_init();

            curl_setopt( $ch, CURLOPT_URL, $url );
            curl_setopt( $ch, CURLOPT_RETURNTRANSFER, true );
            curl_setopt( $ch, CURLOPT_CUSTOMREQUEST, $type );
            curl_setopt( $ch, CURLOPT_SSL_VERIFYPEER, true );
            curl_setopt( $ch, CURLOPT_SSL_VERIFYHOST, 2 );
            curl_setopt( $ch, CURLOPT_CONNECTTIMEOUT, 15 );
            curl_setopt( $ch, CURLOPT_TIMEOUT, 300 );

            // Same behaviour as the previous Httpful client: the JSON payload
            // is sent as request body for every method (GET included).
            if ( $payload !== null && $payload !== '' ) {
                curl_setopt( $ch, CURLOPT_POSTFIELDS, $payload );
                $httpHeaders[] = 'Content-Type: application/json';
            }

            curl_setopt( $ch, CURLOPT_HTTPHEADER, $httpHeaders );

            $body  = curl_exec( $ch );
            $errno = curl_errno( $ch );
            $error = curl_error( $ch );
            $code  = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );

            if ( PHP_VERSION_ID < 80000 ) {
                curl_close( $ch );
            }

            if ( $body === false || $errno ) {
                throw new \Exception( 'connection_error: ' . $error, 0 );
            }

            if ( $code >= 400 ) {
                throw new \Exception( 'request_error', $code );
            }

		} catch ( \Exception $e ) {

			$response_data = array(
				'status' => 'error',
                'code' => $e->getCode(),
				'error'  => $e->getMessage()
			);

            if ($e->getCode() === 401){
                Configuration::updateValue($this->namespace."_".'consumer_key', '');
                Configuration::updateValue($this->namespace."_".'consumer_secret', '');
                Configuration::updateValue($this->namespace."_".'enabled', false);
            }

            return json_encode($response_data);
		}

		return $body;
	}

	protected function call( $route, $payload = array(), $type = "POST", $encoded = false ) {

		$url  = $this->api_url . $route;
		$headers = array(
            'User-Agent' => 'Emailchef for PrestaShop'
        );

		if (
            !is_null($this->consumerKey) &&
            !is_null($this->consumerSecret)
        ) {
            $headers['consumerKey'] = $this->consumerKey;
            $headers['consumerSecret'] = $this->consumerSecret;
		}

		if ( $encoded ) {
			$payload = json_encode( $payload );
		}

		return json_decode( $this->getRequest(
            $url,
            $payload,
            $type,
            $headers
        ), true );
	}

    protected function json($route, $args = array(), $type = "POST"){
        return $this->call( $route, $args, $type, true );
    }

}
