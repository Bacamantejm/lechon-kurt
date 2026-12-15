<?php
global $conn;

$current_page = basename($_SERVER['PHP_SELF']);
$user_id = $_SESSION['user_id'] ?? 0;
$is_partner_scoped_admin = false;
$partner_scope_owner_id = null;
$is_partner_owner_admin = false;
$partner_ops_flow = null;
$partner_account_control_state = ['status' => 'active', 'notes' => ''];
if ($user_id && isset($conn) && $conn && function_exists('isApprovedFranchiseSellerAccount')) {
    $is_partner_scoped_admin = isApprovedFranchiseSellerAccount($conn, (int)$user_id);
    if (function_exists('getUserAccountControlState')) {
        $partner_account_control_state = getUserAccountControlState($conn, (int)$user_id);
    }
    if ($is_partner_scoped_admin && function_exists('getFranchiseSellerScopeOwnerId')) {
        $partner_scope_owner_id = (int)getFranchiseSellerScopeOwnerId($conn, (int)$user_id);
        $is_partner_owner_admin = $partner_scope_owner_id > 0 && $partner_scope_owner_id === (int)$user_id;
        if ($partner_scope_owner_id > 0) {
            require_once __DIR__ . '/partner_operations_flow.php';
            if (function_exists('partnerOpsGetSummary')) {
                $partner_ops_flow = partnerOpsGetSummary($conn, $partner_scope_owner_id);
            }
        }
    }
}
$partner_account_control_status = strtolower(trim((string)($partner_account_control_state['status'] ?? 'active')));
$is_partner_restricted = $is_partner_scoped_admin && $partner_account_control_status === 'restricted';

$is_super_admin_user = false;
if ($user_id && isset($conn) && $conn && function_exists('isSuperAdmin')) {
    $is_super_admin_user = isSuperAdmin($conn, (int)$user_id);
} else {
    $is_super_admin_user = strtolower(trim((string)($_SESSION['role_name'] ?? ''))) === 'super_admin';
}
$current_role_name = strtolower(trim((string)($_SESSION['role_name'] ?? '')));
$is_business_owner_role = $current_role_name === 'business_owner';

$canPermission = function($permission) use ($user_id) {
    global $conn;
    static $permission_cache = [];

    if (!$user_id) {
        return false;
    }

    if (array_key_exists($permission, $permission_cache)) {
        return $permission_cache[$permission];
    }

    if (!isset($conn) || !$conn || !function_exists('hasPermission')) {
        return $permission_cache[$permission] = false;
    }

    return $permission_cache[$permission] = hasPermission($conn, $user_id, $permission);
};

$canModule = function($module) use ($user_id) {
    global $conn;
    static $module_cache = [];

    if (!$user_id) {
        return false;
    }

    if (array_key_exists($module, $module_cache)) {
        return $module_cache[$module];
    }

    if (!isset($conn) || !$conn || !function_exists('hasModuleAccess')) {
        return $module_cache[$module] = false;
    }

    return $module_cache[$module] = hasModuleAccess($conn, $user_id, $module);
};

$can_dashboard = $canPermission('dashboard.view') || $canModule('dashboard');

$can_orders = $canPermission('orders.view') || $canModule('orders');
$can_order_policy = $is_partner_scoped_admin && ($canPermission('orders.edit') || $is_partner_owner_admin);
$can_store_availability = $is_partner_scoped_admin && ($is_partner_owner_admin || $canPermission('orders.edit') || $canPermission('products.edit'));
$can_preorders = $canPermission('preorders.view') || $canModule('preorders');
$can_cancellations = $canPermission('cancellations.view') || $canModule('orders');
$can_reviews = $can_orders;
$can_logistics = $canPermission('logistics.view') || $canModule('logistics');
$can_chat = $can_orders || $can_logistics || $is_super_admin_user || $canModule('admin');
$show_sales_logistics = $can_orders || $can_order_policy || $can_store_availability || $can_preorders || $can_cancellations || $can_reviews || $can_logistics || $can_chat;

$can_products = $canPermission('products.view') || $canModule('products');
$can_inventory = $canPermission('inventory.view') || $canModule('inventory');
$can_mrp = $canPermission('mrp.view') || $canModule('mrp');
$can_suppliers = $can_mrp || $can_inventory || $is_partner_scoped_admin || $is_super_admin_user || $canModule('procurement');
$show_inventory = $can_products || $can_inventory || $can_mrp || $can_suppliers;
$can_vouchers = $is_partner_scoped_admin || $canPermission('products.edit') || $canModule('products');

$can_finance = $canPermission('finance.view') || $canModule('finance');
$can_expenses = $canPermission('expenses.view') || $canModule('finance');
$can_partner_billing = $canPermission('billing.view') || $canPermission('billing.manage') || $canModule('billing') || ($is_partner_scoped_admin && $is_partner_owner_admin);
$can_receipt_settings = $canPermission('billing.manage') || ($is_partner_scoped_admin && $is_partner_owner_admin);
$can_partner_banking = $canPermission('billing.manage') || ($is_partner_scoped_admin && $is_partner_owner_admin);
$can_business_account = $is_partner_scoped_admin && $is_partner_owner_admin;
$show_finance = $can_finance || $can_expenses || $can_partner_billing || $can_receipt_settings || $can_partner_banking;

$hr_pages = ['hr.php', 'employees.php', 'departments.php', 'attendance.php', 'schedules.php', 'leave_requests.php', 'leave_balance.php', 'payroll.php', 'deductions.php', 'payslip_generation.php', 'performance.php', 'recruitment.php', 'candidates.php', 'turnover.php', 'hr_reports.php', 'hr_migration_checker.php'];
$is_hr_active = in_array($current_page, $hr_pages);

$can_hr_overview = $canPermission('hr.view') || $canModule('hr');
$can_employees = $canPermission('employees.view') || $canPermission('employees.create') || $canPermission('employees.edit');
$can_departments = $canPermission('departments.manage');
$can_attendance = $canPermission('attendance.view') || $canPermission('attendance.manage');
$can_schedules = $canPermission('attendance.manage') || $can_hr_overview;
$can_leave = $canPermission('leave.view') || $canPermission('leave.approve');
$can_payroll = $canPermission('payroll.view') || $canPermission('payroll.manage');
$can_payslips = $canPermission('payslip.view') || $canPermission('payslip.generate');
$can_performance = $canPermission('performance.view') || $canPermission('performance.manage');
$can_recruitment = $can_hr_overview;
$can_candidates = $can_hr_overview;
$can_turnover = $can_hr_overview;
$can_hr_reports = $canPermission('dashboard.analytics') || $can_hr_overview;
$can_hr_db_checker = $can_hr_overview;
$show_hr = $can_hr_overview || $can_employees || $can_departments || $can_attendance || $can_leave || $can_payroll || $can_payslips || $can_performance || $can_recruitment || $can_candidates || $can_turnover || $can_hr_reports || $can_hr_db_checker;

$can_users = $is_super_admin_user;
$can_franchise = $is_super_admin_user;
$can_statistics = $canPermission('dashboard.analytics') || $canPermission('audit.view');
$can_dss_reports = $is_business_owner_role || $canPermission('reports.view');
$can_forecasting = $is_business_owner_role || $canPermission('forecasting.view') || $canModule('forecasting');
$can_rbac = $canPermission('roles.manage');
$forecasting_pages = ['forecasting_dashboard.php', 'events.php', 'dss_reports.php', 'statistics.php'];
$is_forecasting_active = in_array($current_page, $forecasting_pages);
$super_admin_module_pages = [
    'user_business_management.php',
    'business_monitoring.php',
    'analytics_reports.php',
    'reports_complaints.php',
    'security_access_control.php',
    'activity_logs.php',
    'system_monitoring.php',
    'notification_center.php',
    'transactions_financial.php',
    'platform_monetization.php',
    'operations_dashboard.php',
    'operations_incidents.php',
    'operations_user_business_control.php',
    'operations_content_moderation.php',
    'operations_decision_support.php',
    'operations_notifications.php',
    'operations_automation.php',
    'operations_logs_backups.php',
    'operations_team.php'
];
$is_super_admin_modules_active = in_array($current_page, $super_admin_module_pages, true);
$can_super_admin_modules = $is_super_admin_user;
$can_operations_modules = $is_super_admin_user
    || in_array($current_role_name, ['operational_manager', 'operations_staff'], true)
    || $canPermission('operations.view')
    || $canModule('operations');

$show_admin = $can_users || $can_franchise || $can_statistics || $can_rbac || $can_forecasting || $can_dss_reports;
if ($can_operations_modules) {
    $show_admin = true;
}

require_once __DIR__ . '/../includes/SubscriptionAccessService.php';
$sidebar_sub_details = SubscriptionAccessService::getShopSubscriptionDetails($conn, (int)$user_id);
$sidebar_tier = $sidebar_sub_details['tier']; // 'none', 'starter', 'growth', 'pro'
$sidebar_tier_name = $sidebar_sub_details['tier_name'];
$sidebar_active_plan_name = $sidebar_sub_details['is_active'] ? $sidebar_sub_details['plan_name'] : '';

if (!$is_super_admin_user) {
    // Determine feature allowances from SubscriptionAccessService
    $partner_can_hr = !empty($sidebar_sub_details['can_access_hr']);
    $partner_can_inventory_mrp = !empty($sidebar_sub_details['can_access_inventory_mrp']);
    $partner_can_forecasting = !empty($sidebar_sub_details['can_access_forecasting']);
    $partner_can_dss = !empty($sidebar_sub_details['can_access_dss_reports']);
    $partner_can_rbac = !empty($sidebar_sub_details['can_access_custom_rbac']);
    $partner_can_store_settings = !empty($sidebar_sub_details['can_access_store_settings']);
    $partner_can_expenses = !empty($sidebar_sub_details['can_access_expenses']);
    $partner_can_receipt_banking = !empty($sidebar_sub_details['can_access_receipt_banking']);

    if ($is_partner_owner_admin) {
        $can_dashboard = true;
        $can_products = true;
        $can_vouchers = ($sidebar_tier !== 'none');

        $can_orders = true;
        $can_preorders = true;
        $can_cancellations = true;
        $can_reviews = true;
        $can_logistics = true;
        $can_chat = true;
        $show_sales_logistics = true;

        $can_inventory = $partner_can_inventory_mrp;
        $can_mrp = $partner_can_inventory_mrp;
        $show_inventory = $can_products || $can_inventory || $can_mrp;

        $can_hr_overview = $partner_can_hr;
        $can_employees = $partner_can_hr;
        $can_departments = $partner_can_hr;
        $can_attendance = $partner_can_hr;
        $can_schedules = $partner_can_hr;
        $can_leave = $partner_can_hr;
        $can_payroll = $partner_can_hr;
        $can_payslips = $partner_can_hr;
        $can_performance = $partner_can_hr;
        $can_recruitment = $partner_can_hr;
        $can_candidates = $partner_can_hr;
        $can_turnover = $partner_can_hr;
        $can_hr_reports = $partner_can_hr;
        $can_hr_db_checker = false;
        $show_hr = $partner_can_hr;
    } else {
        // Enforce tier capabilities as upper bounds for all other non-super-admin accounts
        if (!$partner_can_hr) {
            $can_hr_overview = false;
            $can_employees = false;
            $can_departments = false;
            $can_attendance = false;
            $can_schedules = false;
            $can_leave = false;
            $can_payroll = false;
            $can_payslips = false;
            $can_performance = false;
            $can_recruitment = false;
            $can_candidates = false;
            $can_turnover = false;
            $can_hr_reports = false;
            $can_hr_db_checker = false;
            $show_hr = false;
        }
        if (!$partner_can_inventory_mrp) {
            $can_inventory = false;
            $can_mrp = false;
            $show_inventory = $can_products;
        }
    }

    $can_finance = $partner_can_expenses && ($is_partner_owner_admin || $canPermission('finance.view') || $canPermission('finance.manage') || $canModule('finance'));
    $can_expenses = $partner_can_expenses && ($is_partner_owner_admin || $canPermission('expenses.view') || $canPermission('expenses.manage') || $canPermission('finance.manage'));
    $can_order_policy = $partner_can_store_settings && ($is_partner_owner_admin || $canPermission('orders.edit'));
    $can_store_availability = $partner_can_store_settings && ($is_partner_owner_admin || $canPermission('orders.edit') || $canPermission('products.edit'));
    $can_partner_billing = $is_partner_owner_admin || $canPermission('billing.view') || $canPermission('billing.manage') || $canModule('billing');
    $can_receipt_settings = $partner_can_receipt_banking && ($is_partner_owner_admin || $canPermission('billing.manage'));
    $can_partner_banking = $partner_can_receipt_banking && ($is_partner_owner_admin || $canPermission('billing.manage'));
    $can_business_account = $is_partner_owner_admin;
    $show_finance = $can_finance || $can_expenses || $can_partner_billing || $can_receipt_settings || $can_partner_banking;

    $can_users = false;
    $can_franchise = false;
    $can_statistics = $partner_can_dss && ($is_partner_owner_admin || $canPermission('dashboard.analytics') || $canPermission('audit.view'));
    $can_dss_reports = $partner_can_dss && ($is_partner_owner_admin || $canPermission('reports.view'));
    $can_forecasting = $partner_can_forecasting && ($is_partner_owner_admin || $canPermission('forecasting.view') || $canModule('forecasting'));
    $can_rbac = $partner_can_rbac && ($is_partner_owner_admin || $canPermission('roles.manage'));
    $can_operations_modules = false;
    $show_admin = $can_statistics || $can_dss_reports || $can_forecasting || $can_rbac;

    if (is_array($partner_ops_flow)) {
        if (!empty($partner_ops_flow['modules'])) {
            $partner_ops_flow['modules'] = array_values(array_filter($partner_ops_flow['modules'], static function($m) use ($can_orders, $can_preorders, $can_logistics, $can_finance, $can_inventory, $can_hr_overview, $can_payroll) {
                $url = (string)($m['url'] ?? '');
                if (strpos($url, 'inventory.php') !== false && !$can_inventory) return false;
                if (strpos($url, 'hr.php') !== false && !$can_hr_overview) return false;
                if (strpos($url, 'payroll.php') !== false && !$can_payroll) return false;
                if (strpos($url, 'finance.php') !== false && !$can_finance) return false;
                if (strpos($url, 'orders.php') !== false && !$can_orders) return false;
                if (strpos($url, 'preorders.php') !== false && !$can_preorders) return false;
                if (strpos($url, 'logistics.php') !== false && !$can_logistics) return false;
                return true;
            }));
        }
        if (!empty($partner_ops_flow['steps'])) {
            $partner_ops_flow['steps'] = array_values(array_filter($partner_ops_flow['steps'], static function($s) use ($can_orders, $can_preorders, $can_logistics, $can_finance, $can_inventory, $can_hr_overview) {
                $url = (string)($s['url'] ?? '');
                if (strpos($url, 'inventory.php') !== false && !$can_inventory) return false;
                if (strpos($url, 'hr.php') !== false && !$can_hr_overview) return false;
                if (strpos($url, 'finance.php') !== false && !$can_finance) return false;
                if (strpos($url, 'orders.php') !== false && !$can_orders) return false;
                if (strpos($url, 'logistics.php') !== false && !$can_logistics) return false;
                return true;
            }));
        }
        if (empty($partner_ops_flow['modules']) && empty($partner_ops_flow['steps'])) {
            $partner_ops_flow = null;
        }
    }
}

if ($is_partner_restricted) {
    $can_products = false;
    $can_vouchers = false;
    $can_preorders = false;
    $can_logistics = false;
    $can_chat = $can_orders;
    $show_sales_logistics = $can_orders || $can_cancellations || $can_reviews || $can_chat;

    $can_inventory = false;
    $can_mrp = false;
    $show_inventory = false;

    $can_expenses = false;
    $can_receipt_settings = false;
    $can_partner_banking = false;
    $can_business_account = $is_partner_owner_admin;
    $can_order_policy = false;
    $can_store_availability = false;
    $show_finance = $can_finance;

    $can_hr_overview = false;
    $can_employees = false;
    $can_departments = false;
    $can_attendance = false;
    $can_schedules = false;
    $can_leave = false;
    $can_payroll = false;
    $can_payslips = false;
    $can_performance = false;
    $can_recruitment = false;
    $can_candidates = false;
    $can_turnover = false;
    $can_hr_reports = false;
    $can_hr_db_checker = false;
    $show_hr = false;

    $can_dss_reports = false;
    $can_forecasting = false;
    $can_rbac = false;
    $can_operations_modules = false;
    $show_admin = $can_statistics;
}

// Super admin should focus on owner-level governance modules,
// not day-to-day partner operations modules.
if ($is_super_admin_user) {
    $can_orders = false;
    $can_preorders = false;
    $can_cancellations = false;
    $can_reviews = false;
    $can_logistics = false;
    $show_sales_logistics = false;

    $can_products = false;
    $can_vouchers = false;
    $can_inventory = false;
    $can_mrp = false;
    $show_inventory = false;

    $can_finance = false;
    $can_expenses = false;
    $can_receipt_settings = false;
    $can_partner_banking = false;
    $can_order_policy = false;
    $can_store_availability = false;
    $show_finance = false;

    $can_hr_overview = false;
    $can_employees = false;
    $can_departments = false;
    $can_attendance = false;
    $can_schedules = false;
    $can_leave = false;
    $can_payroll = false;
    $can_payslips = false;
    $can_performance = false;
    $can_recruitment = false;
    $can_candidates = false;
    $can_turnover = false;
    $can_hr_reports = false;
    $can_hr_db_checker = false;
    $show_hr = false;
}

$is_employee_user = isset($_SESSION['user_type']) && strtolower(trim($_SESSION['user_type'])) === 'employee';
$current_script_path = str_replace('\\', '/', (string)($_SERVER['PHP_SELF'] ?? ''));
$is_super_admin_context = strpos($current_script_path, '/super_admin/') !== false;

$is_cashier_user = function_exists('isCashierUser') && isCashierUser($conn, $user_id);
if ($is_super_admin_user) {
    $dashboard_href = $is_super_admin_context ? 'super_admin_dashboard.php' : '../super_admin/super_admin_dashboard.php';
    $dashboard_active = in_array($current_page, ['super_admin_dashboard.php', 'index.php'], true);
} elseif ($can_operations_modules && $is_super_admin_context) {
    $dashboard_href = 'operations_dashboard.php';
    $dashboard_active = in_array($current_page, ['operations_dashboard.php', 'index.php'], true);
} elseif ($is_cashier_user) {
    $dashboard_href = 'kiosk.php';
    $dashboard_active = ($current_page === 'kiosk.php');
} else {
    // In admin pages, keep Dashboard inside admin/index.php.
    $dashboard_href = 'index.php';
    $dashboard_active = ($current_page === 'index.php');
}
if ($can_operations_modules) {
    $can_dashboard = true;
    if (!$is_partner_restricted) {
        $show_admin = true;
    }
}

$sidebar_brand_user_id = $partner_scope_owner_id > 0 ? (int)$partner_scope_owner_id : (int)$user_id;
$sidebar_brand_user = null;
if ($sidebar_brand_user_id > 0 && isset($conn) && $conn && function_exists('getUserInfo')) {
    $sidebar_brand_user = getUserInfo($conn, $sidebar_brand_user_id);
}

$sidebar_brand_name = trim((string)($sidebar_brand_user['business_name'] ?? ''));
if ($sidebar_brand_name === '') {
    $sidebar_brand_name = trim((string)($sidebar_brand_user['full_name'] ?? ''));
}
if ($sidebar_brand_name === '') {
    $sidebar_brand_name = 'Lechon Delights';
}

