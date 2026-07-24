<?php

// 1. Manage Product Tabs
add_filter('woocommerce_product_tabs', function($tabs) {
    $tab_list = ['description' => 10, 'ux_custom_tab' => 20, 'reviews' => 50];
    foreach($tab_list as $tab => $priority) {
        if(isset($tabs[$tab])) $tabs[$tab]['priority'] = $priority;
    }
    return $tabs;
}, 98);

add_filter('woocommerce_product_tabs', 'woo_remove_product_tabs', 99);
function woo_remove_product_tabs($tabs) {
    unset($tabs['additional_information'], $tabs['reviews']);
    return $tabs;
}

// 2. Force Reviews to Sort Newest to Oldest
add_filter('comments_clauses', function($clauses, $comment_query) {
    if ( is_admin() ) {
        return $clauses;
    }

    if ( isset( $comment_query->query_vars['post_type'] ) && 'product' === $comment_query->query_vars['post_type'] ) {
        $clauses['orderby'] = "comment_date_gmt DESC";
    }

    return $clauses;
}, 99, 2);

// 3. Inject Rating Summary and Reviews
add_action('woocommerce_after_single_product', 'your_theme_review_replacing_reviews_position');
function your_theme_review_replacing_reviews_position() {
    $pid = get_the_ID();
    if(!$pid) $pid = get_queried_object_id();
    $product = function_exists('wc_get_product') ? wc_get_product($pid) : false;
    
    if($product) {
        $rc = $product->get_rating_counts();
        $cnt = $product->get_review_count();
        $avg = $product->get_average_rating();
        ?>
        <div class="review-summary-grid">
            <div class="review-summary-score">
                <div class="big-rating-number"><?php echo number_format($avg, 1); ?></div>
                <div class="big-star-rating"><?php echo wc_get_rating_html($avg); ?></div>
                <div class="total-review-count">Based on <?php echo $cnt; ?> reviews</div>
            </div>
            <div class="review-summary-bars">
                <?php 
                for($i = 5; $i >= 1; $i--):
                    $c = isset($rc[$i]) ? $rc[$i] : 0;
                    $p = $cnt > 0 ? ($c / $cnt) * 100 : 0;
                ?>
                <div class="summary-bar-item">
                    <span class="star-num"><?php echo $i; ?> Star</span>
                    <div class="bar-track">
                        <div class="bar-progress" style="width:<?php echo $p; ?>%;"></div>
                    </div>
                    <span class="bar-pct"><?php echo round($p); ?>%</span>
                </div>
                <?php endfor; ?>
            </div>
        </div>
        <?php 
    }
    comments_template();
}

// 4. Custom Stock Filter Widget
add_action('widgets_init', function() {
    register_widget('Stock_Filter_Widget');
});

class Stock_Filter_Widget extends WP_Widget {
    function __construct() {
        parent::__construct('stock_filter_widget', 'Stock Filter', ['description' => 'Filter products by stock status Nguyen Lan.']);
    }

    public function widget($args, $instance) {
        echo $args['before_widget'];
        if(!empty($instance['title'])) echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
        $queried = get_queried_object();
        $current_cat = is_product_category() && isset($queried->slug) ? $queried->slug : '';
        ?>
        <div class="stock-filter-widget" data-current-cat="<?php echo esc_attr($current_cat); ?>">
            <form class="stock-filter-form">
                <label><input type="radio" name="stock_status" value="" checked> All</label><br>
                <label><input type="radio" name="stock_status" value="instock"> In Stock</label><br>
                <label><input type="radio" name="stock_status" value="outofstock"> Out of Stock</label><br>
                <label><input type="radio" name="stock_status" value="onbackorder"> On Backorder</label>
            </form>
        </div>
        <div class="stock-filter-results" aria-live="polite" aria-atomic="true"></div>
        <script type="text/javascript">
        jQuery(document).ready(function($){
            function getProductsTarget() {
                var $target = $('.products');
                if (!$target.length) {
                    $target = $('.woocommerce .products').first();
                }
                if (!$target.length) {
                    $target = $('.woocommerce');
                }
                return $target;
            }

            $('.stock-filter-widget .stock-filter-form input').change(function(){
                var stock_status = $(this).val(),
                    category = $(this).closest('.stock-filter-widget').data('current-cat');
                if(!category){
                    var matches = $('body').attr('class').match(/term-([^\s]+)/);
                    category = matches ? matches[1] : '';
                }

                var $target = getProductsTarget();
                var $fallback = $('.stock-filter-results');

                if ($target.length) {
                    $target.addClass('loading');
                } else if ($fallback.length) {
                    $fallback.addClass('loading');
                }

                $.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    dataType: 'json',
                    data: { action: 'filter_stock_ajax_nguyenlan', stock_status: stock_status, category: category },
                    success: function(response){
                        var content = '<p class="woocommerce-info">No products found matching your selection.</p>';
                        if (response && response.success && response.data && response.data.html) {
                            content = response.data.html;
                        }

                        if ($target.length) {
                            $target.html(content).removeClass('loading');
                        } else if ($fallback.length) {
                            $fallback.html(content).removeClass('loading');
                        } else {
                            console.warn('Stock filter: no target container found to render products.');
                        }
                    },
                    error: function() {
                        var errorContent = '<p class="woocommerce-info">Unable to retrieve products. Please try again.</p>';
                        if ($target.length) {
                            $target.html(errorContent).removeClass('loading');
                        } else if ($fallback.length) {
                            $fallback.html(errorContent).removeClass('loading');
                        } else {
                            console.warn('Stock filter: unable to render error message, no target container found.');
                        }
                    }
                });
            });
        });
        </script>
        <?php 
        echo $args['after_widget'];
    }

    public function form($instance) {
        $title = !empty($instance['title']) ? $instance['title'] : 'Stock Filter';
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>">Title:</label>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('title')); ?>" name="<?php echo esc_attr($this->get_field_name('title')); ?>" type="text" value="<?php echo esc_attr($title); ?>">
        </p>
        <?php
    }

    public function update($new_instance, $old_instance) {
        $instance = [];
        $instance['title'] = !empty($new_instance['title']) ? sanitize_text_field($new_instance['title']) : '';
        return $instance;
    }
}

