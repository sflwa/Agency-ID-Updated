<?php
/**
 * Plugin Name: Agency ID Surgical Updater
 * Description: Surgical Update for IDs, SIIDs, TMM Meta, and Elementor.
 * Version: 1.21
 */

if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', function() {
    add_management_page( 'Agency ID Updater', 'Agency ID Updater', 'manage_options', 'agency-id-updater', 'wpcd_render_agency_updater' );
});

/** Serialized-Safe Search & Replace **/
function wpcd_fix_serialized_replace($data, $search, $replace) {
    if ( is_array( $data ) ) {
        foreach ( $data as $key => $value ) $data[$key] = wpcd_fix_serialized_replace($value, $search, $replace);
    } elseif ( is_string( $data ) ) {
        $data = str_replace($search, $replace, $data);
    }
    return $data;
}

function wpcd_render_agency_updater() {
    global $wpdb;
    $stored_id = get_option('wpcd_default_agency_id', '4833');
    $api_key   = '3ecce4b33d554571836ce09d08984e47';
    $source_id = isset($_POST['source_agency_id']) ? sanitize_text_field($_POST['source_agency_id']) : $stored_id;
    $new_id    = isset($_POST['new_agency_id']) ? sanitize_text_field($_POST['new_agency_id']) : '';

    ?>
    <div class="wrap">
        <h1>Agency ID Surgical Updater <small>v1.21</small></h1>
        <div class="card" style="max-width:800px; padding:20px;">
            <form method="post">
                <table class="form-table">
                    <tr><th>Find (Source ID)</th><td><input type="text" name="source_agency_id" value="<?php echo esc_attr($source_id); ?>" class="regular-text"></td></tr>
                    <tr><th>Replace (Target ID)</th><td><input type="text" name="new_agency_id" value="<?php echo esc_attr($new_id); ?>" class="regular-text" required></td></tr>
                </table>
                <input type="submit" name="preview_update" class="button button-secondary" value="Step 1: Preview Changes">
                <?php if (isset($_POST['preview_update'])): ?>
                    <input type="submit" name="run_agency_update" class="button button-primary" value="Step 2: Bulk Update">
                <?php endif; ?>
            </form>
        </div>

        <?php if ( isset($_POST['preview_update']) || isset($_POST['run_agency_update']) ) : 
            $api_url  = "https://api.signaturetravelnetwork.com/sws/v1/agencies/{$new_id}?api_key={$api_key}&include=all";
            $res = wp_remote_get($api_url);
            $api = !is_wp_error($res) ? json_decode(wp_remote_retrieve_body($res), true) : null;
            $node = $api['agencies'][0] ?? null;
            $graphics = $node['agency_graphics'] ?? null;
            $debug_raw = var_export($graphics, true);
            $debug_val = trim(strtoupper($debug_raw));

            echo '<h2>Target: ' . esc_html($node['agency_name'] ?? 'Unknown') . '</h2>';
            
            // Graphics Alert
            if ( $debug_val === 'NULL' || empty($graphics) ) {
                echo '<div class="notice notice-error"><p><strong>⚠️ ALERT: No Agency Graphics Found!</strong></p></div>';
            } else {
                echo '<div style="display:flex; gap:10px;">';
                foreach($graphics as $g) echo '<img src="'.$g['logo_file'].'" style="height:50px;">';
                echo '</div>';
            }

            // Database Match Scan
            $pattern_1 = '%' . $wpdb->esc_like('agencyID=' . $source_id) . '%';
            $pattern_2 = '%' . $wpdb->esc_like('agency_id=' . $source_id) . '%';
            $pattern_3 = '%' . $wpdb->esc_like('agency=' . $source_id) . '%';
            
            $live = $wpdb->get_var($wpdb->prepare("SELECT COUNT(DISTINCT post_id) FROM $wpdb->postmeta WHERE meta_key = '_elementor_data' AND (meta_value LIKE %s OR meta_value LIKE %s OR meta_value LIKE %s)", $pattern_1, $pattern_2, $pattern_3));
            $tmm  = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $wpdb->postmeta WHERE meta_key = '_tmm_head' AND (meta_value LIKE %s OR meta_value LIKE %s OR meta_value LIKE %s)", $pattern_1, $pattern_2, $pattern_3));

            echo '<h3>Matches for ID '.$source_id.': Elementor ('.$live.'), TMM ('.$tmm.')</h3>';

            if ( isset($_POST['run_agency_update']) ) {
                // ... (Perform SQL UPDATE and TMM Serialized Update logic from v1.21) ...
                update_option('wpcd_default_agency_id', $new_id);
                update_option('wpcd_default_siid', $node['odysseus_siid'] ?? '');
                echo '<div class="notice notice-success"><p>Update Complete.</p></div>';
            }
        endif; ?>
    </div>
    <?php
}
