<style>
    /* ==========================================================================
       Waslet Dam — Executive Admin Dashboard Styles
       ========================================================================== */

    /* Hero Welcome Banner */
    .dashboard-hero {
        background: linear-gradient(135deg, #1E293B 0%, #0F172A 55%, #7F1D1D 100%);
        border: 1px solid rgba(198, 40, 40, 0.35);
        border-radius: 18px;
        padding: 26px 28px;
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
        color: #ffffff;
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.16);
    }
    .dashboard-hero::after {
        content: '';
        position: absolute;
        top: -50px;
        left: -40px;
        width: 220px;
        height: 220px;
        background: radial-gradient(circle, rgba(239, 68, 68, 0.32) 0%, rgba(239, 68, 68, 0) 70%);
        border-radius: 50%;
        pointer-events: none;
    }
    .hero-title {
        color: #ffffff;
        font-weight: 800;
        font-size: 23px;
        margin-bottom: 6px;
    }
    .hero-subtitle {
        color: rgba(255, 255, 255, 0.8);
        font-size: 13.5px;
        margin-bottom: 0;
        font-weight: 500;
    }
    .hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(8px);
        color: #FEE2E2;
        border: 1px solid rgba(254, 202, 202, 0.25);
        padding: 6px 14px;
        border-radius: 30px;
        font-size: 12.5px;
        font-weight: 700;
    }
    .hero-pulse {
        width: 8px;
        height: 8px;
        background-color: #22C55E;
        border-radius: 50%;
        box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.32);
        display: inline-block;
    }

    /* Quick Action Pills */
    .quick-action-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 700;
        transition: all 0.2s ease-in-out;
        text-decoration: none !important;
        margin-left: 8px;
        margin-bottom: 8px;
    }
    .quick-action-primary {
        background: #C62828;
        color: #ffffff !important;
        border: 1px solid #EF4444;
        box-shadow: 0 4px 12px rgba(198, 40, 40, 0.35);
    }
    .quick-action-primary:hover {
        background: #B91C1C;
        transform: translateY(-2px);
    }
    .quick-action-glass {
        background: rgba(255, 255, 255, 0.12);
        color: #ffffff !important;
        border: 1px solid rgba(255, 255, 255, 0.22);
    }
    .quick-action-glass:hover {
        background: rgba(255, 255, 255, 0.22);
        transform: translateY(-2px);
    }

    /* Executive KPI Cards */
    .kpi-card {
        border-radius: 14px;
        border: 1px solid #E2E8F0;
        background: #ffffff;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
        position: relative;
        overflow: hidden;
        margin-bottom: 20px;
        height: calc(100% - 20px);
    }
    .kpi-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
        border-color: #FECACA;
    }
    .kpi-card::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 4px;
        height: 100%;
        background: #C62828;
    }
    .kpi-card.kpi-crimson::before { background: linear-gradient(180deg, #C62828 0%, #EF4444 100%); }
    .kpi-card.kpi-emerald::before { background: linear-gradient(180deg, #059669 0%, #10B981 100%); }
    .kpi-card.kpi-blue::before    { background: linear-gradient(180deg, #2563EB 0%, #38BDF8 100%); }
    .kpi-card.kpi-amber::before   { background: linear-gradient(180deg, #D97706 0%, #F59E0B 100%); }
    .kpi-card.kpi-slate::before   { background: linear-gradient(180deg, #1E293B 0%, #475569 100%); }

    .kpi-icon-wrap {
        width: 52px;
        height: 52px;
        border-radius: 13px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        flex-shrink: 0;
    }
    .icon-crimson { background: #FEF2F2; color: #C62828; }
    .icon-emerald { background: #ECFDF5; color: #059669; }
    .icon-blue    { background: #EFF6FF; color: #2563EB; }
    .icon-amber   { background: #FFFBEB; color: #D97706; }

    .kpi-label {
        color: #64748B;
        font-size: 12.5px;
        font-weight: 700;
        margin-bottom: 4px;
    }
    .kpi-value {
        font-size: 26px;
        font-weight: 800;
        color: #0F172A;
        line-height: 1.2;
        margin-bottom: 6px;
    }
    .kpi-subtext {
        font-size: 12px;
        color: #64748B;
        margin-bottom: 0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }
    .kpi-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
    }
    .kpi-pill-crimson { background: #FEF2F2; color: #B91C1C; }
    .kpi-pill-emerald { background: #ECFDF5; color: #047857; }
    .kpi-pill-amber   { background: #FFFBEB; color: #B45309; }
    .kpi-pill-blue    { background: #EFF6FF; color: #1D4ED8; }
    .kpi-pill-slate   { background: #F1F5F9; color: #334155; }

    /* Section Cards */
    .dashboard-card {
        background: #ffffff;
        border: 1px solid #E2E8F0;
        border-radius: 14px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        margin-bottom: 24px;
        overflow: hidden;
    }
    .dashboard-card-header {
        padding: 16px 20px;
        border-bottom: 1px solid #F1F5F9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }
    .dashboard-card-title {
        font-size: 15.5px;
        font-weight: 800;
        color: #0F172A;
        margin-bottom: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .dashboard-card-title i {
        color: #C62828;
        font-size: 17px;
    }

    /* Progress Bars for Blood Products */
    .metric-progress-item {
        margin-bottom: 16px;
    }
    .metric-progress-item:last-child {
        margin-bottom: 0;
    }
    .metric-progress-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 13px;
        font-weight: 700;
        margin-bottom: 6px;
        color: #1E293B;
    }
    .progress-custom {
        height: 9px;
        border-radius: 999px;
        background-color: #F1F5F9;
        overflow: hidden;
    }
    .progress-bar-crimson {
        background: linear-gradient(90deg, #991B1B 0%, #EF4444 100%);
        border-radius: 999px;
    }

    /* Top Blood Banks Ranked List */
    .bank-rank-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 0;
        border-bottom: 1px solid #F1F5F9;
    }
    .bank-rank-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    .bank-rank-badge {
        width: 30px;
        height: 30px;
        border-radius: 9px;
        background: #FEF2F2;
        color: #991B1B;
        font-weight: 800;
        font-size: 13px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #FECACA;
        flex-shrink: 0;
    }
    .bank-rank-item:first-child .bank-rank-badge {
        background: linear-gradient(135deg, #C62828 0%, #991B1B 100%);
        color: #ffffff;
        border-color: #991B1B;
    }
    .bank-rank-info {
        flex-grow: 1;
        min-width: 0;
    }
    .bank-rank-name {
        font-size: 13.5px;
        font-weight: 700;
        color: #0F172A;
        margin-bottom: 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .bank-rank-meta {
        font-size: 12px;
        color: #64748B;
    }
    .bank-rank-count {
        font-weight: 800;
        font-size: 14px;
        color: #C62828;
        white-space: nowrap;
        background: #FEF2F2;
        padding: 4px 10px;
        border-radius: 8px;
        border: 1px solid #FECACA;
    }

    /* Compact Dashboard Table */
    .table-dashboard th {
        font-size: 12px !important;
        padding: 11px 14px !important;
    }
    .table-dashboard td {
        padding: 11px 14px !important;
        font-size: 13px !important;
    }

    /* Admin Filter Bar */
    .admin-filter-bar {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        padding: 14px 16px;
        margin-bottom: 18px;
    }
    .admin-filter-bar label {
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        margin-bottom: 5px;
    }
</style>