add_action('wp_ajax_filter_stock_ajax_nguyenlan', 'filter_stock_ajax_nguyenlan_callback');
add_action('wp_ajax_nopriv_filter_stock_ajax_nguyenlan', 'filter_stock_ajax_nguyenlan_callback');
add_action('wp_enqueue_scripts', 'stock_filter_widget_enqueue_styles');
function stock_filter_widget_enqueue_styles() {
    if ( is_admin() ) {
        return;
    }

    if ( ! is_active_widget( false, false, 'stock_filter_widget', true ) ) {
        return;
    }

    wp_enqueue_style(
        'stock-filter-widget',
        get_stylesheet_directory_uri() . '/assets/css/stock-filter-widget.css',
        [],
        filemtime( get_stylesheet_directory() . '/assets/css/stock-filter-widget.css' )
    );
}
function filter_stock_ajax_nguyenlan_callback() {
    $args = ['post_type' => 'product', 'posts_per_page' => -1, 'post_status' => 'publish'];
    if (! empty( $_POST['stock_status'] )) {
        $args['meta_query'][] = ['key' => '_stock_status', 'value' => sanitize_text_field( wp_unslash( $_POST['stock_status'] ) ), 'compare' => '='];
    }
    if (! empty( $_POST['category'] )) {
        $args['tax_query'][] = ['taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => sanitize_text_field( wp_unslash( $_POST['category'] ) ), 'operator' => 'IN'];
    }

    $query = new WP_Query( $args );
    ob_start();
    if ( $query->have_posts() ) {
        woocommerce_product_loop_start();
        while ( $query->have_posts() ) {
            $query->the_post();
            wc_get_template_part( 'content', 'product' );
        }
        woocommerce_product_loop_end();
    } else {
        echo '<p class="woocommerce-info">No products found matching your selection.</p>';
    }
    wp_reset_postdata();

    wp_send_json_success( ['html' => ob_get_clean()] );
}
function hifinage_dynamic_5star_reviews_slider($a){$a=shortcode_atts(['limit'=>10],$a,'dynamic_5star_reviews');$r=get_comments(['status'=>'approve','post_type'=>'product','number'=>$a['limit']*3,'meta_query'=>[['key'=>'rating','value'=>'5','compare'=>'=']],'orderby'=>'comment_date','order'=>'DESC']);$f=[];foreach($r as $v){$p=wc_get_product($v->comment_post_ID);if($p&&$p->get_status()==='publish'&&$p->get_catalog_visibility()==='visible'){$f[]=$v;if(count($f)>=$a['limit'])break;}}if(empty($f))return '<p style="text-align:center;color:#64748b;">No matching 5-star reviews found.</p>';ob_start();echo '<div class="slider-wrapper relative dynamic-reviews-wrapper"><div class="slider row row-small slider-nav-circle slider-nav-outside" data-flickity-options=\'{"cellAlign":"left","wrapAround":true,"autoPlay":5000,"pageDots":true,"prevNextButtons":true,"contain":true}\'>';foreach($f as $v){echo '<div class="col medium-4 large-4"><div class="col-inner"><div class="custom-review-card"><div class="card-top-meta"><div class="card-avatar">'.get_avatar($v->comment_author_email,50).'</div><div class="card-author-box"><span class="card-author-name">'.esc_html($v->comment_author).'</span><span class="card-stars-row">★★★★★</span></div></div><div class="card-body-content"><p class="card-quote">"'.esc_html(wp_html_excerpt($v->comment_content,140,'...')).'"</p></div><div class="card-footer-link"><a href="'.esc_url(get_comment_link($v)).'" class="card-goto-product" target="_blank">Product: '.esc_html(get_the_title($v->comment_post_ID)).' <span>→</span></a></div></div></div></div>';}echo '</div></div>';return ob_get_clean();}add_shortcode('dynamic_5star_reviews','hifinage_dynamic_5star_reviews_slider');

/* Force disabled Add to Cart buttons to be unclickable and faded when the variable product is out of stock */
add_filter('woocommerce_variation_is_active','grey_out_out_of_stock_variations',10,2);function grey_out_out_of_stock_variations($a,$v){if(!$v->is_in_stock()){return false;}return $a;}
add_filter('woocommerce_is_purchasable','hide_btn_if_fully_out_of_stock',10,2);function hide_btn_if_fully_out_of_stock($a,$p){if(!$p->is_in_stock()){return false;}return $a;}
add_action('woocommerce_before_add_to_cart_button','display_oos_text');function display_oos_text(){global $product;if($product->is_type('variable')&&!$product->is_in_stock()){echo '<div style="color:red;font-weight:bold;margin-bottom:10px;">Out of Stock</div>';}}

// --- ABANDONED CART SYSTEM (WITH AUTO-RESTORE) ---

// 1. CAPTURE EMAIL FOR BLOCK CHECKOUT (SAFE VANILLA JS)
add_action( 'wp_footer', 'hifinage_capture_email_block_js' );
function hifinage_capture_email_block_js() {
    if ( is_checkout() ) {
        ?>
        <script type="text/javascript">
        document.addEventListener('DOMContentLoaded', function() {
            // Listen to the whole page so we don't interfere with WooCommerce Block loading
            document.body.addEventListener('focusout', function(e) {
                
                // If the user just clicked out of an email field
                if (e.target && e.target.tagName === 'INPUT' && e.target.type === 'email') {
                    var email = e.target.value;
                    
                    // Verify it looks like a real email address
                    if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                        
                        // Only send if we haven't already captured this exact email in this session
                        if (sessionStorage.getItem('hifinage_cart_captured') !== email) {
                            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                                method: 'POST',
                                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                                body: 'action=capture_abandoned_cart&email=' + encodeURIComponent(email)
                            }).then(() => {
                                sessionStorage.setItem('hifinage_cart_captured', email);
                            });
                        }
                    }
                }
            });
        });
        </script>
        <?php
    }
}

// 2. AJAX HANDLER: SAVE DATA
add_action( 'wp_ajax_nopriv_capture_abandoned_cart', 'hifinage_ajax_capture' );
add_action( 'wp_ajax_capture_abandoned_cart', 'hifinage_ajax_capture' ); // Added support for logged-in users
function hifinage_ajax_capture() {
    $email = sanitize_email($_POST['email']);
    if ( $email && WC()->cart && ! WC()->cart->is_empty() && WC()->session ) {
        $carts = get_option('hifinage_abandoned_carts', array());
        $sid = WC()->session->get_customer_id();

        if ( empty( $sid ) && method_exists( WC()->session, 'get_session_cookie' ) ) {
            $session_cookie = WC()->session->get_session_cookie();
            $sid = isset( $session_cookie[1] ) ? $session_cookie[1] : '';
        }

        if ( $sid ) {
            $items = [];
            foreach ( WC()->cart->get_cart() as $item ) {
                $items[] = ['id' => $item['product_id'], 'qty' => $item['quantity']];
            }

            $carts[ $sid ] = ['email' => $email, 'time' => time(), 'step' => 1, 'items' => $items];

            // Log the save action to verify it's working
            error_log('Abandoned Cart: Captured cart for ' . $email . ' with SID ' . $sid);

            update_option('hifinage_abandoned_carts', $carts, false);
        }
    }
    hifinage_prune_abandoned_carts();
    wp_die();
}

function hifinage_prune_abandoned_carts( $max_age = 2592000 ) {
    $carts = get_option( 'hifinage_abandoned_carts', array() );
    if ( empty( $carts ) || ! is_array( $carts ) ) {
        return;
    }

    $now = time();
    foreach ( $carts as $sid => $data ) {
        if ( empty( $data['time'] ) || ( $now - $data['time'] ) > $max_age ) {
            unset( $carts[ $sid ] );
        }
    }

    if ( empty( $carts ) ) {
        delete_option( 'hifinage_abandoned_carts' );
    } else {
        update_option( 'hifinage_abandoned_carts', $carts, false );
    }
}

