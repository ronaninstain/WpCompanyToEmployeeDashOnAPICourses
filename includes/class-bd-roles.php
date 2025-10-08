<?php
if (! defined('ABSPATH')) exit;
class BD_Roles
{
    public function __construct()
    {
        add_action('init', [$this, 'add_roles']);
        add_action('init', [$this, 'update_existing_roles']);
    }
    public function add_roles()
    {
        // Check if the role already exists
        if (get_role('company_admin')) {
            remove_role('company_admin');
        }
        if (get_role('employee')) {
            remove_role('employee');
        }

        // Create Company Admin role based on administrator capabilities (like your b2b_administrators)
        $admin_capabilities = get_role('administrator')->capabilities;
        
        // Add new role 'Company Admin' with admin capabilities
        add_role('company_admin', 'Company Admin', $admin_capabilities);
        
        // Get the Company Admin role and customize it
        $company_admin_role = get_role('company_admin');
        
        if ($company_admin_role) {
            // Remove capabilities that company admins shouldn't have
            $company_admin_role->remove_cap('delete_users');
            $company_admin_role->remove_cap('create_users');
            $company_admin_role->remove_cap('edit_users');
            $company_admin_role->remove_cap('promote_users');
            
            // Remove theme and plugin management capabilities
            $company_admin_role->remove_cap('edit_theme_options');
            $company_admin_role->remove_cap('install_themes');
            $company_admin_role->remove_cap('delete_themes');
            $company_admin_role->remove_cap('update_themes');
            $company_admin_role->remove_cap('install_plugins');
            $company_admin_role->remove_cap('delete_plugins');
            $company_admin_role->remove_cap('update_plugins');
            $company_admin_role->remove_cap('edit_plugins');
            $company_admin_role->remove_cap('activate_plugins');
            
            // Remove core WordPress management
            $company_admin_role->remove_cap('manage_options');
            $company_admin_role->remove_cap('manage_network');
            $company_admin_role->remove_cap('manage_sites');
            $company_admin_role->remove_cap('update_core');
            $company_admin_role->remove_cap('customize');
            
            // Keep essential capabilities for admin access
            $company_admin_role->add_cap('read');
            $company_admin_role->add_cap('upload_files'); // Allow file uploads for business needs
        }
        
        // Employee role with basic access
        add_role('employee', 'Employee', [
            'read' => true,
            'level_0' => true,
            'level_1' => true,
            'level_2' => true,
            'level_3' => true,
            'level_4' => true,
            'level_5' => true,
            'level_6' => true,
            'level_7' => true,
            'level_8' => true,
            'level_9' => true,
            'level_10' => true
        ]);
    }

    public function update_existing_roles()
    {
        // Update existing company_admin role if it exists
        $role = get_role('company_admin');
        if ($role) {
            // Get administrator capabilities
            $admin_capabilities = get_role('administrator')->capabilities;
            
            // Add all administrator capabilities
            foreach ($admin_capabilities as $cap => $value) {
                $role->add_cap($cap, $value);
            }
            
            // Then remove capabilities that company admins shouldn't have
            $role->remove_cap('delete_users');
            $role->remove_cap('create_users');
            $role->remove_cap('edit_users');
            $role->remove_cap('promote_users');
            
            // Remove theme and plugin management capabilities
            $role->remove_cap('edit_theme_options');
            $role->remove_cap('install_themes');
            $role->remove_cap('delete_themes');
            $role->remove_cap('update_themes');
            $role->remove_cap('install_plugins');
            $role->remove_cap('delete_plugins');
            $role->remove_cap('update_plugins');
            $role->remove_cap('edit_plugins');
            $role->remove_cap('activate_plugins');
            
            // Remove core WordPress management
            $role->remove_cap('manage_options');
            $role->remove_cap('manage_network');
            $role->remove_cap('manage_sites');
            $role->remove_cap('update_core');
            $role->remove_cap('customize');
            
            // Ensure essential capabilities are present
            $role->add_cap('read');
            $role->add_cap('upload_files');
        }

        // Update existing employee role if it exists
        $role = get_role('employee');
        if ($role) {
            $role->add_cap('read');
            $role->add_cap('level_0', true);
            $role->add_cap('level_1', true);
            $role->add_cap('level_2', true);
            $role->add_cap('level_3', true);
            $role->add_cap('level_4', true);
            $role->add_cap('level_5', true);
            $role->add_cap('level_6', true);
            $role->add_cap('level_7', true);
            $role->add_cap('level_8', true);
            $role->add_cap('level_9', true);
            $role->add_cap('level_10', true);
        }
    }
}
