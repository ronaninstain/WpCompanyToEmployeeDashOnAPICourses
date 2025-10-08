<?php
/*
Plugin Name: Business Dashboard
Description: Business Dashboard with bulk import, company/employee linking, and course & category assignment
Version:     1.8
Author:      Shoive Hossain
Author URI:  https://www.linkedin.com/in/ronaninstain/
*/

if (! defined('ABSPATH')) exit;

// Autoloader for PhpSpreadsheet
$autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
}

// Constants
define('BD_PLUGIN_DIR',        plugin_dir_path(__FILE__));
define('BD_PLUGIN_URL',        plugin_dir_url(__FILE__));
define('BD_PLUGIN_ASSETS_URL', BD_PLUGIN_URL . 'assets/');

// Includes
require_once BD_PLUGIN_DIR . 'includes/class-bd-roles.php';
require_once BD_PLUGIN_DIR . 'includes/class-bd-import.php';
require_once BD_PLUGIN_DIR . 'includes/class-bd-company-admin.php';
require_once BD_PLUGIN_DIR . 'includes/class-bd-manage-companies.php';
require_once BD_PLUGIN_DIR . 'includes/class-bd-student-controller.php';
require_once BD_PLUGIN_DIR . 'includes/class-bd-dashboard.php';
require_once BD_PLUGIN_DIR . 'includes/class-bd-register-employees.php';

// Initialize custom roles
add_action('plugins_loaded', function () {
    new BD_Roles();
});

// Force role update on plugin activation
register_activation_hook(__FILE__, function () {
    $roles = new BD_Roles();
    $roles->update_existing_roles();
    
    // Set a transient to show update notice
    set_transient('bd_role_update_notice', true, 60);
});

// Add admin action to manually update roles (for debugging)
add_action('admin_action_bd_update_roles', function () {
    if (current_user_can('manage_options')) {
        $roles = new BD_Roles();
        $roles->update_existing_roles();
        set_transient('bd_role_update_notice', true, 60);
        wp_redirect(admin_url('admin.php?page=business-dashboard&updated=1'));
        exit;
    }
});

// Add a debug link in admin for site administrators
add_action('admin_notices', function () {
    if (current_user_can('manage_options') && isset($_GET['page']) && $_GET['page'] === 'business-dashboard') {
        echo '<div class="notice notice-info">';
        echo '<p><strong>Debug:</strong> <a href="' . admin_url('admin.php?action=bd_update_roles') . '">Click here to force update Company Admin roles</a> (if login issues persist)</p>';
        echo '</div>';
    }
});

// Show admin notice about role updates
add_action('admin_notices', function () {
    if (get_transient('bd_role_update_notice')) {
        echo '<div class="notice notice-success is-dismissible">';
        echo '<p><strong>Business Dashboard:</strong> Company Admin roles have been updated with proper WordPress admin access. Existing Company Admins can now access the dashboard.</p>';
        echo '</div>';
        delete_transient('bd_role_update_notice');
    }
});

// Restrict admin menu items for company admins (similar to your ACF restriction)
add_action('admin_menu', function () {
    $current_user = wp_get_current_user();
    
    if (in_array('company_admin', $current_user->roles)) {
        // Hide WordPress admin menu items that company admins shouldn't access
        remove_menu_page('tools.php'); // Tools
        remove_menu_page('options-general.php'); // Settings
        remove_menu_page('themes.php'); // Appearance
        remove_menu_page('plugins.php'); // Plugins
        remove_menu_page('users.php'); // Users (since they can't edit users)
        remove_menu_page('edit-comments.php'); // Comments
        remove_menu_page('upload.php'); // Media (optional, comment out if needed)
        
        // Hide WooCommerce menu items if WooCommerce is active
        remove_menu_page('woocommerce'); // WooCommerce main menu
        
        // Hide ACF menu if ACF is active
        remove_menu_page('edit.php?post_type=acf-field-group');
        
        // Hide other common admin menu items
        remove_menu_page('edit.php'); // Posts
        remove_menu_page('edit.php?post_type=page'); // Pages
        remove_menu_page('edit.php?post_type=product'); // WooCommerce Products
        
        // Keep only essential menus: Dashboard and Business Dashboard
    }
}, 999);

