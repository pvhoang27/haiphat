<?php
/** Home page built around the material itself, and its one-time, reversible rollout. */
defined('ABSPATH') || exit;

/** Colour of the real material, applied to product tiles and product pages. */
function hpv_material_class($slug) {
    $map = array('xanh-cam' => 'xanh-cam', 'luoi' => 'luoi', 'ao-ho' => 'hdpe', 'hdpe' => 'hdpe', 'nong-nghiep' => 'hdpe', 'pvc' => 'soc', 'mai-' => 'soc', 'su-kien' => 'vai', 'du-' => 'vai', 'xay-dung' => 'ghi');
    foreach ($map as $needle => $material) {
        if (strpos($slug, $needle) !== false) { return 'hpv-mat hpv-mat--' . $material; }
    }
    return 'hpv-mat';
}

function hpv_material_post_class($classes, $class, $post_id) {
    if (get_post_type($post_id) === 'hpv_product') { $classes[] = hpv_material_class(get_post_field('post_name', $post_id)); }
    return $classes;
}
add_filter('post_class', 'hpv_material_post_class', 10, 3);

function hpv_material_body_class($classes) {
    if (is_singular('hpv_product')) { $classes[] = hpv_material_class(get_post_field('post_name', get_queried_object_id())); }
    return $classes;
}
add_filter('body_class', 'hpv_material_body_class');

/** Link to a product by slug when it is published; otherwise to the catalogue. */
function hpv_home_product_url($slug) {
    $product = get_page_by_path($slug, OBJECT, 'hpv_product');
    return $product && $product->post_status === 'publish' ? get_permalink($product) : hpv_products_url();
}

function hpv_home_table() {
    $rows = array(
        array('Lót sàn đổ bê tông', 'Bạt sọc hoặc nilon', 'bat-xay-dung', 'Chồng mép, dán kín chỗ nối'),
        array('Phủ xi măng, gạch, gỗ', 'Bạt xanh cam từ 140g', 'bat-xanh-cam', 'Kê hàng cao khỏi nền ẩm'),
        array('Che mái tạm, lán trại', 'Bạt xanh cam 200g hoặc PVC', 'bat-xanh-cam', 'Căng dốc để thoát nước'),
        array('Che máy móc dài ngày', 'Bạt PVC', 'bat-pvc', 'Chừa khe thông hơi chống đọng ẩm'),
        array('Mặt ngoài giàn giáo', 'Lưới công trình', 'luoi-cong-trinh', 'Lưới cho gió đi qua, giảm lực đẩy'),
        array('Lót ao, hồ chứa nước', 'Màng HDPE', 'bat-lot-ao-ho', 'Độ dày chọn theo kích thước hồ'),
    );
    $body = '';
    foreach ($rows as $row) {
        $body .= '<tr><td>' . esc_html($row[0]) . '</td><td>' . hpv_pattern_link($row[1], hpv_home_product_url($row[2])) . '</td><td>' . esc_html($row[3]) . '</td></tr>';
    }
    return hpv_pattern_block('core/table', array('hasFixedLayout' => false, 'className' => 'hpv-job-table'), '<figure class="wp-block-table hpv-job-table"><table><thead><tr><th>Việc cần làm</th><th>Nên dùng</th><th>Lưu ý</th></tr></thead><tbody>' . $body . '</tbody></table></figure>');
}