$sidebar_brand_logo = trim((string)($sidebar_brand_user['profile_image'] ?? ''));
if ($sidebar_brand_logo !== '' && stripos($sidebar_brand_logo, 'http://') !== 0 && stripos($sidebar_brand_logo, 'https://') !== 0) {
    $sidebar_brand_logo = '../' . ltrim($sidebar_brand_logo, '/');
}
$sidebar_current_user = null;
if ($user_id > 0 && isset($conn) && $conn && function_exists('getUserInfo')) {
    $sidebar_current_user = getUserInfo($conn, (int)$user_id);
}
$topbar_profile_avatar = trim((string)($sidebar_current_user['profile_image'] ?? ''));
if ($topbar_profile_avatar !== '' && stripos($topbar_profile_avatar, 'http://') !== 0 && stripos($topbar_profile_avatar, 'https://') !== 0) {
    $topbar_profile_avatar = '../' . ltrim($topbar_profile_avatar, '/');
}
$sidebar_logged_in_name = trim((string)($_SESSION['full_name'] ?? ($sidebar_brand_user['full_name'] ?? '')));
$sidebar_role_key = strtolower(trim((string)($_SESSION['role_name'] ?? '')));
if ($sidebar_role_key === '' && $is_partner_scoped_admin) {
    $sidebar_role_key = $is_partner_owner_admin ? 'business_owner' : 'partner_staff';
}
$sidebar_role_label = $sidebar_role_key !== ''
    ? (function_exists('getRoleDisplayName') ? getRoleDisplayName($sidebar_role_key) : ucwords(str_replace('_', ' ', $sidebar_role_key)))
    : ($is_super_admin_user ? 'Super Administrator (System Owner)' : 'Admin Dashboard');
$sidebar_role_label = preg_replace('/\s*\(.*\)\s*/', '', (string)$sidebar_role_label);
$topbar_account_type_label = strtolower(trim((string)($_SESSION['account_type'] ?? ($sidebar_current_user['account_type'] ?? 'individual')))) === 'organization'
    ? 'Business Partner'
    : 'Customer Account';
$topbar_current_shop_label = $sidebar_brand_name;
require_once __DIR__ . '/../includes/rider_helper.php';
$is_logistics_active_page = (basename($_SERVER['PHP_SELF'] ?? '') === 'logistics.php');
if ($is_logistics_active_page || isDeliveryDriverUser($conn, $user_id)) {
    $topbar_my_account_link = '../my_account.php?from=logistics';
} else {
    $topbar_my_account_link = '../my_account.php';
}
$topbar_billing_link = '';
if ($can_partner_billing) {
    $topbar_billing_link = 'partner_billing.php';
} elseif ($is_super_admin_user) {
    $topbar_billing_link = '../super_admin/platform_monetization.php';
}

$sidebar_active_plan_name = '';
if ($is_partner_scoped_admin && $partner_scope_owner_id > 0) {
    $plan_sub_query = mysqli_query($conn, "SELECT p.plan_name FROM partner_plan_subscriptions s JOIN platform_subscription_plans p ON p.id = s.plan_id WHERE s.partner_user_id = {$partner_scope_owner_id} AND s.subscription_status IN ('active', 'trial') LIMIT 1");
    if ($plan_sub_query && ($plan_row = mysqli_fetch_assoc($plan_sub_query))) {
        $sidebar_active_plan_name = (string)($plan_row['plan_name'] ?? '');
    }
}
?>

