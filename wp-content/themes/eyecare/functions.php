<?php
// Add custom Theme Functions here
//Remove the REST API endpoint.
remove_action('rest_api_init', 'wp_oembed_register_route');

// Turn off oEmbed auto discovery.
add_filter('embed_oembed_discover', '__return_false');

//Don't filter oEmbed results.
remove_filter('oembed_dataparse', 'wp_filter_oembed_result', 10);

//Remove oEmbed discovery links.
remove_action('wp_head', 'wp_oembed_add_discovery_links');

//Remove oEmbed JavaScript from the front-end and back-end.
remove_action('wp_head', 'wp_oembed_add_host_js');

//=======Tắt XML-RPC
add_filter('xmlrpc_enabled', '__return_false');
// add_filter('wp_headers', 'ldn_remove_x_pingback');
add_filter('wpcf7_autop_or_not', '__return_false');
add_filter('pings_open', '__return_false', 9999);
add_filter('pre_update_option_enable_xmlrpc', '__return_false');
add_filter('pre_option_enable_xmlrpc', '__return_zero');

// Xóa ô mô tả mặc định trong form chỉnh sửa danh mục sản phẩm
remove_filter('pre_term_description', 'wp_filter_kses', 9999);
remove_filter('term_description', 'wp_kses_data', 9999);
wp_enqueue_script('custome-script', get_stylesheet_directory_uri() . '/script.js', array('jquery'), '', true);


/* Xóa thông báo Bản Quyền Flatsome */
delete_option('flatsome_wupdates');
add_action('init', function () {
    remove_action('tgmpa_register', 'flatsome_register_required_plugins');
    remove_action('admin_notices', 'flatsome_maintenance_admin_notice');
});

/* Xóa các thông báo khó chịu của Woocommerce */
add_action('admin_head', function () {
    echo '<style>.notice-info,#woocommerce-embedded-root,.woocommerce-message.updated{display: none;}#wpbody{margin-top: 10px !important;}#wp-content-editor-tools{background-color: #f0f0f1 !important;}</style>';
});

/* Xóa các Size hình ảnh mặc định của WordPress */
function realdev_remove_default_image_sizes($sizes)
{
    unset($sizes['large']);
    unset($sizes['thumbnail']);
    unset($sizes['medium']);
    unset($sizes['medium_large']);
    unset($sizes['1536x1536']);
    unset($sizes['2048x2048']);
    return $sizes;
}
add_filter('intermediate_image_sizes_advanced', 'realdev_remove_default_image_sizes');

/*=======Xoa css block WordPress khong su dung */
// Fully Disable Gutenberg editor.
add_filter('use_block_editor_for_post_type', '__return_false', 10);
// Don't load Gutenberg-related stylesheets.
add_action('wp_enqueue_scripts', 'remove_block_css', 100);
function remove_block_css()
{
    wp_dequeue_style('wp-block-library');
    wp_dequeue_style('wp-block-library-theme');
    wp_dequeue_style('wc-block-style');
}
add_action('wp_footer', 'remove_wc_blocks_style_footer', PHP_INT_MAX);
function remove_wc_blocks_style_footer()
{
    wp_dequeue_style('wc-blocks-style');
    wp_deregister_style('wc-blocks-style');
}
add_filter('style_loader_tag', 'remove_wc_blocks_style_tag', PHP_INT_MAX, 2);
function remove_wc_blocks_style_tag($html, $handle)
{
    if ($handle === 'wc-blocks-style') {
        return '';
    }
    return $html;
}

//=======Dịch các từ tiếng anh sang tiếng việt
function my_custom_translations($strings)
{
    $text = array(
        'Quick View' => 'Xem nhanh',
        'View more' => 'Xem thêm',
        'Mô tả' => 'Mô tả sản phẩm',
        'SHOPPING CART' => 'Giỏ hàng',
        'CHECKOUT DETAILS' => 'Thông tin thanh toán',
        'ORDER COMPLETE' => 'Hoàn tất đặt hàng',
        'CATEGORY ARCHIVES' => 'Chuyên mục',
        'MY ACCOUNT' => 'Tài khoản của tôi',
        'Đọc tiếp' => 'Xem thêm',
        'Lọc' => 'Bộ lọc',
    );
    $strings = str_ireplace(array_keys($text), $text, $strings);
    return $strings;
}
add_filter('gettext', 'my_custom_translations', 20);

function rm_breadcrumbs()
{
    if (!is_home()) {
        if (function_exists('rank_math_the_breadcrumbs')) {
            ?>
            <div class="row row-large row-divided row-breadcrumb">
                <div class="large-12 col my-breadcrumbs" style="padding-bottom: 0; text-align: center;">
                    <?php rank_math_the_breadcrumbs(); ?>
                </div>
            </div>
            <?php
        }
    }
}

add_action('flatsome_before_blog', 'rm_breadcrumbs');
add_action('flatsome_before_page_content', 'rm_breadcrumbs');
// add_action('flatsome_before_page', 'rm_breadcrumbs');
add_shortcode('rm_breadcrumbs', 'rm_breadcrumbs');
include_once get_stylesheet_directory() . '/inc/shortcodes/blog_posts.php';

add_action('woocommerce_after_add_to_cart_form', function () {
    echo do_shortcode('[block id="chinh-sach-chi-tiet-sp-cua-shop"]');
});

