<?php

namespace diincompany\yii2googleanalytics;

use yii\helpers\Json;

/**
 * EcommerceTracker provides static helpers that generate gtag() JavaScript
 * calls for GA4 Enhanced E-commerce events.
 *
 * Each method returns a JS string ready to be embedded in a <script> tag or
 * registered with Yii's View::registerJs().
 *
 * GA4 item array shape (use buildItem() to construct one):
 * ```php
 * $item = EcommerceTracker::buildItem(
 *     id:       'SKU-001',
 *     name:     'Camiseta Negra',
 *     price:    299.00,
 *     quantity: 1,
 *     category: 'Ropa',
 *     brand:    'StreetID',
 *     variant:  'Negro / M',
 * );
 * ```
 */
class EcommerceTracker
{
    // -------------------------------------------------------------------------
    // Product list events
    // -------------------------------------------------------------------------

    /**
     * Fires view_item_list — when a product list / category page is displayed.
     *
     * @param array[] $items    Array of GA4-format item objects (use buildItem())
     * @param string  $listId   Machine-readable list identifier, e.g. 'category_page'
     * @param string  $listName Human-readable list name, e.g. 'Camisetas'
     */
    public static function viewItemListJs(array $items, string $listId = '', string $listName = ''): string
    {
        $data = ['items' => $items];
        if ($listId !== '')   $data['item_list_id']   = $listId;
        if ($listName !== '') $data['item_list_name'] = $listName;

        return self::event('view_item_list', $data);
    }

    /**
     * Fires select_item — when a product is clicked from a list.
     *
     * @param array  $item     GA4-format item object
     * @param string $listId   List identifier where the item was shown
     * @param string $listName List name where the item was shown
     */
    public static function selectItemJs(array $item, string $listId = '', string $listName = ''): string
    {
        $data = ['items' => [$item]];
        if ($listId !== '')   $data['item_list_id']   = $listId;
        if ($listName !== '') $data['item_list_name'] = $listName;

        return self::event('select_item', $data);
    }

    // -------------------------------------------------------------------------
    // Product detail events
    // -------------------------------------------------------------------------

    /**
     * Fires view_item — on a product detail page (PDP).
     *
     * @param array  $item     GA4-format item object
     * @param float  $value    Product price (must match item.price)
     * @param string $currency ISO 4217 currency code
     */
    public static function viewItemJs(array $item, float $value = 0.0, string $currency = 'HNL'): string
    {
        return self::event('view_item', [
            'currency' => $currency,
            'value'    => $value,
            'items'    => [$item],
        ]);
    }

    // -------------------------------------------------------------------------
    // Cart events
    // -------------------------------------------------------------------------

    /**
     * Fires add_to_cart — when a product is added to the cart.
     *
     * @param array  $item     GA4-format item object
     * @param float  $value    Monetary value added (price × quantity)
     * @param string $currency ISO 4217 currency code
     */
    public static function addToCartJs(array $item, float $value = 0.0, string $currency = 'HNL'): string
    {
        return self::event('add_to_cart', [
            'currency' => $currency,
            'value'    => $value,
            'items'    => [$item],
        ]);
    }

    /**
     * Fires remove_from_cart — when a product is removed from the cart.
     *
     * @param array  $item     GA4-format item object
     * @param float  $value    Monetary value removed (price × quantity)
     * @param string $currency ISO 4217 currency code
     */
    public static function removeFromCartJs(array $item, float $value = 0.0, string $currency = 'HNL'): string
    {
        return self::event('remove_from_cart', [
            'currency' => $currency,
            'value'    => $value,
            'items'    => [$item],
        ]);
    }

    /**
     * Fires view_cart — when the cart page is displayed.
     *
     * @param array[] $items    All items currently in the cart
     * @param float   $value    Total cart value
     * @param string  $currency ISO 4217 currency code
     */
    public static function viewCartJs(array $items, float $value = 0.0, string $currency = 'HNL'): string
    {
        return self::event('view_cart', [
            'currency' => $currency,
            'value'    => $value,
            'items'    => $items,
        ]);
    }

    // -------------------------------------------------------------------------
    // Checkout funnel events
    // -------------------------------------------------------------------------

    /**
     * Fires begin_checkout — when the checkout flow starts.
     *
     * @param array[] $items    Cart items
     * @param float   $value    Total order value
     * @param string  $coupon   Coupon code applied, if any
     * @param string  $currency ISO 4217 currency code
     */
    public static function beginCheckoutJs(
        array  $items,
        float  $value    = 0.0,
        string $coupon   = '',
        string $currency = 'HNL'
    ): string {
        $data = [
            'currency' => $currency,
            'value'    => $value,
            'items'    => $items,
        ];
        if ($coupon !== '') $data['coupon'] = $coupon;

        return self::event('begin_checkout', $data);
    }

    /**
     * Fires add_shipping_info — when a shipping method is selected.
     *
     * @param array[] $items        Cart items
     * @param float   $value        Total order value
     * @param float   $shippingCost Shipping cost
     * @param string  $shippingTier Shipping method name, e.g. 'Estándar', 'Express'
     * @param string  $currency     ISO 4217 currency code
     */
    public static function addShippingInfoJs(
        array  $items,
        float  $value        = 0.0,
        float  $shippingCost = 0.0,
        string $shippingTier = '',
        string $currency     = 'HNL'
    ): string {
        $data = [
            'currency' => $currency,
            'value'    => $value,
            'shipping' => $shippingCost,
            'items'    => $items,
        ];
        if ($shippingTier !== '') $data['shipping_tier'] = $shippingTier;

        return self::event('add_shipping_info', $data);
    }