// 3. CART RESTORER
add_action('template_redirect', 'hifinage_restore_cart_on_click');
function hifinage_restore_cart_on_click() {
    if (isset($_GET['restore_cart'])) {
        $sid = sanitize_text_field($_GET['restore_cart']);
        hifinage_prune_abandoned_carts();
        $carts = get_option('hifinage_abandoned_carts', array());
        if (isset($carts[$sid])) {
            WC()->cart->empty_cart();
            foreach ($carts[$sid]['items'] as $item) {
                WC()->cart->add_to_cart($item['id'], $item['qty']);
            }
            wp_redirect(wc_get_checkout_url());
            exit;
        }
    }
}

// 4. CRON SCHEDULE
add_action('init', 'hifinage_force_schedule_cron');
function hifinage_force_schedule_cron() {
    if (!wp_next_scheduled('my_store_send_abandoned_emails')) {
        wp_schedule_event(time(), 'hourly', 'my_store_send_abandoned_emails');
    }
}

// 5. THE PROCESSING ENGINE (UPDATED FOR GMAIL TRUST & PERSISTENT CART RECOVERY)
add_action('my_store_send_abandoned_emails', 'hifinage_process_abandoned_logic');
function hifinage_process_abandoned_logic() {
    error_log('--- CRON IS RUNNING ---');
    hifinage_prune_abandoned_carts();
    $carts = get_option('hifinage_abandoned_carts', array());
    if (empty($carts)) {
        error_log('Abandoned Cart: No carts found.');
        return;
    }

    $api_key = 'api-CD537483A6E84366AC18C18D95D026DA';
    $now = time();
    $updated = $carts;

    foreach ($carts as $sid => $data) {
        $elapsed = $now - $data['time'];
        $step = (int)$data['step'];
        
        // Use 0 for testing to ensure it always fires
        $thresholds = [1 => 3600, 2 => 86400, 3 => 259200]; 
        
        if (!isset($thresholds[$step])) {
            error_log('Abandoned Cart: Step ' . $step . ' not found for SID ' . $sid);
            continue;
        }
        
        if ($elapsed < $thresholds[$step]) {
            error_log('Abandoned Cart: Elapsed time ' . $elapsed . ' less than threshold for step ' . $step);
            continue;
        }

        // Build the dynamic recovery link that triggers your Section 3 code
        $checkout_url = add_query_arg('restore_cart', $sid, home_url('/'));

        // Define human-sounding, high-trust text to land in the Primary Inbox
        $subject = '';
        $message = '';

        if ($step === 1) {
            $subject = 'Quick question about your visit to Hifinage';
            
            $message = "<p>Hello,</p>";
            $message .= "<p>I noticed you were visiting our site a little while ago and wanted to personally reach out to make sure everything worked correctly on your end.</p>";
            $message .= "<p>If you ran into a website glitch, a payment error, or just had a quick question about product compatibility, please reply directly to this email. I am happy to look into it for you.</p>";
            $message .= "<p>If you just need to return to your page, you can find it here:</p>";
            $message .= "<p><a href='" . esc_url($checkout_url) . "'>" . esc_url($checkout_url) . "</a></p>";
            $message .= "<p>Regards,<br>Pre-Sales Team</p>";

        } elseif ($step === 2) {
            $subject = 'Checking back in';
            
            $message = "<p>Hello,</p>";
            $message .= "<p>Just following up on my previous note. We hold pending setups in our system temporarily, so I wanted to make sure you didn't lose your configuration if you still needed it.</p>";
            $message .= "<p>You can review your page link here whenever you have a moment:</p>";
            $message .= "<p><a href='" . esc_url($checkout_url) . "'>" . esc_url($checkout_url) . "</a></p>";
            $message .= "<p>Let me know if we can help with anything else.</p>";
            $message .= "<p>Thank you,<br>Pre-Sales Team</p>";

        } elseif ($step === 3) {
            $subject = 'Hifinage update';
            
            $message = "<p>Hello,</p>";
            $message .= "<p>We are clearing our temporary system log updates today. If you still intended to look over or finalize your pending configuration details, you can access them via the link below before the record is cleared:</p>";
            $message .= "<p><a href='" . esc_url($checkout_url) . "'>" . esc_url($checkout_url) . "</a></p>";
            $message .= "<p>If you need anything else in the future, feel free to get in touch.</p>";
            $message .= "<p>Best regards,<br>Pre-Sales Team</p>";
        }

        if (empty($subject)) {
            continue;
        }

        $payload = [
            'api_key'   => $api_key,
            'to'        => [ $data['email'] ],
            'sender'    => 'HiFiNage Cart Recovery <sales@hifinage.com>',
            'subject'   => $subject,
            'html_body' => $message
        ];

        $res = wp_remote_post('https://api.smtp2go.com/v3/email/send', [
            'body'    => json_encode($payload),
            'headers' => ['Content-Type' => 'application/json']
        ]);
        error_log('SMTP2GO API Reply: ' . wp_remote_retrieve_body($res));

        if (!is_wp_error($res)) {
            $updated[$sid]['step'] = $step + 1;
            error_log('Abandoned Cart: Success! Updated SID ' . $sid . ' to step ' . $updated[$sid]['step']);
            
            if ($updated[$sid]['step'] > 3) {
                unset($updated[$sid]);
            }
            update_option('hifinage_abandoned_carts', $updated, false);
            break; 
        } else {
            error_log('Abandoned Cart: API Error: ' . $res->get_error_message());
        }
    }
}

// 6. CLEAR ON PURCHASE
add_action('woocommerce_new_order', function($order_id) {
    $carts = get_option('hifinage_abandoned_carts', array());
    $sid = WC()->session->get_customer_id();
    if (isset($carts[$sid])) {
        unset($carts[$sid]);
        update_option('hifinage_abandoned_carts', $carts, false);
    }
});

add_shortcode('all_store_reviews', 'hfn_dark_textured_wavy_gallery');

