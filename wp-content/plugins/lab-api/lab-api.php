<?php
/**
 * Plugin Name: Lab API
 * Description: Custom WooCommerce REST API endpoints — products with purity level, orders with compliance status.
 * Version:     1.0.0
 * Author:      Lab Store
 * Text Domain: lab-api
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
  exit;
}

// -------------------------------------------------------
// NAMESPACE & VERSION
//   All routes live under:
//   /wp-json/lab/v1/...
// -------------------------------------------------------
define('LAB_API_NAMESPACE', 'lab/v1');

// -------------------------------------------------------
// REGISTER ROUTES
//   Hooked on rest_api_init so the REST server is ready.
// -------------------------------------------------------
add_action('rest_api_init', function (): void {

  // --------------------------------------------------
  // 1. PRODUCTS
  //    GET  /wp-json/lab/v1/products          – list
  //    GET  /wp-json/lab/v1/products/{id}     – single
  // --------------------------------------------------
  register_rest_route(LAB_API_NAMESPACE, '/products', [
    'methods' => WP_REST_Server::READABLE,
    'callback' => 'lab_api_get_products',
    'permission_callback' => 'lab_api_permission',
    'args' => [
      'per_page' => [
        'description' => __('Number of products per page (1-100).', 'lab-api'),
        'type' => 'integer',
        'default' => 20,
        'minimum' => 1,
        'maximum' => 100,
        'sanitize_callback' => 'absint',
      ],
      'page' => [
        'description' => __('Page number.', 'lab-api'),
        'type' => 'integer',
        'default' => 1,
        'minimum' => 1,
        'sanitize_callback' => 'absint',
      ],
      'search' => [
        'description' => __('Filter products by name (partial match).', 'lab-api'),
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
      ],
      'min_purity' => [
        'description' => __('Filter products with purity level >= this value.', 'lab-api'),
        'type' => 'number',
        'sanitize_callback' => 'floatval',
      ],
    ],
  ]);

  register_rest_route(LAB_API_NAMESPACE, '/products/(?P<id>\d+)', [
    'methods' => WP_REST_Server::READABLE,
    'callback' => 'lab_api_get_product',
    'permission_callback' => 'lab_api_permission',
    'args' => [
      'id' => [
        'description' => __('Product ID.', 'lab-api'),
        'type' => 'integer',
        'required' => true,
      ],
    ],
  ]);

  // --------------------------------------------------
  // 2. ORDERS
  //    GET  /wp-json/lab/v1/orders            – list  (auth required)
  //    GET  /wp-json/lab/v1/orders/{id}       – single (auth required)
  // --------------------------------------------------
  register_rest_route(LAB_API_NAMESPACE, '/orders', [
    'methods' => WP_REST_Server::READABLE,
    'callback' => 'lab_api_get_orders',
    'permission_callback' => 'lab_api_auth_required',
    'args' => [
      'per_page' => [
        'description' => __('Number of orders per page (1-100).', 'lab-api'),
        'type' => 'integer',
        'default' => 20,
        'minimum' => 1,
        'maximum' => 100,
        'sanitize_callback' => 'absint',
      ],
      'page' => [
        'description' => __('Page number.', 'lab-api'),
        'type' => 'integer',
        'default' => 1,
        'minimum' => 1,
        'sanitize_callback' => 'absint',
      ],
      'status' => [
        'description' => __('Filter by order status (e.g. processing, completed).', 'lab-api'),
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
      ],
      'compliance' => [
        'description' => __('Filter by research acknowledgement: yes or no.', 'lab-api'),
        'type' => 'string',
        'enum' => ['yes', 'no'],
      ],
    ],
  ]);

  register_rest_route(LAB_API_NAMESPACE, '/orders/(?P<id>\d+)', [
    'methods' => WP_REST_Server::READABLE,
    'callback' => 'lab_api_get_order',
    'permission_callback' => 'lab_api_auth_required',
    'args' => [
      'id' => [
        'description' => __('Order ID.', 'lab-api'),
        'type' => 'integer',
        'required' => true,
      ],
    ],
  ]);

});

// -------------------------------------------------------
// PERMISSION CALLBACKS
// -------------------------------------------------------

/**
 * Products endpoint: public read access.
 * You can tighten this to require auth if needed.
 */
function lab_api_permission(): bool
{
  return true;
}

/**
 * Orders endpoint: requires the caller to be logged in
 * and have the 'edit_shop_orders' capability (shop manager / admin).
 */
function lab_api_auth_required(): bool
{
  return current_user_can('edit_shop_orders');
}

// -------------------------------------------------------
// HANDLER: GET /lab/v1/products
// -------------------------------------------------------
function lab_api_get_products(WP_REST_Request $request): WP_REST_Response
{

  $per_page = $request->get_param('per_page');
  $page = $request->get_param('page');
  $search = $request->get_param('search');
  $min_purity = $request->get_param('min_purity');

  $args = [
    'status' => 'publish',
    'limit' => $per_page,
    'page' => $page,
    'paginate' => true,
    'orderby' => 'date',
    'order' => 'DESC',
  ];

  if (!empty($search)) {
    $args['s'] = $search;
  }

  // Filter by minimum purity via meta_query when requested.
  if ($min_purity !== null) {
    $args['meta_query'] = [
      [
        'key' => '_purity_level',
        'value' => $min_purity,
        'compare' => '>=',
        'type' => 'DECIMAL',
      ],
    ];
  }

  $results = wc_get_products($args);
  $products = array_map('lab_api_format_product', $results->products);

  $response = new WP_REST_Response($products, 200);
  $response->header('X-WP-Total', (int) $results->total);
  $response->header('X-WP-TotalPages', (int) $results->max_num_pages);

  return $response;
}