    /**
     * Fires add_payment_info — when a payment method is selected/confirmed.
     *
     * @param array[] $items       Cart items
     * @param float   $value       Total order value
     * @param string  $paymentType Payment method name, e.g. 'Tarjeta', 'Transferencia Bancaria'
     * @param string  $coupon      Coupon code applied, if any
     * @param string  $currency    ISO 4217 currency code
     */
    public static function addPaymentInfoJs(
        array  $items,
        float  $value       = 0.0,
        string $paymentType = '',
        string $coupon      = '',
        string $currency    = 'HNL'
    ): string {
        $data = [
            'currency' => $currency,
            'value'    => $value,
            'items'    => $items,
        ];
        if ($paymentType !== '') $data['payment_type'] = $paymentType;
        if ($coupon !== '')      $data['coupon']        = $coupon;

        return self::event('add_payment_info', $data);
    }

    // -------------------------------------------------------------------------
    // Purchase & refund events
    // -------------------------------------------------------------------------

    /**
     * Fires purchase — on the order confirmation page.
     * This is the most important e-commerce event.
     *
     * @param string  $transactionId Unique order ID (never repeat this event for the same ID)
     * @param array[] $items         Items purchased
     * @param float   $value         Total revenue (subtotal + tax + shipping)
     * @param float   $tax           Tax amount
     * @param float   $shipping      Shipping cost
     * @param string  $currency      ISO 4217 currency code
     * @param string  $coupon        Coupon code, if any
     * @param string  $affiliation   Store or channel, e.g. 'StreetID Online'
     */
    public static function purchaseJs(
        string $transactionId,
        array  $items,
        float  $value       = 0.0,
        float  $tax         = 0.0,
        float  $shipping    = 0.0,
        string $currency    = 'HNL',
        string $coupon      = '',
        string $affiliation = ''
    ): string {
        $data = [
            'transaction_id' => $transactionId,
            'currency'       => $currency,
            'value'          => $value,
            'tax'            => $tax,
            'shipping'       => $shipping,
            'items'          => $items,
        ];
        if ($coupon !== '')      $data['coupon']      = $coupon;
        if ($affiliation !== '') $data['affiliation'] = $affiliation;

        return self::event('purchase', $data);
    }

    /**
     * Fires refund — when an order (full or partial) is refunded.
     *
     * @param string  $transactionId Order ID being refunded
     * @param float   $value         Refund amount
     * @param array[] $items         Items refunded. Leave empty for a full-order refund.
     * @param string  $currency      ISO 4217 currency code
     */
    public static function refundJs(
        string $transactionId,
        float  $value    = 0.0,
        array  $items    = [],
        string $currency = 'HNL'
    ): string {
        $data = [
            'transaction_id' => $transactionId,
            'currency'       => $currency,
            'value'          => $value,
        ];
        if (!empty($items)) $data['items'] = $items;

        return self::event('refund', $data);
    }

    // -------------------------------------------------------------------------
    // Item builder
    // -------------------------------------------------------------------------

    /**
     * Builds a GA4-compatible item array.
     * Use this to construct items before passing them to any event method.
     *
     * @param string   $id        Product or SKU identifier
     * @param string   $name      Product name
     * @param float    $price     Unit price
     * @param int      $quantity  Quantity (default: 1)
     * @param string   $category  Primary category, e.g. 'Ropa'
     * @param string   $brand     Brand name, e.g. 'StreetID'
     * @param string   $variant   Variant label, e.g. 'Negro / Talla M'
     * @param string   $listId    List this item was shown in (for list events)
     * @param string   $listName  List name (for list events)
     * @param int|null $index     Position in the list, 0-based (for list events)
     */
    public static function buildItem(
        string $id,
        string $name,
        float  $price     = 0.0,
        int    $quantity  = 1,
        string $category  = '',
        string $brand     = '',
        string $variant   = '',
        string $listId    = '',
        string $listName  = '',
        ?int   $index     = null
    ): array {
        $item = [
            'item_id'   => $id,
            'item_name' => $name,
            'price'     => $price,
            'quantity'  => $quantity,
        ];

        if ($category !== '') $item['item_category'] = $category;
        if ($brand !== '')    $item['item_brand']    = $brand;
        if ($variant !== '')  $item['item_variant']  = $variant;
        if ($listId !== '')   $item['item_list_id']  = $listId;
        if ($listName !== '') $item['item_list_name'] = $listName;
        if ($index !== null)  $item['index']         = $index;

        return $item;
    }

    // -------------------------------------------------------------------------
    // Raw event helper
    // -------------------------------------------------------------------------

    /**
     * Generates a raw gtag('event', ...) call.
     * Use this for custom events not covered by the built-in methods.
     *
     * @param string $eventName GA4 event name
     * @param array  $data      Event parameters
     */
    public static function event(string $eventName, array $data): string
    {
        $eventJson = Json::htmlEncode($eventName);
        $dataJson  = Json::htmlEncode($data);

        return "gtag('event', {$eventJson}, {$dataJson});";
    }
}
