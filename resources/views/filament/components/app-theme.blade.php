<style>
    body.fi-body {
        background:
            radial-gradient(ellipse at 8% 0%, rgba(16, 185, 129, .08), transparent 32%),
            linear-gradient(145deg, #f3faf7 0%, #f7f9fc 52%, #fffdf7 100%) !important;
        background-attachment: fixed !important;
    }

    .fi-topbar {
        background: rgba(255, 255, 255, .88) !important;
        border-bottom: 1px solid rgba(148, 163, 184, .18) !important;
        backdrop-filter: blur(16px) !important;
    }

    .fi-sidebar {
        background: rgba(255, 255, 255, .94) !important;
        border-right: 1px solid rgba(148, 163, 184, .18) !important;
    }

    .fi-sidebar-item-active a {
        border-radius: 12px !important;
        background: linear-gradient(100deg, #dff7ed, #effbf6) !important;
        color: #047857 !important;
        font-weight: 700 !important;
    }

    .fi-main-ctn { padding-top: 1.5rem !important; }
    .fi-page-header-heading { letter-spacing: -.025em !important; }

    .fi-section,
    .fi-ta-ctn,
    .fi-wi-account,
    .fi-wi-stats-overview-stat {
        border: 1px solid rgba(226, 232, 240, .88) !important;
        border-radius: 18px !important;
        box-shadow: 0 12px 32px -24px rgba(15, 23, 42, .28) !important;
    }

    .fi-section-header { padding-block: 1.15rem !important; }
    .fi-ta-header-cell { background: #f4faf7 !important; }
    .fi-input-wrp { border-radius: 11px !important; }
    .fi-btn { border-radius: 11px !important; font-weight: 650 !important; }

    .paud-welcome-banner {
        background:
            radial-gradient(circle at 92% 8%, rgba(255,255,255,.18), transparent 25%),
            linear-gradient(118deg, #047857 0%, #059669 55%, #0f766e 100%) !important;
        border: 1px solid rgba(255,255,255,.2) !important;
        border-radius: 22px !important;
        box-shadow: 0 18px 42px -24px rgba(4, 120, 87, .75) !important;
        padding: 26px 28px !important;
    }

    .paud-welcome-eyebrow {
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .06em;
        opacity: .86;
        margin-bottom: 5px;
    }

    .paud-welcome-banner h2 {
        color: #fff;
        font-size: 1.2rem;
        font-weight: 800;
        margin: 0 0 .25rem;
    }
    .paud-welcome-banner p { color: rgba(255, 255, 255, .9); margin: 0; }

    .paud-banner-cta {
        transition: transform .18s ease, box-shadow .18s ease !important;
    }
    .paud-banner-cta:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, .16) !important;
    }

    .paud-app-logout-form { display: flex; align-items: center; margin-inline: .5rem; }
    .paud-app-logout-button {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        border: 1px solid #dbe7e1;
        border-radius: 999px;
        background: #fff;
        color: #047857;
        padding: .55rem .9rem;
        font: inherit;
        font-size: .82rem;
        font-weight: 700;
        cursor: pointer;
        transition: background .18s ease, transform .18s ease, border-color .18s ease;
    }
    .paud-app-logout-button:hover {
        background: #ecfdf5;
        border-color: #a7f3d0;
        transform: translateY(-1px);
    }

    .paud-setup-card {
        border: 1px solid #e2ebe6;
        border-radius: 20px;
        background: rgba(255, 255, 255, .94);
        padding: 22px;
        box-shadow: 0 12px 32px -24px rgba(15, 23, 42, .28);
    }
    .paud-setup-heading {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
    }
    .paud-setup-kicker { color: #059669; font-size: .7rem; font-weight: 800; letter-spacing: .09em; }
    .paud-setup-heading h2 { margin: .25rem 0; color: #0f172a; font-size: 1.15rem; font-weight: 800; }
    .paud-setup-heading p { margin: 0; color: #64748b; font-size: .88rem; }
    .paud-setup-progress { display: flex; flex-direction: column; align-items: flex-end; color: #64748b; font-size: .75rem; white-space: nowrap; }
    .paud-setup-progress strong { color: #047857; font-size: 1.25rem; }
    .paud-setup-progress-track { height: 7px; margin: 1rem 0; overflow: hidden; border-radius: 99px; background: #e7f3ed; }
    .paud-setup-progress-track span { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, #059669, #0f766e); transition: width .3s ease; }
    .paud-setup-list { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .65rem; margin: 0; padding: 0; list-style: none; }
    .paud-setup-item { display: flex; align-items: center; gap: .7rem; min-width: 0; padding: .8rem; border: 1px solid #e8eef0; border-radius: 14px; background: #fff; }
    .paud-setup-number { display: grid; width: 2rem; height: 2rem; flex: 0 0 2rem; place-items: center; border-radius: 50%; background: #f1f5f9; color: #64748b; font-weight: 800; }
    .paud-setup-item.is-done .paud-setup-number { background: #d1fae5; color: #047857; }
    .paud-setup-copy { display: flex; min-width: 0; flex: 1; flex-direction: column; gap: .15rem; }
    .paud-setup-copy strong { color: #0f172a; font-size: .84rem; }
    .paud-setup-copy span { color: #64748b; font-size: .74rem; line-height: 1.4; }
    .paud-setup-link { flex: 0 0 auto; color: #047857; font-size: .78rem; font-weight: 800; }
    .paud-setup-link:hover { text-decoration: underline; }

    @media (max-width: 640px) {
        .paud-setup-card { padding: 16px; }
        .paud-setup-list { grid-template-columns: 1fr; }
        .paud-setup-heading { align-items: center; }
        .paud-setup-progress { font-size: .68rem; }
        .paud-setup-heading h2 { font-size: 1rem; }
    }

    @media (max-width: 640px) {
        .fi-main-ctn { padding-top: .75rem !important; }
        .paud-welcome-banner { padding: 20px !important; }
        .paud-app-logout-form { margin-inline: .15rem; }
        .paud-app-logout-button { padding: .5rem .68rem; font-size: .76rem; }
    }
</style>
