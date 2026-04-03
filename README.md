# yii2-google-analytics

Yii2 package for Google Analytics 4 (GA4) with full Enhanced E-commerce event tracking support.

Designed as a standalone, composer-installable package following the same conventions as `diincompany/yii2-whatsapp-chat-widget`.

---

## Features

- Injects the GA4 global site tag (`gtag.js`) via Yii2's asset pipeline
- `GoogleAnalyticsWidget` — one-line layout integration
- `EcommerceTracker` — static helpers for every GA4 e-commerce event
- `buildItem()` helper to construct GA4-compatible item objects
- Debug mode, configurable currency, optional page_view control
- No external dependencies beyond `yiisoft/yii2`

---

## Requirements

- PHP >= 7.4
- Yii2 >= 2.0.45

---

## Installation

Add the repository and package to your project `composer.json`:

```json
{
  "repositories": [
    {
      "type": "vcs",
      "url": "https://github.com/diincompany/yii2-google-analytics"
    }
  ],
  "require": {
    "diincompany/yii2-google-analytics": "^1.0"
  }
}
```

Then run:

```bash
composer update diincompany/yii2-google-analytics
```

---

## Setup

### 1. Add the widget to your main layout

Place this once inside the `<head>` section of your layout file (e.g. `views/layouts/main.php`):

```php
use diincompany\yii2googleanalytics\GoogleAnalyticsWidget;

GoogleAnalyticsWidget::widget([
    'measurementId' => 'G-XXXXXXXXXX',
]);
```

The widget registers the external `gtag.js` script and the initialization code automatically — no manual `<script>` tags needed.

---

## GoogleAnalyticsWidget parameters

| Parameter | Type | Required | Default | Description |
|---|---|---|---|---|
| `measurementId` | `string` | Yes | — | GA4 Measurement ID, format `G-XXXXXXXXXX` |
| `currency` | `string` | No | `'HNL'` | Reference currency (ISO 4217) |
| `sendPageView` | `bool` | No | `true` | Whether GA4 fires an automatic `page_view` |
| `debugMode` | `bool` | No | `false` | Enable GA4 DebugView (dev only) |
| `configParams` | `array` | No | `[]` | Extra params passed to `gtag('config', ...)` |

### Debug mode example

```php
GoogleAnalyticsWidget::widget([
    'measurementId' => 'G-XXXXXXXXXX',
    'debugMode'     => YII_DEBUG,
]);
```

### Pass user ID (logged-in user tracking)

```php
GoogleAnalyticsWidget::widget([
    'measurementId' => 'G-XXXXXXXXXX',
    'configParams'  => [
        'user_id' => Yii::$app->user->isGuest ? null : (string) Yii::$app->user->id,
    ],
]);
```

---

## EcommerceTracker

All methods are **static** and return a JavaScript string ready to be:

1. Embedded inside a `<script>` block in a view.
2. Registered with Yii's `$this->registerJs()`.

### Building items

Use `EcommerceTracker::buildItem()` to construct GA4-compatible item arrays:

```php
use diincompany\yii2googleanalytics\EcommerceTracker;

$item = EcommerceTracker::buildItem(
    id:       'SKU-001',
    name:     'Camiseta Negra StreetID',
    price:    299.00,
    quantity: 1,
    category: 'Ropa',
    brand:    'StreetID',
    variant:  'Negro / Talla M',
);
```

#### `buildItem()` parameters

| Parameter | Type | Default | Description |
|---|---|---|---|
| `id` | `string` | — | Product or SKU identifier |
| `name` | `string` | — | Product name |
| `price` | `float` | `0.0` | Unit price |
| `quantity` | `int` | `1` | Quantity |
| `category` | `string` | `''` | Primary category |
| `brand` | `string` | `''` | Brand name |
| `variant` | `string` | `''` | Variant label, e.g. `'Negro / M'` |
| `listId` | `string` | `''` | List identifier (for list events) |
| `listName` | `string` | `''` | List name (for list events) |
| `index` | `int\|null` | `null` | Position in list, 0-based |

---

### Product list events

#### `view_item_list` — Product list / category page

```php
// views/shop/category.php
$items = [];
foreach ($products as $i => $product) {
    $items[] = EcommerceTracker::buildItem(
        id:       $product['sku'],
        name:     $product['name'],
        price:    $product['price'],
        quantity: 1,
        category: $product['category'],
        listId:   'category_' . $category['slug'],
        listName: $category['name'],
        index:    $i,
    );
}

$this->registerJs(
    EcommerceTracker::viewItemListJs($items, 'category_camisetas', 'Camisetas')
);
```

#### `select_item` — Product clicked from a list

```php
// Inline in a product card (on click)
$js = EcommerceTracker::selectItemJs($item, 'category_camisetas', 'Camisetas');
echo Html::tag('div', $productCard, [
    'onclick' => $js,
]);
```

---

### Product detail events

#### `view_item` — Product detail page (PDP)

