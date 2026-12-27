<!-- META DATA -->
<meta charset="UTF-8">
<meta name='viewport' content='width=device-width, initial-scale=1.0, user-scalable=0'>
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="description" content="{{ setting()->name }} — لوحة إدارة منظومة بنوك الدم">
<meta name="author" content="{{ setting()->name }}">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="keywords" content="{{ setting()->name }}, وصلة دم, بنوك الدم, إدارة الدم, مشتقات الدم, تبرع بالدم">

<!-- FAVICON -->
<link rel="shortcut icon" type="image/x-icon" href="{{ setting()->fav_icon ? get_file(setting()->fav_icon) : asset('Site/assets/img/favicon.png') }}" />

<!-- TITLE -->
<title>{{ setting()->name }} — لوحة التحكم</title>

<!-- BOOTSTRAP CSS -->
<link href="{{url('Admin')}}/assets/plugins/bootstrap/css/bootstrap.min.css" rel="stylesheet" />

<!-- STYLE CSS -->
<link href="{{url('Admin')}}/assets/css-rtl/style.css" rel="stylesheet" />
<link href="{{url('Admin')}}/assets/css-rtl/skin-modes.css" rel="stylesheet" />
<link href="{{url('Admin')}}/assets/css-rtl/dark-style.css" rel="stylesheet" />

<!-- SIDE-MENU CSS -->
<link href="{{url('Admin')}}/assets/css-rtl/sidemenu.css" rel="stylesheet">

<!-- PERFECT SCROLL CSS -->
<link href="{{url('Admin')}}/assets/plugins/p-scroll/perfect-scrollbar.css" rel="stylesheet" />

<!-- CUSTOM SCROLL BAR CSS -->
<link href="{{url('Admin')}}/assets/plugins/scroll-bar/jquery.mCustomScrollbar.css" rel="stylesheet" />

<!-- FONT-ICONS CSS -->
<link href="{{url('Admin')}}/assets/css/icons.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

<!-- SIDEBAR CSS -->
<link href="{{url('Admin')}}/assets/plugins/sidebar/sidebar.css" rel="stylesheet">

<!-- COLOR SKIN CSS -->
<link id="theme" rel="stylesheet" type="text/css" media="all" href="{{url('Admin')}}/assets/colors/color1.css" />

<!-- SWEETALERT2 CSS -->
<link rel="stylesheet" href="{{url('Admin')}}/assets/plugins/sweetalert2/sweetalert2.min.css">

<!-- TOASTIFY CSS -->
<link rel="stylesheet" type="text/css" href="{{url('Admin')}}/assets/plugins/toastify/toastify.min.css">

<!-- SELECT2 CSS -->
<link href="{{url('Admin')}}/assets/plugins/select2/select2.min.css" rel="stylesheet" />

<!-- INTERNAL DATA TABLE CSS -->
<link href="{{url('Admin')}}/assets/plugins/datatable/dataTables.bootstrap4.min.css" rel="stylesheet" />
<link href="{{url('Admin')}}/assets/plugins/datatable/responsivebootstrap4.min.css" rel="stylesheet" />
<link href="{{url('Admin')}}/assets/plugins/datatable/fileexport/buttons.bootstrap4.min.css" rel="stylesheet" />

<!-- Cairo Font with Preconnect -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">

@stack('admin_css')