// -------------------------------------------------------
// HANDLER: GET /lab/v1/products/{id}
// -------------------------------------------------------
function lab_api_get_product(WP_REST_Request $request): WP_REST_Response
{

  $product = wc_get_product($request->get_param('id'));

  if (!$product || $product->get_status() !== 'publish') {
    return new WP_REST_Response(
      ['code' => 'not_found', 'message' => __('Product not found.', 'lab-api')],
      404
    );
  }

  return new WP_REST_Response(lab_api_format_product($product), 200);
}

// -------------------------------------------------------
// HANDLER: GET /lab/v1/orders
// -------------------------------------------------------
function lab_api_get_orders(WP_REST_Request $request): WP_REST_Response
{

  $per_page = $request->get_param('per_page');
  $page = $request->get_param('page');
  $status = $request->get_param('status');
  $compliance = $request->get_param('compliance');

  $args = [
    'limit' => $per_page,
    'page' => $page,
    'paginate' => true,
    'orderby' => 'date',
    'order' => 'DESC',
  ];

  if (!empty($status)) {
    $args['status'] = $status;
  }

  // Filter by research acknowledgement meta when requested.
  if (!empty($compliance)) {
    $args['meta_key'] = '_billing_research_acknowledgement';
    $args['meta_value'] = $compliance;
  }

  $results = wc_get_orders($args);
  $orders = array_map('lab_api_format_order', $results->orders);

  $response = new WP_REST_Response($orders, 200);
  $response->header('X-WP-Total', (int) $results->total);
  $response->header('X-WP-TotalPages', (int) $results->max_num_pages);

  return $response;
}

// -------------------------------------------------------
// HANDLER: GET /lab/v1/orders/{id}
// -------------------------------------------------------
function lab_api_get_order(WP_REST_Request $request): WP_REST_Response
{

  $order = wc_get_order($request->get_param('id'));

  if (!$order) {
    return new WP_REST_Response(
      ['code' => 'not_found', 'message' => __('Order not found.', 'lab-api')],
      404
    );
  }

  return new WP_REST_Response(lab_api_format_order($order), 200);
}

// -------------------------------------------------------
// FORMATTER: WC_Product → array
// -------------------------------------------------------
function lab_api_format_product(WC_Product $product): array
{

  $purity = get_post_meta($product->get_id(), '_purity_level', true);

  return [
    'id' => $product->get_id(),
    'name' => $product->get_name(),
    'slug' => $product->get_slug(),
    'sku' => $product->get_sku(),
    'status' => $product->get_status(),
    'description' => wp_strip_all_tags($product->get_description()),
    'short_description' => wp_strip_all_tags($product->get_short_description()),
    'price' => $product->get_price(),
    'regular_price' => $product->get_regular_price(),
    'sale_price' => $product->get_sale_price(),
    'stock_status' => $product->get_stock_status(),
    'stock_quantity' => $product->get_stock_quantity(),
    'purity_level' => $purity !== '' ? (float) $purity : null,
    'categories' => array_map(function ($term) {
      return ['id' => $term->term_id, 'name' => $term->name, 'slug' => $term->slug];
    }, get_the_terms($product->get_id(), 'product_cat') ?: []),
    'images' => array_map(function ($image_id) {
      return [
        'id' => $image_id,
        'src' => wp_get_attachment_url($image_id),
        'alt' => get_post_meta($image_id, '_wp_attachment_image_alt', true),
      ];
    }, array_filter(array_merge(
        [$product->get_image_id()],
        $product->get_gallery_image_ids()
      ))),
    'permalink' => get_permalink($product->get_id()),
    'date_created' => $product->get_date_created()?->date('c'),
    'date_modified' => $product->get_date_modified()?->date('c'),
  ];
}

// -------------------------------------------------------
// FORMATTER: WC_Order → array
// -------------------------------------------------------
function lab_api_format_order(WC_Order $order): array
{

  $compliance = get_post_meta($order->get_id(), '_billing_research_acknowledgement', true);

  return [
    'id' => $order->get_id(),
    'order_number' => $order->get_order_number(),
    'status' => $order->get_status(),
    'currency' => $order->get_currency(),
    'total' => $order->get_total(),
    'subtotal' => $order->get_subtotal(),
    'total_tax' => $order->get_total_tax(),
    'shipping_total' => $order->get_shipping_total(),
    'research_acknowledged' => $compliance === 'yes',
    'customer' => [
      'id' => $order->get_customer_id(),
      'first_name' => $order->get_billing_first_name(),
      'last_name' => $order->get_billing_last_name(),
      'email' => $order->get_billing_email(),
      'phone' => $order->get_billing_phone(),
      'country' => $order->get_billing_country(),
      'city' => $order->get_billing_city(),
    ],
    'line_items' => array_map(function (WC_Order_Item_Product $item) {
      return [
        'product_id' => $item->get_product_id(),
        'name' => $item->get_name(),
        'quantity' => $item->get_quantity(),
        'subtotal' => $item->get_subtotal(),
        'total' => $item->get_total(),
        'sku' => $item->get_product() ? $item->get_product()->get_sku() : '',
        'purity_level' => $item->get_product()
          ? (get_post_meta($item->get_product_id(), '_purity_level', true) ?: null)
          : null,
      ];
    }, array_values($order->get_items())),
    'date_created' => $order->get_date_created()?->date('c'),
    'date_modified' => $order->get_date_modified()?->date('c'),
    'date_completed' => $order->get_date_completed()?->date('c'),
    'payment_method' => $order->get_payment_method(),
    'transaction_id' => $order->get_transaction_id(),
  ];
}
