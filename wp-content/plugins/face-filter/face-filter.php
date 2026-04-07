<?php
/**
 * Plugin Name: Face Filter from WC Attributes
 * Description: Lấy dữ liệu option trực tiếp từ WooCommerce Attributes 
 * Author: Eyecarevn
 * Author URI: https://eyecarevn.com
 * Text Domain: face-filter
 * Version: 1.0.0
 * Requires Plugins: woocommerce
 */

class WC_Attribute_Face_Filter
{

    // Mapping step number -> attribute slug
    private $step_attributes = [
        1 => 'pa_gender',        // Giới tính
        2 => 'pa_face-shape',    // Form mặt
        3 => 'pa_frame-shape',   // Kiểu gọng
        4 => 'pa_material'       // Chất liệu
    ];

    public function init_conditionally()
    {
        if (is_admin()) {
            // Code chỉ chạy trong admin
        } else {
            // Code chỉ chạy ở frontend
            // Enqueue CSS/JS
            add_action('wp_enqueue_scripts', function () {
                // if (has_shortcode(get_post()->post_content, 'face_filter_wc')) {
                wp_enqueue_style('face-filter-css', plugin_dir_url(__FILE__) . 'css/popup-filter.css');
                wp_enqueue_script('face-filter-js', plugin_dir_url(__FILE__) . 'js/popup-filter-wc.js', ['jquery'], '1.0', true);
                wp_localize_script('face-filter-js', 'wcFaceFilter', [
                    'ajaxurl' => admin_url('admin-ajax.php'),
                    'shopUrl' => wc_get_page_permalink('shop')
                ]);
                // }
            });
            add_action('wp_footer', [$this, 'ff_content_from_wc_content'], 999);
            add_shortcode('face_filter_wc_content', [$this, 'ff_content_from_wc_content']);
            add_shortcode('face_filter_wc_button', [$this, 'ff_button_open_wc_shortcode']);
        }
    }

    /**
     * Lấy tất cả terms của một attribute
     */
    public function get_attribute_terms($attribute_slug)
    {
        $terms = get_terms([
            'taxonomy' => $attribute_slug,
            'hide_empty' => false,
            'orderby' => 'meta_value_num',
            'meta_key' => 'order', // nếu có custom order
        ]);

        $data = [];
        foreach ($terms as $term) {
            // Lấy thumbnail từ ACF hoặc meta field
            // $thumbnail_id = get_term_meta($term->term_id, 'thumbnail_id', true);
            // $image_url = $thumbnail_id ? wp_get_attachment_url($thumbnail_id) : '';
            // Flatsome swatch image    
            // echo '<pre>';

            // echo 'TERM: ' . $term->name . ' (' . $term->slug . ')' . "\n\n";

            // $all_meta = get_term_meta($term->term_id);

            // print_r($all_meta);

            // echo '</pre>';
            $image_id = get_term_meta($term->term_id, 'ux_image', true);

            // Fallback nếu không có
            if (!$image_id) {
                $image_id = get_term_meta($term->term_id, 'thumbnail_id', true);
            }

            $image_url = $image_id ? wp_get_attachment_url($image_id) : '';

            // Hoặc dùng plugin WooCommerce Attribute Thumbnail
            if (empty($image_url)) {
                $image_url = get_term_meta($term->term_id, 'pa_thumbnail', true);
            }

            $data[] = [
                'id' => $term->term_id,
                'slug' => $term->slug,
                'title' => $term->name,
                'description' => $term->description,
                'image' => $image_url,
                'count' => $term->count,
                'value' => $term->slug, // giá trị dùng cho filter URL
            ];
        }

        return $data;
    }

    /**
     * Lấy dữ liệu cho tất cả steps
     */
    public function get_all_steps_data()
    {
        $data = [];
        foreach ($this->step_attributes as $step => $attribute) {
            $data[$step] = [
                'attribute' => $attribute,
                'options' => $this->get_attribute_terms($attribute)
            ];
        }
        return $data;
    }