<script>
(function() {
    try {
        const savedTheme = localStorage.getItem('theme') || (document.cookie.match(/(?:^|;\s*)theme=([^;]*)/) || [])[1];
        if (savedTheme === 'dark' || (!savedTheme && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark-mode');
            document.documentElement.setAttribute('data-theme', 'dark');
            if (document.body) document.body.classList.add('dark-mode');
        }
    } catch(e) {}
})();
</script>
<style>
/* Anti-Flash Immediate Critical Styles */
html.dark-mode,
html.dark-mode body,
body.dark-mode {
    background-color: #0f172a !important;
    color: #f8fafc !important;
}
html.dark-mode .admin-sidebar,
body.dark-mode .admin-sidebar {
    background: #181d26 !important;
    border-right: 1px solid #27303f !important;
}
html.dark-mode .sidebar-header,
body.dark-mode .sidebar-header {
    background: #181d26 !important;
    border-bottom: 1px solid #27303f !important;
}
html.dark-mode .sidebar-search-container,
body.dark-mode .sidebar-search-container {
    background: #181d26 !important;
    border-bottom: 1px solid #27303f !important;
}
html.dark-mode .sidebar-search-input,
body.dark-mode .sidebar-search-input {
    background: #222936 !important;
    border: 1px solid #2e3848 !important;
    color: #f1f5f9 !important;
}
html.dark-mode .sidebar-footer,
body.dark-mode .sidebar-footer {
    background: #181d26 !important;
    border-top: 1px solid #27303f !important;
}
html.dark-mode .sidebar-footer .admin-user,
body.dark-mode .sidebar-footer .admin-user,
html.dark-mode .sidebar-footer .logout-btn,
body.dark-mode .sidebar-footer .logout-btn {
    background: #222936 !important;
    border: 1px solid #2e3848 !important;
    color: #e2e8f0 !important;
}
.sidebar-menu .menu-item.active {
    background: #fff1f0 !important;
    color: #b3261e !important;
    border-radius: 10px !important;
    font-weight: 700 !important;
}
.sidebar-menu .menu-item.active i {
    color: #b3261e !important;
}
.sidebar-menu .menu-item.active::before {
    display: none !important;
}
html.dark-mode .sidebar-menu .menu-item.active,
body.dark-mode .sidebar-menu .menu-item.active {
    background: #2a1818 !important;
    color: #ff6b6b !important;
    border: 1px solid #4c1d1d !important;
}
html.dark-mode .sidebar-menu .menu-item.active i,
body.dark-mode .sidebar-menu .menu-item.active i {
    color: #ff6b6b !important;
}
</style>

<!-- Admin Sidebar Navigation -->
<nav class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-header">
        <a href="index.php" class="sidebar-brand-link" title="<?php echo htmlspecialchars($sidebar_brand_name); ?> Dashboard" style="text-decoration: none; color: inherit; display: block;">
            <div class="sidebar-brand-mark">
                <?php if ($sidebar_brand_logo !== ''): ?>
                    <img src="<?php echo htmlspecialchars($sidebar_brand_logo); ?>" alt="<?php echo htmlspecialchars($sidebar_brand_name); ?> logo" class="sidebar-brand-logo">
                <?php else: ?>
                    <div class="sidebar-brand-fallback">
                        <?php echo htmlspecialchars(strtoupper(substr($sidebar_brand_name, 0, 1))); ?>
                    </div>
                <?php endif; ?>
            </div>
            <h3><?php echo htmlspecialchars($sidebar_brand_name); ?></h3>
            <p>
                <?php echo htmlspecialchars($sidebar_role_label); ?>
                <?php if ($sidebar_active_plan_name !== ''): ?>
                    &bull; <span class="badge" style="background:#b3261e;color:#fff;font-size:0.68rem;font-weight:800;padding:2px 6px;border-radius:4px;letter-spacing:0.04em;"><i class="fas fa-crown"></i> <?php echo htmlspecialchars(strtoupper($sidebar_active_plan_name)); ?></span>
                <?php elseif ($is_partner_scoped_admin): ?>
                    &bull; <span class="badge" style="background:#fff1f0;color:#b3261e;border:1px solid #fee4e2;font-size:0.68rem;font-weight:700;padding:2px 6px;border-radius:4px;"><i class="fas fa-lock"></i> NON-SUBSCRIBED</span>
                <?php endif; ?>
            </p>
        </a>
    </div>
    
    <div class="sidebar-search-container">
        <div class="sidebar-search-wrap">
            <i class="fas fa-search sidebar-search-icon"></i>
            <input type="text" id="sidebarSearchInput" class="sidebar-search-input" placeholder="Search menu..." autocomplete="off">
            <button type="button" id="sidebarSearchClear" class="sidebar-search-clear" title="Clear search" style="display: none;">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
    
    <ul class="sidebar-menu" id="sidebarMenu">
        <li class="sidebar-search-empty" id="sidebarSearchEmpty" style="display: none; padding: 22px 14px; text-align: center; color: #94a3b8; font-size: 13px;">
            <i class="fas fa-search" style="font-size: 20px; display: block; margin: 0 auto 8px; opacity: 0.5;"></i>
            No matching menu items
        </li>
        <?php if ($can_dashboard || $is_cashier_user): ?>
            <li class="menu-header"><?php echo $is_cashier_user ? 'POS Workspace' : 'Main'; ?></li>
            <li>
                <a href="<?php echo htmlspecialchars($dashboard_href); ?>" class="menu-item <?php echo $dashboard_active ? 'active' : ''; ?>">
                    <i class="<?php echo $is_cashier_user ? 'fas fa-cash-register' : 'fas fa-chart-line'; ?>"></i>
                    <span><?php echo $is_cashier_user ? 'Walk-in Orders (POS)' : ($is_super_admin_user ? 'Owner Dashboard' : 'Dashboard'); ?></span>
                </a>
            </li>
            <?php if ($can_business_account && !$is_cashier_user): ?>
            <li>
                <a href="business_account.php" class="menu-item <?php echo ($current_page === 'business_account.php') ? 'active' : ''; ?>">
                    <i class="fas fa-id-card"></i>
                    <span>Business Account</span>
                </a>
            </li>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (!$is_super_admin_user && $is_partner_scoped_admin && is_array($partner_ops_flow) && ($is_partner_owner_admin || $is_business_owner_role)): ?>
            <?php
            $pipeline_total_count = 0;
            foreach (($partner_ops_flow['modules'] ?? []) as $flow_mod) {
                $pipeline_total_count += (int)($flow_mod['count'] ?? 0);
            }
            $is_pipeline_active = false;
            ?>
            <li class="menu-header">Operations Flow</li>
            <li>
                <a href="javascript:void(0);" class="menu-item menu-item-with-submenu <?php echo $is_pipeline_active ? 'active' : ''; ?>" title="Toggle Partner Pipeline menu">
                    <i class="fas fa-project-diagram"></i>
                    <span>Partner Pipeline</span>
                    <?php if ($pipeline_total_count > 0): ?>
                        <span class="sidebar-count-badge" style="margin-left:auto; margin-right:24px; background:#b3261e; color:#fff; border-radius:10px; padding:1px 7px; font-size:11px; font-weight:600;">
                            <?php echo $pipeline_total_count; ?>
                        </span>
                    <?php endif; ?>
                    <i class="fas fa-chevron-down submenu-arrow"></i>
                </a>
                <div class="sidebar-submenu" style="<?php echo $is_pipeline_active ? 'display: block;' : 'display: none;'; ?>">
                    <?php foreach (($partner_ops_flow['modules'] ?? []) as $flow_module): ?>
                        <a href="<?php echo htmlspecialchars((string)$flow_module['url']); ?>" class="submenu-item">
                            <i class="fas fa-arrow-right"></i>
                            <?php echo htmlspecialchars((string)$flow_module['label']); ?>
                            <span style="margin-left:auto;background:#b3261e;color:#fff;border-radius:10px;padding:1px 8px;font-size:11px;font-weight:600;">
                                <?php echo (int)($flow_module['count'] ?? 0); ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                    <div style="padding:8px 16px 4px 36px;font-size:11px;color:#9aa0a6;text-transform:uppercase;letter-spacing:.4px;">Next Actions</div>
                    <?php foreach (($partner_ops_flow['steps'] ?? []) as $flow_step): ?>
                        <a href="<?php echo htmlspecialchars((string)$flow_step['url']); ?>" class="submenu-item">
                            <i class="fas fa-check-circle"></i>
                            <?php echo htmlspecialchars((string)$flow_step['label']); ?>
                        </a>
                    <?php endforeach; ?>
                    <div style="padding:6px 16px 8px 36px;font-size:10px;color:#9aa0a6;">Updated <?php echo htmlspecialchars((string)($partner_ops_flow['updated_at'] ?? date('H:i'))); ?></div>
                </div>
            </li>
        <?php endif; ?>

        <?php if ($is_partner_restricted): ?>
            <li class="menu-header">Partner Status</li>
            <li>
                <div class="menu-item active" style="cursor:default;background:#b45309;">
                    <i class="fas fa-user-lock"></i>
                    <span>Restricted Access</span>
                </div>
            </li>
        <?php endif; ?>
        
        <?php if ($show_sales_logistics): ?>
            <li class="menu-header">Sales & Logistics</li>
            <?php if ($can_orders): ?>
                <li>
                    <a href="orders.php" class="menu-item <?php echo ($current_page === 'orders.php') ? 'active' : ''; ?>">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Orders</span>
                    </a>
                </li>
                <li>
                    <a href="kiosk.php" class="menu-item <?php echo ($current_page === 'kiosk.php') ? 'active' : ''; ?>">
                        <i class="fas fa-cash-register"></i>
                        <span>Walk-in Orders</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($can_preorders): ?>
                <li>
                    <a href="preorders.php" class="menu-item <?php echo ($current_page === 'preorders.php') ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-check"></i>
                        <span>Pick-up Orders</span>
                    </a>
                </li>
                <li>
                    <a href="preorder_schedule.php" class="menu-item <?php echo ($current_page === 'preorder_schedule.php') ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-days"></i>
                        <span>Pick-up &amp; Pre-Order Schedule</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($can_cancellations): ?>
                <li>
                    <a href="cancellations.php" class="menu-item <?php echo ($current_page === 'cancellations.php') ? 'active' : ''; ?>">
                        <i class="fas fa-ban"></i>
                        <span>Cancellations & Refunds</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($can_reviews): ?>
                <li>
                    <a href="reviews.php" class="menu-item <?php echo ($current_page === 'reviews.php') ? 'active' : ''; ?>">
                        <i class="fas fa-star"></i>
                        <span>Reviews</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($can_logistics): ?>
                <li>
                    <a href="logistics.php" class="menu-item <?php echo (in_array($current_page, ['logistics.php', 'logistics_settings.php'])) ? 'active' : ''; ?>">
                        <i class="fas fa-truck"></i>
                        <span>Logistics</span>
                    </a>
                </li>

            <?php endif; ?>

            <?php if ($can_chat): ?>
                <li>
                    <a href="chat.php" class="menu-item <?php echo ($current_page === 'chat.php') ? 'active' : ''; ?>">
                        <i class="fas fa-comments"></i>
                        <span>Messages</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($can_order_policy): ?>
                <li>
                    <a href="order_policy_settings.php" class="menu-item <?php echo ($current_page === 'order_policy_settings.php') ? 'active' : ''; ?>">
                        <i class="fas fa-file-signature"></i>
                        <span>Order Policy</span>
                    </a>
                </li>
            <?php endif; ?>
            <?php if ($can_store_availability): ?>
                <li>
                    <a href="store_availability.php" class="menu-item <?php echo ($current_page === 'store_availability.php') ? 'active' : ''; ?>">
                        <i class="fas fa-clock"></i>
                        <span>Store Availability</span>
                    </a>
                </li>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php if ($show_inventory): ?>
            <li class="menu-header">Inventory & Production</li>
            <?php if ($can_products): ?>
                <li>
                    <a href="products.php" class="menu-item <?php echo ($current_page === 'products.php') ? 'active' : ''; ?>">
                        <i class="fas fa-box"></i>
                        <span>Products</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($can_inventory): ?>
                <li>
                    <a href="inventory.php" class="menu-item <?php echo ($current_page === 'inventory.php') ? 'active' : ''; ?>">
                        <i class="fas fa-warehouse"></i>
                        <span>Inventory</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($can_mrp): ?>
                <li>
                    <a href="mrp.php" class="menu-item <?php echo (in_array($current_page, ['mrp.php', 'materials.php', 'bom.php', 'purchase_order.php'])) ? 'active' : ''; ?>">
                        <i class="fas fa-dolly"></i>
                        <span>Procurement</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($can_suppliers): ?>
                <li>
                    <a href="add_supplier.php" class="menu-item <?php echo (in_array($current_page, ['add_supplier.php', 'suppliers.php'])) ? 'active' : ''; ?>">
                        <i class="fas fa-truck-loading"></i>
                        <span>Add Supplier</span>
                    </a>
                </li>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($can_vouchers): ?>
            <li class="menu-header">Promotions</li>
            <li>
                <a href="vouchers.php" class="menu-item <?php echo ($current_page === 'seller_vouchers.php' || $current_page === 'vouchers.php') ? 'active' : ''; ?>">
                    <i class="fas fa-tags"></i>
                    <span>Vouchers &amp; Discounts</span>
                </a>
            </li>
        <?php endif; ?>
        
        <?php if ($show_finance): ?>
            <li class="menu-header">Finance</li>
            <?php if ($can_finance): ?>
                <li>
                    <a href="finance.php" class="menu-item <?php echo ($current_page === 'finance.php') ? 'active' : ''; ?>">
                        <i class="fas fa-coins"></i>
                        <span>Finance</span>
                    </a>
                </li>
            <?php endif; ?>

            <li>
                <a href="store_wallet.php" class="menu-item <?php echo ($current_page === 'store_wallet.php') ? 'active' : ''; ?>">
                    <i class="fas fa-wallet"></i>
                    <span>Store Wallet &amp; Ledger</span>
                </a>
            </li>

            <?php if ($can_expenses): ?>
                <li>
                    <a href="expenses.php" class="menu-item <?php echo ($current_page === 'expenses.php') ? 'active' : ''; ?>">
                        <i class="fas fa-receipt"></i>
                        <span>Expenses</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($can_partner_billing): ?>
                <li>
                    <a href="subscription_plans.php" class="menu-item <?php echo ($current_page === 'subscription_plans.php') ? 'active' : ''; ?>">
                        <i class="fas fa-layer-group"></i>
                        <span>Subscription Plans</span>
                    </a>
                </li>
                <li>
                    <a href="partner_billing.php" class="menu-item <?php echo ($current_page === 'partner_billing.php') ? 'active' : ''; ?>">
                        <i class="fas fa-file-invoice-dollar"></i>
                        <span>Billing</span>
                    </a>
                </li>
            <?php endif; ?>
            <?php if ($can_receipt_settings): ?>
                <li>
                    <a href="receipt_settings.php" class="menu-item <?php echo ($current_page === 'receipt_settings.php') ? 'active' : ''; ?>">
                        <i class="fas fa-receipt"></i>
                        <span>Receipt Settings</span>
                    </a>
                </li>
            <?php endif; ?>
            <?php if ($can_partner_banking): ?>
                <li>
                    <a href="partner_banking.php" class="menu-item <?php echo ($current_page === 'partner_banking.php') ? 'active' : ''; ?>">
                        <i class="fas fa-university"></i>
                        <span>Banking Setup</span>
                    </a>
                </li>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php if ($show_hr): ?>
            <li class="menu-header">Human Resources</li>
            <li>
                <a href="hr.php" class="menu-item <?php echo (in_array($current_page, ['hr.php', 'employees.php', 'departments.php', 'attendance.php', 'schedules.php', 'leave_requests.php', 'leave_balance.php', 'payroll.php', 'deductions.php', 'payslip_generation.php', 'performance.php', 'recruitment.php', 'candidates.php', 'turnover.php', 'hr_reports.php', 'hr_migration_checker.php'])) ? 'active' : ''; ?>">
                    <i class="fas fa-people-arrows"></i>
                    <span>HR Management</span>
                </a>
                <div class="sidebar-submenu" id="hrSubmenu" style="<?php echo $is_hr_active ? 'display: block;' : 'display: none;'; ?>">
                    <?php if ($can_employees): ?>
                        <a href="employees.php" class="submenu-item <?php echo ($current_page === 'employees.php') ? 'active' : ''; ?>">
                            <i class="fas fa-id-badge"></i> Employees
                        </a>
                    <?php endif; ?>
                    <?php if ($can_departments): ?>
                        <a href="departments.php" class="submenu-item <?php echo ($current_page === 'departments.php') ? 'active' : ''; ?>">
                            <i class="fas fa-sitemap"></i> Departments
                        </a>
                    <?php endif; ?>
                    <?php if ($can_attendance): ?>
                        <a href="attendance.php" class="submenu-item <?php echo ($current_page === 'attendance.php') ? 'active' : ''; ?>">
                            <i class="fas fa-calendar-check"></i> Attendance
                        </a>
                    <?php endif; ?>
                    <?php if ($can_schedules): ?>
                        <a href="schedules.php" class="submenu-item <?php echo ($current_page === 'schedules.php') ? 'active' : ''; ?>">
                            <i class="fas fa-clock"></i> Schedules
                        </a>
                    <?php endif; ?>
                    <?php if ($can_leave): ?>
                        <a href="leave_requests.php" class="submenu-item <?php echo ($current_page === 'leave_requests.php') ? 'active' : ''; ?>">
                            <i class="fas fa-calendar-minus"></i> Leave Requests
                        </a>
                        <a href="leave_balance.php" class="submenu-item <?php echo ($current_page === 'leave_balance.php') ? 'active' : ''; ?>">
                            <i class="fas fa-balance-scale"></i> Leave Balance
                        </a>
                    <?php endif; ?>
                    <?php if ($can_payroll): ?>
                        <a href="payroll.php" class="submenu-item <?php echo ($current_page === 'payroll.php') ? 'active' : ''; ?>">
                            <i class="fas fa-wallet"></i> Payroll
                        </a>
                        <a href="deductions.php" class="submenu-item <?php echo ($current_page === 'deductions.php') ? 'active' : ''; ?>">
                            <i class="fas fa-file-invoice-dollar"></i> Deductions
                        </a>
                    <?php endif; ?>
                    <?php if ($can_payslips): ?>
                        <a href="payslip_generation.php" class="submenu-item <?php echo ($current_page === 'payslip_generation.php') ? 'active' : ''; ?>">
                            <i class="fas fa-file-invoice-dollar"></i> Payslips
                        </a>
                    <?php endif; ?>
                    <?php if ($can_performance): ?>
                        <a href="performance.php" class="submenu-item <?php echo ($current_page === 'performance.php') ? 'active' : ''; ?>">
                            <i class="fas fa-star"></i> Performance
                        </a>
                    <?php endif; ?>
                    <?php if ($can_recruitment): ?>
                        <a href="recruitment.php" class="submenu-item <?php echo ($current_page === 'recruitment.php') ? 'active' : ''; ?>">
                            <i class="fas fa-briefcase"></i> Recruitment
                        </a>
                    <?php endif; ?>
                    <?php if ($can_candidates): ?>
                        <a href="candidates.php" class="submenu-item <?php echo ($current_page === 'candidates.php') ? 'active' : ''; ?>">
                            <i class="fas fa-users"></i> Candidates
                        </a>
                    <?php endif; ?>
                    <?php if ($can_turnover): ?>
                        <a href="turnover.php" class="submenu-item <?php echo ($current_page === 'turnover.php') ? 'active' : ''; ?>">
                            <i class="fas fa-door-open"></i> Turnover
                        </a>
                    <?php endif; ?>
                    <?php if ($can_hr_reports): ?>
                        <a href="hr_reports.php" class="submenu-item <?php echo ($current_page === 'hr_reports.php') ? 'active' : ''; ?>">
                            <i class="fas fa-chart-bar"></i> Reports
                        </a>
                    <?php endif; ?>
                    <?php if ($can_hr_db_checker): ?>
                        <a href="hr_migration_checker.php" class="submenu-item <?php echo ($current_page === 'hr_migration_checker.php') ? 'active' : ''; ?>">
                            <i class="fas fa-database"></i> DB Checker
                        </a>
                    <?php endif; ?>
                </div>
            </li>
        <?php endif; ?>

        <?php if ($show_admin): ?>
            <li class="menu-header">Administration</li>
            <?php if ($can_users): ?>
                <li>
                    <a href="../super_admin/users.php" class="menu-item <?php echo ($current_page === 'users.php') ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                    </a>
                </li>
            <?php endif; ?>
            <?php if ($can_franchise): ?>
                <li>
                    <a href="../super_admin/franchise_applications.php" class="menu-item <?php echo ($current_page === 'franchise_applications.php') ? 'active' : ''; ?>">
                        <i class="fas fa-file-contract"></i>
                        <span>Business Apps</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($can_super_admin_modules): ?>
                <?php if ($is_super_admin_context): ?>
                    <li class="menu-header">Owner Modules</li>
                    <li>
                        <a href="../super_admin/user_business_management.php" class="menu-item <?php echo ($current_page === 'user_business_management.php') ? 'active' : ''; ?>">
                            <i class="fas fa-users-cog"></i>
                            <span>User & Business</span>
                        </a>
                    </li>
                    <li>
                        <a href="../super_admin/business_monitoring.php" class="menu-item <?php echo ($current_page === 'business_monitoring.php') ? 'active' : ''; ?>">
                            <i class="fas fa-store"></i>
                            <span>Business Monitoring</span>
                        </a>
                    </li>
                    <li>
                        <a href="../super_admin/analytics_reports.php" class="menu-item <?php echo ($current_page === 'analytics_reports.php') ? 'active' : ''; ?>">
                            <i class="fas fa-chart-line"></i>
                            <span>Analytics & Reports</span>
                        </a>
                    </li>
                    <li>
                        <a href="../super_admin/reports_complaints.php" class="menu-item <?php echo ($current_page === 'reports_complaints.php') ? 'active' : ''; ?>">
                            <i class="fas fa-triangle-exclamation"></i>
                            <span>Complaints</span>
                        </a>
                    </li>
                    <li>
                        <a href="../super_admin/security_access_control.php" class="menu-item <?php echo ($current_page === 'security_access_control.php') ? 'active' : ''; ?>">
                            <i class="fas fa-user-shield"></i>
                            <span>Security Access</span>
                        </a>
                    </li>
                    <li>
                        <a href="../super_admin/activity_logs.php" class="menu-item <?php echo ($current_page === 'activity_logs.php') ? 'active' : ''; ?>">
                            <i class="fas fa-clipboard-list"></i>
                            <span>Activity Logs</span>
                        </a>
                    </li>
                    <li>
                        <a href="../super_admin/system_monitoring.php" class="menu-item <?php echo ($current_page === 'system_monitoring.php') ? 'active' : ''; ?>">
                            <i class="fas fa-server"></i>
                            <span>System Monitoring</span>
                        </a>
                    </li>
                    <li>
                        <a href="../super_admin/notification_center.php" class="menu-item <?php echo ($current_page === 'notification_center.php') ? 'active' : ''; ?>">
                            <i class="fas fa-bell"></i>
                            <span>Notification Center</span>
                        </a>
                    </li>
                    <li>
                        <a href="../super_admin/transactions_financial.php" class="menu-item <?php echo ($current_page === 'transactions_financial.php') ? 'active' : ''; ?>">
                            <i class="fas fa-coins"></i>
                            <span>Transactions</span>
                        </a>
                    </li>
                    <li>
                        <a href="../super_admin/platform_monetization.php" class="menu-item <?php echo ($current_page === 'platform_monetization.php') ? 'active' : ''; ?>">
                            <i class="fas fa-sack-dollar"></i>
                            <span>Monetization</span>
                        </a>
                    </li>
                <?php else: ?>
                    <li>
                        <a href="../super_admin/user_business_management.php" class="menu-item menu-item-with-submenu <?php echo $is_super_admin_modules_active ? 'active' : ''; ?>">
                            <i class="fas fa-crown"></i>
                            <span>Super Admin Modules</span>
                            <i class="fas fa-chevron-down submenu-arrow"></i>
                        </a>
                        <div class="sidebar-submenu" style="<?php echo $is_super_admin_modules_active ? 'display: block;' : 'display: none;'; ?>">
                            <a href="../super_admin/user_business_management.php" class="submenu-item <?php echo ($current_page === 'user_business_management.php') ? 'active' : ''; ?>">
                                <i class="fas fa-users-cog"></i> User & Business
                            </a>
                            <a href="../super_admin/business_monitoring.php" class="submenu-item <?php echo ($current_page === 'business_monitoring.php') ? 'active' : ''; ?>">
                                <i class="fas fa-store"></i> Business Monitoring
                            </a>
                            <a href="../super_admin/analytics_reports.php" class="submenu-item <?php echo ($current_page === 'analytics_reports.php') ? 'active' : ''; ?>">
                                <i class="fas fa-chart-line"></i> Analytics & Reports
                            </a>
                            <a href="../super_admin/reports_complaints.php" class="submenu-item <?php echo ($current_page === 'reports_complaints.php') ? 'active' : ''; ?>">
                                <i class="fas fa-triangle-exclamation"></i> Complaints
                            </a>
                            <a href="../super_admin/security_access_control.php" class="submenu-item <?php echo ($current_page === 'security_access_control.php') ? 'active' : ''; ?>">
                                <i class="fas fa-user-shield"></i> Security Access
                            </a>
                            <a href="../super_admin/activity_logs.php" class="submenu-item <?php echo ($current_page === 'activity_logs.php') ? 'active' : ''; ?>">
                                <i class="fas fa-clipboard-list"></i> Activity Logs
                            </a>
                            <a href="../super_admin/system_monitoring.php" class="submenu-item <?php echo ($current_page === 'system_monitoring.php') ? 'active' : ''; ?>">
                                <i class="fas fa-server"></i> System Monitoring
                            </a>
                            <a href="../super_admin/notification_center.php" class="submenu-item <?php echo ($current_page === 'notification_center.php') ? 'active' : ''; ?>">
                                <i class="fas fa-bell"></i> Notification Center
                            </a>
                            <a href="../super_admin/transactions_financial.php" class="submenu-item <?php echo ($current_page === 'transactions_financial.php') ? 'active' : ''; ?>">
                                <i class="fas fa-coins"></i> Transactions
                            </a>
                            <a href="../super_admin/platform_monetization.php" class="submenu-item <?php echo ($current_page === 'platform_monetization.php') ? 'active' : ''; ?>">
                                <i class="fas fa-sack-dollar"></i> Monetization
                            </a>
                        </div>
                    </li>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($can_operations_modules): ?>
                <?php
                $show_ops_logs_backups = !$is_partner_scoped_admin;
                $show_ops_team_roles = $is_super_admin_user;
                $operations_pages = [
                    'operations_dashboard.php',
                    'operations_incidents.php',
                    'operations_content_moderation.php',
                    'operations_decision_support.php',
                    'operations_user_business_control.php',
                    'operations_notifications.php',
                    'operations_automation.php'
                ];
                if ($show_ops_logs_backups) {
                    $operations_pages[] = 'operations_logs_backups.php';
                }
                if ($show_ops_team_roles) {
                    $operations_pages[] = 'operations_team.php';
                }
                ?>
                <?php if ($is_super_admin_context): ?>
                    <li class="menu-header">Operations Manager</li>
                    <li>
                        <a href="../super_admin/operations_dashboard.php" class="menu-item <?php echo ($current_page === 'operations_dashboard.php') ? 'active' : ''; ?>">
                            <i class="fas fa-gauge-high"></i>
                            <span>Operations Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="../super_admin/operations_incidents.php" class="menu-item <?php echo ($current_page === 'operations_incidents.php') ? 'active' : ''; ?>">
                            <i class="fas fa-triangle-exclamation"></i>
                            <span>Incidents & Alerts</span>
                        </a>
                    </li>
                    <li>
                        <a href="../super_admin/operations_content_moderation.php" class="menu-item <?php echo ($current_page === 'operations_content_moderation.php') ? 'active' : ''; ?>">
                            <i class="fas fa-shield-check"></i>
                            <span>Content Moderation</span>
                        </a>
                    </li>
                    <li>
                        <a href="../super_admin/operations_decision_support.php" class="menu-item <?php echo ($current_page === 'operations_decision_support.php') ? 'active' : ''; ?>">
                            <i class="fas fa-chart-pie"></i>
                            <span>Decision Support</span>
                        </a>
                    </li>
                    <li>
                        <a href="../super_admin/operations_user_business_control.php" class="menu-item <?php echo ($current_page === 'operations_user_business_control.php') ? 'active' : ''; ?>">
                            <i class="fas fa-users-gear"></i>
                            <span>Users & Businesses</span>
                        </a>
                    </li>
                    <li>
                        <a href="../super_admin/operations_notifications.php" class="menu-item <?php echo ($current_page === 'operations_notifications.php') ? 'active' : ''; ?>">
                            <i class="fas fa-bullhorn"></i>
                            <span>Notifications</span>
                        </a>
                    </li>
                    <li>
                        <a href="../super_admin/operations_automation.php" class="menu-item <?php echo ($current_page === 'operations_automation.php') ? 'active' : ''; ?>">
                            <i class="fas fa-robot"></i>
                            <span>Automation</span>
                        </a>
                    </li>
                    <?php if ($show_ops_logs_backups): ?>
                        <li>
                            <a href="../super_admin/operations_logs_backups.php" class="menu-item <?php echo ($current_page === 'operations_logs_backups.php') ? 'active' : ''; ?>">
                                <i class="fas fa-database"></i>
                                <span>Logs & Backups</span>
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if ($show_ops_team_roles): ?>
                        <li>
                            <a href="../super_admin/operations_team.php" class="menu-item <?php echo ($current_page === 'operations_team.php') ? 'active' : ''; ?>">
                                <i class="fas fa-user-shield"></i>
                                <span>Team & Roles</span>
                            </a>
                        </li>
                    <?php endif; ?>
                <?php else: ?>
                    <li>
                        <a href="../super_admin/operations_dashboard.php" class="menu-item menu-item-with-submenu <?php echo in_array($current_page, $operations_pages, true) ? 'active' : ''; ?>">
                            <i class="fas fa-sitemap"></i>
                            <span>Operations Manager</span>
                            <i class="fas fa-chevron-down submenu-arrow"></i>
                        </a>
                        <div class="sidebar-submenu" style="<?php echo in_array($current_page, $operations_pages, true) ? 'display: block;' : 'display: none;'; ?>">
                            <a href="../super_admin/operations_dashboard.php" class="submenu-item <?php echo ($current_page === 'operations_dashboard.php') ? 'active' : ''; ?>">
                                <i class="fas fa-gauge-high"></i> Operations Dashboard
                            </a>
                            <a href="../super_admin/operations_incidents.php" class="submenu-item <?php echo ($current_page === 'operations_incidents.php') ? 'active' : ''; ?>">
                                <i class="fas fa-triangle-exclamation"></i> Incidents & Alerts
                            </a>
                            <a href="../super_admin/operations_content_moderation.php" class="submenu-item <?php echo ($current_page === 'operations_content_moderation.php') ? 'active' : ''; ?>">
                                <i class="fas fa-shield-check"></i> Content Moderation
                            </a>
                            <a href="../super_admin/operations_decision_support.php" class="submenu-item <?php echo ($current_page === 'operations_decision_support.php') ? 'active' : ''; ?>">
                                <i class="fas fa-chart-pie"></i> Decision Support
                            </a>
                            <a href="../super_admin/operations_user_business_control.php" class="submenu-item <?php echo ($current_page === 'operations_user_business_control.php') ? 'active' : ''; ?>">
                                <i class="fas fa-users-gear"></i> Users & Businesses
                            </a>
                            <a href="../super_admin/operations_notifications.php" class="submenu-item <?php echo ($current_page === 'operations_notifications.php') ? 'active' : ''; ?>">
                                <i class="fas fa-bullhorn"></i> Notifications
                            </a>
                            <a href="../super_admin/operations_automation.php" class="submenu-item <?php echo ($current_page === 'operations_automation.php') ? 'active' : ''; ?>">
                                <i class="fas fa-robot"></i> Automation
                            </a>
                            <?php if ($show_ops_logs_backups): ?>
                                <a href="../super_admin/operations_logs_backups.php" class="submenu-item <?php echo ($current_page === 'operations_logs_backups.php') ? 'active' : ''; ?>">
                                    <i class="fas fa-database"></i> Logs & Backups
                                </a>
                            <?php endif; ?>
                            <?php if ($show_ops_team_roles): ?>
                                <a href="../super_admin/operations_team.php" class="submenu-item <?php echo ($current_page === 'operations_team.php') ? 'active' : ''; ?>">
                                    <i class="fas fa-user-shield"></i> Team & Roles
                                </a>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php if ($can_forecasting): ?>
                <?php if ($is_super_admin_context): ?>
                    <li class="menu-header">Forecasting & DSS</li>
                    <li>
                        <a href="../admin/forecasting_dashboard.php" class="menu-item <?php echo ($current_page === 'forecasting_dashboard.php') ? 'active' : ''; ?>">
                            <i class="fas fa-chart-line"></i>
                            <span>Forecasting Dashboard</span>
                        </a>
                    </li>
                    <?php if ($can_dss_reports): ?>
                        <li>
                            <a href="../admin/dss_reports.php" class="menu-item <?php echo ($current_page === 'dss_reports.php') ? 'active' : ''; ?>">
                                <i class="fas fa-file-invoice"></i>
                                <span>DSS Reports</span>
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if ($can_statistics): ?>
                        <li>
                            <a href="../admin/statistics.php" class="menu-item <?php echo ($current_page === 'statistics.php') ? 'active' : ''; ?>">
                                <i class="fas fa-chart-bar"></i>
                                <span>Statistics</span>
                            </a>
                        </li>
                    <?php endif; ?>
                    <li>
                        <a href="../admin/events.php" class="menu-item <?php echo ($current_page === 'events.php') ? 'active' : ''; ?>">
                            <i class="fas fa-calendar-alt"></i>
                            <span>Business Events</span>
                        </a>
                    </li>
                <?php else: ?>
                    <li>
                        <a href="forecasting_dashboard.php" class="menu-item menu-item-with-submenu <?php echo $is_forecasting_active ? 'active' : ''; ?>">
                            <i class="fas fa-brain"></i>
                            <span>Forecasting & DSS</span>
                            <i class="fas fa-chevron-down submenu-arrow"></i>
                        </a>
                        <div class="sidebar-submenu" style="<?php echo $is_forecasting_active ? 'display: block;' : 'display: none;'; ?>">
                            <a href="forecasting_dashboard.php" class="submenu-item <?php echo ($current_page === 'forecasting_dashboard.php') ? 'active' : ''; ?>">
                                <i class="fas fa-chart-line"></i> Dashboard
                            </a>
                            <?php if ($can_dss_reports): ?>
                                <a href="dss_reports.php" class="submenu-item <?php echo ($current_page === 'dss_reports.php') ? 'active' : ''; ?>">
                                    <i class="fas fa-file-invoice"></i> DSS Reports
                                </a>
                            <?php endif; ?>
                            <?php if ($can_statistics): ?>
                                <a href="statistics.php" class="submenu-item <?php echo ($current_page === 'statistics.php') ? 'active' : ''; ?>">
                                    <i class="fas fa-chart-bar"></i> Statistics
                                </a>
                            <?php endif; ?>
                            <a href="events.php" class="submenu-item <?php echo ($current_page === 'events.php') ? 'active' : ''; ?>">
                                <i class="fas fa-calendar-alt"></i> Business Events
                            </a>
                        </div>
                    </li>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php if ($can_rbac): ?>
                <?php $rbac_href = $is_super_admin_context ? '../admin/rbac_management.php' : 'rbac_management.php'; ?>
                <li>
                    <a href="<?php echo htmlspecialchars($rbac_href); ?>" class="menu-item <?php echo ($current_page === 'rbac_management.php') ? 'active' : ''; ?>">
                        <i class="fas fa-lock"></i>
                        <span>RBAC Management</span>
                    </a>
                </li>
            <?php endif; ?>
        <?php endif; ?>
    </ul>
    
    <div class="sidebar-footer">
        <?php if ($is_employee_user): ?>
            <a href="../employee/dashboard.php" class="logout-btn" style="margin-bottom: 8px; background-color: #475467;">
                <i class="fas fa-user-clock"></i>
                <span>Employee Dashboard</span>
            </a>
        <?php endif; ?>
        <?php $sidebar_logout_href = !empty($is_super_admin_context) ? '../admin/logout.php' : 'logout.php'; ?>
        <a href="<?php echo $sidebar_logout_href; ?>" class="logout-btn" id="logoutBtn">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</nav>

<style>
    /* Submenu arrow for sidebar */
    .menu-item-with-submenu {
        position: relative;
    }
    .submenu-arrow {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 0.8rem;
        transition: transform 0.3s;
    }
    .menu-item-with-submenu.active .submenu-arrow {
        transform: translateY(-50%) rotate(180deg);
    }

    /* Force topbar right controls in one horizontal line */
    .admin-topbar .topbar-content {
        display: flex;
        align-items: center;
        flex-wrap: nowrap;
    }

    .admin-topbar .topbar-right {
        margin-left: auto;
        display: flex !important;
        align-items: center !important;
        flex-wrap: nowrap !important;
        gap: 10px;
        white-space: nowrap;
    }

    .admin-topbar .topbar-right .date-display {
        display: none;
    }

    .admin-topbar .topbar-right .admin-profile {
        display: flex !important;
        align-items: center;
        flex: 0 0 auto;
    }

    .admin-topbar .topbar-right .theme-toggler {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: 1px solid #dbe2ea;
        background: #f1f5f9;
        color: #475569;
        margin: 0 !important;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
        transition: all 0.2s ease;
    }

    .admin-topbar .topbar-right .theme-toggler:hover {
        color: #b3261e;
        background: #fff1f2;
        border-color: #fecaca;
        transform: translateY(-1px);
    }

    @media (max-width: 576px) {
        .admin-topbar {
            padding: 8px 10px;
        }
        .admin-topbar .topbar-content {
            gap: 8px;
        }
        .admin-topbar .topbar-content h1 {
            font-size: 0.95rem;
            min-width: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .admin-topbar .topbar-right {
            gap: 6px;
            margin-left: auto;
        }
        .admin-topbar .topbar-right .theme-toggler,
        .admin-topbar .topbar-right .notification-btn,
        .admin-topbar .sidebar-toggler {
            width: 32px;
            min-width: 32px;
            height: 32px;
            font-size: 13px;
        }
        .admin-header-actions {
            gap: 6px;
        }
        .admin-topbar .topbar-right .admin-profile span {
            display: none;
        }
        .admin-topbar .topbar-right .admin-profile-avatar {
            width: 30px !important;
            height: 30px !important;
            font-size: 11px !important;
        }
    }

    @media (max-width: 360px) {
        .admin-topbar {
            padding: 6px 8px;
        }
        .admin-topbar .topbar-content {
            gap: 6px;
        }
        .admin-topbar .topbar-content h1 {
            font-size: 0.9rem;
        }
        .admin-topbar .topbar-right {
            gap: 4px;
        }
        .admin-topbar .topbar-right .theme-toggler {
            display: none !important;
        }
    }

    /* Admin Notification Styles */
    .admin-header-actions {
        display: flex;
        align-items: center;
        flex-wrap: nowrap;
        gap: 8px;
        margin-right: 0;
        flex-shrink: 0;
    }

    .admin-notification-wrapper, .admin-chat-wrapper {
        position: relative;
    }
    
    .notification-btn {
        width: 40px;
        min-width: 40px;
        height: 40px;
        border-radius: 999px;
        background: #f1f5f9;
        border: 1px solid #dbe2ea;
        font-size: 1rem;
        color: #475569;
        cursor: pointer;
        position: relative;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
        flex-shrink: 0;
    }

    .topbar-action-btn {
        width: auto;
        padding: 0 10px;
        gap: 8px;
        font-size: 0.84rem;
        font-weight: 700;
        letter-spacing: 0.01em;
    }

    .topbar-action-btn i {
        font-size: 0.95rem;
    }

    .admin-action-label {
        line-height: 1;
        white-space: nowrap;
    }
    
    .notification-btn:hover {
        color: #b3261e;
        background: #fff1f2;
        border-color: #fecaca;
        transform: translateY(-1px);
    }
    
    .notification-badge {
        position: absolute;
        top: -2px;
        right: -2px;
        background-color: #b3261e;
        color: white;
        font-size: 0.7rem;
        font-weight: bold;
        padding: 2px 5px;
        border-radius: 10px;
        min-width: 18px;
        text-align: center;
        display: none;
    }
    
    .notification-dropdown {
        position: absolute;
        top: calc(100% + 8px);
        right: 0;
        width: 380px;
        max-width: min(380px, calc(100vw - 20px));
        max-height: 480px;
        background: rgba(255, 255, 255, 0.84) !important;
        backdrop-filter: blur(20px) saturate(180%) !important;
        -webkit-backdrop-filter: blur(20px) saturate(180%) !important;
        border: 1px solid rgba(255, 255, 255, 0.75) !important;
        border-radius: 16px !important;
        box-shadow: 0 16px 40px -8px rgba(16, 24, 40, 0.16), 0 4px 12px rgba(16, 24, 40, 0.05) !important;
        z-index: 1050;
        display: none;
        flex-direction: column;
        overflow: hidden;
        margin-top: 0;
    }
    
    .notification-dropdown.show {
        display: flex;
        animation: slideDown 0.2s ease;
    }
    
    .notification-header {
        padding: 12px 16px;
        border-bottom: 1px solid rgba(234, 236, 240, 0.85);
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-weight: 700;
        font-size: 0.88rem;
        color: #101828;
        background: rgba(248, 249, 250, 0.75) !important;
        backdrop-filter: blur(12px) !important;
        -webkit-backdrop-filter: blur(12px) !important;
    }

    .notification-header span {
        font-weight: 800;
        letter-spacing: -0.01em;
    }
    
    .mark-read-btn {
        font-size: 0.78rem;
        color: #b3261e;
        text-decoration: none;
        cursor: pointer;
        font-weight: 600;
        background: transparent;
        border: none;
        padding: 0;
    }

    .mark-read-btn:hover {
        text-decoration: underline;
    }
    
    .notification-list {
        flex: 1 1 auto;
        min-height: 0;
        max-height: 410px;
        overflow-y: auto;
        overflow-x: hidden;
        overscroll-behavior: contain;
    }

    #adminNotifDropdown {
        display: none;
        flex-direction: column;
    }

    #adminNotifDropdown.show {
        display: flex;
    }

    .admin-franchise-status { font-size: .76rem; font-weight: 900; letter-spacing: .04em; }
    .admin-franchise-status.approved { color: #027a48; }
    .admin-franchise-status.rejected { color: #b42318; }
    .admin-franchise-status.incomplete { color: #b54708; }
    .admin-franchise-reason { font-size: .78rem; line-height: 1.35; color: #475467; margin-top: 4px; word-break: break-word; overflow-wrap: anywhere; white-space: normal; }
    
    .notification-item {
        padding: 10px 14px;
        border-bottom: 1px solid rgba(242, 244, 247, 0.75);
        display: flex;
        gap: 10px;
        align-items: flex-start;
        transition: background 0.15s ease;
        cursor: pointer;
        word-break: break-word;
        overflow-wrap: anywhere;
    }
    
    .notification-item:hover {
        background: rgba(255, 255, 255, 0.95);
    }
    
    .notification-item.unread {
        background: rgba(254, 243, 242, 0.65);
    }

    /* Chat Messages Dropdown Styling */
    .chat-item {
        padding: 10px 14px;
        border-bottom: 1px solid rgba(242, 244, 247, 0.75);
        display: flex;
        align-items: center;
        gap: 10px;
        transition: background 0.15s ease;
        cursor: pointer;
        overflow: hidden;
    }

    .chat-item:hover {
        background: rgba(255, 255, 255, 0.95);
    }

    .chat-item.unread {
        background: rgba(239, 248, 255, 0.65);
    }

    .chat-avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        flex-shrink: 0;
        overflow: hidden;
        background: #e0f2fe;
        color: #0284c7;
        font-weight: 700;
        font-size: 0.82rem;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(2, 132, 199, 0.2);
    }

    .chat-avatar-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .chat-avatar-fallback {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .chat-details {
        flex: 1;
        min-width: 0;
        overflow: hidden;
    }

    .chat-name {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2px;
        font-size: 0.84rem;
        font-weight: 700;
        color: #101828;
    }

    .chat-name span:first-child {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        padding-right: 8px;
    }

    .chat-time {
        font-size: 0.7rem;
        color: #98a2b3;
        font-weight: 500;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .chat-message-preview {
        font-size: 0.78rem;
        color: #475467;
        line-height: 1.35;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .notif-icon {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        background: #e3f2fd;
        color: #1976d2;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    
    .notif-content {
        flex: 1;
    }
    
    .notif-title {
        font-size: 0.9rem;
        font-weight: 600;
        margin-bottom: 2px;
        color: #333;
    }
    
    .notif-message {
        font-size: 0.85rem;
        color: #666;
        margin-bottom: 4px;
        line-height: 1.3;
    }
    
    .notif-time {
        font-size: 0.75rem;
        color: #999;
    }
    
    .notification-empty {
        padding: 20px;
        text-align: center;
        color: #999;
        font-size: 0.9rem;
    }

    /* Dark Mode Support */
    body.dark-mode .notification-btn {
        color: #e2e8f0;
        background: #2f3543;
        border-color: var(--border-color-dark);
    }
    body.dark-mode .notification-dropdown {
        background: rgba(20, 26, 38, 0.86) !important;
        backdrop-filter: blur(20px) saturate(180%) !important;
        -webkit-backdrop-filter: blur(20px) saturate(180%) !important;
        border: 1px solid rgba(255, 255, 255, 0.12) !important;
        box-shadow: 0 16px 40px -8px rgba(0, 0, 0, 0.5) !important;
    }
    body.dark-mode .notification-header {
        background: rgba(29, 36, 50, 0.72) !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
        color: #f1f5f9 !important;
    }
    body.dark-mode .notification-item {
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    }
    body.dark-mode .notification-item:hover {
        background: rgba(255, 255, 255, 0.05);
    }
    body.dark-mode .notification-item.unread {
        background: rgba(179, 38, 30, 0.18);
    }
    body.dark-mode .notif-title { color: #f1f5f9; }
    body.dark-mode .notif-message,
    body.dark-mode .admin-franchise-reason { color: #94a3b8; }
    body.dark-mode .notification-empty { color: #94a3b8; }
    body.dark-mode .chat-item {
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    }
    body.dark-mode .chat-item:hover {
        background: rgba(255, 255, 255, 0.05);
    }
    body.dark-mode .chat-item.unread {
        background: rgba(2, 132, 199, 0.18);
    }
    body.dark-mode .chat-name span:first-child {
        color: #f1f5f9;
    }
    body.dark-mode .chat-time {
        color: #64748b;
    }
    body.dark-mode .chat-message-preview {
        color: #94a3b8;
    }

    @keyframes bell-shake {
        0% { transform: rotate(0); }
        15% { transform: rotate(5deg); }
        30% { transform: rotate(-5deg); }
        45% { transform: rotate(4deg); }
        60% { transform: rotate(-4deg); }
        75% { transform: rotate(2deg); }
        85% { transform: rotate(-2deg); }
        100% { transform: rotate(0); }
    }
    
    .notification-btn.shaking i {
        animation: bell-shake 2s infinite;
        color: #b3261e;
    }

    .notification-btn.is-active {
        color: #b3261e;
        background: #fff1f2;
        border-color: #fecaca;
    }

    @media (max-width: 1200px) {
        .topbar-action-btn {
            padding: 0;
            width: 40px;
        }

        .admin-action-label {
            display: none;
        }
    }

    .admin-profile {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: flex-end !important;
        padding: 3px 6px 3px 12px !important;
        width: auto !important;
        min-width: unset !important;
        height: auto !important;
        background: transparent;
        border-radius: 24px;
        border: 1px solid transparent;
        box-shadow: none;
        position: relative;
        cursor: pointer;
        transition: all 0.2s ease;
        flex-shrink: 0;
    }

    .admin-profile:hover {
        background: rgba(0, 0, 0, 0.04);
        border-color: #eaecf0;
    }

    body.dark-mode .admin-profile:hover {
        background: rgba(255, 255, 255, 0.06);
        border-color: #27303f;
    }

    .admin-profile-meta-wrap {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        margin-right: 10px;
        line-height: 1.25;
        max-width: 220px;
        overflow: hidden;
        flex-shrink: 0;
    }

    .admin-profile-meta-name {
        font-size: 13px;
        font-weight: 700;
        color: #101828;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
        display: block;
    }

    body.dark-mode .admin-profile-meta-name {
        color: #f8fafc;
    }

    .admin-profile-meta-role {
        font-size: 10.5px;
        font-weight: 600;
        background: #eff8ff;
        color: #175cd3;
        border: 1px solid #b2ddff;
        border-radius: 10px;
        padding: 1px 7px;
        margin-top: 2px;
        display: inline-flex;
        align-items: center;
        gap: 3px;
        white-space: nowrap;
    }

    body.dark-mode .admin-profile-meta-role {
        background: #172554;
        color: #93c5fd;
        border-color: #1e3a8a;
    }

    .admin-profile > span:not(.admin-profile-avatar):not(.admin-profile-meta-wrap *),
    .admin-profile-caret,
    .admin-profile > i:not(.admin-profile-dropdown i) {
        display: none !important;
    }

    .admin-profile-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #b3261e, #d93829);
        color: #ffffff;
        font-size: 15px;
        font-weight: 800;
        border: 2px solid #ffffff;
        box-shadow: 0 2px 8px rgba(179, 38, 30, 0.25);
        user-select: none;
        object-fit: cover;
    }

    .admin-profile-fallback {
        background: linear-gradient(135deg, #b3261e, #d93829);
        color: #ffffff;
        font-size: 15px;
        font-weight: 800;
    }

    .admin-profile-dropdown-head {
        gap: 4px;
    }

    .admin-profile-dropdown-head small {
        font-size: 12px;
        color: var(--text-light);
        line-height: 1.4;
    }

    .admin-profile-meta-item {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
    }

    .admin-profile-meta-item b {
        text-align: right;
    }

    .admin-profile-links {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .admin-profile-link {
        justify-content: center;
        min-height: 42px;
    }

    .admin-profile-link i {
        color: currentColor;
        font-size: 14px;
    }

    body.dark-mode .admin-profile-dropdown-head small {
        color: #cbd5e1;
    }

    /* ==========================================================================
       UNIVERSAL ADMIN DARK MODE ENGINE (All 25+ Modules & Topbars)
       ========================================================================== */
    body.dark-mode,
    html.dark-mode {
        background-color: #0f172a !important;
        color: #f1f5f9 !important;
    }

    body.dark-mode .admin-container,
    body.dark-mode .admin-content,
    body.dark-mode .admin-polish,
    body.dark-mode .biz-shell,
    body.dark-mode .main-content {
        background-color: #0f172a !important;
        color: #f1f5f9 !important;
    }

    /* Topbar & Header in Dark Mode (Resolves white topbar background) */
    body.dark-mode .admin-topbar,
    body.dark-mode header.admin-topbar,
    body.dark-mode .topbar-content {
        background: #1e293b !important;
        background-color: #1e293b !important;
        border-bottom: 1px solid #334155 !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35) !important;
    }

    body.dark-mode .admin-topbar h1,
    body.dark-mode .topbar-content h1,
    body.dark-mode .admin-topbar h2,
    body.dark-mode .topbar-content h2,
    body.dark-mode .admin-topbar span:not(.admin-profile-avatar):not(.badge),
    body.dark-mode .admin-topbar strong {
        color: #f8fafc !important;
        -webkit-text-fill-color: initial !important;
    }

    body.dark-mode .admin-topbar .sidebar-toggler,
    body.dark-mode .admin-topbar .topbar-content .sidebar-toggler,
    body.dark-mode .admin-topbar .theme-toggler,
    body.dark-mode .admin-topbar .topbar-right .theme-toggler {
        background: #334155 !important;
        border-color: #475569 !important;
        color: #facc15 !important;
    }

    body.dark-mode .admin-topbar .sidebar-toggler:hover,
    body.dark-mode .admin-topbar .theme-toggler:hover {
        background: #475569 !important;
        color: #fef08a !important;
    }

    body.dark-mode .admin-topbar .admin-header-actions button,
    body.dark-mode .admin-topbar .admin-header-actions a,
    body.dark-mode .admin-topbar .topbar-right button:not(.theme-toggler):not(.admin-profile),
    body.dark-mode .admin-topbar .topbar-right a {
        background: #334155 !important;
        border-color: #475569 !important;
        color: #f8fafc !important;
    }

    /* Cards, Panels, Widgets & Containers Across All Modules */
    body.dark-mode .card,
    body.dark-mode .stat-card,
    body.dark-mode .biz-card,
    body.dark-mode .module-card,
    body.dark-mode .content-card,
    body.dark-mode .table-container,
    body.dark-mode .filter-card,
    body.dark-mode .order-card,
    body.dark-mode .preorder-card,
    body.dark-mode .kiosk-card,
    body.dark-mode .mrp-card,
    body.dark-mode .inventory-card,
    body.dark-mode .schedule-card,
    body.dark-mode .modal-content,
    body.dark-mode .box,
    body.dark-mode .panel,
    body.dark-mode .widget-card,
    body.dark-mode .info-card {
        background: #1e293b !important;
        background-color: #1e293b !important;
        border-color: #334155 !important;
        color: #f1f5f9 !important;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25) !important;
    }

    body.dark-mode .card-header,
    body.dark-mode .modal-header,
    body.dark-mode .modal-footer,
    body.dark-mode .card-footer,
    body.dark-mode .table-header {
        background: #1e293b !important;
        border-color: #334155 !important;
        color: #f8fafc !important;
    }

    /* Headings and Typography */
    body.dark-mode h1,
    body.dark-mode h2,
    body.dark-mode h3,
    body.dark-mode h4,
    body.dark-mode h5,
    body.dark-mode h6,
    body.dark-mode .card-title,
    body.dark-mode .modal-title,
    body.dark-mode .section-title,
    body.dark-mode strong,
    body.dark-mode b {
        color: #f8fafc !important;
    }

    body.dark-mode p,
    body.dark-mode span:not(.badge):not(.status-badge):not(.admin-profile-avatar):not(.user-avatar-initial),
    body.dark-mode li,
    body.dark-mode td {
        color: #cbd5e1;
    }

    body.dark-mode .text-muted,
    body.dark-mode .text-secondary,
    body.dark-mode small,
    body.dark-mode .subtitle {
        color: #94a3b8 !important;
    }

    /* Form Inputs, Selects, and Textareas */
    body.dark-mode input[type="text"],
    body.dark-mode input[type="email"],
    body.dark-mode input[type="password"],
    body.dark-mode input[type="number"],
    body.dark-mode input[type="date"],
    body.dark-mode input[type="time"],
    body.dark-mode input[type="search"],
    body.dark-mode input[type="tel"],
    body.dark-mode input[type="file"],
    body.dark-mode textarea,
    body.dark-mode select,
    body.dark-mode .form-control,
    body.dark-mode .form-select {
        background: #0f172a !important;
        background-color: #0f172a !important;
        border-color: #334155 !important;
        color: #f8fafc !important;
    }

    body.dark-mode input:focus,
    body.dark-mode textarea:focus,
    body.dark-mode select:focus,
    body.dark-mode .form-control:focus,
    body.dark-mode .form-select:focus {
        background: #020617 !important;
        border-color: #b3261e !important;
        box-shadow: 0 0 0 3px rgba(179, 38, 30, 0.3) !important;
        color: #ffffff !important;
    }

    body.dark-mode input::placeholder,
    body.dark-mode textarea::placeholder {
        color: #64748b !important;
    }

    body.dark-mode label,
    body.dark-mode .form-label,
    body.dark-mode .form-check-label {
        color: #e2e8f0 !important;
    }

    body.dark-mode .input-group-text {
        background: #334155 !important;
        border-color: #475569 !important;
        color: #cbd5e1 !important;
    }

    /* Tables across All Modules */
    body.dark-mode table,
    body.dark-mode .table,
    body.dark-mode .admin-table,
    body.dark-mode .data-table {
        color: #e2e8f0 !important;
        border-color: #334155 !important;
    }

    body.dark-mode table th,
    body.dark-mode .table th,
    body.dark-mode .admin-table th,
    body.dark-mode .data-table th {
        background: #0f172a !important;
        background-color: #0f172a !important;
        color: #f8fafc !important;
        border-color: #334155 !important;
    }

    body.dark-mode table td,
    body.dark-mode .table td,
    body.dark-mode .admin-table td,
    body.dark-mode .data-table td {
        background: #1e293b !important;
        background-color: #1e293b !important;
        color: #e2e8f0 !important;
        border-color: #334155 !important;
    }

    body.dark-mode table tbody tr:hover td,
    body.dark-mode .table tbody tr:hover td,
    body.dark-mode .admin-table tbody tr:hover td {
        background: #283449 !important;
    }

    /* Dropdowns, Menus & Tooltips */
    body.dark-mode .dropdown-menu {
        background: #1e293b !important;
        border-color: #334155 !important;
        box-shadow: 0 14px 28px rgba(0, 0, 0, 0.45) !important;
    }

    body.dark-mode .dropdown-item {
        color: #cbd5e1 !important;
    }

    body.dark-mode .dropdown-item:hover,
    body.dark-mode .dropdown-item:focus {
        background: #2d3748 !important;
        color: #ffffff !important;
    }

    body.dark-mode .dropdown-divider {
        border-color: #334155 !important;
    }

    /* Pagination */
    body.dark-mode .pagination .page-link,
    body.dark-mode .page-item .page-link {
        background: #1e293b !important;
        border-color: #334155 !important;
        color: #cbd5e1 !important;
    }

    body.dark-mode .pagination .page-item.active .page-link {
        background: #b3261e !important;
        border-color: #b3261e !important;
        color: #ffffff !important;
    }

    /* Nav Tabs & Pills */
    body.dark-mode .nav-tabs {
        border-color: #334155 !important;
    }

    body.dark-mode .nav-tabs .nav-link {
        color: #94a3b8 !important;
        border-color: transparent !important;
    }

    body.dark-mode .nav-tabs .nav-link:hover {
        border-color: #334155 #334155 transparent !important;
        color: #f8fafc !important;
    }

    body.dark-mode .nav-tabs .nav-link.active {
        background: #1e293b !important;
        border-color: #334155 #334155 #1e293b !important;
        color: #f8fafc !important;
    }

    /* Module Specific Overrides */
    body.dark-mode .biz-logo-preview {
        background: #0f172a !important;
        border-color: #334155 !important;
    }

    body.dark-mode .biz-summary-list li {
        background: #0f172a !important;
        border-color: #334155 !important;
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Global SweetAlert2 Default Configuration
    if (typeof Swal !== 'undefined' && !Swal.__defaultThemed) {
        Swal.__defaultThemed = true;
        const _origSwalFire = Swal.fire.bind(Swal);
        Swal.fire = function(...args) {
            let opts = {};
            if (args.length === 1 && typeof args[0] === 'object' && args[0] !== null) {
                opts = Object.assign({}, args[0]);
            } else if (typeof args[0] === 'string') {
                opts = {
                    title: args[0],
                    html: args[1] || '',
                    icon: args[2] || undefined
                };
            }

            if (!opts.confirmButtonColor) {
                opts.confirmButtonColor = 'var(--danger, #ef4444)';
            }
            if (!opts.cancelButtonColor) {
                opts.cancelButtonColor = 'var(--secondary, #64748b)';
            }

            return _origSwalFire(opts);
        };
    }

    document.addEventListener('DOMContentLoaded', function() {
        const topbarProfile = {
            name: <?php echo json_encode($sidebar_logged_in_name); ?>,
            avatar: <?php echo json_encode($topbar_profile_avatar); ?>,
            initials: <?php echo json_encode(strtoupper(substr($sidebar_logged_in_name !== '' ? $sidebar_logged_in_name : 'Admin', 0, 1))); ?>
        };
        const topbarProfileMenu = {
            accountType: <?php echo json_encode($topbar_account_type_label); ?>,
            role: <?php echo json_encode($sidebar_role_label); ?>,
            currentShop: <?php echo json_encode($topbar_current_shop_label); ?>,
            myAccountLink: <?php echo json_encode($topbar_my_account_link); ?>,
            billingLink: <?php echo json_encode($topbar_billing_link); ?>,
            canShopTour: <?php echo json_encode(($is_partner_scoped_admin || $is_partner_owner_admin || $is_business_owner_role) && empty($is_cashier_user)); ?>
        };

        function escapeInlineHtml(value) {
            if (value === null || value === undefined) return '';
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        // Sidebar submenu behavior:
        // - Single click on row toggles submenu
        // - Double click on row navigates to its default module page
        const submenuParents = document.querySelectorAll('a.menu-item-with-submenu');
        const submenuToggleDelayMs = 220;
        const closeAllSubmenus = () => {
            submenuParents.forEach((menuLink) => {
                const linkedSubmenu = menuLink.nextElementSibling;
                if (linkedSubmenu && linkedSubmenu.classList.contains('sidebar-submenu')) {
                    linkedSubmenu.style.display = 'none';
                }
                menuLink.classList.remove('active');
            });
        };

        submenuParents.forEach((item) => {
            const submenu = item.nextElementSibling;
            if (!submenu || !submenu.classList.contains('sidebar-submenu')) {
                return;
            }
            let clickTimer = null;

            item.addEventListener('click', function(e) {
                e.preventDefault();
                if (clickTimer) {
                    clearTimeout(clickTimer);
                    clickTimer = null;
                }

                clickTimer = setTimeout(() => {
                    const isVisible = submenu.style.display === 'block' || window.getComputedStyle(submenu).display === 'block';
                    if (isVisible) {
                        submenu.style.display = 'none';
                        item.classList.remove('active');
                    } else {
                        closeAllSubmenus();
                        submenu.style.display = 'block';
                        item.classList.add('active');
                    }
                    clickTimer = null;
                }, submenuToggleDelayMs);
            });

            item.addEventListener('dblclick', function(e) {
                e.preventDefault();
                if (clickTimer) {
                    clearTimeout(clickTimer);
                    clickTimer = null;
                }

                const href = item.getAttribute('href') || '';
                if (href && href !== '#') {
                    window.location.href = href;
                }
            });
        });


        // Inject Notification Bell
        const topbarContent = document.querySelector('.topbar-content');
        let topbarRight = topbarContent ? topbarContent.querySelector('.topbar-right') : null;
        const themeToggler = document.getElementById('themeToggler');

        // Ensure there is a right-side container so actions stay grouped beside the profile.
        if (!topbarRight && topbarContent) {
            const existingProfile = topbarContent.querySelector('.admin-profile');
            const existingDate = topbarContent.querySelector('.date-display');
            if (existingProfile || existingDate || themeToggler) {
                topbarRight = document.createElement('div');
                topbarRight.className = 'topbar-right';

                if (existingDate && existingDate.parentNode === topbarContent) {
                    topbarRight.appendChild(existingDate);
                }
                if (existingProfile && existingProfile.parentNode === topbarContent) {
                    topbarRight.appendChild(existingProfile);
                }

                topbarContent.appendChild(topbarRight);
            }
        }
        
        if (topbarRight || themeToggler) {
            // Normalize topbar children: move any direct profile/date into the right-side group.
            if (topbarContent && topbarRight) {
                Array.from(topbarContent.children).forEach(child => {
                    if (child.classList && (child.classList.contains('admin-profile') || child.classList.contains('date-display'))) {
                        topbarRight.appendChild(child);
                    }
                });
            }

            const isSuperAdminPage = Boolean(
                (topbarRight && (
                    topbarRight.querySelector('.sa-alert-wrap, .sa-notification-wrap, .owner-notification-wrap, .sa-topbar-action-wrap')
                )) ||
                window.location.pathname.includes('/super_admin/')
            );

            let notifWrapper = null;
            if (!isSuperAdminPage) {
                notifWrapper = topbarRight ? topbarRight.querySelector('.admin-header-actions') : null;
                if (!notifWrapper) {
                    notifWrapper = document.createElement('div');
                    notifWrapper.className = 'admin-header-actions';
                }
                notifWrapper.innerHTML = `
                    <!-- Chat Button -->
                    <div class="admin-chat-wrapper">
                        <button class="notification-btn topbar-action-btn" id="adminChatBtn" type="button" title="Chat Support" aria-label="Open chat support conversations">
                            <i class="fas fa-comment-dots"></i>
                            <span class="admin-action-label">Messages</span>
                            <span class="notification-badge" id="adminChatBadge" style="display: none;">0</span>
                        </button>
                        <div class="notification-dropdown" id="adminChatDropdown">
                            <div class="notification-header">
                                <span>Messages</span>
                                <a href="chat.php" class="mark-read-btn">View All</a>
                            </div>
                            <div class="notification-list" id="adminChatList"></div>
                        </div>
                    </div>
                    
                    <!-- Notification Button -->
                    <div class="admin-notification-wrapper">
                        <button class="notification-btn topbar-action-btn" id="adminNotifBtn" type="button" title="Notifications" aria-label="Open notifications">
                            <i class="fas fa-bell"></i>
                            <span class="admin-action-label">Notifications</span>
                            <span class="notification-badge" id="adminNotifBadge" style="display: none;">0</span>
                        </button>
                        <div class="notification-dropdown" id="adminNotifDropdown">
                            <div class="notification-header">
                                <span>Notifications</span>
                                <span class="notification-header-actions">
                                    <a href="<?php echo !empty($is_super_admin_user) ? '../super_admin/notifications.php' : 'notifications.php'; ?>" class="mark-read-btn">View all</a>
                                    <button type="button" class="mark-read-btn" id="markAllRead">Mark all read</button>
                                </span>
                            </div>
                            <div class="notification-list" id="adminNotifList">
                                <div class="notification-empty">Loading...</div>
                            </div>
                        </div>
                    </div>
                `;
            }

            const adminProfile = topbarRight ? topbarRight.querySelector('.admin-profile') : null;

            if (adminProfile) {
                const safeProfileName = String(topbarProfile.name || 'Admin');
                const safeProfileInitials = escapeInlineHtml(topbarProfile.initials || 'A');
                const safeAccountType = escapeInlineHtml(topbarProfileMenu.accountType || 'Account');
                const safeRoleInfo = escapeInlineHtml(topbarProfileMenu.role || 'Admin');
                const safeShop = escapeInlineHtml(topbarProfileMenu.currentShop || 'Lechon Delights');
                const safeMyAccountLink = escapeInlineHtml(topbarProfileMenu.myAccountLink || '../my_account.php');
                const safeBillingLink = escapeInlineHtml(topbarProfileMenu.billingLink || '');

                adminProfile.setAttribute('role', 'button');
                adminProfile.setAttribute('tabindex', '0');
                adminProfile.setAttribute('aria-haspopup', 'true');
                adminProfile.setAttribute('aria-expanded', 'false');
                adminProfile.setAttribute('title', safeProfileName + ' (' + safeRoleInfo + ')');

                // Remove legacy static text / icons from PHP template
                adminProfile.querySelectorAll(':scope > span:not(.admin-profile-avatar):not(.admin-profile-meta-wrap):not(.admin-profile-meta-wrap *), :scope > i').forEach(el => el.remove());

                if (!adminProfile.querySelector('.admin-profile-meta-wrap')) {
                    const metaWrap = `
                        <div class="admin-profile-meta-wrap d-none d-sm-flex">
                            <span class="admin-profile-meta-name">${escapeInlineHtml(safeProfileName)}</span>
                            <span class="admin-profile-meta-role"><i class="fas fa-shield-alt" style="font-size:8px;"></i>${safeRoleInfo}</span>
                        </div>
                    `;
                    adminProfile.insertAdjacentHTML('afterbegin', metaWrap);
                }

                if (!adminProfile.querySelector('.admin-profile-avatar')) {
                    const avatarMarkup = topbarProfile.avatar
                        ? `<img src="${escapeInlineHtml(topbarProfile.avatar)}" alt="${escapeInlineHtml(safeProfileName)} avatar" class="admin-profile-avatar">`
                        : `<span class="admin-profile-avatar admin-profile-fallback">${safeProfileInitials}</span>`;
                    adminProfile.insertAdjacentHTML('beforeend', avatarMarkup);
                }

                if (!adminProfile.querySelector('.admin-profile-dropdown')) {
                    const billingMarkup = safeBillingLink !== ''
                        ? `<a href="${safeBillingLink}" class="admin-profile-link"><i class="fas fa-wallet"></i><span>Billing</span></a>`
                        : '';
                    const canShopTour = Boolean(topbarProfileMenu.canShopTour);
                    const shopTourMarkup = canShopTour
                        ? `<a href="javascript:void(0);" id="adminProfileShopTourBtn" class="admin-profile-link"><i class="fas fa-compass" style="color:#b3261e;"></i><span>Shop Tour</span></a>`
                        : '';
                    adminProfile.insertAdjacentHTML('beforeend', `
                        <div class="admin-profile-dropdown" aria-hidden="true">
                            <div class="admin-profile-dropdown-head">
                                <strong>${escapeInlineHtml(safeProfileName)}</strong>
                                <span>${safeRoleInfo}</span>
                                <small>Managing ${safeShop}</small>
                            </div>
                            <div class="admin-profile-meta">
                                <div class="admin-profile-meta-item"><label>Account Type</label><b>${safeAccountType}</b></div>
                                <div class="admin-profile-meta-item"><label>Role</label><b>${safeRoleInfo}</b></div>
                                <div class="admin-profile-meta-item"><label>Current Shop</label><b>${safeShop}</b></div>
                            </div>
                            <div class="admin-profile-links">
                                <a href="${safeMyAccountLink}" class="admin-profile-link"><i class="fas fa-user-circle"></i><span>My Account</span></a>
                                ${billingMarkup}
                                ${shopTourMarkup}
                                <a href="../logout.php" class="admin-profile-link text-danger"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
                            </div>
                        </div>
                    `);
                }
            }

            const profileDropdown = adminProfile ? adminProfile.querySelector('.admin-profile-dropdown') : null;
            if (profileDropdown) {
                profileDropdown.addEventListener('click', function (event) {
                    event.stopPropagation();
                });
                const tourBtn = profileDropdown.querySelector('#adminProfileShopTourBtn');
                if (tourBtn) {
                    tourBtn.addEventListener('click', function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        closeProfileMenu();
                        if (typeof window.openShopOwnerTutorial === 'function') {
                            window.openShopOwnerTutorial(true);
                        } else {
                            window.location.href = 'index.php?tour=1';
                        }
                    });
                }
            }
            const closeProfileMenu = () => {
                if (adminProfile) {
                    adminProfile.classList.remove('open');
                    adminProfile.setAttribute('aria-expanded', 'false');
                }
                if (profileDropdown) {
                    profileDropdown.setAttribute('aria-hidden', 'true');
                }
            };
            const toggleProfileMenu = () => {
                if (!adminProfile || !profileDropdown) return;
                const isOpen = adminProfile.classList.contains('open');
                if (isOpen) {
                    closeProfileMenu();
                } else {
                    adminProfile.classList.add('open');
                    adminProfile.setAttribute('aria-expanded', 'true');
                    profileDropdown.setAttribute('aria-hidden', 'false');
                }
            };

            if (adminProfile) {
                adminProfile.addEventListener('click', function (event) {
                    event.stopPropagation();
                    toggleProfileMenu();
                });
                adminProfile.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        toggleProfileMenu();
                    } else if (event.key === 'Escape') {
                        closeProfileMenu();
                    }
                });
            }

            // Keep theme button inside the right group and remove spacing overrides from per-page styles.
            if (themeToggler && topbarRight) {
                if (themeToggler.parentNode !== topbarRight) {
                    if (adminProfile) {
                        topbarRight.insertBefore(themeToggler, adminProfile);
                    } else {
                        topbarRight.appendChild(themeToggler);
                    }
                }
                themeToggler.style.margin = '0';
                themeToggler.style.marginLeft = '0';
                themeToggler.style.marginRight = '0';
            }

            // Place message + notification beside profile, then dark mode button for standard admin pages.
            if (!isSuperAdminPage && notifWrapper) {
                if (topbarRight) {
                    if (themeToggler && themeToggler.parentNode === topbarRight) {
                        topbarRight.insertBefore(notifWrapper, themeToggler);
                    } else if (adminProfile) {
                        topbarRight.insertBefore(notifWrapper, adminProfile);
                    } else {
                        topbarRight.appendChild(notifWrapper);
                    }
                } else if (themeToggler && themeToggler.parentNode) {
                    themeToggler.parentNode.insertBefore(notifWrapper, themeToggler);
                }

                // Notification Logic
                const btn = notifWrapper.querySelector('#adminNotifBtn');
                const dropdown = notifWrapper.querySelector('#adminNotifDropdown');
                const badge = notifWrapper.querySelector('#adminNotifBadge');
                const list = notifWrapper.querySelector('#adminNotifList');
                const markAllBtn = notifWrapper.querySelector('#markAllRead');
                let adminNotifications = [];
                
                // Chat Variables
                const chatBtn = notifWrapper.querySelector('#adminChatBtn');
                const chatDropdown = notifWrapper.querySelector('#adminChatDropdown');
                const chatBadge = notifWrapper.querySelector('#adminChatBadge');
                const chatList = notifWrapper.querySelector('#adminChatList');
                
                // Toggle Dropdown
                if (btn && dropdown) {
                    btn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        if (chatDropdown) {
                            chatDropdown.classList.remove('show');
                        }
                        if (chatBtn) {
                            chatBtn.classList.remove('is-active');
                        }
                        dropdown.classList.toggle('show');
                        btn.classList.toggle('is-active', dropdown.classList.contains('show'));
                        if (dropdown.classList.contains('show')) {
                            loadNotifications();
                            btn.classList.remove('shaking');
                        }
                    });
                }
                
                // Toggle Chat Dropdown
                if (chatBtn && chatDropdown) {
                    chatBtn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        if (dropdown) {
                            dropdown.classList.remove('show');
                        }
                        if (btn) {
                            btn.classList.remove('is-active');
                        }
                        chatDropdown.classList.toggle('show');
                        chatBtn.classList.toggle('is-active', chatDropdown.classList.contains('show'));
                        if (chatDropdown.classList.contains('show')) {
                            loadChatConversations();
                            chatBtn.classList.remove('shaking');
                        }
                    });
                }
                
                // Close dropdown when clicking outside
                document.addEventListener('click', (e) => {
                    if (dropdown && !dropdown.contains(e.target) && btn && !btn.contains(e.target)) {
                        dropdown.classList.remove('show');
                        btn.classList.remove('is-active');
                    }
                    if (chatDropdown && !chatDropdown.contains(e.target) && chatBtn && !chatBtn.contains(e.target)) {
                        chatDropdown.classList.remove('show');
                        chatBtn.classList.remove('is-active');
                    }
                });
                
                // Mark all as read
                if (markAllBtn) {
                    markAllBtn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        fetch('get_notifications.php?action=mark_read', { method: 'POST' })
                            .then(() => {
                                loadNotifications();
                                loadNotificationCount();
                            });
                    });
                }
                
                function loadNotificationCount() {
                    if (!badge) return;
                    fetch('get_notifications.php?action=count')
                        .then(res => res.json())
                        .then(data => {
                            if (data.count > 0) {
                                badge.textContent = data.count > 99 ? '99+' : data.count;
                                badge.style.display = 'flex';
                                if (btn) btn.classList.add('shaking');
                            } else {
                                badge.style.display = 'none';
                                if (btn) btn.classList.remove('shaking');
                            }
                        })
                        .catch(err => console.error("Error loading notification count:", err));
                }
                
                function loadChatConversations() {
                    if (!chatList) return;
                    fetch('../chat_endpoint.php?action=get_active_conversations')
                        .then(res => res.json())
                        .then(data => {
                            if (data.success && data.conversations) {
                                renderChatList(data.conversations);
                                updateChatBadge(data.conversations);
                            }
                        }).catch(e => console.error(e));
                }
                
                function updateChatBadge(conversations) {
                    if (!chatBadge) return;
                    let unreadTotal = 0;
                    conversations.forEach(c => {
                        unreadTotal += parseInt(c.unread_count || 0);
                    });
                    if (unreadTotal > 0) {
                        chatBadge.textContent = unreadTotal > 99 ? '99+' : unreadTotal;
                        chatBadge.style.display = 'flex';
                        if (chatBtn) chatBtn.classList.add('shaking');
                    } else {
                        chatBadge.style.display = 'none';
                        if (chatBtn) chatBtn.classList.remove('shaking');
                    }
                }
                
                function renderChatList(conversations) {
                    chatList.innerHTML = '';
                    if (conversations.length === 0) {
                        chatList.innerHTML = '<div class="notification-empty">No active conversations</div>';
                        return;
                    }
                    conversations.forEach(conv => {
                        const item = document.createElement('div');
                        item.className = `chat-item ${conv.unread_count > 0 ? 'unread' : ''}`;
                        const safeInitials = escapeInlineHtml(conv.customer_initials || 'C');
                        const avatarMarkup = conv.customer_profile_image
                            ? `<img src="${escapeInlineHtml(conv.customer_profile_image)}" alt="${escapeInlineHtml(conv.customer_name || 'Customer')} avatar" class="chat-avatar-image">`
                            : `<div class="chat-avatar-fallback">${safeInitials}</div>`;
                        item.innerHTML = `
                            <div class="chat-avatar">
                                ${avatarMarkup}
                            </div>
                            <div class="chat-details">
                                <div class="chat-name">
                                    <span>${escapeInlineHtml(conv.customer_name || 'Customer')}</span>
                                    <span class="chat-time">${escapeInlineHtml(conv.time_ago || '')}</span>
                                </div>
                                <div class="chat-message-preview">${escapeInlineHtml(conv.last_message || 'No messages yet')}</div>
                            </div>
                        `;
                        item.addEventListener('click', () => {
                            window.location.href = `chat.php?conversation_id=${encodeURIComponent(conv.id)}`;
                        });
                        chatList.appendChild(item);
                    });
                }
                
                function loadNotifications() {
                    if (!list) return;
                    fetch('get_notifications.php?action=get')
                        .then(res => res.json())
                        .then(data => {
                            adminNotifications = Array.isArray(data) ? data : [];
                            renderAdminNotifications();
                        });
                }

                function renderAdminNotifications() {
                    list.innerHTML = '';
                    if (adminNotifications.length === 0) {
                        list.innerHTML = '<div class="notification-empty">No notifications</div>';
                        return;
                    }

                    adminNotifications.forEach(notif => {
                        const item = document.createElement('div');
                        item.className = `notification-item ${notif.is_read == 0 ? 'unread' : ''}`;
                        
                        // Determine icon based on type
                        let icon = 'fa-bell';
                        let color = '#1976d2';
                        let bg = '#e3f2fd';
                        const notifType = String(notif.type || '').toLowerCase();
                        
                        if (notifType.includes('order')) { icon = 'fa-shopping-cart'; color = '#2e7d32'; bg = '#e8f5e9'; }
                        else if (notifType.includes('alert')) { icon = 'fa-exclamation-triangle'; color = '#b3261e'; bg = '#ffebee'; }
                        else if (notifType.includes('user')) { icon = 'fa-user'; color = '#ef6c00'; bg = '#fff3e0'; }
                        else if (notifType.includes('franchise')) { icon = 'fa-store'; color = '#7c3aed'; bg = '#f3e8ff'; }
                        const statusMatch = notifType.match(/franchise_(approved|rejected|incomplete)/);
                        const status = statusMatch ? statusMatch[1].toUpperCase() : '';
                        const reasonMatch = String(notif.message || '').match(/(?:^|\n)Reason:\s*([^\n]*)/i);
                        const reason = reasonMatch ? reasonMatch[1].trim() : String(notif.message || '').replace(/^Status:\s*[^\n]*\n?/i, '').trim();
                        const titleMarkup = status
                            ? `<div class="admin-franchise-status ${status.toLowerCase()}">${status}</div>`
                            : `<div class="notif-title">${escapeInlineHtml(notif.title)}</div>`;
                        item.innerHTML = `
                            <div class="notif-icon" style="color: ${color}; background: ${bg}">
                                <i class="fas ${icon}"></i>
                            </div>
                            <div class="notif-content">
                                ${titleMarkup}
                                <div class="${status ? 'admin-franchise-reason' : 'notif-message'}">${status ? '<strong>Reason:</strong> ' + escapeInlineHtml(reason || 'No additional reason provided.') : escapeInlineHtml(notif.message)}</div>
                                <div class="notif-time">${escapeInlineHtml(notif.time_ago)}</div>
                            </div>
                        `;
                        
                        item.addEventListener('click', () => {
                            // Mark as read on click
                            if (notif.is_read == 0) {
                                const formData = new FormData();
                                formData.append('id', notif.id);
                                fetch('get_notifications.php?action=mark_read', {
                                    method: 'POST',
                                    body: formData
                                }).then(() => loadNotificationCount());
                                item.classList.remove('unread');
                            }
                            
                            // Redirect if related_id exists (basic mapping)
                            const isSuperAdmin = <?php echo !empty($is_super_admin_user) ? 'true' : 'false'; ?>;
                            if (isSuperAdmin) {
                                if (notif.related_type === 'order' || (notif.type && notif.type.includes('order'))) window.location.href = `../super_admin/transactions_financial.php`;
                                else if (notif.related_type === 'pre_order') window.location.href = `../super_admin/transactions_financial.php`;
                                else if (notif.related_type === 'franchise_application' || (notif.type && notif.type.includes('franchise'))) window.location.href = `../super_admin/franchise_applications.php${notif.related_id ? '?search=' + encodeURIComponent(notif.related_id) : ''}`;
                                else if (notif.related_type === 'user') window.location.href = `../super_admin/user_business_management.php`;
                                else window.location.href = `../super_admin/notifications.php?id=${encodeURIComponent(notif.id)}`;
                            } else {
                                const notifType = String(notif.type || '').toLowerCase();
                                const isFinanceQueueNotif = [
                                    'order_cancelled',
                                    'preorder_cancelled',
                                    'refund_request',
                                    'refund_update',
                                    'cancellation_update'
                                ].includes(notifType) || notifType.includes('refund') || notifType.includes('cancel');

                                if (isFinanceQueueNotif) {
                                    window.location.href = `finance.php${notif.related_id ? '?decision_search=' + encodeURIComponent(notif.related_id) : ''}#decision-center`;
                                } else if (notif.related_type === 'order') {
                                    window.location.href = `orders.php?search=${notif.related_id}`;
                                } else if (notif.related_type === 'pre_order') {
                                    window.location.href = `preorders.php?search=${notif.related_id}`;
                                } else if (notif.related_type === 'franchise_application') {
                                    window.location.href = `notifications.php?id=${encodeURIComponent(notif.id)}`;
                                } else {
                                    window.location.href = `notifications.php?id=${encodeURIComponent(notif.id)}`;
                                }
                            }
                        });
                        
                        list.appendChild(item);
                    });
                }                
                // Initial load and polling
                if (btn && badge) {
                    loadNotificationCount();
                    setInterval(loadNotificationCount, 30000);
                }
                if (chatBtn && chatList) {
                    loadChatConversations();
                    setInterval(loadChatConversations, 10000);
                }
            }
        }

        window.swalConfirmAction = window.swalConfirmAction || function(options) {
            const config = Object.assign({
                title: 'Are you sure?',
                text: 'Please confirm this action.',
                icon: 'warning',
                confirmButtonText: 'Confirm',
                cancelButtonText: 'Cancel',
                confirmButtonColor: 'var(--danger, #ef4444)',
                cancelButtonColor: 'var(--secondary, #64748b)'
            }, options || {});

            if (typeof Swal !== 'undefined') {
                return Swal.fire({
                    title: config.title,
                    text: config.text,
                    icon: config.icon,
                    showCancelButton: true,
                    confirmButtonColor: config.confirmButtonColor,
                    cancelButtonColor: config.cancelButtonColor,
                    confirmButtonText: config.confirmButtonText,
                    cancelButtonText: config.cancelButtonText
                }).then((result) => !!(result && result.isConfirmed));
            }

            // Fallback: proceed when SweetAlert is unavailable to avoid blocked actions.
            return Promise.resolve(true);
        };

        window.bindSwalConfirmForms = window.bindSwalConfirmForms || function(root) {
            const scope = root || document;
            scope.querySelectorAll('form[data-sw-confirm]').forEach((form) => {
                if (form.dataset.swConfirmBound === '1') return;
                form.dataset.swConfirmBound = '1';
                form.addEventListener('submit', function(event) {
                    if (form.dataset.swConfirmed === '1') {
                        form.dataset.swConfirmed = '0';
                        return;
                    }
                    event.preventDefault();
                    window.swalConfirmAction({
                        title: form.dataset.swConfirmTitle || 'Confirm action?',
                        text: form.dataset.swConfirmText || 'Please confirm this action.',
                        icon: form.dataset.swConfirmIcon || 'warning',
                        confirmButtonText: form.dataset.swConfirmConfirmText || 'Confirm',
                        cancelButtonText: form.dataset.swConfirmCancelText || 'Cancel',
                        confirmButtonColor: form.dataset.swConfirmConfirmColor || 'var(--danger, #ef4444)',
                        cancelButtonColor: form.dataset.swConfirmCancelColor || 'var(--secondary, #64748b)'
                    }).then((confirmed) => {
                        if (confirmed) {
                            form.dataset.swConfirmed = '1';
                            form.submit();
                        }
                    });
                });
            });
        };

        window.bindSwalConfirmForms(document);

        <?php if (!empty($_SESSION['error'])): ?>
            const sessionErrorMessage = <?php echo json_encode($_SESSION['error']); ?>;
            <?php unset($_SESSION['error']); ?>
            if (typeof Swal !== 'undefined') {
                const isAccessDenied = /access denied|unauthorized|permission|forbidden/i.test(sessionErrorMessage);
                Swal.fire({
                    icon: 'error',
                    title: isAccessDenied ? 'Access Denied' : 'Error',
                    text: sessionErrorMessage,
                    confirmButtonText: 'OK'
                });
            } else {
                const fallbackErrorBanner = document.createElement('div');
                fallbackErrorBanner.className = 'alert alert-danger';
                fallbackErrorBanner.style.margin = '16px';
                fallbackErrorBanner.textContent = sessionErrorMessage;
                document.body.prepend(fallbackErrorBanner);
            }
        <?php endif; ?>

        const logoutBtn = document.getElementById('logoutBtn');
        if (logoutBtn && logoutBtn.dataset.swLogoutBound !== '1') {
            logoutBtn.dataset.swLogoutBound = '1';
            logoutBtn.addEventListener('click', function(e) {
                e.preventDefault();
                window.swalConfirmAction({
                    title: 'Log out of the admin panel?',
                    text: 'You will be logged out of the system.',
                    icon: 'warning',
                    confirmButtonText: 'Yes, log out'
                }).then((confirmed) => {
                    if (confirmed) {
                        window.location.href = this.getAttribute('href') || 'logout.php';
                    }
                });
            });
        }
    });
</script>

<!-- Admin Floating Chat Button -->
<?php if (basename($_SERVER['PHP_SELF']) !== 'chat.php'): ?>
<a href="javascript:void(0);" onclick="toggleAdminChatWidget()" class="admin-floating-chat-btn with-timestamp" title="Support Chat">
    <i class="fas fa-comments"></i>
    <span class="admin-floating-chat-timestamp" id="adminFloatingTimestamp"></span>
    <span class="badge" id="adminFloatingBadge" style="display: none;">0</span>
</a>

<style>
.admin-floating-chat-btn {
    position: fixed;
    bottom: 30px;
    right: 30px;
    width: 60px;
    height: 60px;
    background: var(--primary, #b3261e);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    box-shadow: 0 4px 15px rgba(198, 40, 40, 0.3);
    z-index: 9999;
    transition: transform 0.3s cubic-bezier(0.25, 0.8, 0.25, 1), box-shadow 0.3s;
    text-decoration: none;
}
.admin-floating-chat-btn:hover {
    transform: scale(1.1);
    background: #b71c1c;
    box-shadow: 0 8px 25px rgba(198, 40, 40, 0.5);
    color: white;
}
.admin-floating-chat-btn .badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background-color: #ff4757;
    color: white;
    border-radius: 50%;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: bold;
    border: 2px solid white;
}

.admin-floating-chat-btn.with-timestamp {
    flex-direction: column;
    height: 70px;
    width: 70px;
    padding: 8px;
}

.admin-floating-chat-timestamp {
    font-size: 10px;
    margin-top: 2px;
    font-weight: 600;
    display: block;
}

@media (max-width: 576px) {
    .admin-floating-chat-btn,
    .admin-floating-chat-btn.with-timestamp {
        bottom: 16px;
        right: 14px;
        width: 44px;
        height: 44px;
        font-size: 18px;
        padding: 0;
        box-shadow: 0 4px 12px rgba(179, 38, 30, 0.28);
    }
    .admin-floating-chat-timestamp {
        display: none !important;
    }
    .admin-floating-chat-btn .badge {
        width: 18px;
        height: 18px;
        font-size: 10px;
        top: -3px;
        right: -3px;
    }
}

/* Admin Chat Widget Window */
.admin-chat-window {
    position: fixed;
    bottom: 100px;
    right: 30px;
    width: 350px;
    height: 500px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 5px 25px rgba(0,0,0,0.2);
    display: none;
    flex-direction: column;
    z-index: 10000;
    overflow: hidden;
    border: 1px solid #e0e0e0;
    animation: slideUp 0.3s ease;
}

.admin-chat-header {
    background: var(--primary, #b3261e);
    color: white;
    padding: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-weight: 600;
}

.admin-chat-back {
    background: none;
    border: none;
    color: white;
    cursor: pointer;
    margin-right: 10px;
    font-size: 1rem;
}

.admin-chat-body {
    flex: 1;
    overflow-y: auto;
    background: #f0f2f5;
    display: flex;
    flex-direction: column;
}

.admin-chat-footer {
    padding: 10px;
    background: white;
    border-top: 1px solid #eee;
}

.widget-conv-item {
    padding: 12px 15px;
    border-bottom: 1px solid #eee;
    cursor: pointer;
    transition: background 0.2s;
}
.widget-conv-item:hover { background: #f0f0f0; }
.widget-conv-name { font-weight: 600; font-size: 0.9rem; color: #333; }
.widget-conv-preview { font-size: 0.8rem; color: #666; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.widget-conv-time { font-size: 0.7rem; color: #999; text-align: right; }

.widget-message {
    max-width: 80%;
    padding: 8px 12px;
    border-radius: 12px;
    font-size: 0.9rem;
    word-wrap: break-word;
    margin-bottom: 8px;
}
.widget-message.agent {
    background: var(--primary, #b3261e);
    color: white;
    align-self: flex-end;
    border-bottom-right-radius: 4px;
    margin-right: 10px;
}
.widget-message.customer {
    background: #ffffff;
    color: #333;
    align-self: flex-start;
    border-bottom-left-radius: 4px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
    margin-left: 10px;
}

@keyframes pulse-red {
    0% {
        box-shadow: 0 0 0 0 rgba(198, 40, 40, 0.7);
    }
    70% {
        box-shadow: 0 0 0 15px rgba(198, 40, 40, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(198, 40, 40, 0);
    }
}
.admin-floating-chat-btn.pulse {
    animation: pulse-red 2s infinite;
}
.admin-floating-chat-btn.pulse:hover {
    animation: none;
}

/* Sidebar Search Styling */
.sidebar-search-container {
    padding: 10px 14px;
    border-bottom: 1px solid var(--border, #eaecf0);
    background: var(--white, #ffffff);
    flex-shrink: 0;
}
.sidebar-search-wrap {
    position: relative;
    display: flex;
    align-items: center;
}
.sidebar-search-icon {
    position: absolute;
    left: 11px;
    color: #94a3b8;
    font-size: 12px;
    pointer-events: none;
    transition: color 0.2s ease;
}
.sidebar-search-input {
    width: 100%;
    height: 36px;
    padding: 6px 28px 6px 32px;
    font-size: 13px;
    font-weight: 500;
    color: #1e293b;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    outline: none;
    transition: all 0.2s ease;
    font-family: inherit;
}
.sidebar-search-input:focus {
    background: #ffffff;
    border-color: #b3261e;
    box-shadow: 0 0 0 3px rgba(179, 38, 30, 0.1);
}
.sidebar-search-wrap:focus-within .sidebar-search-icon {
    color: #b3261e;
}
.sidebar-search-input::placeholder {
    color: #94a3b8;
    font-weight: 400;
}
.sidebar-search-clear {
    position: absolute;
    right: 8px;
    top: 50%;
    transform: translateY(-50%);
    width: 20px;
    height: 20px;
    border: none;
    background: #e2e8f0;
    color: #64748b;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 10px;
    cursor: pointer;
    padding: 0;
    transition: all 0.15s ease;
}
.sidebar-search-clear:hover {
    background: #cbd5e1;
    color: #1e293b;
}

/* Sidebar Collapsible & Mobile Transitions */
.admin-sidebar {
    transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
}
.admin-content {
    transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
}
.sidebar-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    z-index: 1040;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.25s ease, visibility 0.25s ease;
    backdrop-filter: blur(2px);
    -webkit-backdrop-filter: blur(2px);
}

/* Desktop Collapsed — Modern Slender Dock */
@media (min-width: 769px) {
    .admin-sidebar {
        transition: width 0.25s cubic-bezier(0.22, 1, 0.36, 1), transform 0.25s cubic-bezier(0.22, 1, 0.36, 1) !important;
    }
    .admin-content {
        transition: margin-left 0.25s cubic-bezier(0.22, 1, 0.36, 1) !important;
    }

    /* Collapsed Sidebar Dock Geometry */
    .admin-container.sidebar-collapsed .admin-sidebar {
        width: 74px !important;
        min-width: 74px !important;
        max-width: 74px !important;
        transform: translateX(0) !important;
        overflow: visible !important;
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        z-index: 1045 !important;
    }

    .admin-container.sidebar-collapsed .admin-content {
        margin-left: 74px !important;
    }

    /* Header in Collapsed Dock */
    .admin-container.sidebar-collapsed .sidebar-header {
        padding: 16px 0 !important;
        width: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: center !important;
        border-bottom: 1px solid var(--border) !important;
    }

    .admin-container.sidebar-collapsed .sidebar-brand-mark {
        margin: 0 auto !important;
    }

    .admin-container.sidebar-collapsed .sidebar-brand-logo,
    .admin-container.sidebar-collapsed .sidebar-brand-fallback {
        width: 40px !important;
        height: 40px !important;
        border-radius: 12px !important;
        font-size: 16px !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08) !important;
    }

    .admin-container.sidebar-collapsed .sidebar-header h3,
    .admin-container.sidebar-collapsed .sidebar-header p,
    .admin-container.sidebar-collapsed .sidebar-header .badge,
    .admin-container.sidebar-collapsed .sidebar-account-badge {
        display: none !important;
    }

    /* Search in Collapsed Dock */
    .admin-container.sidebar-collapsed .sidebar-search-container {
        padding: 10px 0 !important;
        width: 100% !important;
        display: flex !important;
        justify-content: center !important;
        border-bottom: 1px solid var(--border) !important;
    }

    .admin-container.sidebar-collapsed .sidebar-search-wrap {
        width: 44px !important;
        height: 44px !important;
        border-radius: 12px !important;
        background: #f1f5f9 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        cursor: pointer !important;
        position: relative !important;
        transition: all 0.2s cubic-bezier(0.22, 1, 0.36, 1) !important;
    }

    .admin-container.sidebar-collapsed .sidebar-search-wrap:hover {
        background: #e2e8f0 !important;
        transform: translateY(-1px) !important;
    }

    .admin-container.sidebar-collapsed .sidebar-search-input,
    .admin-container.sidebar-collapsed .sidebar-search-clear {
        display: none !important;
    }

    .admin-container.sidebar-collapsed .sidebar-search-icon {
        position: static !important;
        font-size: 14px !important;
        color: #64748b !important;
    }

    /* Menu List in Collapsed Dock */
    .admin-container.sidebar-collapsed .sidebar-menu {
        padding: 10px 0 !important;
        width: 100% !important;
        overflow-x: visible !important;
        overflow-y: auto !important;
        scrollbar-width: none !important;
        -ms-overflow-style: none !important;
    }

    .admin-container.sidebar-collapsed .sidebar-menu::-webkit-scrollbar {
        display: none !important;
    }

    /* Force hide all category headers, search empty state, and stray text in collapsed dock */
    .admin-container.sidebar-collapsed .menu-header,
    .admin-container.sidebar-collapsed li.menu-header,
    .admin-container.sidebar-collapsed .sidebar-menu li.menu-header,
    .admin-container.sidebar-collapsed .sidebar-search-empty,
    .admin-container.sidebar-collapsed li.sidebar-search-empty,
    .admin-container.sidebar-collapsed .sidebar-menu li.sidebar-search-empty {
        display: none !important;
        visibility: hidden !important;
        height: 0 !important;
        min-height: 0 !important;
        max-height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        font-size: 0 !important;
        line-height: 0 !important;
        overflow: hidden !important;
        pointer-events: none !important;
        opacity: 0 !important;
    }

    /* Only regular navigation items become centered dock icons */
    .admin-container.sidebar-collapsed .sidebar-menu li:not(.menu-header):not(.sidebar-search-empty) {
        display: flex !important;
        justify-content: center !important;
        width: 100% !important;
        position: relative !important;
        margin-bottom: 4px !important;
    }

    /* Menu Items in Collapsed Dock */
    .admin-container.sidebar-collapsed .menu-item {
        width: 44px !important;
        height: 44px !important;
        padding: 0 !important;
        margin: 2px auto !important;
        border-radius: 12px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        position: relative !important;
        border-left: none !important;
        transition: all 0.18s cubic-bezier(0.22, 1, 0.36, 1) !important;
    }

    .admin-container.sidebar-collapsed .menu-item.active::before {
        display: none !important;
    }

    /* Strictly hide text spans and chevrons in collapsed items */
    .admin-container.sidebar-collapsed .menu-item > span:not(.sidebar-count-badge),
    .admin-container.sidebar-collapsed .menu-item span:not(.sidebar-count-badge),
    .admin-container.sidebar-collapsed .menu-item .submenu-arrow {
        display: none !important;
        visibility: hidden !important;
        width: 0 !important;
        height: 0 !important;
        font-size: 0 !important;
        line-height: 0 !important;
        overflow: hidden !important;
        opacity: 0 !important;
    }

    .admin-container.sidebar-collapsed .menu-item i {
        font-size: 16px !important;
        width: auto !important;
        margin: 0 !important;
        color: #64748b !important;
        transition: transform 0.18s ease, color 0.18s ease !important;
    }

    /* Active Item in Collapsed Dock (Matches Reference Soft Pill) */
    .admin-container.sidebar-collapsed .menu-item.active {
        background: #fff1f0 !important;
        box-shadow: 0 2px 8px rgba(179, 38, 30, 0.12) !important;
    }

    .admin-container.sidebar-collapsed .menu-item.active i {
        color: #b3261e !important;
    }

    .admin-container.sidebar-collapsed .menu-item:hover {
        background: #f1f5f9 !important;
        transform: translateY(-1px) !important;
    }

    .admin-container.sidebar-collapsed .menu-item:hover i {
        color: #b3261e !important;
        transform: scale(1.1) !important;
    }

    /* Notification dot on collapsed icon */
    .admin-container.sidebar-collapsed .menu-item .sidebar-count-badge {
        display: block !important;
        position: absolute !important;
        top: 7px !important;
        right: 7px !important;
        width: 8px !important;
        height: 8px !important;
        padding: 0 !important;
        margin: 0 !important;
        border-radius: 50% !important;
        background: #b3261e !important;
        border: 2px solid #ffffff !important;
        font-size: 0 !important;
        line-height: 0 !important;
    }

    /* Sleek Floating Hover Tooltips */
    .admin-container.sidebar-collapsed .menu-item::after,
    .admin-container.sidebar-collapsed .logout-btn::after,
    .admin-container.sidebar-collapsed .sidebar-search-wrap::after,
    .admin-container.sidebar-collapsed .sidebar-brand-link::after {
        content: attr(data-tooltip);
        position: absolute;
        left: calc(100% + 12px);
        top: 50%;
        transform: translateY(-50%) translateX(-6px);
        background: #0f172a;
        color: #ffffff;
        padding: 6px 12px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.3;
        white-space: nowrap;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity 0.18s cubic-bezier(0.22, 1, 0.36, 1), transform 0.18s cubic-bezier(0.22, 1, 0.36, 1), visibility 0.18s;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.28);
        border: 1px solid rgba(255, 255, 255, 0.1);
        z-index: 9999;
    }

    .admin-container.sidebar-collapsed .menu-item:hover::after,
    .admin-container.sidebar-collapsed .logout-btn:hover::after,
    .admin-container.sidebar-collapsed .sidebar-search-wrap:hover::after,
    .admin-container.sidebar-collapsed .sidebar-brand-link:hover::after {
        opacity: 1;
        visibility: visible;
        transform: translateY(-50%) translateX(0);
    }

    .admin-container.sidebar-collapsed .menu-item::before,
    .admin-container.sidebar-collapsed .logout-btn::before,
    .admin-container.sidebar-collapsed .sidebar-search-wrap::before,
    .admin-container.sidebar-collapsed .sidebar-brand-link::before {
        content: '';
        position: absolute;
        left: calc(100% + 6px);
        top: 50%;
        transform: translateY(-50%) translateX(-4px);
        border: 5px solid transparent;
        border-right-color: #0f172a;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity 0.18s cubic-bezier(0.22, 1, 0.36, 1), transform 0.18s cubic-bezier(0.22, 1, 0.36, 1), visibility 0.18s;
        z-index: 9999;
    }

    .admin-container.sidebar-collapsed .menu-item:hover::before,
    .admin-container.sidebar-collapsed .logout-btn:hover::before,
    .admin-container.sidebar-collapsed .sidebar-search-wrap:hover::before,
    .admin-container.sidebar-collapsed .sidebar-brand-link:hover::before {
        opacity: 1;
        visibility: visible;
        transform: translateY(-50%) translateX(0);
    }

    /* Submenu Floating Flyout */
    .admin-container.sidebar-collapsed .sidebar-submenu {
        position: absolute !important;
        left: calc(100% + 10px) !important;
        top: 0 !important;
        min-width: 210px !important;
        background: #ffffff !important;
        border: 1px solid #eaecf0 !important;
        border-radius: 14px !important;
        box-shadow: 0 12px 30px rgba(16, 24, 40, 0.15) !important;
        padding: 8px !important;
        margin: 0 !important;
        display: none !important;
        z-index: 9999 !important;
    }

    .admin-container.sidebar-collapsed li:hover > .sidebar-submenu {
        display: block !important;
        animation: submenuFlyout 0.18s cubic-bezier(0.22, 1, 0.36, 1);
    }

    @keyframes submenuFlyout {
        from { opacity: 0; transform: translateX(-6px); }
        to { opacity: 1; transform: translateX(0); }
    }

    .admin-container.sidebar-collapsed .sidebar-submenu .submenu-item {
        margin: 2px 0 !important;
        padding: 8px 12px !important;
        border-radius: 8px !important;
        font-size: 13px !important;
        display: flex !important;
        align-items: center !important;
        gap: 8px !important;
    }

    /* Footer in Collapsed Dock */
    .admin-container.sidebar-collapsed .sidebar-footer {
        padding: 12px 0 !important;
        width: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        border-top: 1px solid var(--border) !important;
    }

    .admin-container.sidebar-collapsed .logout-btn {
        width: 44px !important;
        height: 44px !important;
        padding: 0 !important;
        margin: 4px auto !important;
        border-radius: 12px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        position: relative !important;
    }

    .admin-container.sidebar-collapsed .logout-btn span {
        display: none !important;
    }

    .admin-container.sidebar-collapsed .logout-btn i {
        font-size: 16px !important;
        margin: 0 !important;
    }

    /* Dark Mode Collapsed Dock Styles */
    body.dark-mode .admin-container.sidebar-collapsed .sidebar-search-wrap {
        background: #222936 !important;
    }
    body.dark-mode .admin-container.sidebar-collapsed .sidebar-search-wrap:hover {
        background: #2e3848 !important;
    }
    body.dark-mode .admin-container.sidebar-collapsed .sidebar-search-icon {
        color: #94a3b8 !important;
    }
    body.dark-mode .admin-container.sidebar-collapsed .menu-item.active {
        background: #2a1818 !important;
        border: 1px solid #4c1d1d !important;
        box-shadow: 0 2px 8px rgba(255, 107, 107, 0.15) !important;
    }
    body.dark-mode .admin-container.sidebar-collapsed .menu-item.active i {
        color: #ff6b6b !important;
    }
    body.dark-mode .admin-container.sidebar-collapsed .menu-item:hover {
        background: #222936 !important;
    }
    body.dark-mode .admin-container.sidebar-collapsed .menu-item:hover i {
        color: #f8fafc !important;
    }
    body.dark-mode .admin-container.sidebar-collapsed .menu-item .sidebar-count-badge {
        border-color: #181d26 !important;
    }
    body.dark-mode .admin-container.sidebar-collapsed .sidebar-submenu {
        background: #181d26 !important;
        border-color: #27303f !important;
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.45) !important;
    }
    body.dark-mode .admin-container.sidebar-collapsed .sidebar-submenu .submenu-item:hover {
        background: #222936 !important;
        color: #ffffff !important;
    }
}

/* Mobile View Active */
@media (max-width: 768px) {
    .admin-sidebar {
        transform: translateX(-100%) !important;
        z-index: 1050 !important;
        box-shadow: 0 0 25px rgba(0, 0, 0, 0.25) !important;
    }
    .admin-sidebar.active,
    .admin-container.sidebar-mobile-active .admin-sidebar {
        transform: translateX(0) !important;
    }
    .admin-content {
        margin-left: 0 !important;
    }
    .admin-container.sidebar-mobile-active .sidebar-backdrop {
        opacity: 1 !important;
        visibility: visible !important;
    }
}

/* Sidebar Dark Mode Theme */
body.dark-mode .admin-sidebar {
    background: #181d26 !important;
    border-right: 1px solid #27303f !important;
    color: #e2e8f0 !important;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4) !important;
}

body.dark-mode .sidebar-header {
    background: #181d26 !important;
    border-bottom: 1px solid #27303f !important;
}

body.dark-mode .sidebar-header h3 {
    color: #ffffff !important;
    background: linear-gradient(45deg, #ff6b6b, #ffa07a) !important;
    -webkit-background-clip: text !important;
    -webkit-text-fill-color: transparent !important;
}

body.dark-mode .sidebar-header p {
    color: #94a3b8 !important;
}

body.dark-mode .sidebar-account-badge {
    background: #2a1818 !important;
    color: #fca5a5 !important;
    border: 1px solid #4c1d1d !important;
}

body.dark-mode .sidebar-search-container {
    background: #181d26 !important;
    border-bottom: 1px solid #27303f !important;
}

body.dark-mode .sidebar-search-input {
    background: #222936 !important;
    border: 1px solid #2e3848 !important;
    color: #f1f5f9 !important;
}

body.dark-mode .sidebar-search-input::placeholder {
    color: #64748b !important;
}

body.dark-mode .sidebar-search-input:focus {
    background: #1e2430 !important;
    border-color: #b3261e !important;
    box-shadow: 0 0 0 3px rgba(179, 38, 30, 0.25) !important;
}

body.dark-mode .sidebar-search-icon {
    color: #64748b !important;
}

body.dark-mode .sidebar-search-wrap:focus-within .sidebar-search-icon {
    color: #ef4444 !important;
}

body.dark-mode .sidebar-search-clear {
    background: #2e3848 !important;
    color: #94a3b8 !important;
}

body.dark-mode .sidebar-search-clear:hover {
    background: #3e4c60 !important;
    color: #ffffff !important;
}

body.dark-mode .sidebar-search-empty {
    color: #64748b !important;
}

body.dark-mode .sidebar-menu {
    background: #181d26 !important;
}

body.dark-mode .sidebar-menu::-webkit-scrollbar-track {
    background: #181d26 !important;
}

body.dark-mode .sidebar-menu::-webkit-scrollbar-thumb {
    background: #2e3848 !important;
}

body.dark-mode .sidebar-menu .menu-header {
    color: #64748b !important;
}

body.dark-mode .sidebar-menu .menu-item {
    color: #94a3b8 !important;
}

body.dark-mode .sidebar-menu .menu-item:hover {
    background: #222936 !important;
    color: #ffffff !important;
}

body.dark-mode .sidebar-menu .menu-item.active {
    background: #2a1818 !important;
    color: #fca5a5 !important;
    border: 1px solid #4c1d1d !important;
}

body.dark-mode .sidebar-menu .menu-item.active i {
    color: #ff6b6b !important;
}

body.dark-mode .sidebar-submenu {
    background: #13171f !important;
}

body.dark-mode .sidebar-submenu .submenu-item {
    color: #94a3b8 !important;
}

body.dark-mode .sidebar-submenu .submenu-item:hover {
    background: #222936 !important;
    color: #ffffff !important;
}

body.dark-mode .sidebar-submenu .submenu-item.active {
    color: #fca5a5 !important;
    font-weight: 700 !important;
}

body.dark-mode .sidebar-footer {
    background: #181d26 !important;
    border-top: 1px solid #27303f !important;
}

body.dark-mode .sidebar-footer .admin-user {
    background: #222936 !important;
    color: #e2e8f0 !important;
    border: 1px solid #2e3848 !important;
}

body.dark-mode .sidebar-footer .logout-btn {
    background: #222936 !important;
    border: 1px solid #2e3848 !important;
    color: #e2e8f0 !important;
}

body.dark-mode .sidebar-footer .logout-btn:hover {
    background: #2f1717 !important;
    border-color: #ef4444 !important;
    color: #fca5a5 !important;
}

body.dark-mode input:-webkit-autofill,
body.dark-mode input:-webkit-autofill:hover, 
body.dark-mode input:-webkit-autofill:focus, 
body.dark-mode input:-webkit-autofill:active,
body.dark-mode textarea:-webkit-autofill,
body.dark-mode select:-webkit-autofill {
    -webkit-box-shadow: 0 0 0 1000px #181d26 inset !important;
    box-shadow: 0 0 0 1000px #181d26 inset !important;
    -webkit-text-fill-color: #f8fafc !important;
    color: #f8fafc !important;
    transition: background-color 5000s ease-in-out 0s !important;
    caret-color: #f8fafc !important;
}
</style>

<div id="adminChatWidget" class="admin-chat-window">
    <div class="admin-chat-header">
        <div style="display: flex; align-items: center;">
            <button id="adminChatBackBtn" class="admin-chat-back" style="display: none;" onclick="showAdminConversationList()"><i class="fas fa-arrow-left"></i></button>
            <span id="adminChatTitle">Conversations</span>
        </div>
        <button onclick="toggleAdminChatWidget()" style="background:none;border:none;color:white;"><i class="fas fa-times"></i></button>
    </div>
    <div class="admin-chat-body" id="adminChatBody">
        <!-- Content injected via JS -->
    </div>
    <div class="admin-chat-footer" id="adminChatFooter" style="display: none;">
        <form onsubmit="event.preventDefault(); sendWidgetMessage();" style="display: flex; gap: 5px;">
            <input type="text" id="adminWidgetInput" class="form-control form-control-sm" placeholder="Type..." autocomplete="off">
            <button type="submit" class="btn btn-primary btn-sm" style="background: var(--primary, #b3261e); border-color: var(--primary, #b3261e);"><i class="fas fa-paper-plane"></i></button>
        </form>
    </div>
</div>

<script>
(function() {
    // Immediate check to restore theme and sidebar collapsed state without visual flash
    try {
        const savedTheme = localStorage.getItem('theme') || (document.cookie.match(/(?:^|;\s*)theme=([^;]*)/) || [])[1];
        if (savedTheme === 'dark') {
            document.documentElement.classList.add('dark-mode');
            if (document.body) document.body.classList.add('dark-mode');
        } else if (savedTheme === 'light') {
            document.documentElement.classList.remove('dark-mode');
            if (document.body) document.body.classList.remove('dark-mode');
        }
        if (window.innerWidth > 768 && localStorage.getItem('admin_sidebar_collapsed') === '1') {
            const container = document.querySelector('.admin-container');
            if (container) container.classList.add('sidebar-collapsed');
        }
    } catch(e) {}
})();

document.addEventListener('DOMContentLoaded', function() {
    // 0. Universal Sticky Theme Synchronization
    window.applyAdminTheme = function(isDark) {
        if (isDark) {
            document.documentElement.classList.add('dark-mode');
            document.documentElement.setAttribute('data-theme', 'dark');
            if (document.body) {
                document.body.classList.add('dark-mode');
            }
        } else {
            document.documentElement.classList.remove('dark-mode');
            document.documentElement.setAttribute('data-theme', 'light');
            if (document.body) {
                document.body.classList.remove('dark-mode');
            }
        }
        try {
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            document.cookie = "theme=" + (isDark ? "dark" : "light") + "; path=/; max-age=31536000; SameSite=Lax";
        } catch(e) {}

        document.querySelectorAll('#themeToggler, .theme-toggler, #marketThemeToggler, .market-theme-btn').forEach(function(btn) {
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
            }
            btn.setAttribute('title', isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode');
        });
        window.dispatchEvent(new CustomEvent('themeChanged', { detail: { isDark: isDark } }));
    };

    window.toggleAdminTheme = function() {
        const isCurrentlyDark = document.body.classList.contains('dark-mode') || document.documentElement.classList.contains('dark-mode');
        window.applyAdminTheme(!isCurrentlyDark);
    };

    const currentSavedTheme = localStorage.getItem('theme') || (document.cookie.match(/(?:^|;\s*)theme=([^;]*)/) || [])[1];
    window.applyAdminTheme(currentSavedTheme === 'dark');

    // 1. Unified Sidebar Collapse & Mobile Drawer Toggle
    const adminContainer = document.querySelector('.admin-container') || document.body;
    const sidebar = document.getElementById('adminSidebar');
    
    // Ensure Burger Button & Theme Toggler are always present on ANY admin/seller/partner topbar (without duplicates)
    if (!document.querySelector('#sidebarToggler, .sidebar-toggler')) {
        const topbarTarget = document.querySelector('.topbar-content') || document.querySelector('.admin-topbar, header.admin-topbar');
        if (topbarTarget) {
            const btn = document.createElement('button');
            btn.className = 'sidebar-toggler';
            btn.id = 'sidebarToggler';
            btn.type = 'button';
            btn.title = 'Toggle Navigation';
            btn.setAttribute('aria-label', 'Toggle Navigation');
            btn.innerHTML = '<i class="fas fa-bars"></i>';
            topbarTarget.prepend(btn);
        }
    }

    if (!document.querySelector('#themeToggler, .theme-toggler')) {
        const topbarTarget = document.querySelector('.topbar-content') || document.querySelector('.admin-topbar, header.admin-topbar');
        if (topbarTarget) {
            const rightWrap = topbarTarget.querySelector('.topbar-right') || topbarTarget;
            const tBtn = document.createElement('button');
            tBtn.className = 'theme-toggler';
            tBtn.id = 'themeToggler';
            tBtn.type = 'button';
            tBtn.title = (currentSavedTheme === 'dark') ? 'Switch to Light Mode' : 'Switch to Dark Mode';
            tBtn.setAttribute('aria-label', 'Toggle Theme');
            tBtn.innerHTML = (currentSavedTheme === 'dark') ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
            const profile = topbarTarget.querySelector('.admin-profile');
            if (profile && profile.parentNode) {
                profile.parentNode.insertBefore(tBtn, profile);
            } else {
                rightWrap.appendChild(tBtn);
            }
        }
    }

    // Global Event Listener for Theme Toggling with capture phase to prevent double-toggle interference
    document.addEventListener('click', function(e) {
        const toggler = e.target.closest('#themeToggler, .theme-toggler, #marketThemeToggler, .market-theme-btn');
        if (!toggler) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        window.toggleAdminTheme();
    }, true);

    // If no topbar exists on a custom page, create a standalone floating burger button
    if (!document.querySelector('#sidebarToggler, .sidebar-toggler') && sidebar) {
        const floatingBtn = document.createElement('button');
        floatingBtn.className = 'sidebar-toggler floating-sidebar-toggler';
        floatingBtn.id = 'sidebarToggler';
        floatingBtn.type = 'button';
        floatingBtn.title = 'Toggle Navigation';
        floatingBtn.setAttribute('aria-label', 'Toggle Navigation');
        floatingBtn.innerHTML = '<i class="fas fa-bars"></i>';
        document.body.appendChild(floatingBtn);
    }

    const togglers = document.querySelectorAll('#sidebarToggler, .sidebar-toggler');
    
    // Ensure state matches localStorage on load
    try {
        if (window.innerWidth > 768 && localStorage.getItem('admin_sidebar_collapsed') === '1') {
            adminContainer.classList.add('sidebar-collapsed');
        }
    } catch(e) {}

    // Ensure backdrop element exists
    let backdrop = document.querySelector('.sidebar-backdrop');
    if (!backdrop && adminContainer) {
        backdrop = document.createElement('div');
        backdrop.className = 'sidebar-backdrop';
        adminContainer.appendChild(backdrop);
    }
    if (backdrop) {
        backdrop.addEventListener('click', function() {
            adminContainer.classList.remove('sidebar-mobile-active');
            if (sidebar) sidebar.classList.remove('active');
        });
    }

    // Attach click listeners to all sidebar togglers (burger buttons)
    function handleToggle(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
            if (typeof e.stopImmediatePropagation === 'function') {
                e.stopImmediatePropagation();
            }
        }
        if (window.innerWidth > 768) {
            // Desktop: Toggle collapsed state
            const isCollapsed = adminContainer.classList.toggle('sidebar-collapsed');
            try {
                localStorage.setItem('admin_sidebar_collapsed', isCollapsed ? '1' : '0');
            } catch(err) {}
        } else {
            // Mobile: Toggle slide-in drawer
            const isActive = adminContainer.classList.toggle('sidebar-mobile-active');
            if (sidebar) {
                sidebar.classList.toggle('active', isActive);
            }
        }
    }

    togglers.forEach(function(btn) {
        if (btn.dataset.sidebarBound === '1') return;
        btn.dataset.sidebarBound = '1';
        btn.addEventListener('click', handleToggle, true);
    });

    // On mobile, clicking a navigation link inside the sidebar closes the drawer
    if (sidebar) {
        sidebar.querySelectorAll('a.menu-item, a.submenu-item').forEach(function(link) {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) {
                    adminContainer.classList.remove('sidebar-mobile-active');
                    sidebar.classList.remove('active');
                }
            });
        });
    }

    // Modern Collapsed Tooltip Initializer & Interactive Dock Enhancements
    function initSidebarTooltips() {
        if (!sidebar) return;
        sidebar.querySelectorAll('.menu-item, .logout-btn').forEach(function(el) {
            if (!el.getAttribute('data-tooltip')) {
                const span = el.querySelector('span');
                const text = span ? span.textContent.trim() : (el.getAttribute('title') || '');
                if (text) {
                    el.setAttribute('data-tooltip', text);
                }
            }
        });
        const brandLink = sidebar.querySelector('.sidebar-brand-link');
        if (brandLink && !brandLink.getAttribute('data-tooltip')) {
            const h3 = brandLink.querySelector('h3');
            if (h3) brandLink.setAttribute('data-tooltip', h3.textContent.trim());
        }
        const searchWrap = sidebar.querySelector('.sidebar-search-wrap');
        if (searchWrap && !searchWrap.getAttribute('data-tooltip')) {
            searchWrap.setAttribute('data-tooltip', 'Search Menu');
            searchWrap.addEventListener('click', function(e) {
                if (adminContainer.classList.contains('sidebar-collapsed')) {
                    adminContainer.classList.remove('sidebar-collapsed');
                    try { localStorage.setItem('admin_sidebar_collapsed', '0'); } catch(err) {}
                    const searchInput = document.getElementById('sidebarSearchInput');
                    if (searchInput) {
                        setTimeout(function() { searchInput.focus(); }, 160);
                    }
                }
            });
        }
    }
    initSidebarTooltips();

    // 2. Sidebar Navigation Live Search Filter
    const searchInput = document.getElementById('sidebarSearchInput');
    const clearBtn = document.getElementById('sidebarSearchClear');
    const emptyMsg = document.getElementById('sidebarSearchEmpty');
    const menu = document.getElementById('sidebarMenu') || document.querySelector('.sidebar-menu');

    if (searchInput && menu) {
        searchInput.addEventListener('input', function() {
            const query = this.value.trim().toLowerCase();
            if (clearBtn) {
                clearBtn.style.display = query ? 'flex' : 'none';
            }

            const items = menu.querySelectorAll('li:not(.sidebar-search-empty)');
            let totalMatches = 0;

            if (!query) {
                // Reset all items to default visible state
                items.forEach(function(li) {
                    li.style.display = '';
                    const subLinks = li.querySelectorAll('.submenu-item');
                    subLinks.forEach(function(a) { a.style.display = ''; });
                });
                if (emptyMsg) emptyMsg.style.display = 'none';
                return;
            }

            // Iterate section by section
            let currentHeader = null;
            let currentHeaderHasMatches = false;

            items.forEach(function(li) {
                if (li.classList.contains('menu-header')) {
                    if (currentHeader) {
                        currentHeader.style.display = currentHeaderHasMatches ? '' : 'none';
                    }
                    currentHeader = li;
                    currentHeaderHasMatches = false;
                    return;
                }

                const menuItem = li.querySelector('.menu-item');
                const submenuItems = li.querySelectorAll('.submenu-item');
                let matches = false;

                // Match against main menu item label
                if (menuItem) {
                    const text = menuItem.textContent.toLowerCase();
                    if (text.includes(query)) {
                        matches = true;
                    }
                }

                // Match against submenu items
                if (submenuItems.length > 0) {
                    let subCount = 0;
                    submenuItems.forEach(function(sub) {
                        const subText = sub.textContent.toLowerCase();
                        if (subText.includes(query)) {
                            sub.style.display = '';
                            subCount++;
                            matches = true;
                        } else {
                            sub.style.display = 'none';
                        }
                    });
                    const submenu = li.querySelector('.sidebar-submenu');
                    if (submenu && subCount > 0) {
                        submenu.style.display = 'block';
                    }
                }

                if (matches) {
                    li.style.display = '';
                    currentHeaderHasMatches = true;
                    totalMatches++;
                } else {
                    li.style.display = 'none';
                }
            });

            if (currentHeader) {
                currentHeader.style.display = currentHeaderHasMatches ? '' : 'none';
            }

            if (emptyMsg) {
                emptyMsg.style.display = (totalMatches === 0) ? 'block' : 'none';
            }
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', function() {
                searchInput.value = '';
                searchInput.dispatchEvent(new Event('input'));
                searchInput.focus();
            });
        }
    }

    let lastAdminUnreadCount = -1;
    
    // Start polling for badge updates
    setInterval(updateAdminFloatingBadge, 10000);
    updateAdminFloatingBadge();

    function playAdminChatSound() {
        try {
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            if (!AudioContext) return;
            
            const ctx = new AudioContext();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            
            osc.connect(gain);
            gain.connect(ctx.destination);
            
            osc.type = 'sine';
            osc.frequency.setValueAtTime(880, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(440, ctx.currentTime + 0.1);
            
            gain.gain.setValueAtTime(0.05, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.3);
            
            osc.start();
            osc.stop(ctx.currentTime + 0.3);
        } catch (e) {
            // Ignore audio errors
        }
    }

    function formatTimeForButton(dateString) {
        if (!dateString) return '';
        const lastDate = new Date(dateString);
        if (Number.isNaN(lastDate.getTime())) return '';

        const diffMs = Date.now() - lastDate.getTime();
        const diffMinutes = Math.floor(diffMs / 60000);

        if (diffMinutes < 1) return 'now';
        if (diffMinutes < 60) return `${diffMinutes}m`;
        if (diffMinutes < 1440) return `${Math.floor(diffMinutes / 60)}h`;
        return `${Math.floor(diffMinutes / 1440)}d`;
    }

    function updateAdminFloatingBadge() {
        const badge = document.getElementById('adminFloatingBadge');
        const timestampEl = document.getElementById('adminFloatingTimestamp');
        if (!badge) return;
        
        fetch('../api/get_conversations.php')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.conversations) {
                    let totalUnread = 0;
                    data.conversations.forEach(conv => totalUnread += parseInt(conv.unread_count || 0));
                    
                    if (lastAdminUnreadCount !== -1 && totalUnread > lastAdminUnreadCount) {
                        playAdminChatSound();
                    }
                    lastAdminUnreadCount = totalUnread;
                    
                    badge.textContent = totalUnread > 99 ? '99+' : totalUnread;
                    const hasUnread = totalUnread > 0;
                    badge.style.display = hasUnread ? 'flex' : 'none';
                    
                    const btn = document.querySelector('.admin-floating-chat-btn');
                    if (btn) {
                        if (hasUnread) btn.classList.add('pulse');
                        else btn.classList.remove('pulse');
                    }

                    if (timestampEl && data.conversations.length > 0) {
                        const lastConv = data.conversations[0];
                        if (lastConv.last_message_time) {
                            timestampEl.textContent = formatTimeForButton(lastConv.last_message_time);
                        } else {
                            timestampEl.textContent = '';
                        }
                    } else if (timestampEl) {
                        timestampEl.textContent = '';
                    }
                }
            })
            .catch(err => console.error('Chat badge error:', err));
    }
});

let adminWidgetActiveId = null;
let adminWidgetPollInterval;

function toggleAdminChatWidget() {
    const widget = document.getElementById('adminChatWidget');
    if (!widget) return;

    const isHidden = widget.style.display === 'none' || window.getComputedStyle(widget).display === 'none';
    if (isHidden) {
        widget.style.display = 'flex';
        showAdminConversationList();
    } else {
        widget.style.display = 'none';
        if (adminWidgetPollInterval) clearInterval(adminWidgetPollInterval);
    }
}

function showAdminConversationList() {
    adminWidgetActiveId = null;
    document.getElementById('adminChatBackBtn').style.display = 'none';
    document.getElementById('adminChatTitle').textContent = 'Conversations';
    document.getElementById('adminChatFooter').style.display = 'none';
    
    if (adminWidgetPollInterval) clearInterval(adminWidgetPollInterval);
    
    const body = document.getElementById('adminChatBody');
    body.innerHTML = '<div class="text-center p-3 text-muted">Loading...</div>';
    
    fetch('../api/get_conversations.php')
        .then(r => r.json())
        .then(data => {
            body.innerHTML = '';
            const conversations = (data && data.success && Array.isArray(data.conversations)) ? data.conversations : [];
            if (conversations.length > 0) {
                conversations.forEach(conv => {
                    const div = document.createElement('div');
                    div.className = 'widget-conv-item';
                    // Bold name if unread
                    const nameStyle = conv.unread_count > 0 ? 'font-weight: 800;' : '';
                    div.innerHTML = `
                        <div class="d-flex justify-content-between">
                            <div class="widget-conv-name" style="${nameStyle}">${escapeHtml(conv.counterpart_name || conv.customer_name || 'Guest')}</div>
                            <div class="widget-conv-time">${formatTime(conv.last_message_time)}</div>
                        </div>
                        <div class="widget-conv-preview" style="${nameStyle}">${escapeHtml((conv.channel_label ? conv.channel_label + ' · ' : '') + (conv.last_message_preview || 'No messages'))}</div>
                    `;
                    div.onclick = () => openAdminWidgetChat(conv.id, conv.counterpart_name || conv.customer_name);
                    body.appendChild(div);
                });
            } else {
                body.innerHTML = '<div class="text-center p-3 text-muted">No active conversations</div>';
            }
        })
        .catch(() => {
            body.innerHTML = '<div class="text-center p-3 text-muted">Unable to load conversations</div>';
        });
}

function openAdminWidgetChat(id, name) {
    adminWidgetActiveId = id;
    document.getElementById('adminChatBackBtn').style.display = 'inline-block';
    document.getElementById('adminChatTitle').textContent = name || 'Chat';
    document.getElementById('adminChatFooter').style.display = 'block';
    document.getElementById('adminChatBody').innerHTML = '<div class="text-center p-3 text-muted">Loading messages...</div>';
    
    loadAdminWidgetMessages();
    adminWidgetPollInterval = setInterval(loadAdminWidgetMessages, 3000);
}

function loadAdminWidgetMessages() {
    if (!adminWidgetActiveId) return;
    
    fetch(`../api/get_messages.php?conversation_id=${adminWidgetActiveId}&limit=20`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const body = document.getElementById('adminChatBody');
                const messages = Array.isArray(data.messages) ? data.messages : [];
                // Only clear if loading for the first time or completely replacing
                // Simple approach: replace all content
                body.innerHTML = '<div style="padding: 10px;"></div>'; // spacer
                messages.forEach(msg => {
                    const div = document.createElement('div');
                    div.className = `widget-message ${msg.sender_type === 'customer' ? 'customer' : 'agent'}`;
                    div.innerHTML = `
                        <div>${escapeHtml(msg.message_text)}</div>
                        <div style="font-size: 0.65rem; opacity: 0.7; text-align: right; margin-top: 2px;">
                            ${formatTime(msg.created_at)}
                        </div>
                    `;
                    body.appendChild(div);
                });
                body.scrollTop = body.scrollHeight;
            }
        });
}

