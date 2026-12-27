<style>
    /* ==========================================================================
       Waslet Dam — Admin Login Stylesheet
       Theme: Deep Medical Slate (#0F172A) & Medical Crimson (#C62828)
       ========================================================================== */

    :root {
        --wd-slate-dark: #090E1A;
        --wd-slate: #0F172A;
        --wd-slate-light: #1E293B;
        --wd-crimson: #C62828;
        --wd-crimson-dark: #991B1B;
        --wd-crimson-light: #EF4444;
        --wd-rose-tint: #FEF2F2;
        --wd-border: #E2E8F0;
        --wd-text: #1E293B;
        --wd-muted: #64748B;
    }

    body.app {
        overflow-x: hidden;
        min-height: 100vh;
        background: var(--wd-slate-dark) !important;
        font-family: 'Cairo', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
    }

    .login-img {
        position: relative;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 16px;
        background: radial-gradient(circle at 20% 20%, rgba(198, 40, 40, 0.28) 0%, transparent 45%),
                    radial-gradient(circle at 80% 80%, rgba(153, 27, 27, 0.22) 0%, transparent 42%),
                    linear-gradient(135deg, #090E1A 0%, #0F172A 55%, #1E293B 100%) !important;
        box-sizing: border-box;
        overflow: hidden;
    }

    .hn-ambient-glow {
        position: absolute;
        border-radius: 50%;
        pointer-events: none;
        filter: blur(85px);
        opacity: 0.35;
    }

    .hn-ambient-1 {
        width: 420px;
        height: 420px;
        background: #C62828;
        top: -120px;
        right: -80px;
        animation: hnFloat 9s ease-in-out infinite alternate;
    }

    .hn-ambient-2 {
        width: 380px;
        height: 380px;
        background: #1E293B;
        bottom: -100px;
        left: -60px;
        animation: hnFloat 11s ease-in-out infinite alternate-reverse;
    }

    .hn-ambient-3 {
        width: 240px;
        height: 240px;
        background: rgba(239, 68, 68, 0.3);
        top: 50%;
        left: 20%;
        transform: translateY(-50%);
        animation: hnFloat 13s ease-in-out infinite alternate;
    }

    @keyframes hnFloat {
        0% { transform: translateY(0) scale(1); }
        100% { transform: translateY(-25px) scale(1.08); }
    }

    .login-card-wrapper {
        position: relative;
        z-index: 10;
        width: 100%;
        max-width: 480px;
        margin: 0 auto;
        animation: hnSlideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    @keyframes hnSlideUp {
        from { opacity: 0; transform: translateY(30px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    .login-header-branding {
        text-align: center;
        margin-bottom: 24px;
    }

    .login-logo-img {
        max-height: 82px;
        width: auto;
        object-fit: contain;
        filter: drop-shadow(0 8px 18px rgba(0, 0, 0, 0.4));
        transition: transform 0.3s ease;
    }

    .login-logo-img:hover {
        transform: scale(1.03);
    }

    .license-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 12px;
        padding: 6px 16px;
        background: rgba(198, 40, 40, 0.16);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(254, 202, 202, 0.32);
        border-radius: 999px;
        color: #FEE2E2;
        font-size: 11.5px;
        font-weight: 700;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25);
    }

    .license-badge i {
        color: #FCA5A5;
    }

    .login-card {
        background: #ffffff;
        border-radius: 20px;
        padding: 36px 32px;
        box-shadow: 0 22px 50px rgba(0, 0, 0, 0.4), 0 0 0 1px rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(254, 202, 202, 0.25);
    }

    .login-card-head {
        text-align: center;
        margin-bottom: 28px;
    }

    .login-shield-icon {
        width: 54px;
        height: 54px;
        margin: 0 auto 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 14px;
        background: linear-gradient(135deg, #FEF2F2 0%, #FEE2E2 100%);
        color: var(--wd-crimson);
        font-size: 24px;
        border: 1px solid #FECACA;
    }

    .login-card-title {
        font-size: 21px;
        font-weight: 800;
        color: var(--wd-slate);
        margin: 0 0 6px;
    }

    .login-card-subtitle {
        font-size: 13px;
        color: var(--wd-muted);
        margin: 0;
        font-weight: 500;
        line-height: 1.5;
    }

    .form-group-custom {
        margin-bottom: 20px;
    }

    .form-label-custom {
        display: block;
        font-size: 13px;
        font-weight: 700;
        color: var(--wd-text);
        margin-bottom: 8px;
    }

    .input-wrap-custom {
        position: relative;
        display: flex;
        align-items: center;
    }

    .input-icon-custom {
        position: absolute;
        right: 14px;
        color: #94A3B8;
        font-size: 15px;
        pointer-events: none;
        transition: color 0.2s ease;
    }

    .input-control-custom {
        width: 100%;
        height: 48px;
        padding: 0 42px 0 16px;
        background: #F8FAFC;
        border: 1.5px solid #E2E8F0;
        border-radius: 12px;
        font-size: 14px;
        color: var(--wd-text);
        font-family: inherit;
        font-weight: 500;
        transition: all 0.2s ease;
        outline: none;
        box-sizing: border-box;
    }

    .input-control-custom:focus {
        background: #ffffff;
        border-color: var(--wd-crimson);
        box-shadow: 0 0 0 4px rgba(198, 40, 40, 0.12);
    }

    .input-control-custom:focus ~ .input-icon-custom {
        color: var(--wd-crimson);
    }

    .toggle-pass-btn {
        position: absolute;
        left: 12px;
        background: transparent;
        border: none;
        color: #94A3B8;
        font-size: 15px;
        cursor: pointer;
        padding: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: color 0.2s ease;
    }

    .toggle-pass-btn:hover {
        color: var(--wd-crimson);
    }

    .btn-submit-login {
        position: relative;
        width: 100%;
        height: 50px;
        margin-top: 10px;
        background: linear-gradient(135deg, #991B1B 0%, #C62828 100%);
        border: none;
        border-radius: 12px;
        color: #ffffff;
        font-size: 15.5px;
        font-weight: 700;
        font-family: inherit;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        box-shadow: 0 8px 22px rgba(198, 40, 40, 0.34);
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        overflow: hidden;
    }

    .btn-submit-login::before {
        content: '';
        position: absolute;
        top: 0; left: -100%;
        width: 100%; height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.22), transparent);
        transition: left 0.5s ease;
    }

    .btn-submit-login:hover::before {
        left: 100%;
    }

    .btn-submit-login:hover {
        background: linear-gradient(135deg, #7F1D1D 0%, #B91C1C 100%);
        transform: translateY(-2px);
        box-shadow: 0 12px 28px rgba(198, 40, 40, 0.45);
    }

    .btn-submit-login:active {
        transform: translateY(0);
    }

    .login-footer {
        margin-top: 24px;
        text-align: center;
    }

    .login-footer-copy {
        font-size: 12.5px;
        color: rgba(255, 255, 255, 0.55);
        margin: 0;
        font-weight: 500;
    }

    @media (max-width: 520px) {
        .login-card {
            padding: 28px 20px;
            border-radius: 16px;
        }

        .login-card-title {
            font-size: 19px;
        }

        .login-logo-img {
            max-height: 65px;
        }
    }
</style>
