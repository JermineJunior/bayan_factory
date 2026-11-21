<style>
    .recipe-page {
        --rc-blue: #0162e8;
        --rc-blue-dark: #0a3fb0;
        --rc-ink: #16213d;
        --rc-muted: #6b7796;
        --rc-border: #e3e8f7;
        --rc-soft: #f7f9ff;
    }

    .recipe-page .rc-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 22px;
    }

    .recipe-page .rc-head-title {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .recipe-page .rc-head-icon {
        width: 48px;
        height: 48px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 14px;
        font-size: 19px;
        color: #fff;
        background: linear-gradient(135deg, var(--rc-blue) 0%, var(--rc-blue-dark) 100%);
        box-shadow: 0 12px 22px -12px rgba(1, 98, 232, .9);
    }

    .recipe-page .rc-head-title h5 {
        margin: 0 0 3px;
        font-size: 20px;
        font-weight: 800;
        color: var(--rc-ink);
    }

    .recipe-page .rc-head-title span {
        display: block;
        font-size: 12.5px;
        color: var(--rc-muted);
    }

    .recipe-page .rc-card {
        background: #fff;
        border: 1px solid #eaeffb;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 24px 50px -38px rgba(22, 33, 61, .55);
    }

    .recipe-page .rc-card-head {
        padding: 20px 26px;
        border-bottom: 1px solid #eef2fb;
        background: linear-gradient(120deg, #f7faff 0%, #ffffff 70%);
    }

    .recipe-page .rc-card-head h6 {
        margin: 0;
        font-size: 15px;
        font-weight: 800;
        color: var(--rc-ink);
    }

    .recipe-page .rc-card-head p {
        margin: 4px 0 0;
        font-size: 12.5px;
        color: var(--rc-muted);
    }

    .recipe-page .rc-body {
        padding: 26px;
    }

    .recipe-page .rc-alert {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 13px 16px;
        margin-bottom: 22px;
        border-radius: 13px;
        border: 1px solid #f3c3ce;
        background: #fff4f6;
        color: #98223d;
        font-size: 13px;
        font-weight: 700;
    }

    .recipe-page .rc-alert i {
        margin-top: 2px;
    }

    .recipe-page .rc-section {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 16px;
    }

    .recipe-page .rc-step {
        width: 26px;
        height: 26px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 800;
        color: var(--rc-blue);
        background: rgba(1, 98, 232, .1);
    }

    .recipe-page .rc-section h6 {
        margin: 0;
        font-size: 14.5px;
        font-weight: 800;
        color: var(--rc-ink);
    }

    .recipe-page .rc-section small {
        font-size: 12px;
        color: var(--rc-muted);
    }

    .recipe-page .rc-label {
        display: block;
        margin-bottom: 8px;
        font-size: 13px;
        font-weight: 700;
        color: #2b3857;
    }

    .recipe-page .rc-label .req {
        color: #e23c5c;
        margin-left: 2px;
    }

    .recipe-page .rc-control {
        width: 100%;
        height: 48px;
        border: 1.5px solid var(--rc-border);
        border-radius: 12px;
        background: var(--rc-soft);
        padding: 0 15px;
        font-size: 14px;
        font-weight: 600;
        color: var(--rc-ink);
        box-shadow: none;
        transition: border-color .18s ease, box-shadow .18s ease, background .18s ease;
    }

    .recipe-page .rc-control::placeholder {
        color: #a7b0c7;
        font-weight: 500;
    }

    .recipe-page .rc-control:focus {
        outline: 0;
        border-color: var(--rc-blue);
        background: #fff;
        box-shadow: 0 0 0 4px rgba(1, 98, 232, .12);
    }

    .recipe-page .rc-divider {
        height: 1px;
        margin: 26px 0;
        background: linear-gradient(90deg, transparent, #e9eefb 12%, #e9eefb 88%, transparent);
    }

    /* Rows as soft cards */
    .recipe-page .rc-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0 12px;
        margin: -12px 0 0;
    }

    .recipe-page .rc-table thead th {
        border: 0;
        padding: 0 12px 4px;
        font-size: 12px;
        font-weight: 800;
        color: #7a86a5;
        white-space: nowrap;
        text-align: right;
    }

    .recipe-page .rc-table tbody td {
        padding: 10px 12px;
        vertical-align: middle;
        background: #f8faff;
        border-top: 1px solid #e9eefb;
        border-bottom: 1px solid #e9eefb;
    }

    .recipe-page .rc-table tbody td:first-child {
        border-right: 1px solid #e9eefb;
        border-radius: 0 14px 14px 0;
    }

    .recipe-page .rc-table tbody td:last-child {
        border-left: 1px solid #e9eefb;
        border-radius: 14px 0 0 14px;
    }

    .recipe-page .rc-table tbody tr:hover td {
        background: #f3f7ff;
    }

    .recipe-page .rc-table .rc-control {
        height: 44px;
        background: #fff;
    }

    .recipe-page .rc-row-num {
        width: 30px;
        height: 30px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        font-size: 12px;
        font-weight: 800;
        color: var(--rc-blue);
        background: rgba(1, 98, 232, .1);
    }

    .recipe-page .rc-row-total {
        background: #eef3ff !important;
        color: var(--rc-blue-dark);
        font-weight: 800;
        text-align: center;
        cursor: default;
    }

    .recipe-page .rc-amount {
        display: inline-block;
        font-weight: 800;
        color: var(--rc-blue-dark);
    }

    .recipe-page .rc-del {
        width: 40px;
        height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 11px;
        border: 1px solid #f6cdd6;
        background: #fff5f7;
        color: #d9284d;
        cursor: pointer;
        transition: all .18s ease;
    }

    .recipe-page .rc-del:hover {
        background: #d9284d;
        border-color: #d9284d;
        color: #fff;
    }

    .recipe-page .rc-empty {
        display: none;
        padding: 34px 20px;
        text-align: center;
        border: 1.5px dashed #cfd9f0;
        border-radius: 16px;
        background: #f9fbff;
        color: var(--rc-muted);
        font-size: 13px;
        font-weight: 600;
    }

    .recipe-page .rc-empty i {
        display: block;
        margin-bottom: 10px;
        font-size: 26px;
        color: #b9c4dd;
    }

    .recipe-page .rc-empty.is-error {
        border-color: #f0a9b8;
        background: #fff6f8;
        color: #98223d;
    }

    .recipe-page .rc-table-wrap {
        overflow-x: auto;
        padding-bottom: 2px;
    }

    .recipe-page .rc-table-wrap::-webkit-scrollbar {
        height: 8px;
    }

    .recipe-page .rc-table-wrap::-webkit-scrollbar-thumb {
        border-radius: 99px;
        background: #d7e0f4;
    }

    /* Footer / totals */
    .recipe-page .rc-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        flex-wrap: wrap;
        margin-top: 22px;
        padding: 20px 22px;
        border-radius: 16px;
        background: linear-gradient(120deg, #f4f8ff 0%, #fbfcff 100%);
        border: 1px solid #e9eefb;
    }

    .recipe-page .rc-totals {
        display: flex;
        align-items: flex-end;
        gap: 26px;
        flex-wrap: wrap;
    }

    .recipe-page .rc-total-label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: var(--rc-muted);
        margin-bottom: 2px;
    }

    .recipe-page .rc-total-value {
        font-size: 22px;
        font-weight: 800;
        line-height: 1.2;
        color: var(--rc-blue-dark);
    }

    .recipe-page .rc-total-value.rc-grand {
        font-size: 28px;
    }

    .recipe-page .rc-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .recipe-page .rc-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 48px;
        padding: 0 24px;
        border-radius: 12px;
        border: 0;
        font-size: 14px;
        font-weight: 800;
        cursor: pointer;
        transition: transform .18s ease, box-shadow .18s ease, filter .18s ease;
    }

    .recipe-page .rc-btn-primary {
        color: #fff;
        background: linear-gradient(135deg, var(--rc-blue) 0%, var(--rc-blue-dark) 100%);
        box-shadow: 0 14px 26px -14px rgba(1, 98, 232, .95);
    }

    .recipe-page .rc-btn-primary:hover,
    .recipe-page .rc-btn-primary:focus {
        color: #fff;
        transform: translateY(-2px);
        filter: brightness(1.05);
    }

    .recipe-page .rc-btn-soft {
        color: #4d5875;
        background: #fff;
        border: 1.5px solid var(--rc-border);
    }

    .recipe-page .rc-btn-soft:hover {
        border-color: var(--rc-blue);
        color: var(--rc-blue);
    }

    .recipe-page .rc-btn-add {
        color: var(--rc-blue);
        background: rgba(1, 98, 232, .06);
        border: 1.5px dashed rgba(1, 98, 232, .45);
    }

    .recipe-page .rc-btn-add:hover {
        background: rgba(1, 98, 232, .11);
        border-color: var(--rc-blue);
    }

    .recipe-page .rc-hint {
        display: flex;
        align-items: center;
        gap: 7px;
        margin-top: 14px;
        font-size: 12px;
        color: var(--rc-muted);
    }

    .recipe-page .rc-hint i {
        color: var(--rc-blue);
    }

    /* Show page */
    .recipe-page .rc-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 22px;
        flex-wrap: wrap;
        padding: 24px;
        margin-bottom: 24px;
        border-radius: 18px;
        border: 1px solid #e9eefb;
        background: linear-gradient(120deg, #f4f8ff 0%, #ffffff 72%);
    }

    .recipe-page .rc-hero-main {
        display: flex;
        align-items: center;
        gap: 16px;
        min-width: 0;
    }

    .recipe-page .rc-hero-icon {
        width: 64px;
        height: 64px;
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 18px;
        font-size: 24px;
        color: #fff;
        background: linear-gradient(135deg, var(--rc-blue) 0%, var(--rc-blue-dark) 100%);
        box-shadow: 0 16px 28px -14px rgba(1, 98, 232, .9);
    }

    .recipe-page .rc-eyebrow {
        display: inline-block;
        margin-bottom: 4px;
        font-size: 11.5px;
        font-weight: 800;
        letter-spacing: .2px;
        color: var(--rc-blue);
        text-transform: uppercase;
    }

    .recipe-page .rc-hero h4 {
        margin: 0 0 6px;
        font-size: 21px;
        font-weight: 800;
        color: var(--rc-ink);
        word-break: break-word;
    }

    .recipe-page .rc-note {
        display: flex;
        align-items: flex-start;
        gap: 7px;
        max-width: 460px;
        font-size: 12.5px;
        line-height: 1.8;
        color: var(--rc-muted);
    }

    .recipe-page .rc-note i {
        margin-top: 3px;
        color: #97a2bd;
    }

    .recipe-page .rc-stats {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
    }

    .recipe-page .rc-stat {
        min-width: 158px;
        padding: 14px 18px;
        border-radius: 14px;
        border: 1px solid #e9eefb;
        background: #fff;
    }

    .recipe-page .rc-stat span {
        display: block;
        margin-bottom: 4px;
        font-size: 11.5px;
        font-weight: 700;
        color: var(--rc-muted);
    }

    .recipe-page .rc-stat strong {
        display: block;
        font-size: 22px;
        font-weight: 800;
        line-height: 1.2;
        color: var(--rc-ink);
    }

    .recipe-page .rc-stat.is-primary {
        border-color: transparent;
        background: linear-gradient(135deg, var(--rc-blue) 0%, var(--rc-blue-dark) 100%);
        box-shadow: 0 18px 30px -16px rgba(1, 98, 232, .95);
    }

    .recipe-page .rc-stat.is-primary span {
        color: rgba(255, 255, 255, .8);
    }

    .recipe-page .rc-stat.is-primary strong {
        color: #fff;
    }

    .recipe-page .rc-show-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 4px;
    }

    /* Select2 theme */
    .recipe-page .select2-container {
        width: 100% !important;
    }

    .recipe-page .select2-container--default .select2-selection--single {
        height: 48px;
        display: flex;
        align-items: center;
        border: 1.5px solid var(--rc-border);
        border-radius: 12px;
        background: var(--rc-soft);
        transition: border-color .18s ease, box-shadow .18s ease, background .18s ease;
    }

    .recipe-page .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 46px;
        padding-right: 15px;
        padding-left: 36px;
        font-size: 14px;
        font-weight: 600;
        color: var(--rc-ink);
    }

    .recipe-page .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: #a7b0c7;
        font-weight: 500;
    }

    .recipe-page .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 46px;
        width: 28px;
    }

    .recipe-page .select2-container--default.select2-container--focus .select2-selection--single,
    .recipe-page .select2-container--default.select2-container--open .select2-selection--single {
        border-color: var(--rc-blue);
        background: #fff;
        box-shadow: 0 0 0 4px rgba(1, 98, 232, .12);
    }

    .recipe-page .select2-dropdown {
        border: 1px solid #dfe6f6;
        border-radius: 12px;
        box-shadow: 0 18px 36px -20px rgba(22, 33, 61, .5);
        overflow: hidden;
        font-size: 13.5px;
    }

    .recipe-page .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background: var(--rc-blue);
    }

    .recipe-page .select2-container--default .select2-results__option[aria-selected=true] {
        background: #eef3ff;
        color: var(--rc-blue-dark);
        font-weight: 700;
    }

    .recipe-page .select2-search--dropdown .select2-search__field {
        border-radius: 9px;
        border-color: var(--rc-border);
        padding: 7px 10px;
    }

    .recipe-page .select2-search--dropdown .select2-search__field:focus {
        outline: 0;
        border-color: var(--rc-blue);
    }

    .recipe-page .select2-results__options {
        padding: 6px;
    }

    .recipe-page .select2-results__option {
        border-radius: 8px;
        padding: 8px 10px;
    }

    @media (max-width: 991.98px) {
        .recipe-page .rc-body {
            padding: 20px;
        }

        .recipe-page .rc-table {
            min-width: 760px;
        }
    }

    @media (max-width: 575.98px) {
        .recipe-page .rc-footer {
            flex-direction: column;
            align-items: stretch;
        }

        .recipe-page .rc-actions {
            justify-content: stretch;
        }

        .recipe-page .rc-actions .rc-btn {
            flex: 1 1 auto;
        }

        .recipe-page .rc-hero {
            padding: 18px;
        }

        .recipe-page .rc-stats {
            width: 100%;
        }

        .recipe-page .rc-stat {
            flex: 1 1 calc(50% - 6px);
            min-width: 0;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .recipe-page .rc-btn,
        .recipe-page .rc-del {
            transition: none;
        }
    }
</style>