function hfn_dark_textured_wavy_gallery($atts, $content = null) {
    $per_page = 12;
    $current_page = isset($_GET['rpage']) ? max(1, intval($_GET['rpage'])) : 1;
    $offset = ($current_page - 1) * $per_page;

    $comments = get_comments(['status' => 'approve', 'type' => 'review', 'post_type' => 'product', 'post_status' => 'publish', 'number' => $per_page, 'offset' => $offset]);
    $total_comments = get_comments(['status' => 'approve', 'type' => 'review', 'post_type' => 'product', 'post_status' => 'publish', 'count' => true]);
    $total_pages = ceil($total_comments / $per_page);

    if (empty($comments)) {
        return '<p style="text-align:center;color:#ffffff;font-family:\'Roboto\',sans-serif;padding:80px 20px;font-size:13px;letter-spacing:2px;font-weight:500;text-transform:uppercase;">No reviews found in the gallery.</p>';
    }

    ob_start();
    ?>
    <style>
        .hfn-reviews-container{max-width:1200px;margin:60px auto;padding:0 24px;font-family:'Roboto',sans-serif;-webkit-font-smoothing:antialiased}.hfn-reviews-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:32px}.hfn-review-card{background-color:#0b0f17;background-image:radial-gradient(circle at top right,rgba(99,102,241,0.15),transparent 60%),radial-gradient(rgba(255,255,255,0.05) 1px,transparent 1px);background-size:100% 100%,24px 24px;border:1px solid rgba(255,255,255,0.08);border-radius:24px;padding:38px;transition:all .5s cubic-bezier(.16,1,.3,1);display:flex;flex-direction:column;justify-content:space-between;position:relative;overflow:hidden;box-shadow:0 10px 40px rgba(0,0,0,0.4)}.hfn-review-card:hover{transform:translateY(-8px);border-color:rgba(255,255,255,0.25);background-image:radial-gradient(circle at top right,rgba(99,102,241,0.25),transparent 60%),radial-gradient(rgba(255,255,255,0.08) 1px,transparent 1px);box-shadow:0 30px 60px rgba(0,0,0,0.6),0 0 30px rgba(99,102,241,0.15)}.hfn-review-card::after{content:'';position:absolute;top:0;left:-150%;width:150%;height:100%;background:linear-gradient(90deg,transparent,rgba(192,192,192,0.15),rgba(255,215,0,0.25),rgba(192,192,192,0.15),transparent);transform:skewX(-20deg);z-index:1;pointer-events:none}@keyframes hfnSilverGoldWave{0%{left:-150%}100%{left:150%}}.hfn-review-card:hover::after{animation:hfnSilverGoldWave 1.2s ease-in-out forwards}.hfn-wave-bg{position:absolute;bottom:-10px;left:0;width:100%;height:130px;pointer-events:none;z-index:1;transition:all .5s cubic-bezier(.16,1,.3,1);opacity:0.31}.hfn-review-card:hover .hfn-wave-bg{transform:scaleY(1.2) translateY(-6px);opacity:0.56}.hfn-wave-line-1{fill:none;stroke-width:3;stroke-linecap:round;filter:drop-shadow(0 2px 8px rgba(236,72,153,0.7))}.hfn-wave-line-2{fill:none;stroke-width:2;stroke-linecap:round;filter:drop-shadow(0 2px 8px rgba(56,189,248,0.7))}.hfn-review-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:26px;position:relative;z-index:2;gap:12px}.hfn-review-stars{color:#ffb400;font-size:14px;letter-spacing:2px;display:flex;filter:drop-shadow(0 2px 4px rgba(255,180,0,0.2))}.hfn-review-product{font-size:10px;text-transform:uppercase;letter-spacing:1px;font-weight:700;color:#ffffff;text-decoration:none;transition:all .3s ease;white-space:nowrap;max-width:160px;overflow:hidden;text-overflow:ellipsis;background:rgba(255,255,255,0.08);padding:6px 14px;border:1px solid rgba(255,255,255,0.15)}.hfn-review-product:hover{background:#666600!important;color:#ffffff!important;border-color:#666600!important;box-shadow:0 0 15px rgba(99,102,241,0.4)}.hfn-review-content{font-size:15px;line-height:1.8;color:#ffffff;margin:0 0 32px 0;flex-grow:1;font-weight:400;letter-spacing:0.2px;position:relative;z-index:2;text-shadow:0 2px 4px rgba(0,0,0,0.2)}.hfn-review-footer{display:flex;align-items:center;gap:14px;position:relative;z-index:2;border-top:1px solid rgba(255,255,255,0.08);padding-top:24px}.hfn-review-avatar{width:40px;height:40px;border-radius:50%;color:#ffffff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;box-shadow:0 4px 12px rgba(0,0,0,0.3),inset 0 0 0 1px rgba(255,255,255,0.2)}.hfn-review-author-info{display:flex;flex-direction:column;gap:3px}.hfn-review-author-name{font-size:13.5px;font-weight:700;color:#ffffff;letter-spacing:0.2px}.hfn-review-verified{font-size:9px;text-transform:uppercase;letter-spacing:0.5px;color:#4ade80;font-weight:700;display:inline-flex;align-items:center;gap:3px}.hfn-pagination{margin-top:60px;display:flex;justify-content:center}.hfn-pagination ul{display:flex;list-style:none;padding:0;margin:0;gap:8px;align-items:center}.hfn-pagination li a,.hfn-pagination li span{display:inline-flex;align-items:center;justify-content:center;min-width:38px;height:38px;border-radius:10px;text-decoration:none;font-size:13px;font-weight:700;transition:all .3s ease}.hfn-pagination li a{color:#94a3b8;background:#0b0f17;border:1px solid rgba(255,255,255,0.08)}.hfn-pagination li a:hover{color:#ffffff!important;background:#1e293b!important;border-color:rgba(255,255,255,0.3)!important;box-shadow:0 0 15px rgba(99,102,241,0.25)}.hfn-pagination li span.current{background:#ffffff!important;color:#0b0f17!important;border:1px solid #ffffff!important;box-shadow:0 0 15px rgba(255,255,255,0.25)}.hfn-seo-section{margin-top:50px;border-top:1px solid rgba(255,255,255,0.08);padding-top:30px}.hfn-seo-section details{background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.08);border-radius:12px;padding:20px;transition:all .3s ease;display:block}.hfn-seo-section details:hover{background:rgba(255,255,255,0.04);border-color:rgba(255,255,255,0.15)}.hfn-seo-section summary{color:#ffffff;font-size:15px;font-weight:700;cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center;outline:none;letter-spacing:0.5px;text-transform:uppercase}.hfn-seo-section summary::-webkit-details-marker{display:none}.hfn-seo-section summary::after{content:'+';color:#94a3b8;font-size:24px;font-weight:400;transition:transform .3s ease}.hfn-seo-section details[open] summary::after{content:'−';color:#ffffff}.hfn-seo-content{margin-top:20px;color:#cbd5e1;font-size:15px;line-height:1.8;font-weight:400;padding-top:20px;border-top:1px solid rgba(255,255,255,0.05)}.hfn-seo-section details:not([open]) .hfn-seo-content{display:none!important}@media(max-width:480px){.hfn-reviews-container{padding:0 16px;margin:30px auto}.hfn-reviews-grid{grid-template-columns:1fr;gap:20px}.hfn-review-card{padding:26px 24px}.hfn-wave-bg{height:95px}.hfn-review-content{font-size:14px;margin-bottom:24px}}
    </style>

    <div class="hfn-reviews-container">
        <div class="hfn-reviews-grid">
            <?php $gradients=['linear-gradient(135deg,#ff6b6b,#ff8e53)','linear-gradient(135deg,#4facfe,#00f2fe)','linear-gradient(135deg,#43e97b,#38f9d7)','linear-gradient(135deg,#fa709a,#fee140)','linear-gradient(135deg,#30cfd0,#330867)','linear-gradient(135deg,#a18cd1,#fbc2eb)','linear-gradient(135deg,#f093fb,#f5576c)','linear-gradient(135deg,#5ee7df,#b490ca)'];foreach($comments as $comment){$product=wc_get_product($comment->comment_post_ID);if(!$product)continue;$rating=intval(get_comment_meta($comment->comment_ID,'rating',true));if($rating===0)$rating=5;$author=$comment->comment_author;$init=strtoupper(substr($author,0,1));$bg=$gradients[ord($init)%count($gradients)];$text=wp_strip_all_tags($comment->comment_content);$cid=$comment->comment_ID; ?>
            <div class="hfn-review-card">
                <svg class="hfn-wave-bg" viewBox="0 0 1440 320" preserveAspectRatio="none">
                    <defs>
                        <linearGradient id="hfn-grad-<?php echo $cid; ?>-1" x1="0" y1="0" x2="1" y2="0"><stop offset="0%" stop-color="#f43f5e"/><stop offset="50%" stop-color="#ec4899"/><stop offset="100%" stop-color="#d946ef"/></linearGradient>
                        <linearGradient id="hfn-grad-<?php echo $cid; ?>-2" x1="0" y1="0" x2="1" y2="0"><stop offset="0%" stop-color="#3b82f6"/><stop offset="100%" stop-color="#06b6d4"/></linearGradient>
                    </defs>
                    <path class="hfn-wave-line-1" stroke="url(#hfn-grad-<?php echo $cid; ?>-1)" d="M0,160 C320,300 420,10 720,160 C1020,310 1120,20 1440,160"></path>
                    <path class="hfn-wave-line-2" stroke="url(#hfn-grad-<?php echo $cid; ?>-2)" d="M0,100 C320,10 420,300 720,100 C1020,-100 1120,200 1440,100"></path>
                </svg>
                <div class="hfn-review-header">
                    <div class="hfn-review-stars"><?php echo str_repeat('★',$rating).str_repeat('☆',5-$rating); ?></div>
                    <a href="<?php echo esc_url($product->get_permalink()); ?>" class="hfn-review-product"><?php echo esc_html($product->get_name()); ?></a>
                </div>
                <p class="hfn-review-content"><?php echo esc_html($text); ?></p>
                <div class="hfn-review-footer">
                    <div class="hfn-review-avatar" style="background: <?php echo $bg; ?>;"><?php echo esc_html($init); ?></div>
                    <div class="hfn-review-author-info">
                        <span class="hfn-review-author-name"><?php echo esc_html($author); ?></span>
                        <?php if(wc_review_is_from_verified_owner($comment->comment_ID)): ?>
                        <span class="hfn-review-verified">
                            <svg width="8" height="8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            Verified
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>

        <?php if($total_pages>1): ?>
        <div class="hfn-pagination">
            <?php echo paginate_links(['base'=>add_query_arg('rpage','%#%'),'format'=>'','prev_text'=>'&larr;','next_text'=>'&rarr;','total'=>$total_pages,'current'=>$current_page,'type'=>'list']); ?>
        </div>
        <?php endif; ?>

        <?php if(!empty(trim($content))): ?>
        <div class="hfn-seo-section">
            <details>
                <summary>Read More About Our Reviews</summary>
                <div class="hfn-seo-content">
                    <?php echo do_shortcode(wpautop(trim($content))); ?>
                </div>
            </details>
        </div>
        <?php endif; ?>
    </div>
    <?php return ob_get_clean();}
	
	/**
 * Flatsome 3-Column WooCommerce Checkout & Partial COD Solution (Fixed v3)
 */

// 1. Unhook standard payment from order review table
remove_action( 'woocommerce_checkout_order_review', 'woocommerce_checkout_payment', 20 );

// 2. Column 1: Billing & Shipping Address
add_action( 'woocommerce_checkout_before_customer_details', 'lh_start_col_1', 1 );
function lh_start_col_1() {
    echo '<div class="lh-checkout-col lh-col-1">';
    echo '<h3 class="lh-col-title">1. Billing & Shipping Address</h3>';
}

add_action( 'woocommerce_checkout_after_customer_details', 'lh_end_col_1_start_col_2', 999 );
function lh_end_col_1_start_col_2() {
    echo '</div>';
    echo '<div class="lh-checkout-col lh-col-2">';
    echo '<h3 class="lh-col-title">2. Shipping & Payment Options</h3>';
    woocommerce_checkout_payment();
    echo '</div>';
}

// 3. Inject Shipping Options & Payment Options Heading into Col 2
add_action( 'woocommerce_review_order_before_payment', 'lh_inject_shipping_in_col2' );
function lh_inject_shipping_in_col2() {
    if ( WC()->cart->needs_shipping() && WC()->cart->show_shipping() ) {
        echo '<div class="lh-shipping-options-wrapper">';
        echo '<h3 class="lh-sub-heading">Select Shipping Option</h3>';
        wc_cart_totals_shipping_html();
        echo '</div>';
    }
    echo '<h3 class="lh-sub-heading" style="margin-top:20px;">Select Payment Option</h3>';
}

// 4. Column 3: Order Summary
add_action( 'woocommerce_checkout_before_order_review_heading', 'lh_start_col_3', 1 );
function lh_start_col_3() {
    echo '<div class="lh-checkout-col lh-col-3">';
    echo '<h3 class="lh-col-title">3. Order Summary</h3>';
}

add_action( 'woocommerce_checkout_order_review', 'lh_add_col3_coupon_target', 25 );
function lh_add_col3_coupon_target() {
    echo '<div id="lh-col3-coupon-target"></div>';
}

add_action( 'woocommerce_checkout_after_order_review', 'lh_end_col_3', 999 );
function lh_end_col_3() {
    echo '<div id="lh-col3-place-order-target"></div>';
    echo '</div>';
}

// 4b. Default shipping in session before page renders
add_action( 'wp', 'lh_ensure_default_shipping_method', 20 );
function lh_ensure_default_shipping_method() {
    if ( ! is_checkout() || ! WC()->cart || ! WC()->cart->needs_shipping() ) {
        return;
    }
    WC()->cart->calculate_shipping();
    $packages = WC()->shipping()->get_packages();
    $chosen   = WC()->session->get( 'chosen_shipping_methods', array() );
    $updated  = false;
    foreach ( $packages as $i => $package ) {
        if ( ! empty( $chosen[ $i ] ) || empty( $package['rates'] ) ) {
            continue;
        }
        $rate_ids     = array_keys( $package['rates'] );
        $chosen[ $i ] = reset( $rate_ids );
        $updated      = true;
    }
    if ( $updated ) {
        WC()->session->set( 'chosen_shipping_methods', $chosen );
    }
}

// 5. AJAX fragment: shipping block ONLY (not entire #payment)
add_filter( 'woocommerce_update_order_review_fragments', 'lh_checkout_col2_fragments' );
function lh_checkout_col2_fragments( $fragments ) {
    if ( ! WC()->session ) {
        return $fragments;
    }

    $prev_shipping    = WC()->session->get( 'lh_prev_shipping_methods', array() );
    $current_shipping = WC()->session->get( 'chosen_shipping_methods', array() );

    // Payment-only update: do NOT replace shipping DOM (preserves Flatsome radio visuals)
    if ( $prev_shipping === $current_shipping ) {
        return $fragments;
    }

    ob_start();
    if ( WC()->cart->needs_shipping() && WC()->cart->show_shipping() ) {
        echo '<div class="lh-shipping-options-wrapper">';
        echo '<h4 class="lh-sub-heading">Select Shipping Option</h4>';
        wc_cart_totals_shipping_html();
        echo '</div>';
    }
    $fragments['.lh-shipping-options-wrapper'] = ob_get_clean();

    return $fragments;
}

// 6. CSS + JS
add_action( 'wp_head', 'lh_checkout_radio_fix_css' );
function lh_checkout_radio_fix_css() {
    if ( ! is_checkout() ) return;
    ?>
    <style>
        .lh-col-2 .lh-shipping-options-wrapper li:has(input[type="radio"]:checked),
        .lh-col-2 .woocommerce-shipping-methods li:has(input[type="radio"]:checked),
        .lh-col-2 .lh-shipping-options-wrapper li.active,
        .lh-col-2 .lh-shipping-options-wrapper li.checked {
            outline: 2px solid #666600; outline-offset: 2px; border-radius: 4px;
        }
        .lh-col-2 #payment .wc_payment_method:has(input[type="radio"]:checked),
        .lh-col-2 #payment .wc_payment_method.active {
            outline: 2px solid #666600; outline-offset: 2px; border-radius: 4px;
        }
    </style>
    <?php
}