add_filter('woocommerce_checkout_fields', 'custom_remove_checkout_fields');
function custom_remove_checkout_fields($fields)
{

    // BILLING
    unset($fields['billing']['billing_company']);
    unset($fields['billing']['billing_address_2']);
    unset($fields['billing']['billing_postcode']);
    unset($fields['billing']['billing_country']);
    unset($fields['billing']['billing_state']);

    // SHIPPING
    unset($fields['shipping']['shipping_company']);
    unset($fields['shipping']['shipping_address_2']);

    // ORDER NOTE
    unset($fields['order']['order_comments']);

    return $fields;
}
add_filter('woocommerce_checkout_fields', 'minimal_checkout_fields');
function minimal_checkout_fields($fields)
{

    // reset billing
    foreach ($fields['billing'] as $key => $value) {
        unset($fields['billing'][$key]);
    }

    // Họ tên
    $fields['billing']['billing_first_name'] = [
        'label' => 'Họ tên',
        'required' => true,
        'class' => ['form-row-wide'],
        'priority' => 10,
    ];

    // SĐT
    $fields['billing']['billing_phone'] = [
        'label' => 'Số điện thoại',
        'required' => true,
        'class' => ['form-row-wide'],
        'priority' => 20,
    ];

    // EMAIL (thêm lại ở đây)
    $fields['billing']['billing_email'] = [
        'label' => 'Email',
        'required' => false, // hoặc true nếu cần
        'class' => ['form-row-wide'],
        'priority' => 25,
    ];

    // Địa chỉ
    $fields['billing']['billing_address_1'] = [
        'label' => 'Địa chỉ',
        'required' => true,
        'class' => ['form-row-wide'],
        'priority' => 30,
    ];

    return $fields;
}
add_filter('woocommerce_checkout_fields', 'custom_optional_fields');
function custom_optional_fields($fields)
{

    $fields['billing']['billing_email']['required'] = false;

    return $fields;
}
add_filter('woocommerce_cart_needs_shipping_address', '__return_false');
add_filter('woocommerce_form_field', 'remove_all_optional_text', 10, 4);
function remove_all_optional_text($field, $key, $args, $value)
{
    return str_replace('(optional)', '', $field);
}

// add_action('init', 'eyecare_import_quiz_attributes_full');

function eyecare_import_quiz_attributes_full()
{

    if (!function_exists('wc_create_attribute'))
        return;

    $attributes = [

        'gender' => [
            'label' => 'Giới tính',
            'terms' => [
                'nam' => 'Nam',
                'nu' => 'Nữ',
            ]
        ],

        'face-shape' => [
            'label' => 'Form mặt',
            'terms' => [
                'tron' => 'Tròn',
                'goc-canh' => 'Góc cạnh',
                'trai-xoan' => 'Trái xoan',
                'vuong' => 'Vuông',
                'kim-cuong' => 'Kim cương',
                'trai-tim' => 'Trái tim',
            ]
        ],

        'frame-shape' => [
            'label' => 'Dáng kính',
            'terms' => [
                'mat-meo' => 'Mắt mèo',
                'oval' => 'Tròn Oval',
                'vuong-chu-nhat' => 'Vuông chữ nhật',
                'vuong-tron' => 'Vuông tròn',
                'tron' => 'Tròn tròn',
                'vuong' => 'Vuông vuông',
                'tron-canh' => 'Tròn cạnh',
                'dac-biet' => 'Đặc biệt',
                'da-giac' => 'Đa giác',
            ]
        ],

        'material' => [
            'label' => 'Vật liệu',
            'terms' => [
                'nhua-cung' => 'Nhựa cứng',
                'kim-loai' => 'Kim loại',
                'nhua-kim-loai' => 'Nhựa pha kim loại',
                'nhua-deo' => 'Nhựa dẻo',
                'nhua-cang-titan' => 'Nhựa càng titan',
                'nhua-ultem' => 'Nhựa Ultem',
                'acetate' => 'Nhựa Acetate',
                'titanium' => 'Kim loại Titan',
                'thep-khong-gi' => 'Kim loại thép không gỉ',
            ]
        ]

    ];

    foreach ($attributes as $slug => $attr) {

        $taxonomy = 'pa_' . $slug;

        // 1. Tạo attribute nếu chưa có
        if (!taxonomy_exists($taxonomy)) {

            wc_create_attribute([
                'name' => $attr['label'],
                'slug' => $slug,
                'type' => 'select',
                'order_by' => 'menu_order',
                'has_archives' => false
            ]);

            register_taxonomy(
                $taxonomy,
                ['product'],
                [
                    'hierarchical' => false,
                    'label' => $attr['label'],
                    'query_var' => true,
                    'rewrite' => false,
                ]
            );
        }

        // 2. Thêm / update terms (label đẹp)
        foreach ($attr['terms'] as $term_slug => $term_name) {

            $existing = term_exists($term_slug, $taxonomy);

            if (!$existing) {
                wp_insert_term($term_name, $taxonomy, [
                    'slug' => $term_slug
                ]);
            } else {
                // Update lại label nếu đã tồn tại
                wp_update_term($existing['term_id'], $taxonomy, [
                    'name' => $term_name
                ]);
            }
        }
    }

    // Clear cache + rewrite
    delete_transient('wc_attribute_taxonomies');
    flush_rewrite_rules();
}

add_action('flatsome_before_mobile_sidebar', function () {
    echo '<div class="custom-mobile-top">Nội dung trước menu</div>';
});

add_action('admin_menu', function () {
    if (!current_user_can('administrator')) {
        remove_menu_page('ai1wm_export'); // Export
        remove_menu_page('ai1wm_import'); // Import
    }
}, 999);

add_action('admin_init', function () {
    if (!current_user_can('administrator')) {
        if (isset($_GET['page']) && strpos($_GET['page'], 'ai1wm') !== false) {
            wp_die('Bạn không có quyền truy cập.');
        }
    }
});