// Simple login redirect for company admins to Business Dashboard
add_filter('login_redirect', function ($redirect_to, $requested_redirect_to, $user) {
    if (is_object($user) && !is_wp_error($user)) {
        if (in_array('company_admin', $user->roles)) {
            return admin_url('admin.php?page=business-dashboard');
        }
    }
    return $redirect_to;
}, 10, 3);

// Enqueue scripts/styles on our Manage Companies page
add_action('admin_enqueue_scripts', function ($hook) {
    // Assign course/category page
    if ('business-dashboard_page_bd-manage-companies' === $hook) {
        wp_enqueue_script('bd-assign-course',   BD_PLUGIN_ASSETS_URL . 'js/assign-course.js',   ['jquery'], '1.0', true);
        wp_enqueue_script('bd-assign-category', BD_PLUGIN_ASSETS_URL . 'js/assign-category.js', ['jquery'], '1.0', true);
        wp_localize_script('bd-assign-category', 'BD_Ajax', ['ajax_url' => admin_url('admin-ajax.php')]);
    }

    // Register Employees page ─ slug bd-register-employees
    if ('business-dashboard_page_bd-register-employees' === $hook) {
        wp_enqueue_script(
            'bd-register-employees',
            BD_PLUGIN_ASSETS_URL . 'js/register-employees.js',
            ['jquery'],
            '1.0',
            true
        );
        wp_localize_script('bd-register-employees', 'BD_Ajax', [
            'ajax_url' => admin_url('admin-ajax.php'),
        ]);
    }

    // Add custom CSS for dashboard styling
    if (strpos($hook, 'business-dashboard') !== false) {
        wp_add_inline_style('wp-admin', '
            .dashboard-links ul {
                list-style: none;
                padding: 0;
            }
            .dashboard-links li {
                margin: 10px 0;
            }
            .dashboard-links .button {
                margin-right: 10px;
            }
            .dashboard-links h2 {
                margin-top: 20px;
                margin-bottom: 15px;
                color: #23282d;
            }
        ');
    }

});


// AJAX handlers for both single-course and category
add_action('wp_ajax_bd_assign_course',   [new BD_Student_Controller(), 'AssignStudent']);
add_action('wp_ajax_bd_assign_category', [new BD_Student_Controller(), 'AssignCategory']);

// Build admin menu
add_action('admin_menu', function () {
    // Main menu - accessible to both site admins and company admins
    add_menu_page(
        'Business Dashboard',
        'Business Dashboard',
        'read', // Changed from 'manage_options' to allow company admins
        'business-dashboard',
        ['BD_Dashboard', 'dashboard_page'],
        'dashicons-dashboard',
        20
    );

    // Dashboard - accessible to both
    add_submenu_page(
        'business-dashboard',
        'Dashboard',
        'Dashboard',
        'read',
        'business-dashboard',
        ['BD_Dashboard', 'dashboard_page']
    );

    // Site admin only pages
    if (current_user_can('manage_options')) {
        // Bulk Import
        $imp = new BD_Import();
        add_submenu_page(
            'business-dashboard',
            'Bulk Import Users',
            'Bulk Import',
            'manage_options',
            'bd-bulk-import',
            [$imp, 'bulk_import_page']
        );

        // Company Admin manager
        $ca = new BD_Company_Admin_Manager();
        $ca->register_page();
    }

    // Manage Companies - accessible to both but with different capabilities
    $cmp = new BD_Manage_Companies();
    add_submenu_page(
        'business-dashboard',
        'Manage Companies',
        'Manage Companies',
        'read',
        'bd-manage-companies',
        [$cmp, 'manage_companies_page']
    );

    // **Register Employees** - accessible to both
    $reg = new BD_Register_Employees();
    $reg->register_page();
});