<style>
    /* ==========================================================================
       1. Typography & Global Waslet Dam Design Variables
       ========================================================================== */
    * {
        font-family: 'Cairo', sans-serif;
    }

    :root {
        --primary-color: #C62828;
        --primary-hover: #A51D1D;
        --primary-active: #8E1717;
        --primary-light: #FEF2F2;
        --primary-subtle: #FEE2E2;
        --primary-border: #FECACA;
        --primary-dark: #991B1B;
        --primary-darker: #1E293B;
        --primary-text: #0F172A;
        --primary-header: #1E293B;
        --primary-shadow: rgba(198, 40, 40, 0.28);
    }

    body {
        background-color: #F8FAFC !important;
        color: #1E293B;
    }

    /* ==========================================================================
       2. Brand Accent & Buttons
       ========================================================================== */
    .bg-primary {
        background-color: #C62828 !important;
    }

    .text-primary {
        color: #C62828 !important;
    }

    .border-primary {
        border-color: #C62828 !important;
    }

    .btn-primary {
        background: linear-gradient(135deg, #C62828 0%, #B91C1C 100%) !important;
        border-color: #C62828 !important;
        color: #ffffff !important;
        box-shadow: 0 4px 12px rgba(198, 40, 40, 0.26) !important;
        transition: all 0.2s ease-in-out !important;
    }

    .btn-primary:hover,
    .btn-primary:focus,
    .btn-primary:active {
        background: linear-gradient(135deg, #A51D1D 0%, #991B1B 100%) !important;
        border-color: #991B1B !important;
        color: #ffffff !important;
        box-shadow: 0 6px 16px rgba(198, 40, 40, 0.38) !important;
        transform: translateY(-1px);
    }

    .btn-primary-light {
        background-color: #FEF2F2 !important;
        color: #991B1B !important;
        border: 1px solid #FECACA !important;
        font-weight: 700;
        transition: all 0.2s ease-in-out !important;
    }

    .btn-primary-light:hover {
        background-color: #C62828 !important;
        color: #ffffff !important;
        border-color: #C62828 !important;
    }

    /* Custom Table Action Buttons */
    .btn-bulk-delete {
        background-color: #FFF1F2 !important;
        border: 1.5px solid #FDA4AF !important;
        color: #BE123C !important;
        font-weight: 700 !important;
        transition: all 0.2s ease-in-out !important;
    }
    .btn-bulk-delete i {
        color: #BE123C !important;
        transition: color 0.2s ease-in-out !important;
    }
    .btn-bulk-delete:hover,
    .btn-bulk-delete:focus,
    .btn-bulk-delete:active {
        background-color: #DC2626 !important;
        border-color: #DC2626 !important;
        color: #ffffff !important;
        box-shadow: 0 4px 12px rgba(220, 38, 38, 0.28) !important;
        transform: translateY(-1px);
    }
    .btn-bulk-delete:hover i,
    .btn-bulk-delete:focus i,
    .btn-bulk-delete:active i {
        color: #ffffff !important;
    }

    .btn-action-edit,
    .btn-action-delete,
    .btn-action-view {
        min-width: 34px;
        height: 32px;
        border-radius: 8px !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 9px !important;
        transition: all 0.2s ease-in-out !important;
    }

    .btn-action-edit {
        background-color: #2563EB !important;
        border: 1px solid #2563EB !important;
        color: #ffffff !important;
        box-shadow: 0 2px 6px rgba(37, 99, 235, 0.22);
    }
    .btn-action-edit:hover,
    .btn-action-edit:focus {
        background-color: #1D4ED8 !important;
        border-color: #1D4ED8 !important;
        color: #ffffff !important;
        box-shadow: 0 4px 10px rgba(37, 99, 235, 0.36) !important;
        transform: translateY(-1px);
    }

    .btn-action-delete {
        background-color: #FEF2F2 !important;
        border: 1px solid #FECACA !important;
        color: #DC2626 !important;
    }
    .btn-action-delete:hover,
    .btn-action-delete:focus {
        background-color: #DC2626 !important;
        border-color: #DC2626 !important;
        color: #ffffff !important;
        box-shadow: 0 4px 10px rgba(220, 38, 38, 0.34) !important;
        transform: translateY(-1px);
    }

    .btn-action-hours {
        background-color: #F59E0B !important;
        border-color: #D97706 !important;
        color: #ffffff !important;
        transition: all 0.2s ease-in-out;
    }
    .btn-action-hours:hover {
        background-color: #D97706 !important;
        border-color: #B45309 !important;
        color: #ffffff !important;
        box-shadow: 0 4px 10px rgba(245, 158, 11, 0.38) !important;
    }

    .btn-action-details {
        background-color: #7C3AED !important;
        border-color: #6D28D9 !important;
        color: #ffffff !important;
        transition: all 0.2s ease-in-out;
    }
    .btn-action-details:hover {
        background-color: #6D28D9 !important;
        border-color: #5B21B6 !important;
        color: #ffffff !important;
        box-shadow: 0 4px 10px rgba(124, 58, 237, 0.38) !important;
    }

    .btn-action-view {
        background-color: #0284C7 !important;
        border-color: #0369A1 !important;
        color: #ffffff !important;
        transition: all 0.2s ease-in-out;
    }
    .btn-action-view:hover {
        background-color: #0369A1 !important;
        border-color: #075985 !important;
        color: #ffffff !important;
        box-shadow: 0 4px 10px rgba(2, 132, 199, 0.38) !important;
    }

    /* ==========================================================================
       3. Sidebar Active & Hover States
       ========================================================================== */
    .app-sidebar {
        border-left: 1px solid #E2E8F0 !important;
        box-shadow: -4px 0 20px rgba(15, 23, 42, 0.04) !important;
    }

    .side-menu__item {
        border-radius: 0 8px 8px 0;
        transition: all 0.2s ease;
    }

    .side-menu__item.active,
    .side-menu__item:hover {
        background: #FEF2F2 !important;
        color: #991B1B !important;
        border-right: 4px solid #C62828 !important;
        font-weight: 700 !important;
    }

    .side-menu__item.active .side-menu__icon,
    .side-menu__item:hover .side-menu__icon {
        color: #C62828 !important;
    }

    .side-menu__item.active:after,
    .side-menu__item:hover:after {
        background: #C62828 !important;
        width: 3px !important;
    }

    .side-menu__item.active:before,
    .side-menu__item:hover:before,
    .slide-item.active:before,
    .slide-item:hover:before {
        background: #C62828 !important;
        border-color: #C62828 !important;
    }

    .slide.submenu.is-expanded a.active,
    .slide.submenu.is-expanded a:hover {
        color: #991B1B !important;
        font-weight: 700 !important;
    }

    .side-menu .side-menu__icon {
        font-size: 20px;
        font-weight: 500;
        color: #64748B;
    }

    /* ==========================================================================
       4. Breadcrumbs & Page Titles
       ========================================================================== */
    .page-title {
        color: #0F172A !important;
        font-weight: 800 !important;
    }

    .breadcrumb-item a {
        color: #64748B !important;
        font-weight: 600 !important;
        text-decoration: none !important;
        transition: color 0.2s ease !important;
    }

    .breadcrumb-item a:hover {
        color: #C62828 !important;
    }

    .breadcrumb-item.active {
        color: #991B1B !important;
        font-weight: 700 !important;
    }

    .breadcrumb-item + .breadcrumb-item::before {
        color: #CBD5E1 !important;
    }

    /* ==========================================================================
       5. Cards & Containers
       ========================================================================== */
    .card {
        border: 1px solid #E2E8F0 !important;
        border-radius: 14px !important;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04) !important;
    }

    .card-header {
        background-color: #ffffff !important;
        border-bottom: 1px solid #F1F5F9 !important;
        padding: 18px 24px !important;
        border-radius: 14px 14px 0 0 !important;
    }

    .card-title {
        color: #0F172A !important;
        font-weight: 800 !important;
        font-size: 16.5px !important;
    }

    /* ==========================================================================
       6. Tables & DataTables (Deep Medical Slate Header + Crimson Accent)
       ========================================================================== */
    .table-primary,
    .table-primary > th,
    .table-primary > td,
    .table-primary tbody + tbody,
    .table-hover .table-primary:hover,
    .table-hover .table-primary:hover > td,
    .table-hover .table-primary:hover > th {
        background-color: transparent !important;
        color: inherit !important;
    }

    table thead th,
    table thead tr th,
    table.dataTable thead th,
    .modern-admin-table thead th,
    .table thead th,
    .table thead.bg-light th,
    thead.admin-table-header th,
    thead.bg-light th,
    thead th {
        background: #1E293B !important;
        background-color: #1E293B !important;
        background-image: none !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        font-size: 13px !important;
        border-bottom: 2.5px solid #C62828 !important;
        border-top: none !important;
        border-left: none !important;
        border-right: none !important;
        padding: 14px 16px !important;
        letter-spacing: 0.2px;
        white-space: nowrap;
        vertical-align: middle !important;
    }

    table thead th,
    table thead th *,
    table thead tr th,
    table thead tr th *,
    table.dataTable thead th,
    table.dataTable thead th *,
    thead.admin-table-header th,
    thead.admin-table-header th *,
    .table thead th,
    .table thead th * {
        color: #ffffff !important;
    }

    table thead input[type="checkbox"],
    table tbody input[type="checkbox"] {
        accent-color: #C62828 !important;
        transform: scale(1.15);
        cursor: pointer;
    }

    table.dataTable thead .sorting:before,
    table.dataTable thead .sorting:after,
    table.dataTable thead .sorting_asc:before,
    table.dataTable thead .sorting_asc:after,
    table.dataTable thead .sorting_desc:before,
    table.dataTable thead .sorting_desc:after {
        color: #FCA5A5 !important;
        opacity: 0.85 !important;
    }

    table tbody tr {
        background-color: #ffffff !important;
        transition: background-color 0.15s ease-in-out;
    }

    table.table-striped tbody tr:nth-of-type(odd) {
        background-color: #F8FAFC !important;
    }

    table tbody tr:hover,
    table.dataTable tbody tr:hover {
        background-color: #FEF2F2 !important;
    }

    table tbody td,
    table.dataTable tbody td {
        color: #1E293B !important;
        font-size: 13.5px !important;
        border-top: 1px solid #F1F5F9 !important;
        border-bottom: 1px solid #F1F5F9 !important;
        padding: 13px 16px !important;
        vertical-align: middle !important;
    }

    div#exportexample_wrapper {
        width: 100%;
    }

    div#exportexample_filter {
        display: inline-block;
        float: left;
    }

    .dataTables_wrapper .dataTables_filter input {
        border: 1px solid #CBD5E1 !important;
        border-radius: 8px !important;
        padding: 6px 14px !important;
        background: #F8FAFC !important;
        color: #1E293B !important;
        transition: all 0.2s ease;
    }

    .dataTables_wrapper .dataTables_filter input:focus {
        border-color: #C62828 !important;
        box-shadow: 0 0 0 3px rgba(198, 40, 40, 0.16) !important;
        background: #ffffff !important;
        outline: none !important;
    }

    .dataTables_wrapper .dataTables_length select {
        border: 1px solid #CBD5E1 !important;
        border-radius: 8px !important;
        padding: 5px 14px !important;
        min-width: 78px !important;
        background: #F8FAFC !important;
        color: #1E293B !important;
    }

    .dataTables_wrapper .dataTables_info {
        color: #475569 !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        padding-top: 12px !important;
    }

    /* DataTables Pagination Styling */
    .dataTables_paginate {
        margin-top: 15px !important;
        display: flex !important;
        justify-content: flex-end !important;
        align-items: center !important;
    }

    .dataTables_paginate .pagination {
        margin: 0 !important;
        display: flex !important;
        align-items: center !important;
    }

    .page-item.active .page-link {
        background: linear-gradient(135deg, #C62828 0%, #991B1B 100%) !important;
        border-color: #C62828 !important;
        color: #ffffff !important;
        box-shadow: 0 3px 10px rgba(198, 40, 40, 0.32) !important;
        font-weight: 700 !important;
    }

    .page-item .page-link {
        color: #1E293B !important;
        border: 1px solid #E2E8F0 !important;
        border-radius: 8px !important;
        margin: 0 3px !important;
        padding: 6px 14px !important;
        background: #ffffff !important;
        font-weight: 600 !important;
        font-size: 13px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        min-width: 36px;
        transition: all 0.2s ease !important;
    }

    .page-item:not(.active):not(.disabled) .page-link:hover {
        background-color: #FEF2F2 !important;
        border-color: #FECACA !important;
        color: #991B1B !important;
    }

    .page-item.disabled .page-link {
        color: #94A3B8 !important;
        background-color: #F8FAFC !important;
        border-color: #E2E8F0 !important;
        cursor: not-allowed !important;
        opacity: 0.65 !important;
    }

    .dataTables_paginate .page-item.previous .page-link,
    .dataTables_paginate .page-item.next .page-link {
        padding: 6px 16px !important;
        font-weight: 700 !important;
    }

    /* Export Buttons & Colvis */
    .dt-buttons {
        display: inline-flex !important;
        flex-wrap: wrap !important;
        gap: 6px !important;
        margin-bottom: 12px !important;
    }

    .dt-button,
    .dt-buttons .btn {
        background: #FEF2F2 !important;
        color: #991B1B !important;
        border: 1px solid #FECACA !important;
        font-weight: 700 !important;
        font-size: 12.5px !important;
        border-radius: 8px !important;
        padding: 6px 14px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        transition: all 0.2s ease !important;
    }

    .dt-button:hover,
    .dt-buttons .btn:hover {
        background: #1E293B !important;
        color: #ffffff !important;
        border-color: #1E293B !important;
    }

    /* Colvis Dropdown & Collections */
    div.dt-button-collection,
    ul.dt-button-collection,
    div.dt-button-collection.dropdown-menu,
    ul.dt-button-collection.dropdown-menu {
        display: block !important;
        position: absolute !important;
        direction: rtl !important;
        text-align: right !important;
        z-index: 99999 !important;
        background: #ffffff !important;
        border: 1.5px solid #FECACA !important;
        border-radius: 12px !important;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.18) !important;
        padding: 8px 10px !important;
        min-width: 220px !important;
        max-width: 320px !important;
        max-height: 420px !important;
        overflow-y: auto !important;
        box-sizing: border-box !important;
    }

    div.dt-button-collection .dt-button,
    ul.dt-button-collection .dt-button,
    div.dt-button-collection a.dropdown-item,
    ul.dt-button-collection li a,
    ul.dt-button-collection a.dt-button {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        width: 100% !important;
        padding: 9px 14px !important;
        margin: 3px 0 !important;
        border-radius: 8px !important;
        font-size: 13.5px !important;
        font-weight: 600 !important;
        font-family: 'Cairo', sans-serif !important;
        color: #1E293B !important;
        background: #F8FAFC !important;
        border: 1px solid #E2E8F0 !important;
        cursor: pointer !important;
        text-align: right !important;
        transition: all 0.2s ease !important;
        box-sizing: border-box !important;
    }

    div.dt-button-collection .dt-button:hover,
    ul.dt-button-collection .dt-button:hover,
    div.dt-button-collection a.dropdown-item:hover,
    ul.dt-button-collection li a:hover,
    ul.dt-button-collection a.dt-button:hover {
        background: #FEF2F2 !important;
        color: #991B1B !important;
        border-color: #FECACA !important;
        transform: translateX(-2px);
    }

    div.dt-button-collection .dt-button.active,
    ul.dt-button-collection .dt-button.active,
    div.dt-button-collection a.dropdown-item.active,
    ul.dt-button-collection li.active a,
    ul.dt-button-collection a.dt-button.active {
        background: #C62828 !important;
        color: #ffffff !important;
        border-color: #C62828 !important;
        box-shadow: 0 3px 8px rgba(198, 40, 40, 0.25) !important;
    }

    div.dt-button-collection .dt-button.active span,
    ul.dt-button-collection .dt-button.active span,
    ul.dt-button-collection li.active a span {
        color: #ffffff !important;
        font-weight: 700 !important;
    }

    div.dt-button-collection .dt-button.active::after {
        content: "✓";
        font-size: 14px;
        font-weight: 800;
        color: #ffffff;
        margin-right: 8px;
    }

    div.dt-button-collection .dt-button:not(.active)::after {
        content: "✕";
        font-size: 11px;
        font-weight: 700;
        color: #94A3B8;
        margin-right: 8px;
    }

    div.dt-button-background {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        width: 100% !important;
        height: 100% !important;
        z-index: 99990 !important;
        background: rgba(15, 23, 42, 0.06) !important;
    }

    /* ==========================================================================
       7. Universal Navigation & Tabs (Pills & Tabs)
       ========================================================================== */
    .nav-tabs,
    .nav-pills,
    .booking-filter-tabs,
    .settings-nav-tabs,
    .policy-nav-tabs {
        background: #F8FAFC !important;
        border: 1px solid #E2E8F0 !important;
        border-radius: 12px !important;
        padding: 6px !important;
        gap: 8px;
    }

    .nav-tabs .nav-link,
    .nav-pills .nav-link,
    .booking-filter-tabs .nav-link,
    .settings-nav-tabs .nav-link,
    .policy-nav-tabs .nav-link {
        background: #ffffff !important;
        color: #475569 !important;
        border: 1px solid #E2E8F0 !important;
        border-radius: 8px !important;
        font-weight: 700 !important;
        padding: 10px 18px !important;
        transition: all 0.2s ease-in-out !important;
        text-decoration: none !important;
    }

    .nav-tabs .nav-link:hover,
    .nav-pills .nav-link:hover,
    .booking-filter-tabs .nav-link:hover,
    .settings-nav-tabs .nav-link:hover,
    .policy-nav-tabs .nav-link:hover {
        background: #FEF2F2 !important;
        color: #991B1B !important;
        border-color: #FECACA !important;
    }

    .nav-tabs .nav-link.active,
    .nav-pills .nav-link.active,
    .nav-tabs .nav-item.show .nav-link,
    .booking-filter-tabs .nav-link.active,
    .settings-nav-tabs .nav-link.active,
    .policy-nav-tabs .nav-link.active {
        background: linear-gradient(135deg, #1E293B 0%, #991B1B 100%) !important;
        color: #ffffff !important;
        border-color: #991B1B !important;
        box-shadow: 0 4px 12px rgba(153, 27, 27, 0.25) !important;
    }

    .nav-tabs .nav-link.active i,
    .nav-pills .nav-link.active i,
    .booking-filter-tabs .nav-link.active i,
    .settings-nav-tabs .nav-link.active i,
    .policy-nav-tabs .nav-link.active i {
        color: #FCA5A5 !important;
    }

    /* ==========================================================================
       8. Forms, Select2, and Modals
       ========================================================================== */
    .form-control:focus {
        border-color: #C62828 !important;
        box-shadow: 0 0 0 0.2rem rgba(198, 40, 40, 0.18) !important;
    }

    .form-control-solid {
        background-color: #F8FAFC;
        border-color: #E2E8F0;
        color: #1E293B;
        transition: all .15s ease-in-out;
    }

    .form-control-solid:focus {
        background-color: #ffffff;
        border-color: #C62828 !important;
    }

    /* Global Select2 Styling */
    .select2-container {
        width: 100% !important;
    }

    .select2-container--default .select2-selection--single {
        height: 44px !important;
        border: 1px solid #CBD5E1 !important;
        border-radius: 8px !important;
        padding: 8px 12px !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 26px !important;
        font-size: 14px !important;
        color: #1E293B !important;
        padding-right: 6px !important;
        padding-left: 24px !important;
        display: block !important;
    }

    select.filter-select-active,
    .select2-container.filter-select-active .select2-selection--single {
        border-color: #C62828 !important;
        background-color: #FEF2F2 !important;
        box-shadow: 0 0 0 2px rgba(198, 40, 40, 0.14) !important;
    }

    select.filter-select-active,
    .select2-container.filter-select-active .select2-selection--single .select2-selection__rendered {
        color: #991B1B !important;
        font-weight: 700 !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 42px !important;
    }

    .select2-container--default .select2-results__option--highlighted[aria-selected],
    .select2-container--default .select2-results__option--highlighted,
    .select2-container--default .select2-results__option:hover {
        background-color: #C62828 !important;
        color: #ffffff !important;
    }

    .select2-container--default .select2-results__option[aria-selected="true"],
    .select2-container--default .select2-results__option--selected {
        background-color: #FEE2E2 !important;
        color: #991B1B !important;
        font-weight: 700 !important;
    }

    .select2-container--default .select2-results__option[aria-selected="true"].select2-results__option--highlighted {
        background-color: #991B1B !important;
        color: #ffffff !important;
    }

    .select2-container--default .select2-selection--single:focus,
    .select2-container--default.select2-container--focus .select2-selection--multiple,
    .select2-container--default.select2-container--open .select2-selection--single {
        border-color: #C62828 !important;
        box-shadow: 0 0 0 3px rgba(198, 40, 40, 0.15) !important;
    }

    select.select2-hidden-accessible,
    select.form-control.select2-hidden-accessible {
        display: none !important;
        position: absolute !important;
        width: 1px !important;
        height: 1px !important;
        padding: 0 !important;
        margin: -1px !important;
        overflow: hidden !important;
        clip: rect(0, 0, 0, 0) !important;
        border: 0 !important;
        opacity: 0 !important;
        pointer-events: none !important;
    }

    .select2-dropdown {
        z-index: 1060 !important;
        border: 1px solid #FECACA !important;
        border-radius: 8px !important;
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.15) !important;
    }

    .select2-search--dropdown .select2-search__field {
        font-family: 'Cairo', sans-serif !important;
        border: 1px solid #C62828 !important;
        border-radius: 6px !important;
        padding: 8px 12px !important;
        outline: none !important;
    }

    #Modal .modal-dialog {
        max-width: 900px !important;
    }

    .badge-primary-light {
        background-color: #FEF2F2 !important;
        color: #991B1B !important;
        border: 1px solid #FECACA !important;
        font-size: 11px;
        padding: 5px 10px;
        border-radius: 6px;
        font-weight: 700;
    }

    /* ==========================================================================
       9. Table Images Hover Zoom
       ========================================================================== */
    .table-img-link {
        display: inline-block;
        position: relative;
        cursor: pointer;
        text-decoration: none;
        z-index: 1;
        margin: 0 !important;
        padding: 0 !important;
        line-height: 0;
        transition: transform 0.25s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    .table-img-link:hover {
        transform: scale(2);
        z-index: 99999 !important;
    }

    .table-img-link:hover img,
    .table-img-link:hover .table-img {
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.32) !important;
        background-color: #ffffff !important;
        border-radius: 8px !important;
    }

    table.dataTable tbody td {
        overflow: visible !important;
        vertical-align: middle !important;
    }

    table td img,
    .table-img {
        transition: transform 0.25s cubic-bezier(0.175, 0.885, 0.32, 1.275), box-shadow 0.25s ease;
        cursor: pointer;
        border-radius: 8px !important;
        margin: 0 !important;
        padding: 0 !important;
        display: block;
    }

    table td img:hover,
    .table-img:hover {
        transform: scale(2);
        z-index: 99999 !important;
        position: relative;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.32) !important;
        background-color: #ffffff !important;
    }

    .img {
        width: 60px !important;
        height: 44px !important;
        border-radius: 8px !important;
        object-fit: cover !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .no-zoom,
    .no-zoom:hover {
        transform: none !important;
        transition: none !important;
        box-shadow: none !important;
        cursor: default !important;
    }

    /* ==========================================================================
       10. Universal Form Controls, Checkboxes & Switches
       ========================================================================== */
    select.form-control,
    .form-select {
        cursor: pointer;
    }

    select.form-control:focus,
    .form-select:focus {
        border-color: #C62828 !important;
        box-shadow: 0 0 0 3px rgba(198, 40, 40, 0.16) !important;
        outline: none !important;
    }

    select.form-control option:checked,
    select option:checked {
        background-color: #C62828 !important;
        color: #ffffff !important;
        font-weight: 700;
    }

    input[type="checkbox"],
    input[type="radio"] {
        accent-color: #C62828 !important;
    }

    .custom-checkbox .custom-control-label {
        cursor: pointer;
        user-select: none;
    }

    .custom-checkbox .custom-control-label::before {
        border-radius: 6px !important;
        border: 2px solid #CBD5E1 !important;
        background-color: #ffffff !important;
        width: 1.25rem !important;
        height: 1.25rem !important;
        top: 0.125rem !important;
        transition: all 0.2s ease-in-out !important;
    }

    .custom-checkbox .custom-control-label::after {
        top: 0.125rem !important;
        width: 1.25rem !important;
        height: 1.25rem !important;
    }

    .custom-checkbox .custom-control-input:checked ~ .custom-control-label::before {
        border-color: #C62828 !important;
        background-color: #C62828 !important;
        box-shadow: 0 2px 6px rgba(198, 40, 40, 0.35) !important;
    }

    .custom-control-input:checked ~ .custom-control-label::before,
    .custom-radio .custom-control-input:checked ~ .custom-control-label::before {
        border-color: #C62828 !important;
        background-color: #C62828 !important;
        box-shadow: 0 2px 6px rgba(198, 40, 40, 0.3) !important;
    }

    .custom-control.custom-switch {
        display: inline-flex;
        align-items: center;
        padding-right: 3.1rem !important;
        padding-left: 0 !important;
        min-height: 1.5rem;
    }

    .custom-control.custom-switch .custom-control-label {
        position: relative;
        cursor: pointer;
        user-select: none;
        padding-right: 0.4rem;
    }

    .custom-control.custom-switch .custom-control-label::before {
        right: -3.1rem !important;
        left: auto !important;
        width: 2.6rem !important;
        height: 1.4rem !important;
        border-radius: 999px !important;
        top: 0.05rem !important;
        border: none !important;
        background-color: #CBD5E1 !important;
        transition: background-color 0.2s ease !important;
    }

    .custom-control.custom-switch .custom-control-label::after {
        right: -1.82rem !important;
        left: auto !important;
        top: 0.2rem !important;
        width: 1.1rem !important;
        height: 1.1rem !important;
        border-radius: 50% !important;
        background-color: #ffffff !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
        transition: transform 0.2s ease !important;
    }

    .custom-control.custom-switch .custom-control-input:checked ~ .custom-control-label::before {
        background-color: #059669 !important;
        box-shadow: 0 2px 8px rgba(5, 150, 105, 0.35) !important;
    }

    .custom-control.custom-switch .custom-control-input:checked ~ .custom-control-label::after {
        transform: translateX(-1.12rem) !important;
    }

    .custom-switch-input:checked ~ .custom-switch-indicator {
        background: #059669 !important;
        border-color: #059669 !important;
    }

    .custom-switch-input:checked ~ .custom-switch-description {
        color: #065F46 !important;
        font-weight: 700 !important;
    }

    .toggle-switch-card {
        background: #F8FAFC;
        border: 1.5px solid #E2E8F0 !important;
        border-radius: 12px !important;
        cursor: pointer;
        transition: all 0.22s ease-in-out;
        user-select: none;
        margin-bottom: 0;
        width: 100%;
    }

    .toggle-switch-card:hover {
        border-color: #CBD5E1 !important;
    }

    .toggle-switch-card .toggle-status-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: #E2E8F0;
        color: #64748B;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
        transition: all 0.22s ease;
    }

    .toggle-switch-card:has(.switch-btn-input:checked),
    .toggle-switch-card.is-checked {
        border-color: #6EE7B7 !important;
        background: #ECFDF5 !important;
        box-shadow: 0 4px 12px rgba(5, 150, 105, 0.1) !important;
    }

    .toggle-switch-card:has(.switch-btn-input:checked) .toggle-status-icon,
    .toggle-switch-card.is-checked .toggle-status-icon {
        background: #059669;
        color: #ffffff;
    }

    .custom-switch-btn {
        position: relative;
        display: inline-block;
        width: 50px;
        height: 28px;
        flex-shrink: 0;
        margin: 0 !important;
        cursor: pointer;
    }

    .custom-switch-btn .switch-btn-input {
        opacity: 0;
        width: 0;
        height: 0;
        position: absolute;
    }

    .custom-switch-btn .switch-btn-slider {
        position: absolute;
        cursor: pointer;
        inset: 0;
        background-color: #CBD5E1;
        transition: .25s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 999px;
        margin: 0 !important;
    }

    .custom-switch-btn .switch-btn-slider:before {
        position: absolute;
        content: "";
        height: 22px;
        width: 22px;
        left: 3px;
        bottom: 3px;
        background-color: #ffffff;
        transition: .25s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 50%;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.22);
    }

    .custom-switch-btn .switch-btn-input:checked + .switch-btn-slider {
        background-color: #059669 !important;
        box-shadow: 0 2px 8px rgba(5, 150, 105, 0.36) !important;
    }

    .custom-switch-btn .switch-btn-input:checked + .switch-btn-slider:before {
        transform: translateX(22px);
    }

    .btn-outline-primary {
        color: #991B1B !important;
        border-color: #C62828 !important;
        background-color: transparent !important;
        font-weight: 600 !important;
        transition: all 0.2s ease-in-out !important;
    }

    .btn-outline-primary:hover,
    .btn-outline-primary:focus,
    .btn-outline-primary:active {
        color: #ffffff !important;
        background-color: #C62828 !important;
        border-color: #C62828 !important;
        box-shadow: 0 3px 8px rgba(198, 40, 40, 0.35) !important;
    }

    /* Back To Top Button */
    #back-to-top {
        background: #C62828 !important;
        color: #ffffff !important;
        border: 2px solid #C62828 !important;
        box-shadow: 0 4px 14px rgba(198, 40, 40, 0.35) !important;
        transition: all 0.25s ease-in-out !important;
    }

    #back-to-top:hover {
        background: #1E293B !important;
        border-color: #1E293B !important;
        color: #ffffff !important;
        transform: translateY(-3px);
    }

    #back-to-top i {
        color: #ffffff !important;
    }

    /* Footer Project Name Link */
    .footer a {
        color: #C62828 !important;
        font-weight: 700 !important;
        text-decoration: none !important;
        transition: color 0.2s ease !important;
    }

    .footer a:hover {
        color: #991B1B !important;
        text-decoration: underline !important;
    }

    /* ==========================================================================
       11. ApexCharts RTL & Legend Alignment Fixes
       ========================================================================== */
    .apexcharts-canvas {
        direction: rtl !important;
    }

    .apexcharts-legend {
        display: flex !important;
        flex-wrap: wrap !important;
        justify-content: center !important;
        gap: 8px !important;
        direction: rtl !important;
        padding: 4px 10px !important;
    }

    .apexcharts-legend-series {
        display: inline-flex !important;
        align-items: center !important;
        margin: 3px 6px !important;
    }

    .apexcharts-legend-marker {
        margin-left: 8px !important;
        margin-right: 0 !important;
        flex-shrink: 0;
    }

    .apexcharts-legend-text {
        font-family: 'Cairo', sans-serif !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        padding-left: 0 !important;
    }

    /* ==========================================================================
       12. Medical ECG Heartbeat Global & Modal Loader
       ========================================================================== */
    #global-loader {
        display: none;
        position: fixed;
        z-index: 50000 !important;
        inset: 0;
        background: rgba(15, 23, 42, 0.68) !important;
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        align-items: center;
        justify-content: center;
        flex-direction: column;
        gap: 0;
    }
    #global-loader.active {
        display: flex !important;
    }

    .gl-box {
        background: rgba(255, 255, 255, 0.98);
        border-radius: 22px;
        padding: 30px 44px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 12px;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.34), 0 0 0 1px rgba(198, 40, 40, 0.18);
        animation: gl-pop 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
    }
    @keyframes gl-pop {
        from { transform: scale(0.86); opacity: 0; }
        to   { transform: scale(1);    opacity: 1; }
    }

    .wd-ecg-wrap {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    .wd-drop-pulse {
        animation: wd-heartbeat 1.3s ease-in-out infinite;
        filter: drop-shadow(0 6px 14px rgba(198, 40, 40, 0.36));
    }

    @keyframes wd-heartbeat {
        0%, 100% { transform: scale(1); }
        14% { transform: scale(1.16); }
        28% { transform: scale(0.98); }
        42% { transform: scale(1.12); }
        70% { transform: scale(1); }
    }

    .wd-ecg-svg {
        display: block;
        overflow: visible;
    }

    .wd-ecg-track {
        stroke: #FEE2E2;
        stroke-width: 2.6;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .wd-ecg-line {
        stroke: #C62828;
        stroke-width: 3;
        stroke-linecap: round;
        stroke-linejoin: round;
        stroke-dasharray: 280;
        stroke-dashoffset: 280;
        animation: wd-ecg-draw 1.45s cubic-bezier(0.4, 0, 0.2, 1) infinite;
        filter: drop-shadow(0 0 6px rgba(198, 40, 40, 0.45));
    }

    @keyframes wd-ecg-draw {
        0%   { stroke-dashoffset: 280; opacity: 0.35; }
        45%  { stroke-dashoffset: 0;   opacity: 1; }
        85%  { stroke-dashoffset: -280; opacity: 0.9; }
        100% { stroke-dashoffset: -280; opacity: 0.2; }
    }

    .gl-dots {
        display: flex;
        gap: 6px;
        align-items: center;
    }
    .gl-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        animation: gl-bounce 1.2s ease-in-out infinite;
    }
    .gl-dot:nth-child(1) { animation-delay: 0s;   background: #C62828; }
    .gl-dot:nth-child(2) { animation-delay: 0.2s; background: #EF4444; }
    .gl-dot:nth-child(3) { animation-delay: 0.4s; background: #1E293B; }

    @keyframes gl-bounce {
        0%, 80%, 100% { transform: scale(0.7); opacity: 0.45; }
        40%           { transform: scale(1.15); opacity: 1; }
    }

    .gl-text {
        font-family: 'Cairo', sans-serif !important;
        font-size: 15px;
        font-weight: 800;
        color: #0F172A;
        letter-spacing: 0.2px;
        margin: 0;
    }
    .gl-sub {
        font-family: 'Cairo', sans-serif !important;
        font-size: 12px;
        font-weight: 600;
        color: #64748B;
        margin: 0;
    }

    #global-loader .loader-img { display: none !important; }

    .linear-background {
        animation-duration: 1.4s;
        animation-fill-mode: forwards;
        animation-iteration-count: infinite;
        animation-name: crimsonShimmer;
        animation-timing-function: linear;
        background: #FEF2F2;
        background: linear-gradient(to right, #FEF2F2 8%, #FEE2E2 20%, #FEF2F2 36%);
        background-size: 800px 104px;
        height: 220px;
        position: relative;
        border-radius: 12px;
        border: 1px solid #FECACA;
    }

    @keyframes crimsonShimmer {
        0%   { background-position: -468px 0; }
        100% { background-position:  468px 0; }
    }

    /* ==========================================================================
       13. Profile Dropdown & Header Styling
       ========================================================================== */
    .app-header {
        border-bottom: 1px solid #E2E8F0 !important;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04) !important;
    }

    .app-header .dropdown.profile-1 .dropdown-menu {
        border: 1px solid #E2E8F0 !important;
        border-radius: 12px !important;
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.12) !important;
        padding: 8px !important;
        min-width: 200px !important;
        background: #ffffff !important;
        margin-top: 8px !important;
    }

    .app-header .dropdown.profile-1 .dropdown-item {
        padding: 10px 14px !important;
        border-radius: 8px !important;
        font-size: 13.5px !important;
        font-weight: 600 !important;
        color: #1E293B !important;
        display: flex !important;
        align-items: center !important;
        transition: all 0.2s ease-in-out !important;
        margin-bottom: 3px;
    }

    .app-header .dropdown.profile-1 .dropdown-item:last-child {
        margin-bottom: 0;
    }

    .app-header .dropdown.profile-1 .dropdown-item .dropdown-icon {
        color: #C62828 !important;
        font-size: 16px !important;
        margin-left: 10px !important;
        margin-right: 0 !important;
        transition: all 0.2s ease-in-out !important;
    }

    .app-header .dropdown.profile-1 .dropdown-item:hover,
    .app-header .dropdown.profile-1 .dropdown-item:focus,
    .app-header .dropdown.profile-1 .dropdown-item.active {
        background-color: #FEF2F2 !important;
        color: #991B1B !important;
        font-weight: 700 !important;
    }

    .profile-user {
        border: 2px solid #FECACA !important;
        transition: all 0.2s ease;
    }

    .dropdown.profile-1:hover .profile-user {
        border-color: #C62828 !important;
        box-shadow: 0 0 0 3px rgba(198, 40, 40, 0.16) !important;
    }

    /* ==========================================================================
       14. Sidebar Header & Category Section Badges
       ========================================================================== */
    .side-header {
        height: 64px !important;
        padding: 6px 12px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        background: #ffffff !important;
        border-bottom: 1px solid #E2E8F0 !important;
    }

    .side-header .header-brand1 {
        height: 100% !important;
        width: 100% !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        margin: 0 !important;
        padding: 2px 0 !important;
    }

    .side-header .header-brand-img {
        max-height: 50px !important;
        height: 100% !important;
        width: auto !important;
        max-width: 100% !important;
        object-fit: contain !important;
        margin: 0 auto !important;
        transition: all 0.2s ease-in-out;
    }

    .sidebar-mini.sidenav-toggled .side-header {
        width: 70px !important;
        padding: 4px !important;
    }

    .sidebar-mini.sidenav-toggled .side-header .header-brand-img {
        max-height: 40px !important;
    }

    .app-header .header-brand .header-brand-img,
    .mobile-header .header-brand .header-brand-img {
        max-height: 46px !important;
        height: 100% !important;
        width: auto !important;
        object-fit: contain !important;
    }

    .side-item.side-item-category {
        list-style: none !important;
        padding: 14px 14px 6px 14px !important;
        margin: 4px 0 2px 0 !important;
        position: relative !important;
    }

    .side-item.side-item-category .side-category-badge {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 7px 12px;
        border-radius: 8px;
        background: linear-gradient(135deg, rgba(30, 41, 59, 0.04) 0%, rgba(198, 40, 40, 0.06) 100%);
        border: 1px solid rgba(198, 40, 40, 0.1);
        position: relative;
        overflow: hidden;
        transition: all 0.25s ease-in-out;
    }

    .side-item.side-item-category .side-category-badge::before {
        content: '';
        position: absolute;
        right: 0;
        top: 0;
        bottom: 0;
        width: 3.5px;
        background: linear-gradient(180deg, #1E293B 0%, #C62828 100%);
        border-radius: 4px 0 0 4px;
    }

    .side-item.side-item-category .side-category-icon {
        font-size: 13px;
        color: #C62828;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .side-item.side-item-category .side-category-text {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.3px;
        color: #1E293B;
        font-family: 'Cairo', sans-serif !important;
        white-space: nowrap;
    }

    .sidebar-mini.sidenav-toggled .side-item.side-item-category {
        padding: 10px 8px 4px 8px !important;
        text-align: center;
    }

    .sidebar-mini.sidenav-toggled .side-item.side-item-category .side-category-badge {
        justify-content: center;
        padding: 6px 0;
        border-radius: 6px;
    }

    .sidebar-mini.sidenav-toggled .side-item.side-item-category .side-category-badge::before,
    .sidebar-mini.sidenav-toggled .side-item.side-item-category .side-category-text {
        display: none !important;
    }

    /* ==========================================================================
       15. SweetAlert2 Popup & Backdrop Styling
       ========================================================================== */
    .swal2-container {
        z-index: 999999 !important;
        font-family: 'Cairo', sans-serif !important;
    }
    .swal2-popup {
        border-radius: 16px !important;
        font-family: 'Cairo', sans-serif !important;
        padding: 24px 20px !important;
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25) !important;
    }
    .swal2-title {
        font-size: 20px !important;
        font-weight: 800 !important;
        color: #0F172A !important;
        margin-bottom: 8px !important;
    }
    .swal2-html-container {
        font-size: 14.5px !important;
        color: #64748B !important;
        margin: 8px 0 20px !important;
    }
    .swal2-actions {
        gap: 10px !important;
    }
    .swal2-actions .swal2-confirm {
        background-color: #C62828 !important;
        border-color: #C62828 !important;
        border-radius: 8px !important;
        padding: 10px 24px !important;
        font-weight: 700 !important;
        font-size: 14px !important;
        box-shadow: 0 4px 12px rgba(198, 40, 40, 0.3) !important;
    }
    .swal2-actions .swal2-cancel {
        background-color: #F1F5F9 !important;
        border-color: #CBD5E1 !important;
        color: #475569 !important;
        border-radius: 8px !important;
        padding: 10px 24px !important;
        font-weight: 700 !important;
        font-size: 14px !important;
    }
</style>