async function sendWidgetMessage() {
    const input = document.getElementById('adminWidgetInput');
    if (!input) return;

    const message = input.value.trim();
    if (!message || !adminWidgetActiveId) return;
    
    input.value = '';
    await fetch('../api/send_message.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ conversation_id: adminWidgetActiveId, message: message })
    });
    loadAdminWidgetMessages();
}

function escapeHtml(text) {
    if (!text) return '';
    return text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

function formatTime(str) {
    if (!str) return '';
    const d = new Date(str);
    if (Number.isNaN(d.getTime())) return '';
    return d.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
}
</script>
<?php endif; ?>

<!-- Subscription Upgrade Required Modal -->
<div id="sidebarUpgradeModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.65); backdrop-filter:blur(4px); z-index:99999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#ffffff; border-radius:20px; max-width:480px; width:100%; padding:32px 28px; box-shadow:0 24px 48px rgba(0,0,0,0.25); border:1px solid #eaecf0; text-align:center; position:relative;">
        <button type="button" onclick="closeSidebarUpgradeModal()" style="position:absolute; top:16px; right:16px; border:none; background:#f1f5f9; width:32px; height:32px; border-radius:50%; display:flex; align-items:center; justify-content:center; cursor:pointer; color:#64748b;">
            <i class="fas fa-times"></i>
        </button>
        <div style="width:64px; height:64px; border-radius:50%; background:#fff1f0; border:1.5px solid #fee4e2; display:inline-flex; align-items:center; justify-content:center; color:#b3261e; font-size:1.75rem; margin-bottom:16px;">
            <i class="fas fa-lock"></i>
        </div>
        <h3 id="upgradeModalTitle" style="font-size:1.3rem; font-weight:800; color:#101828; margin:0 0 10px;">Upgrade Required</h3>
        <p id="upgradeModalDesc" style="font-size:0.93rem; color:#475467; margin:0 0 24px; line-height:1.5;">
            This feature is locked on your current plan. Please upgrade your subscription plan to unlock full access.
        </p>
        <div style="display:flex; flex-direction:column; gap:10px;">
            <a id="upgradeModalBtn" href="subscription_plans.php" style="background:#b3261e; color:#ffffff; font-weight:700; padding:12px 24px; border-radius:999px; text-decoration:none; display:inline-flex; align-items:center; justify-content:center; gap:8px; box-shadow:0 4px 14px rgba(179,38,30,0.3);">
                <i class="fas fa-crown"></i> <span>View Plans &amp; Upgrade</span>
            </a>
            <button type="button" onclick="closeSidebarUpgradeModal()" style="background:none; border:none; color:#64748b; font-size:0.88rem; font-weight:600; cursor:pointer; padding:6px;">
                Maybe Later
            </button>
        </div>
    </div>
</div>
<script>
function openSidebarUpgradeModal(e, featureName, requiredPlanName, targetUrl) {
    if (e && e.preventDefault) e.preventDefault();
    const modal = document.getElementById('sidebarUpgradeModal');
    if (!modal) return false;
    const titleEl = document.getElementById('upgradeModalTitle');
    const descEl = document.getElementById('upgradeModalDesc');
    const btnEl = document.getElementById('upgradeModalBtn');
    
    if (titleEl) titleEl.innerText = 'Upgrade to Unlock ' + (featureName || 'Feature');
    if (descEl) descEl.innerHTML = 'The feature <strong>' + (featureName || 'this module') + '</strong> requires an active <strong>' + (requiredPlanName || 'higher tier') + '</strong> subscription. Upgrade your shop plan to gain instant access.';
    if (btnEl) btnEl.href = targetUrl || 'subscription_plans.php';
    modal.style.display = 'flex';
    return false;
}
function closeSidebarUpgradeModal() {
    const modal = document.getElementById('sidebarUpgradeModal');
    if (modal) modal.style.display = 'none';
}
window.addEventListener('click', function(e) {
    const modal = document.getElementById('sidebarUpgradeModal');
    if (modal && e.target === modal) closeSidebarUpgradeModal();
});
</script>

<?php require_once __DIR__ . '/shop_owner_tutorial_modal.php'; ?>
<?php require_once __DIR__ . '/../includes/popup_alert.php'; ?>
<?php require_once __DIR__ . '/../includes/christmas_theme.php'; ?>
