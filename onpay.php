<?php
/**
 * @author OnPay.io
 * @copyright 2024 OnPay.io
 * @license MIT
 *
 * MIT License
 *
 * Copyright (c) 2024 OnPay.io
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in all
 * copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
 * SOFTWARE.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

use OnPay\API\Enum\PaymentMethod;
use OnPay\API\Exception\ApiException;
use OnPay\API\Exception\ConnectionException;
use OnPay\API\Exception\InvalidFormatException;
use OnPay\API\Exception\TokenException;
use OnPay\API\Gateway\SimplePaymentWindowDesign;
use OnPay\API\PaymentWindow;
use OnPay\API\PaymentWindow\PaymentInfo;
use OnPay\API\Transaction\TransactionHistory;
use OnPay\API\Util\Currency as CurrencyUtil;
use OnPay\OnPayAPI;
use PrestaShop\PrestaShop\Core\Payment\PaymentOption;

require_once __DIR__ . '/require.php';
require_once __DIR__ . '/classes/CurrencyHelper.php';
require_once __DIR__ . '/classes/TokenStorage.php';
require_once __DIR__ . '/classes/AuthStateStorage.php';
require_once __DIR__ . '/classes/Release.php';

if (!defined('_PS_VERSION_')) {
    exit;
}

class onpay extends PaymentModule
{
    const ONPAY_PLUGIN_VERSION = '1.0.22';
    const ONPAY_PLATFORM_STRING = 'prestashop17/' . self::ONPAY_PLUGIN_VERSION . '/' . _PS_VERSION_;
    const SETTING_ONPAY_GATEWAY_ID = 'ONPAY_GATEWAY_ID';
    const SETTING_ONPAY_SECRET = 'ONPAY_SECRET';
    const SETTING_ONPAY_EXTRA_PAYMENTS_MOBILEPAY = 'ONPAY_EXTRA_PAYMENTS_MOBILEPAY';
    const SETTING_ONPAY_EXTRA_PAYMENTS_VIABILL = 'ONPAY_EXTRA_PAYMENTS_VIABILL';
    const SETTING_ONPAY_EXTRA_PAYMENTS_ANYDAY = 'ONPAY_EXTRA_PAYMENTS_ANYDAY_SPLIT';
    const SETTING_ONPAY_EXTRA_PAYMENTS_VIPPS = 'ONPAY_EXTRA_PAYMENTS_VIPPS';
    const SETTING_ONPAY_EXTRA_PAYMENTS_SWISH = 'ONPAY_EXTRA_PAYMENTS_SWISH';
    const SETTING_ONPAY_EXTRA_PAYMENTS_CARD = 'ONPAY_EXTRA_PAYMENTS_CARD';
    const SETTING_ONPAY_EXTRA_PAYMENTS_KLARNA = 'ONPAY_EXTRA_PAYMENTS_KLARNA';
    const SETTING_ONPAY_EXTRA_PAYMENTS_PAYPAL = 'ONPAY_EXTRA_PAYMENTS_PAYPAL';
    const SETTING_ONPAY_EXTRA_PAYMENTS_APPLE_PAY = 'ONPAY_EXTRA_PAYMENTS_APPLE_PAY';
    const SETTING_ONPAY_EXTRA_PAYMENTS_GOOGLE_PAY = 'ONPAY_EXTRA_PAYMENTS_GOOGLE_PAY';
    const SETTING_ONPAY_EXTRA_PAYMENTS_DESCRIPTION_POSTFIX = '_DESCRIPTION';
    const SETTING_ONPAY_EXTRA_PAYMENTS_CARD_DESCRIPTION = self::SETTING_ONPAY_EXTRA_PAYMENTS_CARD . self::SETTING_ONPAY_EXTRA_PAYMENTS_DESCRIPTION_POSTFIX;
    const SETTING_ONPAY_EXTRA_PAYMENTS_MOBILEPAY_DESCRIPTION = self::SETTING_ONPAY_EXTRA_PAYMENTS_MOBILEPAY . self::SETTING_ONPAY_EXTRA_PAYMENTS_DESCRIPTION_POSTFIX;
    const SETTING_ONPAY_EXTRA_PAYMENTS_VIABILL_DESCRIPTION = self::SETTING_ONPAY_EXTRA_PAYMENTS_VIABILL . self::SETTING_ONPAY_EXTRA_PAYMENTS_DESCRIPTION_POSTFIX;
    const SETTING_ONPAY_EXTRA_PAYMENTS_ANYDAY_DESCRIPTION = self::SETTING_ONPAY_EXTRA_PAYMENTS_ANYDAY . self::SETTING_ONPAY_EXTRA_PAYMENTS_DESCRIPTION_POSTFIX;
    const SETTING_ONPAY_EXTRA_PAYMENTS_VIPPS_DESCRIPTION = self::SETTING_ONPAY_EXTRA_PAYMENTS_VIPPS . self::SETTING_ONPAY_EXTRA_PAYMENTS_DESCRIPTION_POSTFIX;
    const SETTING_ONPAY_EXTRA_PAYMENTS_SWISH_DESCRIPTION = self::SETTING_ONPAY_EXTRA_PAYMENTS_SWISH . self::SETTING_ONPAY_EXTRA_PAYMENTS_DESCRIPTION_POSTFIX;
    const SETTING_ONPAY_EXTRA_PAYMENTS_KLARNA_DESCRIPTION = self::SETTING_ONPAY_EXTRA_PAYMENTS_KLARNA . self::SETTING_ONPAY_EXTRA_PAYMENTS_DESCRIPTION_POSTFIX;
    const SETTING_ONPAY_EXTRA_PAYMENTS_PAYPAL_DESCRIPTION = self::SETTING_ONPAY_EXTRA_PAYMENTS_PAYPAL . self::SETTING_ONPAY_EXTRA_PAYMENTS_DESCRIPTION_POSTFIX;
    const SETTING_ONPAY_EXTRA_PAYMENTS_APPLE_PAY_DESCRIPTION = self::SETTING_ONPAY_EXTRA_PAYMENTS_APPLE_PAY . self::SETTING_ONPAY_EXTRA_PAYMENTS_DESCRIPTION_POSTFIX;
    const SETTING_ONPAY_EXTRA_PAYMENTS_GOOGLE_PAY_DESCRIPTION = self::SETTING_ONPAY_EXTRA_PAYMENTS_GOOGLE_PAY . self::SETTING_ONPAY_EXTRA_PAYMENTS_DESCRIPTION_POSTFIX;
    const SETTING_ONPAY_PAYMENTWINDOW_DESIGN = 'ONPAY_PAYMENTWINDOW_DESIGN';
    const SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE = 'ONPAY_PAYMENTWINDOW_LANGUAGE';
    const SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE_AUTO = 'ONPAY_PAYMENTWINDOW_LANGUAGE_AUTO';
    const SETTING_ONPAY_TOKEN = 'ONPAY_TOKEN';
    const SETTING_ONPAY_TESTMODE = 'ONPAY_TESTMODE_ENABLED';
    const SETTING_ONPAY_CARDLOGOS = 'ONPAY_CARD_LOGOS';
    const SETTING_ONPAY_HOOK_VERSION = 'ONPAY_HOOK_VERSION';
    const SETTING_ONPAY_ORDERSTATUS_AWAIT = 'ONPAY_OS_AWAIT';
    const SETTING_ONPAY_AUTOCAPTURE = 'SETTING_ONPAY_AUTOCAPTURE';
    const SETTING_ONPAY_AUTOCAPTURE_STATUS = 'SETTING_ONPAY_AUTOCAPTURE_STATUS';
    const SETTING_ONPAY_AUTOCANCEL = 'SETTING_ONPAY_AUTOCANCEL';
    const SETTING_ONPAY_LOCKEDCART_TABLE = 'onpay_locked_cart';
    const SETTING_ONPAY_LOCKEDCART_TABLE_CREATED = 'ONPAY_LOCKEDCART_CREATED';
    const SETTING_ONPAY_RELEASE_INFO = 'ONPAY_RELEASE_INFO';
    const PAYMENT_METHOD_PREFIX = 'OnPay';

    protected $htmlContent = '';

    /**
     * @var OnPayAPI
     */
    protected $client;

    /**
     * @var array
     */
    protected $_postErrors = [];

    /**
     * @var CurrencyHelper
     */
    protected $currencyHelper;

    public function __construct()
    {
        $this->name = 'onpay';
        $this->tab = 'payments_gateways';
        $this->version = '1.0.22';
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->author = 'OnPay.io';
        $this->need_instance = 0;
        $this->controllers = ['payment', 'callback'];
        $this->is_eu_compatible = 1;

        $this->bootstrap = true;
        parent::__construct();

        $this->displayName = $this->l('OnPay');
        $this->description = $this->l('Use OnPay.io for handling payments');
        $this->confirmUninstall = $this->l('Are you sure about uninstalling the OnPay.io module?');
        $this->currencyHelper = new CurrencyHelper();

        $this->registerHooks();
        $this->registerOrderState();
        $this->registerCartLockTable();
    }

    private function registerHooks()
    {
        $hookVersion = 6;
        $currentHookVersion = Configuration::get(self::SETTING_ONPAY_HOOK_VERSION, null, null, null, false);

        if ($currentHookVersion === false || $currentHookVersion >= $hookVersion) {
            return;
        }

        $hooks = [
            1 => [
                'paymentOptions',
            ],
            2 => [
                'actionFrontControllerSetMedia',
            ],
            3 => [
                'displayAdminOrderMainBottom',
                'actionAdminControllerSetMedia',
            ],
            4 => [
                'actionOrderStatusUpdate',
            ],
            5 => [
                'dashboardZoneTwo',
            ],
            6 => [
                'displayBeforeBodyClosingTag',
            ],
        ];

        $positions = [
            'dashboardZoneTwo' => 1,
        ];

        $highestVersion = 0;
        foreach ($hooks as $version => $versionHooks) {
            if ($hookVersion >= $version) {
                foreach ($versionHooks as $hook) {
                    if (!$this->isRegisteredInHook($hook)) {
                        $this->registerHook($hook);
                        // Update position if requested
                        if (array_key_exists($hook, $positions)) {
                            $hookId = Hook::getIdByName($hook);
                            $this->updatePosition($hookId, false, $positions[$hook]);
                        }
                    }
                }
                $highestVersion = $hookVersion;
            }
        }

        Configuration::updateValue(self::SETTING_ONPAY_HOOK_VERSION, $highestVersion);
    }

    private function registerOrderState()
    {
        $awaitingStateName = 'Awaiting OnPay Payment';

        // If configuration key exists no need to register state
        if (Configuration::get(self::SETTING_ONPAY_ORDERSTATUS_AWAIT, null, null, null, 0) !== 0) {
            return;
        }

        // check if order state exist
        $state_exist = false;
        foreach (OrderState::getOrderStates((int) $this->context->language->id) as $state) {
            if (in_array($awaitingStateName, $state)) {
                $state_exist = true;
                break;
            }
        }

        // If the state does not exist, we create it.
        if (!$state_exist) {
            // Create new order state
            $orderState = new OrderState();
            $orderState->color = '#34209E'; // PS color for awaiting
            $orderState->send_email = false;
            $orderState->module_name = $this->name;
            $orderState->name = [];
            $languages = Language::getLanguages(false);
            foreach ($languages as $language) {
                $orderState->name[$language['id_lang']] = $awaitingStateName;
            }
            // Add state
            $orderState->add();
            // Save order state ID for later use
            Configuration::updateValue(self::SETTING_ONPAY_ORDERSTATUS_AWAIT, $orderState->id);
        }
    }

    private function unregisterOrderState()
    {
        if (Configuration::get(self::SETTING_ONPAY_ORDERSTATUS_AWAIT, null, null, null, 0) > 0) {
            $orderState = new OrderState(Configuration::get(self::SETTING_ONPAY_ORDERSTATUS_AWAIT));
            $orderState->delete();
        }
        return true;
    }

    /**
     * Create table used for locked carts
     */
    private function registerCartLockTable()
    {
        if (Configuration::get(self::SETTING_ONPAY_LOCKEDCART_TABLE_CREATED, null, null, null, false)) {
            return;
        }
        $tableName = _DB_PREFIX_ . self::SETTING_ONPAY_LOCKEDCART_TABLE;
        $db = Db::getInstance();
        $db->execute('CREATE TABLE `' . $tableName . '` (`id_cart` INT(10) UNSIGNED NOT NULL)') !== false;
        Configuration::updateValue(self::SETTING_ONPAY_LOCKEDCART_TABLE_CREATED, true);
    }

    /**
     * Drop table used for locked carts
     */
    private function dropCartLockTable()
    {
        $tableName = _DB_PREFIX_ . self::SETTING_ONPAY_LOCKEDCART_TABLE;
        $db = Db::getInstance();
        return $db->execute('DROP TABLE `' . $tableName . '`') !== false;
    }

    public function install()
    {
        if (
            !parent::install()
            || !Configuration::updateValue($this::SETTING_ONPAY_HOOK_VERSION, 0)
            || !Configuration::updateValue(self::SETTING_ONPAY_CARDLOGOS, json_encode(['mastercard', 'visa'])) // Set default values for card logos
        ) {
            return false;
        }
        return true;
    }

    public function uninstall()
    {
        if (
            parent::uninstall() == false
            || !$this->unregisterOrderState()
            || !$this->dropCartLockTable()
            || !Configuration::deleteByName($this::SETTING_ONPAY_GATEWAY_ID)
            || !Configuration::deleteByName($this::SETTING_ONPAY_SECRET)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_MOBILEPAY)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_VIABILL)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_ANYDAY)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_VIPPS)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_SWISH)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_CARD)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_KLARNA)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_PAYPAL)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_APPLE_PAY)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_GOOGLE_PAY)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_CARD_DESCRIPTION)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_MOBILEPAY_DESCRIPTION)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_VIABILL_DESCRIPTION)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_ANYDAY_DESCRIPTION)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_VIPPS_DESCRIPTION)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_SWISH_DESCRIPTION)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_KLARNA_DESCRIPTION)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_PAYPAL_DESCRIPTION)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_APPLE_PAY_DESCRIPTION)
            || !Configuration::deleteByName($this::SETTING_ONPAY_EXTRA_PAYMENTS_GOOGLE_PAY_DESCRIPTION)
            || !Configuration::deleteByName($this::SETTING_ONPAY_PAYMENTWINDOW_DESIGN)
            || !Configuration::deleteByName($this::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE)
            || !Configuration::deleteByName($this::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE_AUTO)
            || !Configuration::deleteByName($this::SETTING_ONPAY_TOKEN)
            || !Configuration::deleteByName(AuthStateStorage::STATE_KEY)
            || !Configuration::deleteByName(AuthStateStorage::VERIFIER_KEY)
            || !Configuration::deleteByName($this::SETTING_ONPAY_TESTMODE)
            || !Configuration::deleteByName($this::SETTING_ONPAY_CARDLOGOS)
            || !Configuration::deleteByName($this::SETTING_ONPAY_HOOK_VERSION)
            || !Configuration::deleteByName($this::SETTING_ONPAY_ORDERSTATUS_AWAIT)
            || !Configuration::deleteByName($this::SETTING_ONPAY_AUTOCAPTURE)
            || !Configuration::deleteByName($this::SETTING_ONPAY_AUTOCAPTURE_STATUS)
            || !Configuration::deleteByName($this::SETTING_ONPAY_AUTOCANCEL)
            || !Configuration::deleteByName($this::SETTING_ONPAY_LOCKEDCART_TABLE_CREATED)
        ) {
            return false;
        }
        return true;
    }

    /**
     * Administration page
     */
    public function getContent()
    {
        $this->htmlContent .= $this->renderReleaseInfo();

        if ('true' === Tools::getValue('detach')) {
            $params = [];
            // Add security token ,if PS version is less than 9
            if (version_compare(_PS_VERSION_, '9.0.0', '<')) {
                $params['token'] = Tools::getAdminTokenLite('AdminModules');
            }
            $params['controller'] = 'AdminModules';
            $params['configure'] = 'onpay';
            $params['tab_module'] = 'payments_gateways';
            $params['module_name'] = 'onpay';
            $url = $this->generateUrl($params);
            Configuration::deleteByName(self::SETTING_ONPAY_TOKEN);
            return Tools::redirect($url);
        }

        $onpayApi = $this->getOnpayClient(true);
        if (false !== Tools::getValue('code') || 'true' === Tools::getValue('refresh')) {
            $code = Tools::getValue('code');
            if (!$onpayApi->isAuthorized() && is_string($code) && '' !== $code) {
                $state = Tools::getValue('state');
                try {
                    $onpayApi->finishAuthorize($code, is_string($state) && '' !== $state ? $state : null);
                } catch (TokenException|ConnectionException $exception) {
                    PrestaShopLogger::addLog('OnPay: Exception during OAuth callback: ' . $exception->getMessage(), 3, $exception->getCode(), 'Module', null, true);
                    $this->htmlContent .= $this->displayError($this->l('Could not connect your OnPay account. Please try again.'));
                }
            }
            if ($onpayApi->isAuthorized()) {
                Configuration::updateValue(self::SETTING_ONPAY_GATEWAY_ID, $onpayApi->gateway()->getInformation()->gatewayId);
                Configuration::updateValue(self::SETTING_ONPAY_SECRET, $onpayApi->gateway()->getPaymentWindowIntegrationSettings()->secret);
            }
        }

        if (Tools::isSubmit('btnSubmit')) {
            if (!count($this->_postErrors)) {
                $this->_postProcess();
            } else {
                foreach ($this->_postErrors as $err) {
                    $this->htmlContent .= $this->displayError($err);
                }
            }
        }

        $error = null;
        try {
            $this->htmlContent .= $this->renderAdministrationForm();
        } catch (ApiException $exception) {
            // If we hit an ApiException, something bad happened with our token and we'll delete the token and show the auth-page again.
            Configuration::deleteByName(self::SETTING_ONPAY_TOKEN);
            $error = $this->displayError($this->l('Token from OnPay is either revoked from the OnPay gateway or is expired'));
        }

        $this->smarty->assign([
            'form' => $this->htmlContent,
            'isAuthorized' => $onpayApi->isAuthorized(),
            'authorizationUrl' => $onpayApi->authorize(),
            'error' => $error,
        ]);

        return $this->display(__FILE__, 'views/templates/admin/settings.tpl');
    }

    // Hooks

    /**
     * Hooks custom CSS to header in backoffice
     */
    public function hookActionAdminControllerSetMedia()
    {
        $this->context->controller->addCSS($this->_path . '/views/css/back.css');
        $this->context->controller->addJS($this->_path . '/views/js/back.js');
    }

    /**
     * Hooks CSS to header in frontend
     */
    public function hookActionFrontControllerSetMedia()
    {
        $this->context->controller->registerStylesheet($this->name . '-front_css', $this->_path . 'views/css/front.css');

        // If either Apple Pay or Google Pay is enabled, register frontend script for managing these.
        if ($this->showGAPay()) {
            $this->context->controller->registerJavascript($this->name . '-script_jssdk', 'https://onpay.io/sdk/v1.js', ['server' => 'remote']);
            $this->context->controller->registerJavascript($this->name . '-script', $this->_path . 'views/js/apple_google_pay.js');
        }
    }

    /**
     * Hooks JS and variables
     */
    public function hookDisplayBeforeBodyClosingTag()
    {
        // If either Apple Pay or Google Pay is enabled, register frontend script for managing these.
        if ($this->showGAPay()) {
            $appleId = null;
            $googleId = null;
            $optionFinder = new PaymentOptionsFinder();
            $options = $optionFinder->present();

            if (array_key_exists('onpay', $options)) {
                foreach ($options['onpay'] as $option) {
                    if (array_key_exists('module_name', $option) && array_key_exists('id', $option)) {
                        if ($option['module_name'] === $this->name . '_applepay') {
                            $appleId = $option['id'];
                        }
                        if ($option['module_name'] === $this->name . '_googlepay') {
                            $googleId = $option['id'];
                        }
                    }
                }
            }

            if (null !== $appleId || null !== $googleId) {
                $this->smarty->assign([
                    'apple_id' => $appleId,
                    'google_id' => $googleId,
                ]);
                return $this->display(__FILE__, 'views/templates/front/ga_pay.tpl');
            }
        }
        return '';
    }

    private function showGAPay()
    {
        if (
            $this->context->controller->getPageName() === 'checkout'
            && (
                Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_APPLE_PAY) === '1'
                || Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_GOOGLE_PAY) === '1'
            )
        ) {
            return true;
        }
        return false;
    }

    /**
     * Generates the view when placing an order and card payment, viabill and mobilepay is shown as an option
     * @param array $params
     * @return mixed
     */
    public function hookPaymentOptions(array $params)
    {
        if (self::hasWindowSecret() && $this->getOnpayClient()->isAuthorized()) {
            $order = $params['cart'];
            $currency = new Currency($order->id_currency);
            $currencyUtil = new CurrencyUtil($currency->iso_code);

            if (null === $this->currencyHelper->fromNumeric($currency->iso_code_num)) {
                // If we can't determine the currency, we wont show the payment method at all.
                return;
            }

            if (Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_CARD) && $currencyUtil->isPaymentMethodAvailable(PaymentMethod::CARD)) {
                $cardLogos = [];
                foreach (json_decode(Configuration::get(self::SETTING_ONPAY_CARDLOGOS), true) as $cardLogo) {
                    $cardLogos[] = Media::getMediaPath(_PS_MODULE_DIR_ . $this->name . '/views/img/' . $cardLogo . '.svg');
                }
                if (count($cardLogos) === 0) {
                    $cardLogos[] = Media::getMediaPath(_PS_MODULE_DIR_ . $this->name . '/views/img/generic.svg');
                }

                $cardOption = new PaymentOption();
                $cardOption->setModuleName($this->name)
                    ->setCallToActionText($this->l('Pay with credit card'))
                    ->setForm($this->renderPaymentWindowForm($this->getPaymentWindow($order, PaymentMethod::CARD, $currency)))
                    ->setAdditionalInformation($this->renderMethodLogos($cardLogos, self::SETTING_ONPAY_EXTRA_PAYMENTS_CARD));
                $payment_options[] = $cardOption;
            }

            // Not available in testmode
            if (Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_APPLE_PAY) && !Configuration::get(self::SETTING_ONPAY_TESTMODE) && $currencyUtil->isPaymentMethodAvailable(PaymentMethod::APPLE_PAY)) {
                $apOption = new PaymentOption();
                $apOption->setModuleName($this->name . '_applepay')
                    ->setCallToActionText($this->l('Pay using Apple Pay'))
                    ->setForm($this->renderPaymentWindowForm($this->getPaymentWindow($order, PaymentMethod::APPLE_PAY, $currency)))
                    ->setAdditionalInformation($this->renderMethodLogos([
                        $cardLogos[] = Media::getMediaPath(_PS_MODULE_DIR_ . $this->name . '/views/img/apple-pay.svg'),
                    ], self::SETTING_ONPAY_EXTRA_PAYMENTS_APPLE_PAY));
                $payment_options[] = $apOption;
            }

            // Not available in testmode
            if (Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_GOOGLE_PAY) && !Configuration::get(self::SETTING_ONPAY_TESTMODE) && $currencyUtil->isPaymentMethodAvailable(PaymentMethod::GOOGLE_PAY)) {
                $gpOption = new PaymentOption();
                $gpOption->setModuleName($this->name . '_googlepay')
                    ->setCallToActionText($this->l('Pay using Google Pay'))
                    ->setForm($this->renderPaymentWindowForm($this->getPaymentWindow($order, PaymentMethod::GOOGLE_PAY, $currency)))
                    ->setAdditionalInformation($this->renderMethodLogos([
                        $cardLogos[] = Media::getMediaPath(_PS_MODULE_DIR_ . $this->name . '/views/img/google-pay.svg'),
                    ], self::SETTING_ONPAY_EXTRA_PAYMENTS_GOOGLE_PAY));
                $payment_options[] = $gpOption;
            }

            if (Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_VIABILL) && $currencyUtil->isPaymentMethodAvailable(PaymentMethod::VIABILL)) {
                $vbOption = new PaymentOption();
                $vbOption->setModuleName($this->name)
                    ->setCallToActionText($this->l('Pay through ViaBill'))
                    ->setForm($this->renderPaymentWindowForm($this->getPaymentWindow($order, PaymentMethod::VIABILL, $currency)))
                    ->setAdditionalInformation($this->renderMethodLogos([
                        $cardLogos[] = Media::getMediaPath(_PS_MODULE_DIR_ . $this->name . '/views/img/viabill.svg'),
                    ], self::SETTING_ONPAY_EXTRA_PAYMENTS_VIABILL));
                $payment_options[] = $vbOption;
            }

            if (Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_ANYDAY) && $currencyUtil->isPaymentMethodAvailable(PaymentMethod::ANYDAY)) {
                $asOption = new PaymentOption();
                $asOption->setModuleName($this->name)
                    ->setCallToActionText($this->l('Pay through Anyday'))
                    ->setForm($this->renderPaymentWindowForm($this->getPaymentWindow($order, PaymentMethod::ANYDAY, $currency)))
                    ->setAdditionalInformation($this->renderMethodLogos([
                        $cardLogos[] = Media::getMediaPath(_PS_MODULE_DIR_ . $this->name . '/views/img/anyday.svg'),
                    ], self::SETTING_ONPAY_EXTRA_PAYMENTS_ANYDAY));
                $payment_options[] = $asOption;
            }

            if (Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_VIPPS) && $currencyUtil->isPaymentMethodAvailable(PaymentMethod::VIPPS)) {
                $vipOption = new PaymentOption();
                $vipOption->setModuleName($this->name)
                    ->setCallToActionText($this->l('Pay through Vipps'))
                    ->setForm($this->renderPaymentWindowForm($this->getPaymentWindow($order, PaymentMethod::VIPPS, $currency)))
                    ->setAdditionalInformation($this->renderMethodLogos([
                        $cardLogos[] = Media::getMediaPath(_PS_MODULE_DIR_ . $this->name . '/views/img/vipps.svg'),
                    ], self::SETTING_ONPAY_EXTRA_PAYMENTS_VIPPS));
                $payment_options[] = $vipOption;
            }

            if (Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_SWISH) && $currencyUtil->isPaymentMethodAvailable(PaymentMethod::SWISH)) {
                $swiOption = new PaymentOption();
                $swiOption->setModuleName($this->name)
                    ->setCallToActionText($this->l('Pay through Swish'))
                    ->setForm($this->renderPaymentWindowForm($this->getPaymentWindow($order, PaymentMethod::SWISH, $currency)))
                    ->setAdditionalInformation($this->renderMethodLogos([
                        $cardLogos[] = Media::getMediaPath(_PS_MODULE_DIR_ . $this->name . '/views/img/swish.svg'),
                    ], self::SETTING_ONPAY_EXTRA_PAYMENTS_SWISH));
                $payment_options[] = $swiOption;
            }

            if (Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_MOBILEPAY) && $currencyUtil->isPaymentMethodAvailable(PaymentMethod::MOBILEPAY)) {
                $mpoOption = new PaymentOption();
                $mpoOption->setModuleName($this->name)
                    ->setCallToActionText($this->l('Pay through MobilePay'))
                    ->setForm($this->renderPaymentWindowForm($this->getPaymentWindow($order, PaymentMethod::MOBILEPAY, $currency)))
                    ->setAdditionalInformation($this->renderMethodLogos([
                        $cardLogos[] = Media::getMediaPath(_PS_MODULE_DIR_ . $this->name . '/views/img/mobilepay.svg'),
                    ], self::SETTING_ONPAY_EXTRA_PAYMENTS_MOBILEPAY));
                $payment_options[] = $mpoOption;
            }

            if (Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_KLARNA) && $currencyUtil->isPaymentMethodAvailable(PaymentMethod::KLARNA)) {
                $swiOption = new PaymentOption();
                $swiOption->setModuleName($this->name)
                    ->setCallToActionText($this->l('Pay through Klarna'))
                    ->setForm($this->renderPaymentWindowForm($this->getPaymentWindow($order, PaymentMethod::KLARNA, $currency)))
                    ->setAdditionalInformation($this->renderMethodLogos([
                        $cardLogos[] = Media::getMediaPath(_PS_MODULE_DIR_ . $this->name . '/views/img/klarna.svg'),
                    ], self::SETTING_ONPAY_EXTRA_PAYMENTS_KLARNA));
                $payment_options[] = $swiOption;
            }

            if (Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_PAYPAL) && $currencyUtil->isPaymentMethodAvailable(PaymentMethod::PAYPAL)) {
                $swiOption = new PaymentOption();
                $swiOption->setModuleName($this->name)
                    ->setCallToActionText($this->l('Pay through PayPal'))
                    ->setForm($this->renderPaymentWindowForm($this->getPaymentWindow($order, PaymentMethod::PAYPAL, $currency)))
                    ->setAdditionalInformation($this->renderMethodLogos([
                        $cardLogos[] = Media::getMediaPath(_PS_MODULE_DIR_ . $this->name . '/views/img/paypal.svg'),
                    ], self::SETTING_ONPAY_EXTRA_PAYMENTS_PAYPAL));
                $payment_options[] = $swiOption;
            }

            return $payment_options;
        }
    }

    public function hookDisplayAdminOrderMainBottom($params)
    {
        return $this->handleAdminOrderHook('views/templates/admin/order_details.tpl', $params);
    }

    /**
     * @param $params
     * @return mixed
     */
    public function hookActionOrderStatusUpdate($params)
    {
        $newStatus = $params['newOrderStatus'];
        $order = new Order($params['id_order']);

        // Check if auto capture is enabled, and that new status is the correct status.
        if (Configuration::get(self::SETTING_ONPAY_AUTOCAPTURE) && (int) Configuration::get(self::SETTING_ONPAY_AUTOCAPTURE_STATUS) === $newStatus->id) {
            $payments = $order->getOrderPayments();
            $onPayAPI = $this->getOnpayClient();

            if (!$onPayAPI->isAuthorized()) {
                return;
            }

            // Loop over payments on order
            foreach ($payments as $payment) {
                // Check if order payment method is OnPay
                if (strpos($payment->payment_method, self::PAYMENT_METHOD_PREFIX) === 0 && null !== $payment->transaction_id && '' !== $payment->transaction_id) {
                    $transaction = $onPayAPI->transaction()->getTransaction($payment->transaction_id);
                    // If transaction has status active, and charged amount is less than the full amount, we'll capture the remaining amount on transaction
                    if ($transaction->status === 'active' && $transaction->charged < $transaction->amount) {
                        try {
                            $onPayAPI->transaction()->captureTransaction($payment->transaction_id);
                        } catch (ApiException $exception) {
                            // No need to do anything here
                        }
                    }
                }
            }
        }

        // Check if auto cancel is enabled, and that new status is PrestaShop's built-in Canceled status.
        if (Configuration::get(self::SETTING_ONPAY_AUTOCANCEL) && (int) $newStatus->id === (int) Configuration::get('PS_OS_CANCELED')) {
            $payments = $order->getOrderPayments();
            $onPayAPI = $this->getOnpayClient();

            if (!$onPayAPI->isAuthorized()) {
                return;
            }

            // Loop over payments on order
            foreach ($payments as $payment) {
                // Check if order payment method is OnPay
                if (strpos($payment->payment_method, self::PAYMENT_METHOD_PREFIX) === 0 && null !== $payment->transaction_id && '' !== $payment->transaction_id) {
                    $transaction = $onPayAPI->transaction()->getTransaction($payment->transaction_id);
                    // Only attempt to cancel transactions that are still active
                    if ($transaction->status === 'active') {
                        try {
                            $onPayAPI->transaction()->cancelTransaction($payment->transaction_id);
                        } catch (ApiException $exception) {
                            // No need to do anything here
                        }
                    }
                }
            }
        }
    }

    private function handleAdminOrderHook($template, $params)
    {
        $order = new Order($params['id_order']);
        $payments = $order->getOrderPayments();

        $onPayAPI = $this->getOnpayClient();

        if (!$onPayAPI->isAuthorized()) {
            return;
        }

        if (Tools::isSubmit('onpayCapture')) {
            foreach ($payments as $payment) {
                try {
                    $onPayAPI->transaction()->captureTransaction($payment->transaction_id);
                    $this->context->controller->confirmations[] = $this->l('Captured transaction');
                } catch (ApiException $exception) {
                    $this->context->controller->errors[] = Tools::displayError($this->l('Could not capture payment'));
                }
            }
        }

        if (Tools::isSubmit('onpayCancel')) {
            foreach ($payments as $payment) {
                try {
                    $onPayAPI->transaction()->cancelTransaction($payment->transaction_id);
                    $this->context->controller->confirmations[] = $this->l('Cancelled transaction');
                } catch (ApiException $exception) {
                    $this->context->controller->errors[] = Tools::displayError($this->l('Could not cancel transaction'));
                }
            }
        }

        if (Tools::isSubmit('refund_value')) {
            foreach ($payments as $payment) {
                try {
                    $value = Tools::getValue('refund_value');
                    $currency = Tools::getValue('refund_currency');
                    $value = str_replace('.', ',', $value);
                    $amount = $this->currencyHelper->majorToMinor($value, $currency, ',');
                    $onPayAPI->transaction()->refundTransaction($payment->transaction_id, $amount);
                    $this->context->controller->confirmations[] = $this->l('Refunded transaction');
                } catch (ApiException $exception) {
                    $this->context->controller->errors[] = Tools::displayError($this->l('Could not refund transaction'));
                }
            }
        }

        if (Tools::isSubmit('onpayCapture_value')) {
            foreach ($payments as $payment) {
                try {
                    $value = Tools::getValue('onpayCapture_value');
                    $currency = Tools::getValue('onpayCapture_currency');
                    $value = str_replace('.', ',', $value);
                    $amount = $this->currencyHelper->majorToMinor($value, $currency, ',');
                    $onPayAPI->transaction()->captureTransaction($payment->transaction_id, $amount);
                    $this->context->controller->confirmations[] = $this->l('Captured transaction');
                } catch (ApiException $exception) {
                    $this->context->controller->errors[] = Tools::displayError($this->l('Could not capture transaction'));
                }
            }
        }

        $details = [];

        try {
            foreach ($payments as $payment) {
                if (strpos($payment->payment_method, self::PAYMENT_METHOD_PREFIX) === 0 && null !== $payment->transaction_id && '' !== $payment->transaction_id) {
                    $onpayInfo = $onPayAPI->transaction()->getTransaction($payment->transaction_id);
                    $amount = $this->currencyHelper->minorToMajor($onpayInfo->amount, $onpayInfo->currencyCode, ',');
                    $chargable = $onpayInfo->amount - $onpayInfo->charged;
                    $chargable = $this->currencyHelper->minorToMajor($chargable, $onpayInfo->currencyCode, ',');
                    $refunded = $this->currencyHelper->minorToMajor($onpayInfo->refunded, $onpayInfo->currencyCode, ',');
                    $charged = $this->currencyHelper->minorToMajor($onpayInfo->charged, $onpayInfo->currencyCode, ',');
                    $currency = $this->currencyHelper->fromNumeric($onpayInfo->currencyCode);

                    $currencyCode = $onpayInfo->currencyCode;

                    // TransactionHistory::$amount is typed int, so formatted amounts are put on copies of the history entries.
                    $history = array_map(function (TransactionHistory $history) use ($currencyCode) {
                        $entry = (object) get_object_vars($history);
                        $entry->amount = $this->currencyHelper->minorToMajor($history->amount, $currencyCode, ',');
                        return $entry;
                    }, $onpayInfo->history);

                    $refundable = $onpayInfo->charged - $onpayInfo->refunded;
                    $refundable = $this->currencyHelper->minorToMajor($refundable, $onpayInfo->currencyCode, ',');
                    $details[] = [
                        'details' => ['amount' => $amount, 'chargeable' => $chargable, 'refunded' => $refunded, 'charged' => $charged, 'refundable' => $refundable, 'currency' => $currency],
                        'payment' => $payment,
                        'onpay' => $onpayInfo,
                        'history' => $history,
                    ];
                }
            }
        } catch (ApiException $exception) {
            // If there was problems, we'll show the same as someone with an unauthed acc
            $this->smarty->assign([
                'paymentdetails' => $details,
                'url' => '',
                'isAuthorized' => false,
                'this_path' => $this->_path,
            ]);
            return $this->display(__FILE__, $template);
        }

        $url = $_SERVER['REQUEST_URI'];
        $this->smarty->assign([
            'paymentdetails' => $details,
            'url' => $url,
            'isAuthorized' => $this->getOnpayClient()->isAuthorized(),
            'this_path' => $this->_path,
        ]);
        return $this->display(__FILE__, $template);
    }

    public function hookDashboardZoneTwo()
    {
        return $this->renderReleaseInfo();
    }

    /**
     * Utilities
     */

    /**
     * Whether a window secret is stored, i.e. the store is connected to OnPay.
     *
     * @return bool
     */
    public static function hasWindowSecret()
    {
        return '' !== (string) Configuration::get(self::SETTING_ONPAY_SECRET);
    }

    /**
     * Returns an instantiated OnPay API client
     *
     * @return OnPayAPI
     */
    private function getOnpayClient($prepareRedirectUri = false)
    {
        $tokenStorage = new TokenStorage();
        $authStateStorage = new AuthStateStorage();

        $params = [];
        // AdminToken cannot be generated on payment pages
        if ($prepareRedirectUri) {
            // Add security token ,if PS version is less than 9
            if (version_compare(_PS_VERSION_, '9.0.0', '<')) {
                $params['token'] = Tools::getAdminTokenLite('AdminModules');
            }
            $params['controller'] = 'AdminModules';
            $params['configure'] = 'onpay';
            $params['tab_module'] = 'payments_gateways';
            $params['module_name'] = 'onpay';
        }

        $url = $this->generateUrl($params);
        $onPayAPI = new OnPayAPI(
            $tokenStorage,
            [
                'client_id' => 'Onpay Prestashop',
                'redirect_uri' => $url,
                'platform' => self::ONPAY_PLATFORM_STRING,
            ],
            $authStateStorage
        );
        return $onPayAPI;
    }

    /**
     * Generates payment window object for use on the payment page
     * @param $order
     * @param $payment
     * @param $currency
     * @return PaymentWindow
     */
    private function getPaymentWindow($order, $payment, $currency)
    {
        // We'll need to find out details about the currency, and format the order total amount accordingly
        $isoCurrency = $this->currencyHelper->fromNumeric($currency->iso_code_num);
        $orderTotal = number_format($order->getOrderTotal(), $isoCurrency->exp, '', '');

        $paymentWindow = new PaymentWindow();
        $paymentWindow->setGatewayId((string) Configuration::get(self::SETTING_ONPAY_GATEWAY_ID));
        $paymentWindow->setSecret((string) Configuration::get(self::SETTING_ONPAY_SECRET));
        $paymentWindow->setCurrency($isoCurrency->alpha3);
        $paymentWindow->setAmount($orderTotal);
        // Reference must be unique (eg. invoice number)
        $paymentWindow->setReference((string) $order->id);
        $paymentWindow->setAcceptUrl($this->context->link->getModuleLink('onpay', 'payment', ['accept' => 1], Configuration::get('PS_SSL_ENABLED')));
        $paymentWindow->setDeclineUrl($this->context->link->getModuleLink('onpay', 'payment', [], Configuration::get('PS_SSL_ENABLED')));
        $paymentWindow->setType('payment');
        $paymentWindow->setCallbackUrl($this->context->link->getModuleLink('onpay', 'callback', [], Configuration::get('PS_SSL_ENABLED'), null));
        $paymentWindow->setWebsite(Tools::getHttpHost(true) . __PS_BASE_URI__);
        $paymentWindow->setPlatform('prestashop17', $this->version, _PS_VERSION_);

        if (Configuration::get(self::SETTING_ONPAY_PAYMENTWINDOW_DESIGN)) {
            $paymentWindow->setDesign(Configuration::get(self::SETTING_ONPAY_PAYMENTWINDOW_DESIGN));
        }

        if (Configuration::get(self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE_AUTO)) {
            $paymentWindow->setLanguage($this->getPaymentWindowLanguageByPSLanguage($this->context->language->iso_code));
        } elseif (Configuration::get(self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE)) {
            $paymentWindow->setLanguage(Configuration::get(self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE));
        }

        // Set payment method
        $paymentWindow->setMethod($payment);

        // Add additional info
        $customer = new Customer($order->id_customer);

        $invoice_address = new Address($order->id_address_invoice);
        $invoice_country = new Country($invoice_address->id_country);
        $invoice_state = new State($invoice_address->id_state);

        $delivery_address = new Address($order->id_address_invoice);
        $delivery_country = new Country($delivery_address->id_country);
        $delivery_state = new State($delivery_address->id_state);

        $paymentInfo = new PaymentInfo();

        $this->setPaymentInfoParameter($paymentInfo, 'AccountId', $customer->id);

        $dateCreated = strtotime($customer->date_add);
        if ($dateCreated) {
            $this->setPaymentInfoParameter($paymentInfo, 'AccountDateCreated', date('Y-m-d', $dateCreated));
        }

        $dateChange = strtotime($customer->date_upd);
        if ($dateChange) {
            $this->setPaymentInfoParameter($paymentInfo, 'AccountDateChange', date('Y-m-d', $dateChange));
        }

        $datePwChange = strtotime($customer->last_passwd_gen);
        if ($datePwChange) {
            $this->setPaymentInfoParameter($paymentInfo, 'AccountDatePasswordChange', date('Y-m-d', $datePwChange));
        }

        $dateShipFirst = strtotime($delivery_address->date_add);
        if ($dateShipFirst) {
            $this->setPaymentInfoParameter($paymentInfo, 'AccountShippingFirstUseDate', date('Y-m-d', $dateShipFirst));
        }

        if ($invoice_address->id === $delivery_address->id) {
            $this->setPaymentInfoParameter($paymentInfo, 'AccountShippingIdenticalName', 'Y');
            $this->setPaymentInfoParameter($paymentInfo, 'AddressIdenticalShipping', 'Y');
        }

        $this->setPaymentInfoParameter($paymentInfo, 'BillingAddressCity', $invoice_address->city);
        $this->setPaymentInfoParameter($paymentInfo, 'BillingAddressCountry', $invoice_country->iso_code);
        $this->setPaymentInfoParameter($paymentInfo, 'BillingAddressLine1', $invoice_address->address1);
        $this->setPaymentInfoParameter($paymentInfo, 'BillingAddressLine2', $invoice_address->address2);
        $this->setPaymentInfoParameter($paymentInfo, 'BillingAddressPostalCode', $invoice_address->postcode);
        $this->setPaymentInfoParameter($paymentInfo, 'BillingAddressState', $invoice_state->iso_code);

        $this->setPaymentInfoParameter($paymentInfo, 'ShippingAddressCity', $delivery_address->city);
        $this->setPaymentInfoParameter($paymentInfo, 'ShippingAddressCountry', $delivery_country->iso_code);
        $this->setPaymentInfoParameter($paymentInfo, 'ShippingAddressLine1', $delivery_address->address1);
        $this->setPaymentInfoParameter($paymentInfo, 'ShippingAddressLine2', $delivery_address->address2);
        $this->setPaymentInfoParameter($paymentInfo, 'ShippingAddressPostalCode', $delivery_address->postcode);
        $this->setPaymentInfoParameter($paymentInfo, 'ShippingAddressState', $delivery_state->iso_code);

        $this->setPaymentInfoParameter($paymentInfo, 'Name', $customer->firstname . ' ' . $customer->lastname);
        $this->setPaymentInfoParameter($paymentInfo, 'Email', $customer->email);
        $this->setPaymentInfoParameter($paymentInfo, 'PhoneHome', [null, $invoice_address->phone]);
        $this->setPaymentInfoParameter($paymentInfo, 'PhoneMobile', [null, $invoice_address->phone_mobile]);
        $this->setPaymentInfoParameter($paymentInfo, 'DeliveryEmail', $customer->email);

        $paymentWindow->setInfo($paymentInfo);

        // Enable testmode
        $paymentWindow->setTestModeEnabled((bool) Configuration::get(self::SETTING_ONPAY_TESTMODE));

        return $paymentWindow;
    }

    /**
     * Method used for setting a payment info parameter. The value is attempted set, if this fails we'll ignore the value and do nothing.
     * $value can be a single value or an array of values passed on as arguments.
     * Validation of value happens directly in the SDK.
     *
     * @param $paymentInfo
     * @param $parameter
     * @param $value
     */
    private function setPaymentInfoParameter($paymentInfo, $parameter, $value)
    {
        if ($paymentInfo instanceof PaymentInfo) {
            $method = 'set' . $parameter;
            if (method_exists($paymentInfo, $method)) {
                // The SDK validates values with preg_match under strict types, so scalars must be passed as strings.
                $value = is_array($value) ? array_map([$this, 'toNullableString'], $value) : $this->toNullableString($value);
                try {
                    if (is_array($value)) {
                        call_user_func_array([$paymentInfo, $method], $value);
                    } else {
                        call_user_func([$paymentInfo, $method], $value);
                    }
                } catch (InvalidFormatException $e) {
                    // No need to do anything. If the value fails, we'll simply ignore the value.
                }
            }
        }
    }

    /**
     * @param mixed $value
     * @return string|null
     */
    private function toNullableString($value)
    {
        return is_scalar($value) ? (string) $value : null;
    }

    private function renderPaymentWindowForm(PaymentWindow $paymentWindow)
    {
        $this->smarty->assign([
            'form_action' => $paymentWindow->getActionUrl(),
            'form_fields' => $paymentWindow->getFormFields(),
        ]);
        return $this->display(__FILE__, 'views/templates/front/payment.tpl');
    }

    /**
     * Renders the additional information shown under a payment option on the
     * checkout: an optional merchant-defined description followed by the
     * method/card logos.
     *
     * @param array $logos
     * @param string|null $methodEnableKey
     * @return string
     */
    private function renderMethodLogos($logos = [], $methodEnableKey = null)
    {
        $description = $methodEnableKey !== null ? $this->getMethodDescription($methodEnableKey) : '';
        $this->smarty->assign([
            'description' => $description,
            'logos' => $logos,
        ]);
        return $this->display(__FILE__, 'views/templates/front/logos.tpl');
    }

    /**
     * Returns the configured per-method description override, or an empty string.
     *
     * @param string $methodEnableKey Enable-setting constant for the method
     * @return string
     */
    private function getMethodDescription($methodEnableKey)
    {
        $map = $this->getMethodDescriptionMap();
        if (!isset($map[$methodEnableKey])) {
            return '';
        }
        $value = Configuration::get($map[$methodEnableKey]['key']);
        return is_string($value) ? $value : '';
    }

    /**
     * Map of method enable-setting => [label, description-setting key].
     * Single source of truth for the per-method description feature.
     *
     * @return array
     */
    private function getMethodDescriptionMap()
    {
        return [
            self::SETTING_ONPAY_EXTRA_PAYMENTS_CARD => [
                'method_label' => $this->l('Card'),
                'label' => $this->l('Card description'),
                'key' => self::SETTING_ONPAY_EXTRA_PAYMENTS_CARD_DESCRIPTION,
            ],
            self::SETTING_ONPAY_EXTRA_PAYMENTS_MOBILEPAY => [
                'method_label' => $this->l('MobilePay'),
                'label' => $this->l('MobilePay description'),
                'key' => self::SETTING_ONPAY_EXTRA_PAYMENTS_MOBILEPAY_DESCRIPTION,
            ],
            self::SETTING_ONPAY_EXTRA_PAYMENTS_VIPPS => [
                'method_label' => $this->l('Vipps'),
                'label' => $this->l('Vipps description'),
                'key' => self::SETTING_ONPAY_EXTRA_PAYMENTS_VIPPS_DESCRIPTION,
            ],
            self::SETTING_ONPAY_EXTRA_PAYMENTS_SWISH => [
                'method_label' => $this->l('Swish'),
                'label' => $this->l('Swish description'),
                'key' => self::SETTING_ONPAY_EXTRA_PAYMENTS_SWISH_DESCRIPTION,
            ],
            self::SETTING_ONPAY_EXTRA_PAYMENTS_VIABILL => [
                'method_label' => $this->l('ViaBill'),
                'label' => $this->l('ViaBill description'),
                'key' => self::SETTING_ONPAY_EXTRA_PAYMENTS_VIABILL_DESCRIPTION,
            ],
            self::SETTING_ONPAY_EXTRA_PAYMENTS_ANYDAY => [
                'method_label' => $this->l('Anyday'),
                'label' => $this->l('Anyday description'),
                'key' => self::SETTING_ONPAY_EXTRA_PAYMENTS_ANYDAY_DESCRIPTION,
            ],
            self::SETTING_ONPAY_EXTRA_PAYMENTS_KLARNA => [
                'method_label' => $this->l('Klarna'),
                'label' => $this->l('Klarna description'),
                'key' => self::SETTING_ONPAY_EXTRA_PAYMENTS_KLARNA_DESCRIPTION,
            ],
            self::SETTING_ONPAY_EXTRA_PAYMENTS_PAYPAL => [
                'method_label' => $this->l('PayPal'),
                'label' => $this->l('PayPal description'),
                'key' => self::SETTING_ONPAY_EXTRA_PAYMENTS_PAYPAL_DESCRIPTION,
            ],
            self::SETTING_ONPAY_EXTRA_PAYMENTS_APPLE_PAY => [
                'method_label' => $this->l('Apple Pay'),
                'label' => $this->l('Apple Pay description'),
                'key' => self::SETTING_ONPAY_EXTRA_PAYMENTS_APPLE_PAY_DESCRIPTION,
            ],
            self::SETTING_ONPAY_EXTRA_PAYMENTS_GOOGLE_PAY => [
                'method_label' => $this->l('Google Pay'),
                'label' => $this->l('Google Pay description'),
                'key' => self::SETTING_ONPAY_EXTRA_PAYMENTS_GOOGLE_PAY_DESCRIPTION,
            ],
        ];
    }

    /**
     * @return string[]
     */
    private function getMethodDescriptionKeys()
    {
        return array_column($this->getMethodDescriptionMap(), 'key');
    }

    /**
     * Builds the HelperForm input definitions for the methods tab:
     * for every payment method emit an enable switch directly followed by
     * its description text field, so that the description sits visually under
     * the corresponding method
     *
     * @return array
     */
    private function getMethodInputFields()
    {
        $fields = [];
        foreach ($this->getMethodDescriptionMap() as $enableKey => $entry) {
            $fields[] = [
                'type' => 'switch',
                'tab' => 'methods',
                'label' => $entry['method_label'],
                'name' => $enableKey,
                'required' => false,
                'values' => [
                    [
                        'id' => $enableKey . '_ON',
                        'value' => '1',
                        'label' => $this->l('On'),
                    ],
                    [
                        'id' => $enableKey . '_OFF',
                        'value' => false,
                        'label' => $this->l('Off'),
                    ],
                ],
            ];
            $fields[] = [
                'type' => 'text',
                'tab' => 'methods',
                'label' => $entry['label'],
                'name' => $entry['key'],
                'desc' => $this->l('Overwrite method description with your own text in this field. Leave empty for the default text.'),
                'placeholder' => $this->l('Overwrite method description'),
                'required' => false,
            ];
        }
        return $fields;
    }
    private function renderReleaseInfo()
    {
        $releaseInfo = $this->getLatestModuleRelease();
        if (version_compare($this->version, $releaseInfo->getLatestVersion(), '<')) {
            $this->smarty->assign([
                'release' => $releaseInfo,
                'this_path' => $this->_path,
            ]);
            return $this->display(__FILE__, 'views/templates/admin/release.tpl');
        }
        return '';
    }

    /**
     * Renders form for administration page
     *
     * @return mixed
     * @throws ApiException
     * @throws ConnectionException
     */
    private function renderAdministrationForm()
    {
        $methodInputFields = $this->getMethodInputFields();
        $fields_form = [
            'form' => [
                'tabs' => [
                    'backoffice' => $this->l('General settings'),
                    'methods' => $this->l('Payment methods'),
                    'window' => $this->l('Payment window'),
                    'info' => $this->l('Gateway information'),
                ],
                'legend' => [
                    'title' => $this->l('OnPay settings'),
                    'icon' => 'icon-envelope',
                    'type' => 'legend',
                    'name' => 'ONPAY_SETTINGS',
                ],
                'input' => [
                    [
                        'type' => 'switch',
                        'tab' => 'window',
                        'label' => $this->l('Test Mode'),
                        'name' => self::SETTING_ONPAY_TESTMODE,
                        'required' => false,
                        'values' => [
                            [
                                'id' => 'ENABLED',
                                'value' => '1',
                                'label' => $this->l('On'),
                            ],
                            [
                                'id' => 'ENABLED',
                                'value' => false,
                                'label' => $this->l('Off'),
                            ],
                        ],
                    ],
                    [
                        'type' => 'select',
                        'tab' => 'window',
                        'lang' => true,
                        'label' => $this->l('Payment window design'),
                        'name' => self::SETTING_ONPAY_PAYMENTWINDOW_DESIGN,
                        'options' => [
                            'query' => $this->getPaymentWindowDesignOptions(),
                            'id' => 'id_option',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'select',
                        'tab' => 'window',
                        'lang' => true,
                        'label' => $this->l('Payment window language'),
                        'name' => self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE,
                        'options' => [
                            'query' => $this->getPaymentWindowLanguageOptions(),
                            'id' => 'id_option',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'tab' => 'window',
                        'label' => $this->l('Automatic payment window language'),
                        'desc' => $this->l('Overrides language chosen above, and instead determines payment window language based on frontoffice language'),
                        'name' => self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE_AUTO,
                        'required' => false,
                        'values' => [
                            [
                                'id' => 'ENABLED',
                                'value' => '1',
                            ],
                            [
                                'id' => 'DISABLED',
                                'value' => false,
                            ],
                        ],
                    ],
                    [
                        'type' => 'checkbox',
                        'tab' => 'window',
                        'label' => $this->l('Card logos'),
                        'desc' => $this->l('Card logos shown for the Card payment method'),
                        'name' => self::SETTING_ONPAY_CARDLOGOS,
                        'values' => [
                            'query' => $this->getCardLogoOptions(),
                            'id' => 'id_option',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'tab' => 'backoffice',
                        'label' => $this->l('Automatic capture'),
                        'desc' => $this->l('Automatically capture remaining amounts on transactions, when orders are marked with status chosen below.'),
                        'name' => self::SETTING_ONPAY_AUTOCAPTURE,
                        'required' => false,
                        'values' => [
                            [
                                'id' => 'ENABLED',
                                'value' => '1',
                                'label' => $this->l('On'),
                            ],
                            [
                                'id' => 'ENABLED',
                                'value' => false,
                                'label' => $this->l('Off'),
                            ],
                        ],
                    ],
                    [
                        'type' => 'select',
                        'tab' => 'backoffice',
                        'lang' => true,
                        'label' => $this->l('Automatic capture status'),
                        'desc' => $this->l('Status that triggers automatic capture of transaction, if enabled above.'),
                        'name' => self::SETTING_ONPAY_AUTOCAPTURE_STATUS,
                        'options' => [
                            'query' => $this->getOrderStatuses(),
                            'id' => 'id_option',
                            'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'tab' => 'backoffice',
                        'label' => $this->l('Automatic cancel'),
                        'desc' => $this->l('Automatically cancel the OnPay authorization when an order is marked as Canceled.'),
                        'name' => self::SETTING_ONPAY_AUTOCANCEL,
                        'required' => false,
                        'values' => [
                            [
                                'id' => 'ENABLED',
                                'value' => '1',
                                'label' => $this->l('On'),
                            ],
                            [
                                'id' => 'ENABLED',
                                'value' => false,
                                'label' => $this->l('Off'),
                            ],
                        ],
                    ],
                    [
                        'type' => 'text',
                        'tab' => 'info',
                        'readonly' => true,
                        'class' => 'fixed-width-xl',
                        'label' => $this->l('Gateway ID'),
                        'name' => self::SETTING_ONPAY_GATEWAY_ID,
                    ],
                    [
                        'type' => 'text',
                        'tab' => 'info',
                        'readonly' => true,
                        'class' => 'fixed-width-xl',
                        'label' => $this->l('Window secret'),
                        'name' => self::SETTING_ONPAY_SECRET,
                    ],
                ],
                'submit' => [
                    'type' => 'button',
                    'title' => $this->l('Save'),
                    'name' => 'ONPAY_PSETTINGS_SAVE',
                ],
            ],
        ];

        $fields_form['form']['input'] = array_merge($fields_form['form']['input'], $methodInputFields);

        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $lang = new Language((int) Configuration::get('PS_LANG_DEFAULT'));
        $helper->default_form_language = $lang->id;
        $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG') ? Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG') : 0;
        $this->fields_form = [];
        $helper->id = (int) Tools::getValue('id_carrier');
        $helper->identifier = $this->identifier;
        $helper->submit_action = 'btnSubmit';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false) . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->tpl_vars = [
            'fields_value' => $this->getConfigFieldsValues(),
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        ];

        return $helper->generateForm([$fields_form]);
    }

    /**
     * Handles posts to administration page
     */
    private function _postProcess()
    {
        if (Tools::isSubmit('btnSubmit')) {
            if (Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_MOBILEPAY)) {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_MOBILEPAY, true);
            } else {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_MOBILEPAY, false);
            }

            if (Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_VIABILL)) {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_VIABILL, true);
            } else {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_VIABILL, false);
            }

            if (Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_ANYDAY)) {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_ANYDAY, true);
            } else {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_ANYDAY, false);
            }

            if (Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_VIPPS)) {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_VIPPS, true);
            } else {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_VIPPS, false);
            }

            if (Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_SWISH)) {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_SWISH, true);
            } else {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_SWISH, false);
            }

            if (Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_CARD)) {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_CARD, true);
            } else {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_CARD, false);
            }

            if (Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_KLARNA)) {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_KLARNA, true);
            } else {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_KLARNA, false);
            }

            if (Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_PAYPAL)) {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_PAYPAL, true);
            } else {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_PAYPAL, false);
            }

            if (Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_APPLE_PAY)) {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_APPLE_PAY, true);
            } else {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_APPLE_PAY, false);
            }

            if (Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_GOOGLE_PAY)) {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_GOOGLE_PAY, true);
            } else {
                Configuration::updateValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_GOOGLE_PAY, false);
            }

            if (Tools::getValue(self::SETTING_ONPAY_TESTMODE)) {
                Configuration::updateValue(self::SETTING_ONPAY_TESTMODE, true);
            } else {
                Configuration::updateValue(self::SETTING_ONPAY_TESTMODE, false);
            }

            // Per-method description overrides
            foreach ($this->getMethodDescriptionKeys() as $descriptionKey) {
                Configuration::updateValue($descriptionKey, (string) Tools::getValue($descriptionKey, ''));
            }

            if (Tools::getValue(self::SETTING_ONPAY_PAYMENTWINDOW_DESIGN) === 'ONPAY_DEFAULT_WINDOW') {
                Configuration::updateValue(self::SETTING_ONPAY_PAYMENTWINDOW_DESIGN, false);
            } else {
                Configuration::updateValue(self::SETTING_ONPAY_PAYMENTWINDOW_DESIGN, Tools::getValue(self::SETTING_ONPAY_PAYMENTWINDOW_DESIGN));
            }

            if (Tools::getValue(self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE) === 'ONPAY_PAYMENTWINDOW_LANGUAGE') {
                Configuration::updateValue(self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE, false);
            } else {
                Configuration::updateValue(self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE, Tools::getValue(self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE));
            }

            if (Tools::getValue(self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE_AUTO) === 'ONPAY_PAYMENTWINDOW_LANGUAGE_AUTO') {
                Configuration::updateValue(self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE_AUTO, false);
            } else {
                Configuration::updateValue(self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE_AUTO, Tools::getValue(self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE_AUTO));
            }

            $cardLogos = [];
            foreach ($this->getCardLogoOptions() as $cardLogo) {
                if (Tools::getValue(self::SETTING_ONPAY_CARDLOGOS . '_' . $cardLogo['id_option'])) {
                    $cardLogos[] = $cardLogo['id_option'];
                }
            }
            Configuration::updateValue(self::SETTING_ONPAY_CARDLOGOS, json_encode($cardLogos));

            if (Tools::getValue(self::SETTING_ONPAY_AUTOCAPTURE)) {
                Configuration::updateValue(self::SETTING_ONPAY_AUTOCAPTURE, true);
            } else {
                Configuration::updateValue(self::SETTING_ONPAY_AUTOCAPTURE, false);
            }

            if (Tools::getValue(self::SETTING_ONPAY_AUTOCAPTURE_STATUS) === 'ONPAY_AUTOCAPTURE_STATUS') {
                Configuration::updateValue(self::SETTING_ONPAY_AUTOCAPTURE_STATUS, false);
            } else {
                $value = Tools::getValue(self::SETTING_ONPAY_AUTOCAPTURE_STATUS);
                if ($value === '0') {
                    Configuration::updateValue(self::SETTING_ONPAY_AUTOCAPTURE_STATUS, null);
                } else {
                    Configuration::updateValue(self::SETTING_ONPAY_AUTOCAPTURE_STATUS, $value);
                }
            }

            if (Tools::getValue(self::SETTING_ONPAY_AUTOCANCEL)) {
                Configuration::updateValue(self::SETTING_ONPAY_AUTOCANCEL, true);
            } else {
                Configuration::updateValue(self::SETTING_ONPAY_AUTOCANCEL, false);
            }
        }
        $this->htmlContent .= $this->displayConfirmation($this->l('Settings updated'));
    }

    /**
     * Returns a list of config field values
     *
     * @return array
     */
    private function getConfigFieldsValues()
    {
        $values = [
            self::SETTING_ONPAY_GATEWAY_ID => Tools::getValue(self::SETTING_ONPAY_GATEWAY_ID, Configuration::get(self::SETTING_ONPAY_GATEWAY_ID)),
            self::SETTING_ONPAY_SECRET => Tools::getValue(self::SETTING_ONPAY_SECRET, Configuration::get(self::SETTING_ONPAY_SECRET)),
            self::SETTING_ONPAY_EXTRA_PAYMENTS_MOBILEPAY => Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_MOBILEPAY, Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_MOBILEPAY)),
            self::SETTING_ONPAY_EXTRA_PAYMENTS_VIABILL => Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_VIABILL, Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_VIABILL)),
            self::SETTING_ONPAY_EXTRA_PAYMENTS_ANYDAY => Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_ANYDAY, Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_ANYDAY)),
            self::SETTING_ONPAY_EXTRA_PAYMENTS_VIPPS => Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_VIPPS, Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_VIPPS)),
            self::SETTING_ONPAY_EXTRA_PAYMENTS_SWISH => Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_SWISH, Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_SWISH)),
            self::SETTING_ONPAY_EXTRA_PAYMENTS_CARD => Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_CARD, Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_CARD)),
            self::SETTING_ONPAY_EXTRA_PAYMENTS_KLARNA => Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_KLARNA, Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_KLARNA)),
            self::SETTING_ONPAY_EXTRA_PAYMENTS_PAYPAL => Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_PAYPAL, Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_PAYPAL)),
            self::SETTING_ONPAY_EXTRA_PAYMENTS_APPLE_PAY => Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_APPLE_PAY, Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_APPLE_PAY)),
            self::SETTING_ONPAY_EXTRA_PAYMENTS_GOOGLE_PAY => Tools::getValue(self::SETTING_ONPAY_EXTRA_PAYMENTS_GOOGLE_PAY, Configuration::get(self::SETTING_ONPAY_EXTRA_PAYMENTS_GOOGLE_PAY)),
            self::SETTING_ONPAY_PAYMENTWINDOW_DESIGN => Tools::getValue(self::SETTING_ONPAY_PAYMENTWINDOW_DESIGN, Configuration::get(self::SETTING_ONPAY_PAYMENTWINDOW_DESIGN)),
            self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE => Tools::getValue(self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE, Configuration::get(self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE)),
            self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE_AUTO => Tools::getValue(self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE_AUTO, Configuration::get(self::SETTING_ONPAY_PAYMENTWINDOW_LANGUAGE_AUTO)),
            self::SETTING_ONPAY_TESTMODE => Tools::getValue(self::SETTING_ONPAY_TESTMODE, Configuration::get(self::SETTING_ONPAY_TESTMODE)),
            self::SETTING_ONPAY_AUTOCAPTURE => Tools::getValue(self::SETTING_ONPAY_AUTOCAPTURE, Configuration::get(self::SETTING_ONPAY_AUTOCAPTURE)),
            self::SETTING_ONPAY_AUTOCAPTURE_STATUS => Tools::getValue(self::SETTING_ONPAY_AUTOCAPTURE_STATUS, Configuration::get(self::SETTING_ONPAY_AUTOCAPTURE_STATUS)),
            self::SETTING_ONPAY_AUTOCANCEL => Tools::getValue(self::SETTING_ONPAY_AUTOCANCEL, Configuration::get(self::SETTING_ONPAY_AUTOCANCEL)),
        ];

        foreach (json_decode(Configuration::get(self::SETTING_ONPAY_CARDLOGOS), true) as $cardLogo) {
            $values[self::SETTING_ONPAY_CARDLOGOS . '_' . $cardLogo] = 'on';
        }

        foreach ($this->getMethodDescriptionKeys() as $descriptionKey) {
            $values[$descriptionKey] = Tools::getValue($descriptionKey, Configuration::get($descriptionKey));
        }

        return $values;
    }

    /**
     * Whether cart ID is in locked carts table
     */
    public function isCartLocked($cartId)
    {
        $sql = new DbQuery();
        $sql->select('*');
        $sql->from(self::SETTING_ONPAY_LOCKEDCART_TABLE, 'lc');
        $sql->where('lc.id_cart = ' . (int) $cartId);
        $sql->limit('1');
        $rows = Db::getInstance()->executeS($sql);
        return count($rows) > 0;
    }

    /**
     * Adds cart ID to locked carts table
     */
    public function lockCart($cartId)
    {
        $db = Db::getInstance();
        $db->insert(self::SETTING_ONPAY_LOCKEDCART_TABLE, [
            'id_cart' => (int) $cartId,
        ]);
    }

    /**
     * Removes cart ID from locked carts table
     */
    public function unlockCart($cartId)
    {
        $db = Db::getInstance();
        $db->delete(self::SETTING_ONPAY_LOCKEDCART_TABLE, 'id_cart = ' . (int) $cartId);
    }

    /**
     * Returns a prepared list of payment window design options.
     *
     * @return array
     * @throws ApiException
     * @throws ConnectionException
     */
    private function getPaymentWindowDesignOptions()
    {
        try {
            $this->getOnpayClient();
        } catch (InvalidArgumentException $exception) {
            return [];
        }

        if (!$this->getOnpayClient()->isAuthorized()) {
            return [];
        }

        $designs = $this->getOnpayClient()->gateway()->getPaymentWindowDesigns()->paymentWindowDesigns;
        $options = array_map(function (SimplePaymentWindowDesign $design) {
            return [
                'name' => $design->name,
                'id' => $design->name,
            ];
        }, $designs);

        array_unshift($options, ['name' => $this->l('Default'), 'id' => 'ONPAY_DEFAULT_WINDOW']);
        $selectOptions = [];
        foreach ($options as $option) {
            $selectOptions[] = [
                'id_option' => $option['id'],
                'name' => $option['name'],
            ];
        }

        return $selectOptions;
    }

    /**
     * Returns a prepared list of available payment window languages
     *
     * @return array
     */
    private function getPaymentWindowLanguageOptions()
    {
        return [
            [
                'name' => $this->l('English'),
                'id_option' => 'en',
            ],
            [
                'name' => $this->l('Danish'),
                'id_option' => 'da',
            ],
            [
                'name' => $this->l('Dutch'),
                'id_option' => 'nl',
            ],
            [
                'name' => $this->l('Faroese'),
                'id_option' => 'fo',
            ],
            [
                'name' => $this->l('French'),
                'id_option' => 'fr',
            ],
            [
                'name' => $this->l('German'),
                'id_option' => 'de',
            ],
            [
                'name' => $this->l('Icelandic'),
                'id_option' => 'is',
            ],
            [
                'name' => $this->l('Italian'),
                'id_option' => 'it',
            ],
            [
                'name' => $this->l('Norwegian'),
                'id_option' => 'no',
            ],
            [
                'name' => $this->l('Polish'),
                'id_option' => 'pl',
            ],
            [
                'name' => $this->l('Spanish'),
                'id_option' => 'es',
            ],
            [
                'name' => $this->l('Swedish'),
                'id_option' => 'sv',
            ],
        ];
    }

    // Returns valid OnPay payment window language by Prestashop language iso
    private function getPaymentWindowLanguageByPSLanguage($languageIso)
    {
        $languageRelations = [
            'en' => 'en',
            'es' => 'es',
            'da' => 'da',
            'de' => 'de',
            'fo' => 'fo',
            'fr' => 'fr',
            'is' => 'is',
            'it' => 'it',
            'nl' => 'nl',
            'no' => 'no',
            'pl' => 'pl',
            'sv' => 'sv',

            'us' => 'en', // Incase of mixup
            'nb' => 'no', // Incase use of archaic language definition
            'nn' => 'no', // Incase use of archaic language definition
            'dk' => 'da', // Incase of mixup
            'kl' => 'da', // Incase of Kalaallisut/Greenlandic
        ];
        if (array_key_exists($languageIso, $languageRelations)) {
            return $languageRelations[$languageIso];
        }
        return 'en';
    }

    /**
     * Returns a list of all available statuses
     *
     * @return array
     */
    private function getOrderStatuses()
    {
        $orderState = new OrderState();
        $statuses = [
            [
                'name' => '-',
                'id_option' => 0,
            ],
        ];
        foreach ($orderState->getOrderStates($this->context->language->id) as $status) {
            $statuses[] = [
                'name' => $status['name'],
                'id_option' => $status['id_order_state'],
            ];
        }
        return $statuses;
    }

    /**
     * Returns a prepared list of card logos
     *
     * @return array
     */
    private function getCardLogoOptions()
    {
        return [
            [
                'name' => $this->l('American Express/AMEX'),
                'id_option' => 'american-express',
            ],
            [
                'name' => $this->l('Dankort'),
                'id_option' => 'dankort',
            ],
            [
                'name' => $this->l('Diners'),
                'id_option' => 'diners',
            ],
            [
                'name' => $this->l('Discover'),
                'id_option' => 'discover',
            ],
            [
                'name' => $this->l('Forbrugsforeningen'),
                'id_option' => 'forbrugsforeningen',
            ],
            [
                'name' => $this->l('JCB'),
                'id_option' => 'jcb',
            ],
            [
                'name' => $this->l('Mastercard/Maestro'),
                'id_option' => 'mastercard',
            ],
            [
                'name' => $this->l('UnionPay'),
                'id_option' => 'unionpay',
            ],
            [
                'name' => $this->l('Visa/VPay/Visa Electron '),
                'id_option' => 'visa',
            ],
        ];
    }

    /**
     * Generates URL for current page with params
     * @param $params
     * @return string
     */
    private function generateUrl($params)
    {
        if (Configuration::get('PS_SSL_ENABLED')) {
            $currentPage = 'https://';
        } else {
            $currentPage = 'http://';
        }
        $currentPage .= $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];

        $baseUrl = explode('?', $currentPage, 2);
        $baseUrl = array_shift($baseUrl);
        $fullUrl = $baseUrl . '?' . http_build_query($params);
        return $fullUrl;
    }

    private function getLatestModuleRelease()
    {
        $release = new Release();

        // If get release info from config key
        $config = Configuration::get(self::SETTING_ONPAY_RELEASE_INFO);
        if (false !== $config) {
            $release = Release::fromString($config);
            // If release info is less than a day old, well simply return this info.
            if (time() - $release->getLastCheck() < 86400) {
                return $release;
            }
        }

        // Fetch release info from OnPay
        $releaseUri = 'https://api.onpay.io/plugin/release/prestashop';
        $response = $this->httpGet($releaseUri);

        // Set check timestamp
        $release->setLastCheck(time());

        // Examine if a response is present
        if (null !== $response) {
            $releaseResponse = json_decode($response, true);
            if (null !== $releaseResponse) {
                // If tag_name is present, set value as latest version
                if (array_key_exists('tag_name', $releaseResponse)) {
                    $release->setLatestVersion($releaseResponse['tag_name']);
                }
                // If asset with the name onpay.zip is present, set this as the latest download
                if (array_key_exists('assets', $releaseResponse) && is_array($releaseResponse['assets'])) {
                    foreach ($releaseResponse['assets'] as $asset) {
                        if (array_key_exists('name', $asset) && 'onpay.zip' === $asset['name'] && array_key_exists('browser_download_url', $asset)) {
                            $release->setLatestDownload($asset['browser_download_url']);
                        }
                    }
                }
            }
        }

        // Set contents of release to config key
        Configuration::updateValue(self::SETTING_ONPAY_RELEASE_INFO, $release->toString());

        return $release;
    }

    private function httpGet($url)
    {
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HEADER, false);
        curl_setopt($curl, CURLOPT_USERAGENT, self::ONPAY_PLATFORM_STRING);
        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($curl, CURLOPT_MAXREDIRS, 3);
        curl_setopt($curl, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($curl);
        curl_close($curl);
        return $response;
    }
}
