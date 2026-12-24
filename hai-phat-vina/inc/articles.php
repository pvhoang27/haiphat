<?php
/** Where articles appear: the Kiến thức page, product pages and the home page. */
defined('ABSPATH') || exit;

/** Articles naming the subject (or tagged with it) come first, then the newest ones. */
function hpv_related_article_ids($subject, $limit = 3) {
    $base = array('post_type' => 'post', 'post_status' => 'publish', 'has_password' => false, 'fields' => 'ids', 'numberposts' => $limit);
    $ids = array();
    if ($subject !== '') {
        $ids = get_posts($base + array('tag' => sanitize_title($subject)));
        $ids = array_merge($ids, get_posts($base + array('s' => '"' . $subject . '"', 'search_columns' => array('post_title'))));
    }
    $ids = array_merge($ids, get_posts($base));
    return array_slice(array_values(array_unique(array_map('intval', $ids))), 0, $limit);
}

/** Applies only to the query in parts/articles.html, marked with hpvRelated. */
function hpv_related_articles_query($query, $block) {
    if (empty($block->context['query']['hpvRelated'])) { return $query; }
    $subject = '';
    if (is_singular('hpv_product')) { $subject = get_post_field('post_title', get_queried_object_id()); }
    elseif (is_tax('hpv_category')) { $subject = get_queried_object()->name; }
    $ids = hpv_related_article_ids($subject, max(1, (int) $query['posts_per_page']));
    if ($ids) {
        $query['post__in'] = $ids;
        $query['orderby'] = 'post__in';
        $query['ignore_sticky_posts'] = true;
    }
    return $query;
}
add_filter('query_loop_block_query_vars', 'hpv_related_articles_query', 10, 2);

/** Kiến thức was an empty page. List articles there unless the customer chose or wrote something. */
function hpv_publish_article_listing() {
    if (get_option('hpv_article_listing_v1')) { return true; }
    $page = get_page_by_path('kien-thuc', OBJECT, 'page');
    if (!get_option('page_for_posts') && get_option('show_on_front') === 'page' && $page && $page->post_status === 'publish' && trim($page->post_content) === '' && (int) get_option('page_on_front') !== (int) $page->ID) {
        update_option('page_for_posts', (int) $page->ID);
    }
    update_option('hpv_article_listing_v1', 1, false);
    return true;
}

/** Insert the publish date below each title in article queries, leaving all other content as is. */
function hpv_article_dates_markup($content) {
    return preg_replace_callback('~<!-- wp:query \{.*?<!-- /wp:query -->~s', function ($match) {
        $opening = strtok($match[0], "\n");
        if (strpos($opening, '"postType":"post"') === false || strpos($match[0], '<!-- wp:post-date') !== false) { return $match[0]; }
        return preg_replace('~<!-- wp:post-title(?: \{.*?\})? /-->~', "$0\n\n" . '<!-- wp:post-date {"format":"d/m/Y H:i"} /-->', $match[0], 1);
    }, $content);
}

function hpv_add_home_article_dates() {
    if (get_option('hpv_home_article_dates_v1')) { return true; }
    $page = get_post(absint(get_option('page_on_front')));
    if (get_option('page_on_front') && $page && $page->post_type === 'page') {
        $content = hpv_article_dates_markup($page->post_content);
        if (is_string($content) && $content !== $page->post_content) {
            wp_save_post_revision($page->ID);
            $saved = wp_update_post(wp_slash(array('ID' => $page->ID, 'post_content' => $content)), true);
            if (is_wp_error($saved)) { return $saved; }
        }
    }
    update_option('hpv_home_article_dates_v1', 1, false);
    return true;
}

/** Articles saved while the site ran on UTC show the wrong hour. Rebuild local time from the stored GMT time. */
function hpv_fix_article_times() {
    global $wpdb;
    if (get_option('hpv_article_times_v1')) { return true; }
    foreach (get_posts(array('post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1)) as $post) {
        if ($post->post_date_gmt === '0000-00-00 00:00:00') { continue; }
        $local = get_date_from_gmt($post->post_date_gmt);
        if ($local === $post->post_date) { continue; }
        if ($wpdb->update($wpdb->posts, array('post_date' => $local), array('ID' => $post->ID)) === false) { return new WP_Error('hpv_article_time', 'Không sửa được giờ đăng bài viết.'); }
        clean_post_cache($post->ID);
    }
    update_option('hpv_article_times_v1', 1, false);
    return true;
}

/**
 * Article covers carry a logo and a title, so they must never use a pre-cropped file.
 * The frame (1200x630, the Facebook/Zalo share size) is set in refresh.css.
 */
function hpv_article_cover_size($size, $post_id) {
    if (!in_array($size, array('hpv-card', 'hpv-wide'), true) || get_post_type($post_id) !== 'post') { return $size; }
    return $size === 'hpv-card' ? 'large' : 'full';
}
add_filter('post_thumbnail_size', 'hpv_article_cover_size', 10, 2);
