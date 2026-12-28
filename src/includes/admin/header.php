<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle ?? 'Quản lý bán hàng') ?></title>
    <link rel="icon" type="image/png" sizes="64x64" href="/assets/images/cellpt-favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
    <link href="/assets/css/typography.css" rel="stylesheet">
    <style>
        :root {
            --admin-blue: var(--cellpt-primary);
            --admin-blue-dark: var(--cellpt-primary-hover);
            --admin-blue-soft: var(--cellpt-primary-soft);
            --admin-ink: var(--cellpt-ink);
            --admin-muted: var(--cellpt-muted);
            --admin-border: var(--cellpt-border);
            --admin-background: var(--cellpt-background);
            --admin-sidebar-width: 244px;
        }

        .admin-app {
            min-height: 100vh;
            color: var(--admin-ink);
            background: var(--admin-background);
        }

        .admin-skip-link {
            position: fixed;
            top: 8px;
            left: 8px;
            z-index: 1100;
            padding: 12px 16px;
            color: white;
            background: var(--admin-blue);
            border-radius: 8px;
            transform: translateY(-150%);
        }

        .admin-skip-link:focus {
            transform: translateY(0);
        }

        .admin-sidebar {
            --bs-offcanvas-width: min(286px, 88vw);
            display: flex;
            flex-direction: column;
            color: #cbd5e1;
            background: #111c34 !important;
            border: 0 !important;
        }

        .admin-sidebar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 28px 22px;
            color: white;
            font-size: 1.375rem;
            font-weight: 700;
            text-decoration: none;
        }

        .admin-brand-mark {
            display: grid;
            place-items: center;
            width: 38px;
            height: 38px;
            color: white;
            background: linear-gradient(135deg, #2563eb, #06b6d4);
            border-radius: 12px;
            font-size: 1.25rem;
        }

        .admin-sidebar .offcanvas-header {
            padding: 0;
            justify-content: space-between;
        }

        .admin-sidebar .btn-close {
            margin: 0 20px 0 0;
        }
        .admin-sidebar .offcanvas-body {
            display: block;
            flex-grow: 1;
            padding: 12px 14px;
        }
        .admin-sidebar-nav {
            display: grid;
            gap: 6px;
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .admin-sidebar-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            border-radius: 9px;
            color: #cbd5e1;
            text-decoration: none;
            font-size: .875rem;
            font-weight: 500;
            transition: background-color .15s, color .15s;
        }

        .admin-sidebar-link i {
            width: 20px;
            text-align: center;
        }
        .admin-sidebar-link:hover {
            color: white;
            background: #1c2b48;
        }
        .admin-sidebar-link.active {
            color: white;
            background: #2563eb;
        }

        .admin-sidebar-foot {
            margin-top: auto;
            padding: 20px 24px;
            border-top: 1px solid #27334b;
            font-size: .8125rem;
            color: #94a3b8;
        }

        .admin-sidebar-foot strong {
            display: block;
            margin-bottom: 4px;
            color: #e2e8f0;
        }
        .admin-workspace {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .admin-topbar {
            position: sticky;
            top: 0;
            z-index: 1020;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            min-height: 76px;
            padding: 14px 32px;
            border-bottom: 1px solid var(--admin-border);
            background: white;
        }

        .admin-topbar-context {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }
        .admin-topbar-context small {
            display: block;
            font-size: .6875rem;
            color: var(--admin-muted);
            margin-bottom: 3px;
        }
        .admin-topbar-context strong {
            font-size: .9375rem;
        }
        .admin-topbar-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }
        .admin-menu-toggle {
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            padding: 0;
        }

        .admin-workspace > .container {
            width: calc(100% - 64px);
            max-width: 1480px;
            margin: 32px auto 40px !important;
            padding: 0;
            flex: 1 0 auto;
            min-width: 0;
        }

        .admin-content h1 {
            margin-bottom: 8px;
            font-size: clamp(1.5rem, 2.2vw, 1.875rem);
        }
        .admin-content > .admin-page-heading {
            margin-bottom: 24px !important;
            flex-wrap: wrap;
            gap: 16px;
        }
        .admin-content > .admin-page-heading h1 {
            margin-bottom: 0;
        }
        .admin-content > .admin-page-heading p {
            margin-top: 8px;
            font-size: .875rem;
        }
        .admin-content > h1 {
            margin-bottom: 24px !important;
        }
        .admin-content h2, .admin-content .card-header {
            font-size: 1rem;
        }
        .admin-content h3 {
            font-size: 1rem;
        }
        .admin-content .text-muted {
            color: var(--admin-muted) !important;
        }

        .admin-filter {
            padding: 8px 12px 20px;
            margin: 0 0 24px !important;
            border: 1px solid var(--admin-border);
            border-radius: 14px;
            background: white;
        }

        .admin-filter > div {
            margin-top: 12px;
        }
        .admin-workspace > .admin-editor {
            max-width: 1040px;
        }
        .admin-back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: var(--admin-muted);
            font-size: .8125rem;
            text-decoration: none;
        }
        .admin-back-link:hover {
            color: var(--admin-blue);
        }
        .admin-local-search {
            padding: 18px 20px;
            margin-bottom: 20px;
            background: white;
            border: 1px solid var(--admin-border);
            border-radius: 14px;
        }
        .admin-search-input {
            position: relative;
            max-width: 440px;
        }
        .admin-search-input > i {
            position: absolute;
            top: 15px;
            left: 14px;
            color: var(--admin-muted);
            pointer-events: none;
        }
        .admin-search-input .form-control {
            padding-left: 40px;
        }
        .admin-search-result {
            margin: 8px 0 0;
            font-size: .75rem;
            color: var(--admin-muted);
        }
        .admin-search-result:empty {
            display: none;
        }
        .admin-order-facts {
            display: grid;
            gap: 16px;
            margin: 0;
        }
        .admin-order-facts > div {
            display: grid;
            grid-template-columns: minmax(100px, 1fr) 2fr;
            gap: 12px;
        }
        .admin-order-facts dt {
            color: var(--admin-muted);
            font-size: .8125rem;
            font-weight: 400;
        }
        .admin-order-facts dd {
            margin: 0;
            font-size: .875rem;
            overflow-wrap: anywhere;
        }
        .admin-form-panel .card-img-top {
            height: 160px;
            object-fit: contain;
            padding: 12px;
        }
        .admin-app [hidden] {
            display: none !important;
        }

        .admin-form-panel {
            padding: clamp(20px, 3vw, 32px);
            background: white;
            border: 1px solid var(--admin-border);
            border-radius: 16px;
        }

        .admin-form-panel fieldset {
            margin-bottom: 28px;
        }
        .admin-form-panel legend {
            width: 100%;
            padding-bottom: 12px;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--admin-border);
            font-size: 1rem;
            font-weight: 600;
        }
        .admin-form-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            border-top: 1px solid var(--admin-border);
            padding-top: 24px;
            margin-top: 24px;
        }
        .admin-content .form-label {
            font-size: .8125rem;
            font-weight: 600;
            margin-bottom: 8px;
            color: #334155;
        }
        .admin-content .form-control, .admin-content .form-select {
            min-height: 44px;
            border-color: var(--admin-border);
            border-radius: 9px;
        }
        .admin-content .form-control-sm, .admin-content .form-select-sm {
            min-height: 36px;
        }
        .admin-content .form-text {
            font-size: .75rem;
            line-height: 1.6;
        }
        .admin-content .form-control[readonly] {
            background: #f8fafc;
            color: var(--admin-muted);
        }
        .admin-content .form-check-input:checked {
            background-color: var(--admin-blue);
            border-color: var(--admin-blue);
        }
        .admin-app .btn {
            min-height: 40px;
            padding: 9px 14px;
            border-radius: 9px;
            font-size: .8125rem;
        }
        .admin-app .btn-sm {
            min-height: 34px;
            padding: 6px 10px;
            font-size: .75rem;
        }
        .admin-app .btn-primary, .admin-app .btn-success {
            --bs-btn-bg: var(--admin-blue);
            --bs-btn-border-color: var(--admin-blue);
            --bs-btn-hover-bg: var(--admin-blue-dark);
            --bs-btn-hover-border-color: var(--admin-blue-dark);
            --bs-btn-active-bg: var(--admin-blue-dark);
            --bs-btn-active-border-color: var(--admin-blue-dark);
        }

        .admin-app .btn-outline-primary {
            --bs-btn-color: var(--admin-blue);
            --bs-btn-border-color: #bfdbfe;
            --bs-btn-hover-bg: var(--admin-blue);
            --bs-btn-hover-border-color: var(--admin-blue);
        }
        .admin-app .btn-secondary {
            --bs-btn-bg: white;
            --bs-btn-color: #475569;
            --bs-btn-border-color: #cbd5e1;
        }
        .admin-app .btn-warning {
            --bs-btn-bg: #eff6ff;
            --bs-btn-color: #1d4ed8;
            --bs-btn-border-color: #dbeafe;
            --bs-btn-hover-bg: #dbeafe;
            --bs-btn-hover-border-color: #bfdbfe;
        }
        .admin-app .btn-danger {
            --bs-btn-bg: #fff1f2;
            --bs-btn-color: #be123c;
            --bs-btn-border-color: #ffe4e6;
            --bs-btn-hover-bg: #be123c;
            --bs-btn-hover-border-color: #be123c;
        }

        .admin-app .table-responsive {
            position: relative;
            background: white;
            border: 1px solid var(--admin-border);
            border-radius: 14px;
            overflow: auto;
        }

        .admin-content .table {
            margin: 0;
            font-size: .8125rem;
            --bs-table-striped-bg: white;
            --bs-table-hover-bg: #f8faff;
        }
        .admin-content .table > :not(caption) > * > * {
            padding: 16px;
            border-color: #edf1f6;
            vertical-align: middle;
        }
        .admin-content .table-bordered > :not(caption) > * {
            border-width: 0 0 1px;
        }
        .admin-content .table-bordered > :not(caption) > * > * {
            border-left: 0;
            border-right: 0;
        }
        .admin-content .table thead th {
            color: #64748b;
            background: #f8fafc;
            font-size: .75rem;
            font-weight: 600;
            white-space: nowrap;
        }
        .admin-content .table td {
            white-space: normal;
            overflow-wrap: anywhere;
        }
        .admin-content .table td:last-child {
            white-space: nowrap;
        }
        .admin-content .table td.text-end {
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }
        .admin-content .table td:has(form.d-inline) {
            white-space: nowrap;
        }
        .admin-content .table tbody tr:last-child > td {
            border-bottom: 0;
        }
        .admin-content .table a:not(.btn) {
            color: var(--admin-blue);
            font-weight: 600;
            text-decoration: none;
            text-underline-offset: 3px;
        }
        .admin-content .table a:not(.btn):hover {
            text-decoration: underline;
        }
        .admin-content .table td[colspan] {
            padding: 40px 20px !important;
        }
        .admin-table {
            min-width: 680px;
        }
        .admin-product-cell {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 250px;
            max-width: 390px;
        }
        .admin-product-image {
            width: 56px;
            height: 56px;
            object-fit: contain;
            padding: 5px;
            border: 1px solid #edf1f6;
            border-radius: 9px;
            flex-shrink: 0;
            background: white;
        }
        .admin-product-cell small {
            display: block;
            color: var(--admin-muted);
            margin-top: 5px;
        }

        .admin-app .badge {
            padding: 7px 10px;
            border-radius: 7px;
            font-size: .6875rem;
            font-weight: 600;
            line-height: 1.3;
        }
        .admin-app .badge.bg-warning {
            background: #fffbeb !important;
            color: #92400e !important;
        }
        .admin-app .badge.bg-primary {
            background: #eff6ff !important;
            color: #1d4ed8 !important;
        }
        .admin-app .badge.bg-info {
            background: #ecfeff !important;
            color: #0e7490 !important;
        }
        .admin-app .badge.bg-success {
            background: #ecfdf5 !important;
            color: #047857 !important;
        }
        .admin-app .badge.bg-danger {
            background: #fff1f2 !important;
            color: #be123c !important;
        }
        .admin-app .badge.bg-secondary {
            background: #f1f5f9 !important;
            color: #475569 !important;
        }

        .admin-app .card, .dashboard-stat, .dashboard-panel {
            border: 1px solid var(--admin-border);
            border-radius: 14px;
            background: white;
            box-shadow: none;
        }

        .admin-content .card-header {
            padding: 18px 22px;
            background: white;
            border-bottom: 1px solid var(--admin-border);
            font-weight: 600;
            border-radius: 14px 14px 0 0;
        }
        .admin-content .card-body {
            padding: 22px;
        }
        .admin-content .card-body p {
            overflow-wrap: anywhere;
        }
        .admin-content .card-body .table-responsive {
            border-radius: 9px;
        }
        .admin-app .alert {
            border: 1px solid transparent;
            border-left-width: 3px;
            border-radius: 10px;
            font-size: .875rem;
            padding: 16px 18px;
        }
        .admin-app .alert-success {
            background: #ecfdf5;
            border-left-color: #059669;
            color: #065f46;
        }
        .admin-app .alert-danger {
            background: #fff1f2;
            border-left-color: #e11d48;
            color: #9f1239;
        }
        .admin-app .alert-warning {
            background: #fffbeb;
            border-left-color: #d97706;
            color: #92400e;
        }
        .admin-app .invalid-feedback {
            display: block;
            font-size: .75rem;
        }
        .admin-flash {
            width: calc(100% - 64px);
            max-width: 1480px;
            margin: 24px auto -8px;
        }
        .admin-footer {
            margin-top: auto;
            padding: 22px 32px;
            color: var(--admin-muted);
            font-size: .75rem;
            border-top: 1px solid var(--admin-border);
        }
        .admin-app :focus-visible {
            outline: 3px solid #93c5fd;
            outline-offset: 3px;
        }
        .admin-app .modal-content {
            border: 0;
            border-radius: 18px;
        }
        .admin-app .modal-header, .admin-app .modal-footer {
            padding: 20px 24px;
            border-color: var(--admin-border);
        }
        .admin-app .modal-body {
            padding: 24px;
            color: var(--admin-muted);
        }
        .admin-app .modal-title {
            font-size: 1.125rem;
            font-weight: 700;
        }

        .dashboard-welcome {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 24px;
        }
        .dashboard-welcome p {
            color: var(--admin-muted);
            margin: 0;
            font-size: .875rem;
        }
        .dashboard-period {
            color: var(--admin-muted);
            font-size: .75rem;
            white-space: nowrap;
        }
        .dashboard-stat {
            height: 100%;
            padding: 20px;
        }
        .dashboard-stat-link {
            display: block;
            text-decoration: none;
        }
        .dashboard-stat-link:hover {
            border-color: #93c5fd;
        }
        .dashboard-stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 16px;
            color: var(--admin-muted);
            font-size: .75rem;
        }
        .dashboard-stat-icon {
            display: inline-grid;
            place-items: center;
            width: 34px;
            height: 34px;
            background: var(--admin-blue-soft);
            color: var(--admin-blue);
            border-radius: 9px;
            flex-shrink: 0;
        }
        .dashboard-stat-value {
            font-size: clamp(1.125rem, 1.65vw, 1.625rem);
            color: var(--admin-ink);
            font-weight: 700;
            line-height: 1.3;
            overflow-wrap: anywhere;
            font-variant-numeric: tabular-nums;
        }
        .dashboard-stat-note {
            color: var(--admin-muted);
            font-size: .6875rem;
            margin-top: 8px;
        }
        .dashboard-panel {
            padding: 24px;
        }
        .dashboard-panel-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 14px;
            margin-bottom: 20px;
        }
        .dashboard-panel-heading h2 {
            margin: 0;
            font-size: 1rem;
        }
        .dashboard-panel-heading p {
            margin: 6px 0 0;
            color: var(--admin-muted);
            font-size: .75rem;
        }
        .dashboard-chart-wrap {
            position: relative;
            height: 280px;
        }
        .dashboard-status-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 15px 0;
            color: var(--admin-ink);
            text-decoration: none;
            border-bottom: 1px solid #edf1f6;
            font-size: .8125rem;
        }
        .dashboard-status-link:last-child {
            border-bottom: 0;
        }
        .dashboard-status-link:hover {
            color: var(--admin-blue);
        }
        .dashboard-status-link span {
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .dashboard-status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #2563eb;
        }
        .dashboard-status-dot.pending {
            background: #d97706;
        }
        .dashboard-status-dot.shipping {
            background: #0891b2;
        }
        .dashboard-status-dot.completed {
            background: #059669;
        }
        .dashboard-status-dot.cancelled {
            background: #e11d48;
        }

        .library-image-card {
            padding: 6px;
            border: 1px solid var(--admin-border);
            border-radius: 10px;
            cursor: pointer;
        }
        .library-image-card:hover {
            border-color: #93c5fd;
        }
        .library-image-card.border-primary {
            box-shadow: 0 0 0 2px #bfdbfe;
        }
        .admin-content #imageLibrary, .admin-content .mb-4:has(#imageLibrary) {
            display: none !important;
        }

        @media (min-width: 992px) {
            .admin-sidebar {
                position: fixed;
                inset: 0 auto 0 0;
                z-index: 1030;
                width: var(--admin-sidebar-width);
                height: 100vh;
                overflow-y: auto;
            }
            .admin-workspace {
                margin-left: var(--admin-sidebar-width);
            }
            .admin-sidebar .offcanvas-header {
                display: flex;
            }
            .admin-sidebar .offcanvas-body {
                flex-grow: 1;
                overflow-y: visible;
            }
        }

        @media (max-width: 1199.98px) and (min-width: 992px) {
            .dashboard-stats > div {
                width: 50%;
            }
        }

        @media (max-width: 767.98px) {
            .admin-topbar {
                min-height: 68px;
                padding: 12px 16px;
                gap: 10px;
                flex-wrap: wrap;
            }
            .admin-topbar-context small {
                display: none;
            }
            .admin-topbar-actions {
                margin-left: auto;
                gap: 8px;
            }
            .admin-topbar-actions .dropdown-toggle {
                max-width: 170px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .admin-topbar-actions > a span {
                display: none;
            }
            .admin-workspace > .container {
                width: calc(100% - 32px);
                margin: 24px auto 32px !important;
            }
            .admin-flash {
                width: calc(100% - 32px);
            }
            .admin-footer {
                padding: 18px 16px;
            }
            .dashboard-welcome {
                align-items: flex-start;
                flex-direction: column;
                gap: 8px;
            }
            .dashboard-panel {
                padding: 18px;
            }
            .dashboard-chart-wrap {
                height: 230px;
            }
            .dashboard-stat {
                padding: 16px;
            }
            .dashboard-stat-value {
                font-size: 1.375rem;
            }
            .admin-topbar-context strong {
                font-size: .8125rem;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .admin-app *, .admin-app *::before, .admin-app *::after {
                transition: none !important;
                animation: none !important;
            }
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body class="admin-app">
    <a href="#admin-main" class="admin-skip-link">Đến nội dung chính</a>