    /**
     * Xây dựng URL filter từ state
     */
    public function build_filter_url($state)
    {
        $params = [];

        // Gender (step 1)
        if (!empty($state['gender'])) {
            $params['filter_pa_gender'] = $state['gender'];
        }

        // Face shape (step 2)
        if (!empty($state['face_shape'])) {
            $params['filter_pa_face-shape'] = $state['face_shape'];
        }

        // Frame shape (step 3) - multiple values
        if (!empty($state['frame_shape']) && is_array($state['frame_shape'])) {
            $params['filter_pa_frame-shape'] = implode(',', $state['frame_shape']);
        }

        // Material (step 4) - multiple values
        if (!empty($state['material']) && is_array($state['material'])) {
            $params['filter_pa_material'] = implode(',', $state['material']);
        }

        $shop_url = wc_get_page_permalink('shop');
        return add_query_arg($params, $shop_url);
    }

    /**
     * Lấy URL hình anh hoặc nội dung SVG từ file path hoặc URL, với class và kích thước tùy chọn
     */
    public static function get_svg_or_img_full($file_path, $class = null, $wh = null)
    {
        // Nếu file_path là tên file đơn thuần (không có extension, không có path)
        // thì tự động tìm trong thư mục icons của theme/plugin
        if (strpos($file_path, '.') === false && strpos($file_path, '/') === false) {
            // Thử tìm trong các thư mục ưu tiên
            $possible_paths = [
                get_stylesheet_directory() . '/assets/icons/' . $file_path . '.svg',
                get_stylesheet_directory() . '/icons/' . $file_path . '.svg',
                get_template_directory() . '/assets/icons/' . $file_path . '.svg',
                plugin_dir_path(__FILE__) . 'assets/icons/' . $file_path . '.svg',
                plugin_dir_path(__FILE__) . 'icons/' . $file_path . '.svg',
            ];

            $found = false;
            foreach ($possible_paths as $path) {
                if (file_exists($path)) {
                    $file_path = $path;
                    $found = true;
                    break;
                }
            }

            if (!$found) {
                return '<!-- Icon not found: ' . esc_html($file_path) . ' -->';
            }
        }

        $file_dir = $file_path;

        // Nếu là URL uploads
        if (filter_var($file_path, FILTER_VALIDATE_URL)) {
            $uploads = wp_upload_dir();
            $base_url = $uploads['baseurl'];
            $base_dir = $uploads['basedir'];

            if (strpos($file_path, $base_url) === 0) {
                $relative_path = substr($file_path, strlen($base_url));
                $file_dir = $base_dir . $relative_path;
            } else {
                return '<!-- External or invalid URL: ' . esc_html($file_path) . ' -->';
            }
        }

        // Nếu là path tương đối
        if (!file_exists($file_dir)) {
            $file_dir = get_stylesheet_directory() . '/' . ltrim($file_path, '/');
        }

        // Nếu url của plugin
        if (!file_exists($file_dir)) {
            $file_dir = plugin_dir_path(__FILE__) . 'assets/' . ltrim($file_path, '/');
        }

        // Nếu vẫn không tồn tại
        if (!file_exists($file_dir)) {
            return '<!-- File not found: ' . esc_html($file_path) . ' -->';
        }

        $mime_type = mime_content_type($file_dir);
        $size = $wh && is_numeric($wh) ? intval($wh) : 24;
        $width = $height = $size;

        // Nếu là SVG
        if (in_array($mime_type, ['image/svg+xml', 'image/svg'])) {
            $svg_content = file_get_contents($file_dir);
            if (!$svg_content) {
                return '<!-- SVG empty: ' . htmlspecialchars($file_path) . ' -->';
            }

            $file_name = pathinfo($file_dir, PATHINFO_FILENAME);
            $final_class = $class ? esc_attr($class) : 'icon-svg-' . sanitize_title($file_name);

            // Xử lý thẻ SVG
            $svg_content = preg_replace_callback('/<svg\b([^>]*)>/i', function ($m) use ($final_class, $width, $height) {
                $attrs = $m[1];

                // Xóa các thuộc tính cũ
                $attrs = preg_replace('/\bclass=["\'][^"\']*["\']/', '', $attrs);
                $attrs = preg_replace('/\bfill=["\'][^"\']*["\']/', '', $attrs);
                $attrs = preg_replace('/\bwidth=["\'][^"\']*["\']/', '', $attrs);
                $attrs = preg_replace('/\bheight=["\'][^"\']*["\']/', '', $attrs);

                // Thêm thuộc tính mới
                $attrs .= ' class="' . $final_class . '"';
                $attrs .= ' fill="currentColor"';
                $attrs .= ' width="' . $width . '"';
                $attrs .= ' height="' . $height . '"';

                if (!preg_match('/\bviewBox=["\']/', $attrs)) {
                    $attrs .= ' viewBox="0 0 ' . $width . ' ' . $height . '"';
                }

                return '<svg' . $attrs . '>';
            }, $svg_content);

            // Xử lý các phần tử bên trong
            $svg_content = preg_replace_callback(
                '/<(path|rect|circle|ellipse|polygon|polyline|line)\b([^>]*)>/i',
                function ($m) {
                    $tag = $m[1];
                    $attr = $m[2];

                    // Chuyển fill (trừ khi là none hoặc url)
                    if (preg_match('/\bfill=["\']([^"\']+)["\']/', $attr, $match)) {
                        if ($match[1] !== 'none' && stripos($match[1], 'url(') === false) {
                            $attr = preg_replace('/\bfill=["\'][^"\']*["\']/', 'fill="currentColor"', $attr);
                        }
                    }

                    // Chuyển stroke
                    if (preg_match('/\bstroke=["\']([^"\']+)["\']/', $attr, $match)) {
                        if ($match[1] !== 'none' && stripos($match[1], 'url(') === false) {
                            $attr = preg_replace('/\bstroke=["\'][^"\']*["\']/', 'stroke="currentColor"', $attr);
                        }
                    }

                    return '<' . $tag . $attr . '>';
                },
                $svg_content
            );

            return $svg_content;
        }

        // Nếu không phải SVG → trả về <img>
        $file_uri = str_replace(get_stylesheet_directory(), get_stylesheet_directory_uri(), $file_dir);
        if (!filter_var($file_uri, FILTER_VALIDATE_URL)) {
            $file_uri = home_url(str_replace(ABSPATH, '', $file_dir));
        }

        $img_attr = $class ? ' class="' . esc_attr($class) . '"' : '';
        $img_attr .= ' width="' . $width . '" height="' . $height . '"';
        return '<img src="' . esc_url($file_uri) . '"' . $img_attr . ' alt="">';
    }