function hpv_home_tarp_markup() {
    $image = hpv_pattern_image_data('', 'construction', 'Bạt phủ vật tư công trình có khuy và dây buộc');
    $steps = array();
    foreach (array(
        array('01', 'Gửi kích thước', 'Kích thước, mục đích sử dụng và ảnh vị trí thực tế.'),
        array('02', 'Chọn quy cách', 'Trao đổi vật liệu, khổ bạt và phần gia công cần thiết.'),
        array('03', 'Nhận báo giá', 'Xác nhận số lượng, chi phí và thời gian dự kiến.'),
        array('04', 'Giao hàng', 'Chốt phương án cung cấp, giao nhận và bàn giao.'),
    ) as $step) {
        $steps[] = array(hpv_pattern_group(array(hpv_pattern_paragraph($step[0], 'hpv-step-number'), hpv_pattern_heading($step[1], 3), hpv_pattern_paragraph($step[2])), 'hpv-process-step'));
    }
    $products = str_replace('"columnCount":4', '"columnCount":3', hpv_pattern_query('hpv_product', 9, 3, 11));
    return implode("\n\n", array(
        hpv_pattern_section('Mở đầu', array(hpv_pattern_columns(array(
            array(
                hpv_pattern_heading('Che công trình.<br>Lót ao hồ.<br>Dựng bóng mát.', 1),
                hpv_pattern_paragraph('Bạt xanh cam, bạt PVC, màng HDPE, lưới và ô dù. Cho biết kích thước, Hải Phát Vina tư vấn đúng loại và báo giá.', 'hpv-hero-lead'),
                hpv_pattern_buttons(array(hpv_pattern_button('Tính số mét bạt', '#tinh-bat'), hpv_pattern_button('Xem sản phẩm', '#products', true))),
            ),
            array(hpv_pattern_image($image, 'hpv-fold')),
        ), 'hpv-tarp-hero-layout')), 'hpv-tarp-hero'),
        hpv_pattern_section('Sản phẩm', array(
            hpv_pattern_group(array(hpv_pattern_heading('Mỗi việc một loại bạt'), hpv_pattern_paragraph(hpv_pattern_link('Xem toàn bộ sản phẩm', hpv_products_url()), 'hpv-text-link')), 'hpv-tarp-heading', '', array('layout' => array('type' => 'flex', 'flexWrap' => 'wrap', 'justifyContent' => 'space-between', 'verticalAlignment' => 'bottom'))),
            $products,
        ), 'hpv-swatch-section', 'products'),
        hpv_pattern_section('Công cụ tính số mét bạt', array(hpv_pattern_block('hpv/tarp-calculator')), 'hpv-calc-section', 'tinh-bat'),
        hpv_pattern_section('Chọn bạt theo việc', array(hpv_pattern_heading('Bạn đang cần che gì?'), hpv_home_table()), 'hpv-jobs-section'),
        hpv_pattern_section('Quy trình', array(hpv_pattern_heading('Từ kích thước đến báo giá'), hpv_pattern_columns($steps, 'hpv-process-grid')), 'hpv-process-section'),
        hpv_pattern_section('Kiến thức', array(
            hpv_pattern_group(array(hpv_pattern_heading('Đọc trước khi mua'), hpv_pattern_paragraph(hpv_pattern_link('Tất cả bài viết', hpv_page_url('news')), 'hpv-text-link')), 'hpv-tarp-heading', '', array('layout' => array('type' => 'flex', 'flexWrap' => 'wrap', 'justifyContent' => 'space-between', 'verticalAlignment' => 'bottom'))),
            hpv_pattern_query('post', 3, 3, 13),
        ), 'hpv-news-section', 'news'),
        hpv_pattern_section('Nhận báo giá', array(hpv_pattern_columns(array(
            array(hpv_pattern_heading('Gửi kích thước, nhận báo giá'), hpv_pattern_paragraph('Cho biết vị trí sử dụng và kích thước cần che. Chúng tôi gọi lại để tư vấn quy cách và báo giá.'), hpv_pattern_block('hpv/company-info', array('layout' => 'contact'))),
            array(hpv_pattern_group(array(hpv_pattern_heading('Thông tin của bạn', 3), hpv_pattern_paragraph('Điền các mục có dấu * để chúng tôi có thể liên hệ.'), hpv_pattern_block('hpv/quote-form', array('variant' => 'compact'))), 'hpv-form-panel')),
        ), 'hpv-contact-layout')), 'hpv-contact-section', 'contact'),
    ));
}

/** Host, whitespace and self-closing style do not count as customer edits. */
function hpv_home_fingerprint($content) {
    return md5(preg_replace('~\s+~', '', str_replace(array(untrailingslashit(home_url()), 'https://haiphatvina.com'), '', $content)));
}

/**
 * Replace the home page once, and only while it is still byte-for-byte the design
 * exported to site-design/current/pages/29.html. A page the customer has edited
 * since then is left alone. The previous content stays in a revision and option.
 */
function hpv_apply_tarp_home() {
    if (get_option('hpv_tarp_home_v1')) { return true; }
    $id = absint(get_option('page_on_front'));
    $page = $id ? get_post($id) : null;
    if (!$page || $page->post_type !== 'page' || hpv_home_fingerprint($page->post_content) !== '429e1d2350914c4ac1951555b80a9f1d') { return true; }
    update_option('hpv_tarp_home_backup_v1', array('page' => $id, 'content' => $page->post_content), false);
    wp_save_post_revision($id);
    $saved = wp_update_post(wp_slash(array('ID' => $id, 'post_content' => hpv_home_tarp_markup())), true);
    if (is_wp_error($saved)) { return $saved; }
    update_option('hpv_tarp_home_v1', 1, false);
    return true;
}
