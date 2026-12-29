<?php

declare(strict_types=1);

/**
 * Ceon Back In Stock Notifications common link build for product listing pages.
 *
 * Provides a link to the subscription form from the main product listing
 *
 * @package     ceon_back_in_stock_notifications
 * @author      Conor Kerr <zen-cart.back-in-stock-notifications@dev.ceon.net>
 * @copyright   Copyright 2004-2012 Ceon
 * @copyright   Portions Copyright 2003-2026 Zen Cart Development Team
 * @copyright   Portions Copyright 2003 osCommerce
 * @link        https://dev.ceon.net/web/zen-cart/back-in-stock-notifications
 * @license     http://www.gnu.org/copyleft/gpl.html   GNU Public License V2.0
 * @version     $Id: ceon_bis_product_list_link.php 2026-12-09 torvista
 */
/**
 * @var array $p1
 * @var string $p2
 */

// BEGIN CEON BACK IN STOCK NOTIFICATIONS 1 of 1

global $db;
//global $p1, $p2; Do not declare as this is an include file

if (zen_config('BACK_IN_STOCK_NOTIFICATIONS_ENABLED') === '1') {
    // Add a link, to the Back In Stock Notification form on the product listing page for this product
    // (the product's own details page is handled by the calling observer)

    $productid = (int)$p1['products_id'];                                   // supplied by the calling observer, from NOTIFY_ZEN_SOLD_OUT_IMAGE

    $product_listing_bisn_link = '';                                        // initialise the link

    if (isset($_SESSION['customer_id']) && $_SESSION['customer_id']) {      // Check if this user has already requested to be notified when this product is back in stock
        $customer_details_query = "
              SELECT
                customers_firstname, customers_lastname, customers_email_address
              FROM
                " . TABLE_CUSTOMERS . "
              WHERE
                customers_id = '" . (int) $_SESSION['customer_id'] . "'";

        $customer_details = $db->Execute($customer_details_query);

        $already_to_be_notified_query = "
              SELECT
                id
              FROM
                " . TABLE_BACK_IN_STOCK_NOTIFICATION_SUBSCRIPTIONS . "
              WHERE

                product_id = '" . $productid . "'
              AND
              (
                customer_id = '" . (int) $_SESSION['customer_id'] . "'
              OR
                email_address = '" . $customer_details->fields['customers_email_address'] . "'
              );";

        $already_to_be_notified = $db->Execute($already_to_be_notified_query);

        if ($already_to_be_notified->RecordCount() > 0) {               // Customer is already subscribed to the notification list for this product
            $product_listing_bisn_link =
                BACK_IN_STOCK_NOTIFICATION_TEXT_ALREADY_SUBSCRIBED;
        }
    }
    if ($product_listing_bisn_link === '') {                             // Build link to BISN form in product details page

        if (zen_config('BACK_IN_STOCK_REQUIRES_LOGIN') !== '1') {                      // no login required

            // Only include cPath when the listing itself was reached through a
            // category: prevents "Undefined variable" on search-results /
            // new-products / all-products listings where no cPath exists.
            $cpath_param = '';
            if (!empty($_GET['cPath'])) {
                $cpath_param = 'cPath=' . zen_get_generated_category_path_rev($_GET['cPath']) . '&';
            }

            $product_listing_bisn_link = sprintf(
                BACK_IN_STOCK_NOTIFICATION_TEXT_PRODUCT_LISTING_FORM_LINK,
                zen_href_link(
                    zen_get_info_page((int) $p1['products_id']),
                    $cpath_param . 'products_id=' . (int) $p1['products_id'] .
                    '#back_in_stock_notification_form'
                )
            );
        } else {                                                // login required

            if (zen_is_logged_in()) {
                $product_listing_bisn_link = sprintf(
                    BACK_IN_STOCK_NOTIFICATION_TEXT_PRODUCT_LISTING_FORM_LINK,
                    zen_href_link(
                        'back_in_stock_notification_subscribe',
                        'products_id=' . (int) $p1['products_id']
                    )
                );
            } else {
                $product_listing_bisn_link = sprintf(
                    BACK_IN_STOCK_NOTIFICATION_TEXT_PRODUCT_LISTING_FORM_LINK_LOGIN,
                    zen_href_link(
                        'back_in_stock_notification_subscribe',
                        'products_id=' . (int) $p1['products_id']
                    )
                );
            }
        }

    }

    // One wrapping element: listing cards are often flex containers, which would otherwise
    // put the text, the link and the full stop on separate lines.
    $p2 .= '<div class="bisnListingLink">' . $product_listing_bisn_link . '</div>';
}
// END CEON BACK IN STOCK NOTIFICATIONS 1 of 1