add_action( 'wp_footer', 'lh_checkout_scripts', 99 );
function lh_checkout_scripts() {
    if ( ! is_checkout() ) {
        return;
    }
    ?>
    <script type="text/javascript">
    jQuery(function($) {
        var lhUpdateTimer   = null;
        var lhLastShipping  = null;

        function lhGetCheckedShippingVal() {
            var $checked = $('.lh-col-2 input[name^="shipping_method"]:checked');
            return $checked.length ? $checked.val() : null;
        }

        function lhRelocateBlocks() {
            $('#lh-col3-coupon-target').append($('.woocommerce-form-coupon-toggle, form.checkout_coupon'));

            var $placeOrderTarget = $('#lh-col3-place-order-target');
            var $placeOrder = $('.lh-col-2 #payment .place-order, .lh-col-2 #payment .form-row.place-order').first();
            if ($placeOrderTarget.length && $placeOrder.length) {
                $placeOrderTarget.empty().append($placeOrder);
            }
        }

        function lhSyncRadioVisuals() {
            $('.lh-col-2 input[name^="shipping_method"]').each(function() {
                $(this).closest('li, tr, label').toggleClass('active checked', this.checked);
            });
            $('.lh-col-2 input[name="payment_method"]').each(function() {
                $(this).closest('li.wc_payment_method').toggleClass('active', this.checked);
            });
        }

        function lhRestoreShippingVisual() {
            if (!lhLastShipping) {
                lhLastShipping = lhGetCheckedShippingVal();
            }
            if (!lhLastShipping) {
                return;
            }

            var $radio = $('.lh-col-2 input[name^="shipping_method"][value="' + lhLastShipping + '"]');
            if ($radio.length) {
                $radio.prop('checked', true);
            }
            lhSyncRadioVisuals();
        }

        function lhScheduleCheckoutUpdate() {
            clearTimeout(lhUpdateTimer);
            lhUpdateTimer = setTimeout(function() {
                $(document.body).trigger('update_checkout');
            }, 50);
        }

        // Remember shipping selection whenever it changes
        $(document.body).on('change', '.lh-col-2 input[name^="shipping_method"]', function() {
            lhLastShipping = $(this).val();
            lhSyncRadioVisuals();
        });

        // Payment change: refresh order summary only (shipping DOM is left alone by PHP)
        $(document.body).on('change', '.lh-col-2 input[name="payment_method"]', function() {
            lhLastShipping = lhGetCheckedShippingVal() || lhLastShipping;
            lhScheduleCheckoutUpdate();
        });

        $(document.body).on('init_checkout updated_checkout', function() {
            lhRelocateBlocks();
            lhRestoreShippingVisual();
        });

        lhLastShipping = lhGetCheckedShippingVal();
        lhRelocateBlocks();
        lhRestoreShippingVisual();
    });
    </script>
    <?php
}

