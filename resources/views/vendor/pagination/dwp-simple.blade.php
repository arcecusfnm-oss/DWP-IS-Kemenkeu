@if ($paginator->hasPages())
    @once('dwp-pagination-css')
        <style>
            .dwp-pagination-nav {
                display: flex;
                justify-content: flex-end;
                width: 100%;
            }
            .dwp-pagination {
                list-style: none;
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 6px;
                margin: 0;
                padding: 0;
            }
            .dwp-page-link {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 38px;
                min-height: 38px;
                padding: 0 12px;
                border: 1px solid #e5d5cb;
                border-radius: 10px;
                font-size: 13px;
                font-weight: 600;
                line-height: 1;
                color: #7c3512;
                background: #ffffff;
                text-decoration: none;
                box-sizing: border-box;
                transition: background 0.15s, border-color 0.15s, color 0.15s;
            }
            .dwp-page-nav {
                padding: 0 14px;
            }
            a.dwp-page-link:hover {
                background: #fdf6f2;
                border-color: #d6bcae;
            }
            .dwp-page-item.is-disabled .dwp-page-link {
                color: #b9a79b;
                background: #faf6f3;
                border-color: #efe4dc;
                cursor: not-allowed;
            }
            @media (max-width: 640px) {
                .dwp-pagination-nav {
                    justify-content: center;
                }
                .dwp-pagination {
                    justify-content: center;
                }
                .dwp-page-link {
                    min-width: 34px;
                    min-height: 34px;
                    padding: 0 10px;
                    font-size: 12px;
                }
                .dwp-page-nav {
                    padding: 0 11px;
                }
            }
        </style>
    @endonce

    <nav class="dwp-pagination-nav" role="navigation" aria-label="Navigasi halaman">
        <ul class="dwp-pagination">
            @if ($paginator->onFirstPage())
                <li class="dwp-page-item is-disabled" aria-disabled="true" aria-label="Sebelumnya">
                    <span class="dwp-page-link dwp-page-nav" aria-hidden="true">&lsaquo; Sebelumnya</span>
                </li>
            @else
                <li class="dwp-page-item">
                    <a class="dwp-page-link dwp-page-nav" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya">&lsaquo; Sebelumnya</a>
                </li>
            @endif

            @if ($paginator->hasMorePages())
                <li class="dwp-page-item">
                    <a class="dwp-page-link dwp-page-nav" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya">Berikutnya &rsaquo;</a>
                </li>
            @else
                <li class="dwp-page-item is-disabled" aria-disabled="true" aria-label="Berikutnya">
                    <span class="dwp-page-link dwp-page-nav" aria-hidden="true">Berikutnya &rsaquo;</span>
                </li>
            @endif
        </ul>
    </nav>
@endif