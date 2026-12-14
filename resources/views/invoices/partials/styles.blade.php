<style>
    .invoice-page-shell {
        --sc-primary: #4f6bed;
        --sc-primary-soft: #eef2ff;
        --sc-ink: #1f2d3d;
        --sc-muted: #7b8794;
        --sc-border: #e6eaf2;
        --sc-surface: #ffffff;
        --sc-bg: #f6f8fc;
        --sc-radius: 18px;
    }

    .invoice-page-shell .invoice-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
        padding: 24px 26px;
        margin-bottom: 18px;
        color: #fff;
        border-radius: var(--sc-radius);
        background:
            radial-gradient(circle at 10% 20%, rgba(255, 255, 255, .14), transparent 28%),
            linear-gradient(135deg, #3f5bd9 0%, #5a73e8 55%, #7c8ff0 100%);
        box-shadow: 0 16px 38px rgba(79, 107, 237, .24);
    }

    .invoice-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
        padding: 24px 26px;
        margin-bottom: 18px;
        color: #fff;
        border-radius: 18px;
        background:
            radial-gradient(circle at 10% 20%, rgba(255, 255, 255, .14), transparent 28%),
            linear-gradient(135deg, #3f5bd9 0%, #5a73e8 55%, #7c8ff0 100%);
        box-shadow: 0 16px 38px rgba(79, 107, 237, .24);
    }

    .invoice-hero .hero-eyebrow {
        display: inline-block;
        margin-bottom: 6px;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: .4px;
        color: rgba(255, 255, 255, .78);
    }

    .invoice-hero h3 {
        margin: 0 0 6px;
        font-size: 24px;
        font-weight: 700;
        color: #fff;
    }

    .invoice-hero p {
        margin: 0;
        max-width: 620px;
        font-size: 13px;
        color: rgba(255, 255, 255, .78);
    }

    .invoice-hero .hero-steps {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .invoice-hero .hero-step {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 13px;
        font-size: 12px;
        font-weight: 700;
        color: rgba(255, 255, 255, .86);
        border: 1px solid rgba(255, 255, 255, .2);
        border-radius: 999px;
        background: rgba(255, 255, 255, .1);
        backdrop-filter: blur(4px);
    }

    .invoice-hero .hero-step span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 20px;
        height: 20px;
        font-size: 11px;
        border-radius: 50%;
        background: rgba(255, 255, 255, .2);
    }

    .invoice-page-shell .section-card,
    .invoice-page-shell .card {
        border: 0;
        border-radius: var(--sc-radius);
        background: var(--sc-surface);
        box-shadow: 0 10px 30px rgba(31, 45, 61, .06);
    }

    .invoice-page-shell .section-card > .card-header,
    .invoice-page-shell .card > .card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
        padding: 18px 22px;
        border-bottom: 1px solid var(--sc-border);
        background: transparent;
    }

    .invoice-page-shell .invoice-meta-card > .card-header {
        display: block;
    }

    .invoice-page-shell .invoice-meta-card .section-heading {
        margin-bottom: 12px;
    }

    .invoice-page-shell .section-heading {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .invoice-page-shell .section-heading h6 {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        color: var(--sc-ink);
    }

    .invoice-page-shell .section-heading small {
        display: block;
        margin-top: 2px;
        font-size: 11px;
        color: var(--sc-muted);
    }

    .invoice-page-shell .section-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        font-size: 16px;
        color: var(--sc-primary);
        border-radius: 13px;
        background: var(--sc-primary-soft);
    }

    .invoice-page-shell .card-body {
        padding: 20px 22px;
    }

    .invoice-page-shell .form-group {
        margin-bottom: 16px;
    }

    .invoice-page-shell .form-group > label {
        margin-bottom: 7px;
        font-size: 12px;
        font-weight: 700;
        color: #536174;
    }

    .invoice-page-shell .required {
        color: #e25555;
    }

    .invoice-page-shell .form-control {
        height: 44px;
        border-color: var(--sc-border);
        border-radius: 12px;
        background: #fff;
        color: var(--sc-ink);
        font-size: 13px;
        box-shadow: none;
    }

    .invoice-page-shell textarea.form-control {
        height: auto;
    }

    .invoice-page-shell .form-control:focus {
        border-color: #aab8f8;
        box-shadow: 0 0 0 3px rgba(79, 107, 237, .1);
    }

    .invoice-page-shell .form-control[readonly] {
        background: #f8faff;
    }

    .invoice-page-shell .select2-container--default .select2-selection--single {
        height: 44px;
        border-color: var(--sc-border);
        border-radius: 12px;
    }

    .invoice-page-shell .select2-container {
        width: 100% !important;
        max-width: 100%;
        min-width: 0;
    }

    .invoice-page-shell .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 42px;
        padding-right: 12px;
        padding-left: 30px;
        overflow: hidden;
        color: var(--sc-ink);
        font-size: 13px;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .invoice-page-shell .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 42px;
    }

    .invoice-page-shell .entity-field {
        display: flex;
        align-items: stretch;
        gap: 8px;
        width: 100%;
        min-width: 0;
    }

    .invoice-page-shell .entity-field > .flex-grow-1,
    .invoice-page-shell .entity-field > select,
    .invoice-page-shell .entity-field > .select2-container {
        flex: 1 1 auto;
        width: auto;
        min-width: 0;
    }

    .invoice-page-shell .entity-field .add-entity-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 44px;
        width: 44px;
        min-width: 44px;
        height: 44px;
        padding: 0;
        border-radius: 12px;
    }

    .invoice-page-shell .invoice-meta-card .row > [class*="col-"] {
        min-width: 0;
    }

    .invoice-page-shell .products-card > .card-body,
    .invoice-page-shell .items-card > .card-body {
        padding: 0;
    }

    .invoice-page-shell .product-search-wrap {
        padding: 16px 18px;
        border-bottom: 1px solid var(--sc-border);
        background: #fbfcff;
    }

    .invoice-page-shell .search-box {
        position: relative;
    }

    .invoice-page-shell .search-box i {
        position: absolute;
        top: 50%;
        right: 15px;
        font-size: 14px;
        color: #9aa5b5;
        transform: translateY(-50%);
        pointer-events: none;
    }

    .invoice-page-shell .search-box .form-control {
        padding-right: 42px;
        background: #fff;
    }

    .invoice-page-shell .product-list {
        max-height: 610px;
        overflow: auto;
    }

    .invoice-page-shell .product-list table {
        margin-bottom: 0;
    }

    .invoice-page-shell .product-list thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        padding: 12px 14px;
        font-size: 11px;
        font-weight: 700;
        color: #667085;
        border-top: 0;
        border-bottom: 1px solid var(--sc-border);
        background: #f8faff;
        white-space: nowrap;
    }

    .invoice-page-shell .product-list tbody td {
        padding: 11px 14px;
        font-size: 12px;
        vertical-align: middle;
        border-color: #f0f2f8;
    }

    .invoice-page-shell .product-list tbody tr:hover {
        background: #f8faff;
    }

    .invoice-page-shell .btn-add-invoice {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        padding: 0;
        border-radius: 50%;
        box-shadow: 0 6px 12px rgba(79, 107, 237, .2);
    }

    .invoice-page-shell .btn-add-invoice.btn-white,
    .invoice-page-shell .btn-add-invoice.disabled {
        box-shadow: none;
        opacity: .55;
    }

    .invoice-page-shell .items-toolbar {
        padding: 16px 20px 0;
    }

    .invoice-page-shell .error-message {
        min-height: 0;
    }

    .invoice-page-shell .items-card,
    .invoice-page-shell .items-card > .card-body {
        height: auto;
        overflow: visible;
    }

    .invoice-page-shell .content-info,
    .invoice-page-shell .items-scroll {
        height: auto;
        min-height: 220px;
        max-height: 45vh;
        margin: 0 20px;
        overflow: auto;
        overscroll-behavior: contain;
        border: 1px solid #edf0f7;
        border-radius: 14px;
        background: #fff;
    }

    .invoice-page-shell .content-info > .table-responsive {
        overflow: visible;
    }

    .invoice-page-shell .scrollable-card {
        max-height: 610px;
        padding: 0;
        overflow: auto;
    }

    .invoice-page-shell .scrollable-card .table {
        margin-bottom: 0;
    }

    .invoice-page-shell .items-table {
        min-width: 980px;
        margin-bottom: 0;
    }

    .invoice-page-shell .items-table thead th,
    .invoice-page-shell .table thead th {
        padding: 11px 10px;
        font-size: 11px;
        font-weight: 700;
        color: #667085;
        border-top: 0;
        border-bottom: 1px solid var(--sc-border);
        background: #f8faff;
        white-space: nowrap;
        vertical-align: middle;
    }

    .invoice-page-shell .items-table thead th {
        position: sticky;
        top: 0;
        z-index: 3;
    }

    .invoice-page-shell .items-table tbody td,
    .invoice-page-shell .table tbody td {
        padding: 8px;
        vertical-align: middle;
        border-color: #f0f2f8;
        white-space: nowrap;
    }

    .invoice-page-shell .items-table tbody td {
        background: #fff;
    }

    .invoice-page-shell .table tbody tr:hover {
        background: #f8faff;
    }

    .invoice-page-shell .items-table th:nth-child(1),
    .invoice-page-shell .items-table td:nth-child(1) {
        width: 44px;
        min-width: 44px;
        text-align: center;
    }

    .invoice-page-shell .items-table th:nth-child(2),
    .invoice-page-shell .items-table td:nth-child(2) {
        width: 260px;
        min-width: 240px;
    }

    .invoice-page-shell .items-table th:nth-child(3),
    .invoice-page-shell .items-table td:nth-child(3) {
        width: 140px;
        min-width: 140px;
    }

    .invoice-page-shell .items-table th:nth-child(4),
    .invoice-page-shell .items-table td:nth-child(4),
    .invoice-page-shell .items-table th:nth-child(5),
    .invoice-page-shell .items-table td:nth-child(5) {
        width: 92px;
        min-width: 92px;
    }

    .invoice-page-shell .items-table th:nth-child(6),
    .invoice-page-shell .items-table td:nth-child(6),
    .invoice-page-shell .items-table th:nth-child(7),
    .invoice-page-shell .items-table td:nth-child(7) {
        width: 112px;
        min-width: 112px;
    }

    .invoice-page-shell .items-table th:nth-child(8),
    .invoice-page-shell .items-table td:nth-child(8) {
        width: 60px;
        min-width: 60px;
        text-align: center;
    }

    .invoice-page-shell .items-table .form-control {
        width: 100%;
        min-width: 0;
        height: 40px;
        border-radius: 10px;
    }

    .invoice-page-shell .items-table .select2-container {
        width: 100% !important;
        min-width: 0;
    }

    .invoice-page-shell .items-table .select2-container--default .select2-selection--single {
        height: 40px;
        border-radius: 10px;
    }

    .invoice-page-shell .items-table .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 38px;
        padding-right: 10px;
        padding-left: 26px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .invoice-page-shell .items-table .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 38px;
    }

    .invoice-page-shell .items-table .product_name {
        background: #f8faff;
    }

    .invoice-page-shell .items-table .row_sub_total {
        background: #f8faff;
        font-weight: 700;
    }

    .invoice-page-shell .invoice-summary {
        padding: 20px;
        border-top: 1px solid var(--sc-border);
        background: #fbfcff;
    }

    .invoice-page-shell .summary-box {
        height: 100%;
        padding: 16px;
        border: 1px solid var(--sc-border);
        border-radius: 16px;
        background: #fff;
    }

    .invoice-page-shell .summary-title {
        margin: 0 0 10px;
        font-size: 14px;
        font-weight: 700;
        color: var(--sc-ink);
    }

    .invoice-page-shell .summary-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 8px 0;
        border-bottom: 1px dashed #e8ecf4;
    }

    .invoice-page-shell .summary-row:last-child {
        border-bottom: 0;
    }

    .invoice-page-shell .summary-row > label {
        margin: 0;
        font-size: 12px;
        font-weight: 600;
        color: #5c6a7d;
    }

    .invoice-page-shell .summary-row .form-control {
        max-width: 180px;
        height: 38px;
        text-align: left;
    }

    .invoice-page-shell .summary-row.total {
        margin-top: 4px;
        padding-top: 12px;
    }

    .invoice-page-shell .summary-row.total > label {
        color: var(--sc-ink);
        font-weight: 700;
    }

    .invoice-page-shell .summary-row.total .form-control {
        color: #2638a6;
        border-color: #c7d2fe;
        background: #eef2ff;
        font-weight: 700;
    }

    .invoice-page-shell .tax-toggle {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin-right: 8px;
        font-size: 10px;
        font-weight: 600;
        color: var(--sc-muted);
    }

    .invoice-page-shell .tax-toggle input {
        margin: 0;
    }

    .invoice-page-shell .payment-fields {
        display: grid;
        grid-template-columns: minmax(115px, 1fr) minmax(105px, .9fr);
        gap: 8px;
        width: 100%;
        max-width: 320px;
    }

    .invoice-page-shell .payment-fields .form-control {
        max-width: none;
    }

    .invoice-page-shell .invoice-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        padding: 0 20px 20px;
        background: #fbfcff;
    }

    .invoice-page-shell .preview-toggle {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin: 0;
        font-size: 12px;
        font-weight: 600;
        color: #5c6a7d;
        cursor: pointer;
        position: relative;
    }

    .invoice-page-shell .preview-toggle input,
    .invoice-page-shell .preview-toggle .form-check-input {
        position: static;
        width: 17px;
        height: 17px;
        margin: 0;
        flex: 0 0 auto;
        float: none;
    }

    .invoice-page-shell .action-buttons {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .invoice-page-shell .action-buttons .btn {
        padding: 10px 22px;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 700;
    }

    .invoice-page-shell .action-buttons .btn-primary {
        box-shadow: 0 8px 18px rgba(79, 107, 237, .24);
    }

    .invoice-page-shell .badge-soft {
        padding: 7px 11px;
        color: #4f5f72;
        border-radius: 999px;
        background: #f1f4fa;
        font-size: 11px;
        font-weight: 700;
    }

    .invoice-page-shell .content-total {
        display: table;
        width: 100%;
        margin-top: 14px;
        border-collapse: separate;
        border-spacing: 0;
        border: 1px solid var(--sc-border);
        border-radius: 14px;
        overflow: hidden;
        background: #fff;
    }

    .invoice-page-shell .content-total tbody {
        display: table-row-group;
    }

    .invoice-page-shell .content-total tr {
        display: table-row;
    }

    .invoice-page-shell .content-total td,
    .invoice-page-shell .content-total th {
        padding: 9px 12px;
        vertical-align: middle;
        border-top: 1px solid #eef1f7;
    }

    .invoice-page-shell .content-total tr:first-child td,
    .invoice-page-shell .content-total tr:first-child th {
        border-top: 0;
    }

    .invoice-page-shell .content-total th {
        width: 45%;
        text-align: right;
        font-size: 12px;
        font-weight: 600;
        color: #5c6a7d;
    }

    .invoice-page-shell .content-total td:empty {
        width: 1px;
        padding: 0;
    }

    .invoice-page-shell .content-total .form-control {
        width: 100%;
        max-width: 210px;
        height: 38px;
        margin-right: auto;
        text-align: left;
        border-radius: 10px;
    }

    .invoice-page-shell .content-total #total,
    .invoice-page-shell .content-total .total {
        color: #2638a6;
        border-color: #c7d2fe;
        background: #eef2ff;
        font-weight: 700;
    }

    .invoice-page-shell #save-invoice {
        padding: 10px 24px;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 700;
        box-shadow: 0 8px 18px rgba(79, 107, 237, .24);
    }

    .invoice-page-shell a.btn-warning,
    .invoice-page-shell .btn-warning {
        border-radius: 12px;
        font-weight: 700;
    }

    .invoice-page-shell .badge {
        border-radius: 999px;
        padding: 6px 10px;
        font-weight: 600;
    }

    .invoice-page-shell .alert {
        border: 0;
        border-radius: 14px;
    }

    @media (max-width: 991.98px) {
        .invoice-page-shell .content-info,
        .invoice-page-shell .items-scroll {
            min-height: 180px;
            max-height: 42vh;
        }

        .invoice-page-shell .entity-field {
            width: 100%;
        }
    }

    @media (max-width: 767.98px) {
        .invoice-page-shell .content-info,
        .invoice-page-shell .items-scroll {
            margin-right: 12px;
            margin-left: 12px;
            max-height: 45vh;
        }

        .invoice-page-shell .summary-row {
            gap: 8px;
        }

        .invoice-page-shell .payment-fields {
            grid-template-columns: 1fr;
            max-width: none;
        }
    }

    @media (max-width: 575.98px) {
        .invoice-page-shell .invoice-hero,
        .invoice-hero,
        .invoice-page-shell .section-card > .card-header,
        .invoice-page-shell .card > .card-header,
        .invoice-page-shell .invoice-summary,
        .invoice-page-shell .invoice-actions {
            padding-right: 16px;
            padding-left: 16px;
        }

        .invoice-page-shell .content-info {
            margin-right: 12px;
            margin-left: 12px;
        }

        .invoice-page-shell .summary-row {
            align-items: flex-start;
            flex-direction: column;
        }

        .invoice-page-shell .summary-row .form-control,
        .invoice-page-shell .payment-fields {
            max-width: none;
            width: 100%;
        }

        .invoice-page-shell .action-buttons {
            width: 100%;
        }

        .invoice-page-shell .action-buttons .btn {
            flex: 1;
        }

        .invoice-page-shell .content-total .form-control {
            max-width: none;
        }
    }
</style>