// 7. Upfront formula
if ( ! function_exists( 'get_calculated_upfront_cod_amount' ) ) {
    function get_calculated_upfront_cod_amount( $cart ) {
        if ( ! $cart ) return 0;
        $total_cart_weight = 0;
        foreach ( $cart->get_cart() as $item ) {
            $w = (float) $item['data']->get_weight();
            if ( $w <= 0 ) $w = 0.5;
            $total_cart_weight += ( $w * $item['quantity'] );
        }
        $weight_units   = max( 1, (int) ceil( $total_cart_weight / 0.5 ) );
        $weight_upfront = max( 110, 55 * $weight_units );
        return $weight_upfront + ( (float) $cart->get_shipping_total() * 2 );
    }
}

/**
 * 7b. Snapshot shipping before session is updated — used to skip unnecessary shipping fragment refresh
 */
add_action( 'woocommerce_checkout_update_order_review', 'lh_store_prev_shipping_methods', 0, 1 );
function lh_store_prev_shipping_methods( $post_data ) {
    if ( WC()->session ) {
        WC()->session->set(
            'lh_prev_shipping_methods',
            WC()->session->get( 'chosen_shipping_methods', array() )
        );
    }
}

// 8. Session sync
add_action( 'woocommerce_checkout_update_order_review', 'lh_persist_checkout_data_early', 1, 1 );
function lh_persist_checkout_data_early( $post_data ) {
    if ( is_string( $post_data ) ) {
        parse_str( $post_data, $data );
    } else {
        $data = (array) $post_data;
    }
    if ( empty( $data ) && ! empty( $_POST['post_data'] ) ) {
        parse_str( wp_unslash( $_POST['post_data'] ), $data );
    }
    if ( ! WC()->session ) return;
    if ( ! empty( $data['payment_method'] ) ) {
        WC()->session->set( 'chosen_payment_method', wc_clean( $data['payment_method'] ) );
    }
    if ( ! empty( $data['shipping_method'] ) && is_array( $data['shipping_method'] ) ) {
        WC()->session->set( 'chosen_shipping_methods', array_map( 'wc_clean', $data['shipping_method'] ) );
    }
}

// 9. Payment method helper
if ( ! function_exists( 'get_current_chosen_payment_method' ) ) {
    function get_current_chosen_payment_method() {
        if ( WC()->session ) {
            $from_session = WC()->session->get( 'chosen_payment_method' );
            if ( $from_session ) return $from_session;
        }
        if ( ! empty( $_POST['payment_method'] ) ) {
            return sanitize_text_field( wp_unslash( $_POST['payment_method'] ) );
        }
        if ( ! empty( $_POST['post_data'] ) ) {
            parse_str( wp_unslash( $_POST['post_data'] ), $post_data );
            if ( ! empty( $post_data['payment_method'] ) ) {
                return sanitize_text_field( $post_data['payment_method'] );
            }
        }
        return '';
    }
}

// 10. Shipping settings
add_filter( 'woocommerce_cart_ready_to_calc_shipping', '__return_true', 999 );
add_filter( 'woocommerce_shipping_chosen_method_prefix', '__return_empty_string' );

