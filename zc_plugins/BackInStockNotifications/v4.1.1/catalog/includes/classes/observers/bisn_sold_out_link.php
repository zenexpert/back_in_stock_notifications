<?php

declare(strict_types=1);

/**
 * Observer to append the Ceon Back-In-Stock Notifications link to the sold-out
 * button and to place the subscribe form without replacing the active template.
 *
 * Loaded via THIS plugin's auto_loaders/config.bisn_sold_out_link.php at AutoLoader point
 * #201, i.e. AFTER ZcaBootstrapObserver (#200). Ordering matters for
 * NOTIFY_ZEN_SOLD_OUT_IMAGE: the Bootstrap observer ASSIGNS $p2 (the sold-out button),
 * so this observer must attach after it and APPEND the BISN link. (init_observers
 * discovers "auto." observers at #175, which is too early - the link would be
 * clobbered - hence this file deliberately avoids that naming convention.)
 *
 * The subscribe form is rendered on NOTIFY_MAIN_TEMPLATE_VARS_END_* after the
 * storefront's own product-info template (Alpine, Bootstrap, etc.), so we do not
 * swap $tpl_page_body to a forked tpl_product_info_display_BISN.php that breaks
 * on templates whose module paths differ.
 *
 * @version     $Id: bisn_sold_out_link.php 2026-12-09 torvista
 */

use Zencart\Traits\InteractsWithPlugins;

class zcObserverBisnSoldOutLink extends base
{
    use InteractsWithPlugins;

    protected bool $formRendered = false;

    /** Output-buffer level opened by startTemplateCapture(), 0 when not capturing. */
    protected int $captureLevel = 0;

    public function __construct()
    {
        // Resolve this plugin's installed directory (zc_plugins/<key>/<version>/)
        $this->detectZcPluginDetails(__DIR__);

        $this->attach($this, [
            'NOTIFY_ZEN_SOLD_OUT_IMAGE',
            'NOTIFY_MAIN_TEMPLATE_VARS_EXTRA_PRODUCT_INFO',
            'NOTIFY_MAIN_TEMPLATE_VARS_EXTRA_DOCUMENT_GENERAL_INFO',
            'NOTIFY_MAIN_TEMPLATE_VARS_EXTRA_DOCUMENT_PRODUCT_INFO',
            'NOTIFY_MAIN_TEMPLATE_VARS_EXTRA_PRODUCT_MUSIC_INFO',
            'NOTIFY_MAIN_TEMPLATE_VARS_EXTRA_PRODUCT_FREE_SHIPPING_INFO',
            'NOTIFY_MAIN_TEMPLATE_VARS_END_PRODUCT_INFO',
            'NOTIFY_MAIN_TEMPLATE_VARS_END_DOCUMENT_GENERAL_INFO',
            'NOTIFY_MAIN_TEMPLATE_VARS_END_DOCUMENT_PRODUCT_INFO',
            'NOTIFY_MAIN_TEMPLATE_VARS_END_PRODUCT_MUSIC_INFO',
            'NOTIFY_MAIN_TEMPLATE_VARS_END_PRODUCT_FREE_SHIPPING_INFO',
        ]);
    }

    public function update(&$class, string $eventID, $p1 = null, &$p2 = null, &$p3 = null, &$p4 = null, &$p5 = null): void
    {
        if ($eventID === 'NOTIFY_ZEN_SOLD_OUT_IMAGE') {
            $this->appendSoldOutLink($p1, $p2);
            return;
        }

        if (str_starts_with($eventID, 'NOTIFY_MAIN_TEMPLATE_VARS_EXTRA_')) {
            $this->startTemplateCapture();
            return;
        }

        if (str_starts_with($eventID, 'NOTIFY_MAIN_TEMPLATE_VARS_END_')) {
            $this->endTemplateCapture();
            $this->renderSubscribeForm();
        }
    }

    /**
     * @param mixed $p1 product fields supplied by zen_get_buy_now_button(), including products_id.
     *                  Also read by the included ceon_bis_product_list_link.php module.
     * @param mixed $p2 sold-out button HTML (append only)
     */
    protected function appendSoldOutLink(mixed $p1, mixed &$p2): void
    {
        if (zen_config('BACK_IN_STOCK_NOTIFICATIONS_ENABLED') !== '1') {
            return;
        }

        $products_id = (int)($p1['products_id'] ?? 0);
        if ($products_id === 0) {
            return;
        }

        // The details page (of any product type) for this very product: show the
        // "notify me" anchor beside the sold-out button. The variable is prepared by
        // zcObserverBackInStockNotificationsProductInfo earlier in this request.
        if ((int)($_GET['products_id'] ?? 0) === $products_id
            && ($_GET['main_page'] ?? '') === zen_get_info_page($products_id)
        ) {
            $p2 .= $GLOBALS['product_back_in_stock_notification_form_link'] ?? '';
            return;
        }

        // Anywhere else (listings, or another product shown on a details page).
        require $this->zcPluginPath . 'catalog/includes/modules/ceon_bis_product_list_link.php';
    }

    /**
     * Capture the product template's output, only when the subscribe form will follow it.
     */
    protected function startTemplateCapture(): void
    {
        if ($this->captureLevel === 0 && !empty($GLOBALS['back_in_stock_notification_build_form'])) {
            ob_start();
            $this->captureLevel = ob_get_level();
        }
    }

    /**
     * Output the captured product template, closing its last form if the template did not.
     *
     * Forms cannot be nested: if a customised template leaves its 'cart_quantity' form open,
     * browsers discard the subscribe form and "Notify Me" submits add-to-cart instead, taking
     * the customer to an empty shopping cart.
     */
    protected function endTemplateCapture(): void
    {
        if ($this->captureLevel === 0 || ob_get_level() !== $this->captureLevel) {
            return;
        }
        $this->captureLevel = 0;
        $html = (string)ob_get_clean();
        echo $html;

        $markup = (string)preg_replace('/<!--.*?-->|<script\b.*?<\/script>/is', '', $html);
        if (preg_match_all('/<form\b/i', $markup) > preg_match_all('/<\/form\s*>/i', $markup)) {
            echo '</form>';
        }
    }

    /**
     * Output the subscribe form after the storefront product template.
     * Requires the same globals the form module expects.
     */
    protected function renderSubscribeForm(): void
    {
        if ($this->formRendered) {
            return;
        }
        if (zen_config('BACK_IN_STOCK_NOTIFICATIONS_ENABLED') !== '1') {
            return;
        }
        if (empty($GLOBALS['back_in_stock_notification_build_form'])) {
            return;
        }

        // Import into this method scope so the included form module can see them.
        global $back_in_stock_notification_build_form, $products_name, $request_type,
               $back_in_stock_notification_form_customer_name,
               $back_in_stock_notification_form_customer_email,
               $back_in_stock_notification_form_customer_email_confirmation;

        $formModule = $this->zcPluginPath
            . 'catalog/includes/modules/plugin_bisn_product_info_subscribe_form.php';
        if (!is_file($formModule)) {
            return;
        }

        $this->formRendered = true;
        include $formModule;
    }
}