```php
// views/shop/product.php
$item = EcommerceTracker::buildItem(
    id:       $product['sku'],
    name:     $product['name'],
    price:    $product['price'],
    category: $product['category'],
    brand:    $product['brand'],
    variant:  $selectedVariant['label'] ?? '',
);

$this->registerJs(
    EcommerceTracker::viewItemJs($item, $product['price'])
);
```

---

### Cart events

#### `add_to_cart`

```php
// Registered on the add-to-cart AJAX success callback
$item  = EcommerceTracker::buildItem('SKU-001', 'Camiseta', 299.00, 2, 'Ropa');
$value = 299.00 * 2;

$this->registerJs(
    EcommerceTracker::addToCartJs($item, $value)
);
```

#### `remove_from_cart`

```php
$this->registerJs(
    EcommerceTracker::removeFromCartJs($item, $value)
);
```

#### `view_cart`

```php
// views/shop/cart.php
$gaItems = array_map(fn($line) => EcommerceTracker::buildItem(
    $line['sku'], $line['name'], $line['price'], $line['qty']
), $cartLines);

$this->registerJs(
    EcommerceTracker::viewCartJs($gaItems, $cartTotal)
);
```

---

### Checkout funnel

#### `begin_checkout`

```php
// views/shop/checkout.php
$this->registerJs(
    EcommerceTracker::beginCheckoutJs($gaItems, $orderTotal, $couponCode)
);
```

#### `add_shipping_info`

```php
// Fired when shipping method is selected
$this->registerJs(
    EcommerceTracker::addShippingInfoJs(
        items:        $gaItems,
        value:        $orderTotal,
        shippingCost: $shippingCost,
        shippingTier: 'Estándar',
    )
);
```

#### `add_payment_info`

```php
// Fired when payment step is completed
$this->registerJs(
    EcommerceTracker::addPaymentInfoJs(
        items:       $gaItems,
        value:       $orderTotal,
        paymentType: 'Transferencia Bancaria',
        coupon:      $couponCode,
    )
);
```

---

### Purchase (order confirmation)

```php
// views/shop/confirmation.php — fire once per order, guard with session flag
$this->registerJs(
    EcommerceTracker::purchaseJs(
        transactionId: $order['hash'],
        items:         $gaItems,
        value:         $order['total'],
        tax:           $order['tax'] ?? 0.0,
        shipping:      $order['shipping_cost'] ?? 0.0,
        currency:      'HNL',
        coupon:        $order['coupon_code'] ?? '',
        affiliation:   'StreetID Online',
    )
);
```

> **Important:** Guard the `purchase` event so it fires only once.
> Store a flag in the session or read it from the order's `confirmed_at` timestamp.

---

### Refund

```php
// Full refund
$this->registerJs(
    EcommerceTracker::refundJs($order['hash'], $order['total'])
);

// Partial refund (specific items)
$this->registerJs(
    EcommerceTracker::refundJs($order['hash'], 299.00, [
        EcommerceTracker::buildItem('SKU-001', 'Camiseta', 299.00, 1)
    ])
);
```

---

### Custom events

Use the low-level `event()` method for anything not covered above:

```php
$js = EcommerceTracker::event('search', [
    'search_term' => $query,
]);
$this->registerJs($js);
```

---

## Full layout example

```php
// views/layouts/main.php
use diincompany\yii2googleanalytics\GoogleAnalyticsWidget;

<?php $this->beginPage() ?>
<!DOCTYPE html>
<html>
<head>
    <?php $this->head() ?>
    <?php GoogleAnalyticsWidget::widget([
        'measurementId' => Yii::$app->params['gaId'],   // e.g. 'G-XXXXXXXXXX'
        'debugMode'     => YII_DEBUG,
    ]) ?>
</head>
```

Add `gaId` to `config/params.php` (or read from environment):

```php
// config/params.php
return [
    'gaId' => getenv('GA_MEASUREMENT_ID') ?: '',
    // ...
];
```

---

## E-commerce event reference

| Method | GA4 Event | When to fire |
|---|---|---|
| `viewItemListJs()` | `view_item_list` | Product list / category page loads |
| `selectItemJs()` | `select_item` | User clicks a product card |
| `viewItemJs()` | `view_item` | Product detail page loads |
| `addToCartJs()` | `add_to_cart` | Item added to cart |
| `removeFromCartJs()` | `remove_from_cart` | Item removed from cart |
| `viewCartJs()` | `view_cart` | Cart page loads |
| `beginCheckoutJs()` | `begin_checkout` | User starts checkout |
| `addShippingInfoJs()` | `add_shipping_info` | Shipping method selected |
| `addPaymentInfoJs()` | `add_payment_info` | Payment method selected |
| `purchaseJs()` | `purchase` | Order confirmation page |
| `refundJs()` | `refund` | Order refunded |
| `event()` | *(custom)* | Any custom GA4 event |

---

## License

MIT