// 11. Order summary shipping — only if actually selected
if ( ! function_exists( 'render_shipping_line_item_in_order_summary' ) ) {
    function render_shipping_line_item_in_order_summary() {
        if ( ! WC()->cart || ! WC()->cart->needs_shipping() ) return;
        $chosen_methods = WC()->session->get( 'chosen_shipping_methods' );
        $packages       = WC()->shipping()->get_packages();
        foreach ( $packages as $i => $package ) {
            $chosen = isset( $chosen_methods[ $i ] ) ? $chosen_methods[ $i ] : '';
            if ( empty( $chosen ) || empty( $package['rates'][ $chosen ] ) ) continue;
            $rate = $package['rates'][ $chosen ];
            ?>
            <tr class="cart-shipping-summary-row">
                <th>Shipping (<?php echo esc_html( $rate->get_label() ); ?>)</th>
                <td><strong><?php echo wc_price( $rate->get_cost() ); ?></strong></td>
            </tr>
            <?php
        }
    }
    add_action( 'woocommerce_review_order_before_order_total', 'render_shipping_line_item_in_order_summary', 10 );
}

// 12. COD fee + upfront session
if ( ! function_exists( 'consolidated_partial_cod_logic' ) ) {
    function consolidated_partial_cod_logic( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;
        if ( 'cod' === get_current_chosen_payment_method() ) {
            $subtotal       = $cart->get_subtotal();
            $shipping_total = (float) $cart->get_shipping_total();
            $cart->add_fee( __( 'COD Handling Fee', 'woocommerce' ), max( 50, ( $subtotal + $shipping_total ) * 0.005 ), true );
            WC()->session->set( 'custom_upfront_amount', get_calculated_upfront_cod_amount( $cart ) );
        } else {
            WC()->session->set( 'custom_upfront_amount', 0 );
        }
    }
    add_action( 'woocommerce_cart_calculate_fees', 'consolidated_partial_cod_logic', 20, 1 );
}

// 13. COD breakdown (COD only)
if ( ! function_exists( 'render_order_summary_partial_cod_breakdown' ) ) {
    function render_order_summary_partial_cod_breakdown() {
        if ( 'cod' !== get_current_chosen_payment_method() || is_admin() || ! WC()->cart ) return;
        $upfront = get_calculated_upfront_cod_amount( WC()->cart );
        $balance = max( 0, (float) WC()->cart->get_total( 'edit' ) - $upfront );
        ?>
        <tr class="custom-cod-summary-block-row">
            <td colspan="2" style="padding: 12px 0 0 0;">
                <div id="partial-cod-breakdown" style="padding: 12px; background: #fff; border: 1px solid #dcdcde; border-radius: 6px; font-size: 14px; text-align: left; width: 100%; box-sizing: border-box;">
    <div style="font-weight: bold; margin-bottom: 8px; text-align: left;">Payment Breakdown:</div>
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 6px;">
        <span style="text-align: left; flex: 1;">Upfront Payment (Pay Now via Online Mode, non-refundable in case you refuse to take the delivery):</span>
        <strong style="text-align: right; white-space: nowrap;"><?php echo wc_price( $upfront ); ?></strong>
    </div>
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px;">
        <span style="text-align: left; flex: 1;">Balance on Delivery (COD):</span>
        <strong style="text-align: right; white-space: nowrap;"><?php echo wc_price( $balance ); ?></strong>
    </div>
</div>
            </td>
        </tr>
        <?php
    }
    add_action( 'woocommerce_review_order_after_order_total', 'render_order_summary_partial_cod_breakdown' );
}

// 14. Save order meta
if ( ! function_exists( 'save_cashfree_partial_balance' ) ) {
    function save_cashfree_partial_balance( $order, $data ) {
        $upfront = WC()->session ? WC()->session->get( 'custom_upfront_amount' ) : 0;
        if ( $upfront && 'cod' === $order->get_payment_method() ) {
            $order->update_meta_data( '_upfront_paid_online', $upfront );
            $order->update_meta_data( '_cod_balance_due', $order->get_total() - $upfront );
        }
    }
    add_action( 'woocommerce_checkout_create_order', 'save_cashfree_partial_balance', 10, 2 );
}

// 15. COD → Cashfree redirect
if ( ! function_exists( 'redirect_cod_to_cashfree' ) ) {
    function redirect_cod_to_cashfree( $result, $order_id ) {
        $order = wc_get_order( $order_id );
        if ( $order && 'cod' === $order->get_payment_method() ) {
            $upfront = $order->get_meta( '_upfront_paid_online', true );
            if ( $upfront > 0 ) {
                $order->set_payment_method( 'cashfree' );
                $order->save();
                $gateways = WC()->payment_gateways->get_available_payment_gateways();
                if ( isset( $gateways['cashfree'] ) ) {
                    return $gateways['cashfree']->process_payment( $order_id );
                }
            }
        }
        return $result;
    }
    add_filter( 'woocommerce_payment_successful_result', 'redirect_cod_to_cashfree', 99, 2 );
}

// 16. Cashfree partial charge
if ( ! function_exists( 'force_cashfree_partial_charge' ) ) {
    function force_cashfree_partial_charge( $total, $order ) {
        if ( ! $order || ! is_object( $order ) ) return $total;
        $upfront = $order->get_meta( '_upfront_paid_online', true );
        if ( $upfront && 'cashfree' === $order->get_payment_method() ) {
            if ( wp_doing_ajax() || isset( $_GET['wc-api'] ) ) return $upfront;
        }
        return $total;
    }
    // Removed the total alteration filter to avoid transaction and reporting discrepancies.
    // Partial payment handling should be implemented inside the gateway integration instead.
}

// 17. Admin display
if ( ! function_exists( 'display_cashfree_cod_balance_admin' ) ) {
    function display_cashfree_cod_balance_admin( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;
        $balance = $order->get_meta( '_cod_balance_due' );
        $upfront = $order->get_meta( '_upfront_paid_online' );
        if ( $balance ) {
            echo '<tr><td class="label">Upfront Paid Online (Cashfree):</td><td width="1%"></td><td class="total">' . wc_price( $upfront ) . '</td></tr>';
            echo '<tr><td class="label" style="color:#d63638;font-weight:bold;">Cash to Collect on Delivery:</td><td width="1%"></td><td class="total" style="color:#d63638;font-weight:bold;">' . wc_price( $balance ) . '</td></tr>';
        }
    }
    add_action( 'woocommerce_admin_order_totals_after_total', 'display_cashfree_cod_balance_admin' );
}
add_action( 'woocommerce_thankyou', 'hifinage_display_partial_cod_summary', 5 );
function hifinage_display_partial_cod_summary( $order_id ) {
    if ( ! $order_id ) return;

    $order = wc_get_order( $order_id );
    if ( ! $order ) return;

    $upfront_paid = $order->get_meta( '_upfront_paid_online' );
    $cod_balance  = $order->get_meta( '_cod_balance_due' );
    $payment_method = $order->get_payment_method();

    if ( 'partial_cod' === $payment_method || ! empty( $upfront_paid ) || ! empty( $cod_balance ) ) {
        
        $upfront_display = ! empty( $upfront_paid ) ? wc_price( $upfront_paid ) : wc_price( 0 );
        $balance_display = ! empty( $cod_balance ) ? wc_price( $cod_balance ) : wc_price( $order->get_total() );

        ?>
        <div class="hifinage-partial-cod-box" style="background: #f9f9fb; border: 1px solid #000099; padding: 20px; border-radius: 0px; margin-bottom: 30px;">
            <h3 style="margin-top: 0; color: #000066; font-size: 18px; border-bottom: 1px solid #e0e0e0; padding-bottom: 10px;">
                Partial COD Payment Summary
            </h3>

            <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 15px;">
                <span><strong>Amount Paid Online (Upfront):</strong></span>
                <span style="color: #28a745; font-weight: bold;"><?php echo $upfront_display; ?></span>
            </div>

            <div style="display: flex; justify-content: space-between; margin-bottom: 15px; font-size: 15px;">
                <span><strong>Balance Payable on Delivery:</strong></span>
                <span style="color: #d9534f; font-weight: bold;"><?php echo $balance_display; ?></span>
            </div>

            <div style="background-color: #fff3cd; border-left: 4px solid #ffc107; padding: 12px 15px; border-radius: 3px; font-size: 13.5px; color: #856404; line-height: 1.5;">
                <strong>Important Notice from HiFiNage:</strong> If you refuse to accept the delivery, the partial amount paid online will be retained to cover two-way courier and logistics charges.
            </div>
        </div>
        <?php
    }
}

