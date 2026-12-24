<?php
/** Articles on the Kiến thức page, product pages and home page. Restores all fixtures. */
if (PHP_SAPI !== 'cli') { exit; }
require '/var/www/html/wp-load.php';
function hpv_article_assert($ok, $label) { if (!$ok) { throw new RuntimeException('FAIL: ' . $label); } echo "PASS: $label\n"; }

$options = array('page_for_posts', 'hpv_article_listing_v1', 'hpv_home_article_dates_v1', 'hpv_article_times_v1', 'timezone_string');
$saved = array(); foreach ($options as $name) { $saved[$name] = get_option($name, null); }
$news = get_page_by_path('kien-thuc'); $home = get_post((int) get_option('page_on_front'));
$created = array();
try {
    $match = wp_insert_post(array('post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'QA chọn Bạt Kiểm Thử đúng loại', 'post_date' => '2020-01-02 10:00:00'));
    $draft = wp_insert_post(array('post_type' => 'post', 'post_status' => 'draft', 'post_title' => 'QA nháp Bạt Kiểm Thử'));
    $created = array($match, $draft);
    $ids = hpv_related_article_ids('Bạt kiểm thử');
    hpv_article_assert($ids[0] === $match && count($ids) === 3 && !in_array($draft, $ids, true), 'Matching old article first, newest fill the rest, drafts excluded');
    hpv_article_assert(apply_filters('post_thumbnail_size', 'hpv-card', $match) === 'large' && apply_filters('post_thumbnail_size', 'hpv-wide', $match) === 'full' && apply_filters('post_thumbnail_size', 'hpv-card', $home->ID) === 'hpv-card', 'Article covers use uncropped files, other content is unchanged');
    hpv_article_assert(!in_array($match, hpv_related_article_ids(''), true), 'Without a subject only the newest articles are listed');

    delete_option('hpv_article_listing_v1'); update_option('page_for_posts', 0);
    wp_update_post(array('ID' => $news->ID, 'post_content' => 'Khách đã viết'));
    hpv_publish_article_listing();
    hpv_article_assert(!get_option('page_for_posts'), 'A Kiến thức page with customer content is left alone');
    delete_option('hpv_article_listing_v1'); wp_update_post(array('ID' => $news->ID, 'post_content' => ''));
    hpv_publish_article_listing();
    hpv_article_assert((int) get_option('page_for_posts') === $news->ID, 'Empty Kiến thức page becomes the article listing');

    $old = str_replace('<!-- wp:post-date {"format":"d/m/Y H:i"} /-->', '', hpv_pattern_query('hpv_product', 3) . "\n\n" . hpv_pattern_query('post', 3));
    wp_update_post(wp_slash(array('ID' => $home->ID, 'post_content' => $old)));
    delete_option('hpv_home_article_dates_v1'); hpv_add_home_article_dates();
    $new = get_post_field('post_content', $home->ID);
    hpv_article_assert(substr_count($new, 'wp:post-date') === 1 && strpos($new, 'wp:post-date') > strpos($new, '"postType":"post"'), 'Date added to the article cards only');
    hpv_article_assert(str_replace("\n\n" . '<!-- wp:post-date {"format":"d/m/Y H:i"} /-->', '', $new) === $old && hpv_article_dates_markup($new) === $new, 'Other home content unchanged and dates never duplicated');

    update_option('timezone_string', 'Asia/Ho_Chi_Minh');
    $wpdb->update($wpdb->posts, array('post_date' => '2026-12-23 08:09:06', 'post_date_gmt' => '2026-12-23 08:09:06'), array('ID' => $match)); clean_post_cache($match);
    $title = get_post_field('post_title', $match);
    delete_option('hpv_article_times_v1'); hpv_fix_article_times();
    hpv_article_assert(get_the_date('d/m/Y H:i', $match) === '23/12/2026 15:09' && get_post_field('post_title', $match) === $title, 'Article saved in UTC shows Vietnam time');
    $auto = wp_insert_post(array('post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'QA giờ tự động')); $created[] = $auto;
    hpv_article_assert(abs(get_post_timestamp($auto) - time()) < 10 && get_the_date('H:i', $auto) === wp_date('H:i', get_post_timestamp($auto)), 'Publish time is set automatically');
} finally {
    foreach ($created as $id) { wp_delete_post($id, true); }
    wp_update_post(wp_slash(array('ID' => $news->ID, 'post_content' => $news->post_content)));
    wp_update_post(wp_slash(array('ID' => $home->ID, 'post_content' => $home->post_content)));
    foreach ($saved as $name => $value) { if ($value === null) { delete_option($name); } else { update_option($name, $value); } }
}
