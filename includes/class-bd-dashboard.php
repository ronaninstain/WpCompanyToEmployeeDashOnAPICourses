<?php
class BD_Dashboard
{
  public static function dashboard_page()
  {
    if (! current_user_can('read')) {
      wp_die('You do not have sufficient permissions to access this page.');
    }
    
    $current_user = wp_get_current_user();
    $is_site_admin = current_user_can('manage_options');
    $is_company_admin = in_array('company_admin', $current_user->roles);
?>
    <div class="wrap">
      <h1>Business Dashboard</h1>
      
      <?php if ($is_site_admin) : ?>
        <p>Welcome to the Business Dashboard. As a site administrator, you can manage all companies and users.</p>
        <div class="dashboard-links">
          <h2>Site Administration</h2>
          <ul>
            <li>
              <a href="<?php echo esc_url(admin_url('admin.php?page=bd-bulk-import')); ?>" class="button button-primary">
                Bulk Import Users
              </a>
            </li>
            <li>
              <a href="<?php echo esc_url(admin_url('admin.php?page=bd-company-admins')); ?>" class="button">
                Manage Company Admins
              </a>
            </li>
            <li>
              <a href="<?php echo esc_url(admin_url('admin.php?page=bd-manage-companies')); ?>" class="button">
                Manage All Companies
              </a>
            </li>
            <li>
              <a href="<?php echo esc_url(admin_url('admin.php?page=bd-register-employees')); ?>" class="button">
                Register Employees
              </a>
            </li>
          </ul>
        </div>
      <?php elseif ($is_company_admin) : ?>
        <?php 
        $company_name = get_user_meta($current_user->ID, 'company_name', true);
        $employee_count = count(get_users([
          'role' => 'employee',
          'meta_key' => 'company_admin_id',
          'meta_value' => $current_user->ID,
        ]));
        ?>
        <p>Welcome to the Business Dashboard, <?php echo esc_html($current_user->display_name); ?>!</p>
        <div class="dashboard-links">
          <h2>Your Company: <?php echo esc_html($company_name ?: 'Not Set'); ?></h2>
          <p>You are managing <strong><?php echo $employee_count; ?></strong> employee(s).</p>
          
          <?php if ($employee_count > 0) : ?>
          <div class="dashboard-stats" style="background: #f9f9f9; padding: 15px; margin: 20px 0; border-radius: 5px;">
            <h3>Quick Actions</h3>
            <ul>
              <li>
                <a href="<?php echo esc_url(admin_url('admin.php?page=bd-manage-companies')); ?>" class="button button-primary">
                  📚 Assign Courses to Employees
                </a>
                <span style="color: #666; margin-left: 10px;">Assign individual courses or entire categories</span>
              </li>
              <li>
                <a href="<?php echo esc_url(admin_url('admin.php?page=bd-register-employees')); ?>" class="button">
                  📝 Register Employees
                </a>
                <span style="color: #666; margin-left: 10px;">Register employees on course dashboard</span>
              </li>
            </ul>
          </div>
          <?php else : ?>
          <div class="dashboard-info" style="background: #fff3cd; padding: 15px; margin: 20px 0; border-radius: 5px; border-left: 4px solid #ffc107;">
            <p><strong>No employees assigned yet.</strong> Contact your site administrator to add employees to your company.</p>
          </div>
          <?php endif; ?>
        </div>
      <?php else : ?>
        <p>You don't have sufficient permissions to access this dashboard.</p>
      <?php endif; ?>
    </div>
<?php
  }
}