add_action( 'woocommerce_email_before_order_table', 'hifinage_add_partial_cod_to_emails', 10, 4 );
function hifinage_add_partial_cod_to_emails( $order, $sent_to_admin, $plain_text, $email ) {
    if ( ! $order ) return;

    $upfront_paid   = $order->get_meta( '_upfront_paid_online' );
    $cod_balance    = $order->get_meta( '_cod_balance_due' );
    $payment_method = $order->get_payment_method();

    if ( 'partial_cod' === $payment_method || ! empty( $upfront_paid ) || ! empty( $cod_balance ) ) {

        $upfront_display = ! empty( $upfront_paid ) ? wc_price( $upfront_paid ) : wc_price( 0 );
        $balance_display = ! empty( $cod_balance ) ? wc_price( $cod_balance ) : wc_price( $order->get_total() );

        if ( $plain_text ) {
            echo "PARTIAL COD PAYMENT BREAKDOWN\n";
            echo "----------------------------------------\n";
            echo "Amount Paid Online (Upfront): " . strip_tags( $upfront_display ) . "\n";
            echo "Balance Payable on Delivery: " . strip_tags( $balance_display ) . "\n";
            echo "Note: If you refuse delivery, the partial upfront amount will be retained to cover courier charges.\n\n";
            return;
        }

        ?>
        <div style="background-color: #f9f9fb; border: 1px solid #000099; padding: 15px; border-radius: 6px; margin-bottom: 25px; font-family: 'Helvetica Neue', Helvetica, Roboto, Arial, sans-serif;">
            <h3 style="margin-top: 0; margin-bottom: 12px; color: #000066; font-size: 16px; border-bottom: 1px solid #e0e0e0; padding-bottom: 8px;">
                Partial COD Payment Summary
            </h3>

            <table cellspacing="0" cellpadding="0" border="0" width="100%" style="font-size: 14px; line-height: 1.5; margin-bottom: 12px;">
                <tr>
                    <td style="text-align: left; padding: 4px 0; color: #333333;">
                        <strong>Amount Paid Online (Upfront):</strong>
                    </td>
                    <td style="text-align: right; padding: 4px 0; color: #28a745; font-weight: bold;">
                        <?php echo $upfront_display; ?>
                    </td>
                </tr>
                <tr>
                    <td style="text-align: left; padding: 4px 0; color: #333333;">
                        <strong>Balance Payable on Delivery:</strong>
                    </td>
                    <td style="text-align: right; padding: 4px 0; color: #d9534f; font-weight: bold;">
                        <?php echo $balance_display; ?>
                    </td>
                </tr>
            </table>

            <div style="background-color: #fff3cd; border-left: 4px solid #ffc107; padding: 10px 12px; border-radius: 3px; font-size: 12px; color: #856404; line-height: 1.4;">
                <strong>Important Notice from HiFiNage:</strong> If you refuse to accept delivery, the partial amount paid online will be retained to cover two-way courier and logistics charges.
            </div>
        </div>
        <?php
    }
}

// WooCommerce Order Lookup for CF7 RMA Form
add_action('wp_ajax_lookup_woo_order', 'my_custom_lookup_woo_order');
add_action('wp_ajax_nopriv_lookup_woo_order', 'my_custom_lookup_woo_order');

function my_custom_lookup_woo_order() {
    if ( ! defined( 'DOING_AJAX' ) || ! DOING_AJAX ) {
        wp_send_json_error( 'Invalid request.' );
    }

    // Sanitize input as a string to support alphanumeric customer-facing order numbers
    $order_input = isset( $_POST['order_id'] ) ? sanitize_text_field( wp_unslash( $_POST['order_id'] ) ) : '';
    
    if ( empty( $order_input ) ) {
        wp_send_json_error( 'Invalid order number.' );
    }

    $order = false;

    // 1. Try direct lookup if it's a numeric internal ID
    if (is_numeric($order_input)) {
        $order = wc_get_order(intval($order_input));
    }

    // 2. Try looking up via standard order number meta (used by Sequential Order Number plugins)
    if (!$order) {
        $orders = wc_get_orders(array(
            'limit'      => 1,
            'meta_key'   => '_order_number',
            'meta_value' => $order_input,
        ));
        if (!empty($orders)) {
            $order = reset($orders);
        }
    }

    // 3. Fallback: Search recent orders and match via get_order_number() 
    if (!$order) {
        $recent_orders = wc_get_orders(array(
            'limit'   => 150,
            'orderby' => 'date',
            'order'   => 'DESC',
        ));

        foreach ($recent_orders as $recent_order) {
            if ((string) $recent_order->get_order_number() === (string) $order_input) {
                $order = $recent_order;
                break;
            }
        }
    }

    // If order still isn't found
    if (!$order) {
        wp_send_json_error('Order not found. Please check the number and try again.');
    }

    // Get the order date
    $date = $order->get_date_created() ? $order->get_date_created()->date('F j, Y') : '';

    // Build the formatted HTML output using block-level <div> tags for strict line separation
    $html_output  = '<div style="color: #28a745; font-weight: bold; margin-bottom: 5px;">&#10003; Order Found</div>';
    $html_output .= '<div style="margin-bottom: 3px;"><b>Date:</b> ' . esc_html($date) . '</div>';

    // Get the products in the order
    $items = $order->get_items();
    foreach ($items as $item) {
        $product_name = $item->get_name();
        $quantity = $item->get_quantity();

        $html_output .= '<div style="margin-bottom: 3px;"><b>Items:</b> ' . esc_html($product_name) . '</div>';
        $html_output .= '<div style="margin-bottom: 3px;"><b>Quantity:</b> ' . intval($quantity) . '</div>';
    }

    // Send the formatted HTML response back to Contact Form 7
    wp_send_json_success(array(
        'html' => $html_output
    ));
}