    // Shortcode
    public function ff_button_open_wc_shortcode()
    {

        ob_start();
        // id="openFaceFilterBtn"
        ?>
        <button class="open-filter-btn">
            <?php echo WC_Attribute_Face_Filter::get_svg_or_img_full('filter', 'filter-icon', 20); ?>Tìm kính phù hợp
        </button>
        <?php
        return ob_get_clean();
    }


    public function ff_content_from_wc_content()
    {
        $steps_data = $this->get_all_steps_data();
        ob_start();
        ?>
        <div id="faceFilterPopup" class="filter-popup" data-step="1" style="display:none;">
            <div class="popup-overlay"></div>
            <div class="popup-container">
                <div class="nav-buttons">
                    <button class="back-btn" style="display:none;">
                        <?php echo WC_Attribute_Face_Filter::get_svg_or_img_full('back', 'back-icon', 20); ?>
                        Quay lại
                    </button>
                </div>
                <button class="close-popup">
                    <?php echo WC_Attribute_Face_Filter::get_svg_or_img_full('close', 'close-icon', 24); ?>
                </button>
                <div class="progress-bar">
                    <div class="progress-fill"></div>
                </div>
                <div class="steps-container">

                    <!-- Step 1: Gender -->
                    <div class="step active" data-step="1" data-attribute="pa_gender">
                        <h2>Giới tính của bạn?</h2>
                        <div class="options pa_gender">
                            <?php foreach ($steps_data[1]['options'] as $opt): ?>
                                <div class="option-card" data-value="<?php echo esc_attr($opt['value']); ?>"
                                    data-slug="<?php echo esc_attr($opt['slug']); ?>">
                                    <?php if ($opt['image']): ?>
                                        <img src="<?php echo esc_url($opt['image']); ?>" alt="<?php echo esc_attr($opt['title']); ?>"
                                            class="option-image">
                                    <?php endif; ?>
                                    <div class="option-title">
                                        <?php echo esc_html($opt['title']); ?>
                                    </div>
                                    <?php if ($opt['description']): ?>
                                        <div class="option-desc">
                                            <?php echo esc_html($opt['description']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Step 2: Face shape -->
                    <div class="step" data-step="2" data-attribute="pa_face-shape">
                        <h2>Đâu là form mặt của bạn?</h2>
                        <div class="options pa_face-shape">
                            <?php foreach ($steps_data[2]['options'] as $opt): ?>
                                <div class="option-card" data-value="<?php echo esc_attr($opt['value']); ?>"
                                    data-slug="<?php echo esc_attr($opt['slug']); ?>">
                                    <?php if ($opt['image']): ?>
                                        <img src="<?php echo esc_url($opt['image']); ?>" alt="<?php echo esc_attr($opt['title']); ?>"
                                            class="option-image">
                                    <?php endif; ?>
                                    <div class="option-title">
                                        <?php echo esc_html($opt['title']); ?>
                                    </div>
                                    <div class="option-desc">
                                        <?php echo esc_html($opt['description']); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="step-buttons">
                            <button class="skip-btn">
                                <?php echo WC_Attribute_Face_Filter::get_svg_or_img_full('skip', 'skip-icon', 20); ?>Bỏ qua
                            </button>
                            <button class="continue-btn">Tiếp tục
                                <?php echo WC_Attribute_Face_Filter::get_svg_or_img_full('continue', 'continue-icon', 20); ?>
                            </button>
                        </div>
                    </div>

                    <!-- Step 3: Frame shape (multi) -->
                    <div class="step" data-step="3" data-attribute="pa_frame-shape">
                        <h2>Kiểu gọng bạn thích?</h2>
                        <div class="options multi pa_frame-shape">
                            <?php foreach ($steps_data[3]['options'] as $opt): ?>
                                <div class="option-card" data-value="<?php echo esc_attr($opt['value']); ?>"
                                    data-slug="<?php echo esc_attr($opt['slug']); ?>">
                                    <?php if ($opt['image']): ?>
                                        <img src="<?php echo esc_url($opt['image']); ?>" alt="<?php echo esc_attr($opt['title']); ?>"
                                            class="option-image">
                                    <?php endif; ?>
                                    <div class="option-title">
                                        <?php echo esc_html($opt['title']); ?>
                                    </div>
                                    <div class="option-desc">
                                        <?php echo esc_html($opt['description']); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="step-buttons">
                            <button class="skip-btn">
                                <?php echo WC_Attribute_Face_Filter::get_svg_or_img_full('skip', 'skip-icon', 20); ?>Bỏ
                                qua
                            </button>
                            <button class="continue-btn">Tiếp tục
                                <?php echo WC_Attribute_Face_Filter::get_svg_or_img_full('continue', 'continue-icon', 20); ?>
                            </button>
                        </div>
                    </div>

                    <!-- Step 4: Material (multi) -->
                    <div class="step" data-step="4" data-attribute="pa_material">
                        <h2>Chất liệu yêu thích?</h2>
                        <div class="options multi pa_material">
                            <?php foreach ($steps_data[4]['options'] as $opt): ?>
                                <div class="option-card" data-value="<?php echo esc_attr($opt['value']); ?>"
                                    data-slug="<?php echo esc_attr($opt['slug']); ?>">
                                    <?php if ($opt['image']): ?>
                                        <img src="<?php echo esc_url($opt['image']); ?>" alt="<?php echo esc_attr($opt['title']); ?>"
                                            class="option-image">
                                    <?php endif; ?>
                                    <div class="option-title">
                                        <?php echo esc_html($opt['title']); ?>
                                    </div>
                                    <div class="option-desc">
                                        <?php echo esc_html($opt['description']); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="step-buttons">
                            <button class="skip-btn">
                                <?php echo WC_Attribute_Face_Filter::get_svg_or_img_full('skip', 'skip-icon', 20); ?>Bỏ qua
                            </button>
                            <button class="continue-btn">Xem kết quả
                                <?php echo WC_Attribute_Face_Filter::get_svg_or_img_full('continue', 'continue-icon', 20); ?>
                            </button>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <div id="filterLoading" class="filter-loading" style="display:none;">
            <div class="spinner"></div>
            <p>Đang tìm kiếm sản phẩm phù hợp...</p>
        </div>

        <?php
        // Pass data to JS
        echo '<script>window.wcAttributeData = ' . json_encode($steps_data) . ';</script>';
        // echo '<script>window.wcAttributeSelected = ' . json_encode($selected_attributes) . ';</script>';
        echo ob_get_clean();
    }
}

add_action('plugins_loaded', function () {
    $wc_face_filter = new WC_Attribute_Face_Filter();
    $wc_face_filter->init_conditionally();
});