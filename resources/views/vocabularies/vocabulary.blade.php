@php
  $isAdmin = request()->is('*-admin*') || request()->is('admin*');
@endphp

<!-- Header -->
@include("layouts/header")

@include("layouts/sidebar")

<!-- ======== main-wrapper start =========== -->
<style>
  html,
  body,
  .main-wrapper {
    overflow-x: clip !important;
  }
  .vocab-sticky-sidebar {
    position: -webkit-sticky !important;
    position: sticky !important;
    top: 88px !important;
    z-index: 10;
  }
</style>
<main class="main-wrapper" style="{{ $isAdmin ? 'margin-left: 300px;' : 'margin-left: 0px !important; width: 100% !important; background: #f8fafc; min-height: 100vh;' }}">
  @if($isAdmin)
    @yield('content_voca')
  @else
    <div class="container-fluid px-3 px-lg-4 py-4">
      <!-- Mobile Sidebar Trigger (Bootstrap 5 Offcanvas) -->
      <div class="d-lg-none mb-3">
        <button class="btn btn-outline-primary btn-sm fw-semibold d-inline-flex align-items-center gap-2"
                type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#vocabSidebarOffcanvas"
                aria-controls="vocabSidebarOffcanvas"
                style="border-radius: 10px;">
          ☰ Danh mục Từ vựng
        </button>
      </div>

      <div class="row g-4">
        <!-- Left Sidebar (Desktop - Bootstrap 5 Sticky) -->
        <aside class="col-lg-3 col-xl-2 d-none d-lg-block">
          <div class="card border-0 shadow-sm p-3 vocab-sticky-sidebar"
               style="border-radius: 16px; border: 1px solid #e2e8f0 !important; background: #ffffff;">
            <div class="px-2 pb-2 mb-2 border-bottom">
              <span class="text-uppercase fw-bold text-muted" style="font-size: 11px; letter-spacing: 0.8px;">
                Phân hệ Từ vựng
              </span>
            </div>
            <ul class="nav nav-pills flex-column gap-1">
              <li class="nav-item">
                <a href="{{ route('vocabulary.index') }}"
                   class="nav-link d-flex align-items-center gap-2 fw-semibold {{ request()->routeIs('vocabulary.index', 'vocabulary.show', 'vocabulary.review', 'vocabulary.reviews.show') ? 'active' : 'text-dark' }}"
                   style="border-radius: 10px; font-size: 14px; padding: 10px 12px;">
                  <span>📚</span>
                  <span>Từ vựng của tôi</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('vocabulary.sessions.index') }}"
                   class="nav-link d-flex align-items-center gap-2 fw-semibold {{ request()->routeIs('vocabulary.sessions.index', 'vocabulary.sessions.practice', 'vocabulary.sessions.summary') ? 'active' : 'text-dark' }}"
                   style="border-radius: 10px; font-size: 14px; padding: 10px 12px;">
                  <span>✍️</span>
                  <span>Ôn theo phiên (GĐ 1)</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('vocabulary.sessions.master-review') }}"
                   class="nav-link d-flex align-items-center gap-2 fw-semibold {{ request()->routeIs('vocabulary.sessions.master-review') ? 'active' : 'text-dark' }}"
                   style="border-radius: 10px; font-size: 14px; padding: 10px 12px;">
                  <span>🧠</span>
                  <span>Bảng Tổng Ôn (SRS)</span>
                </a>
              </li>
            </ul>
          </div>
        </aside>

        <!-- Mobile Offcanvas Sidebar (Bootstrap 5) -->
        <div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="vocabSidebarOffcanvas" aria-labelledby="vocabSidebarOffcanvasLabel" style="width: 280px;">
          <div class="offcanvas-header border-bottom">
            <h6 class="offcanvas-title fw-bold text-uppercase text-muted" id="vocabSidebarOffcanvasLabel" style="font-size: 12px; letter-spacing: 0.8px;">
              Phân hệ Từ vựng
            </h6>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
          </div>
          <div class="offcanvas-body">
            <ul class="nav nav-pills flex-column gap-1">
              <li class="nav-item">
                <a href="{{ route('vocabulary.index') }}"
                   class="nav-link d-flex align-items-center gap-2 fw-semibold {{ request()->routeIs('vocabulary.index', 'vocabulary.show', 'vocabulary.review', 'vocabulary.reviews.show') ? 'active' : 'text-dark' }}"
                   style="border-radius: 10px; font-size: 14px; padding: 10px 12px;">
                  <span>📚</span>
                  <span>Từ vựng của tôi</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('vocabulary.sessions.index') }}"
                   class="nav-link d-flex align-items-center gap-2 fw-semibold {{ request()->routeIs('vocabulary.sessions.index', 'vocabulary.sessions.practice', 'vocabulary.sessions.summary') ? 'active' : 'text-dark' }}"
                   style="border-radius: 10px; font-size: 14px; padding: 10px 12px;">
                  <span>✍️</span>
                  <span>Ôn theo phiên (GĐ 1)</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('vocabulary.sessions.master-review') }}"
                   class="nav-link d-flex align-items-center gap-2 fw-semibold {{ request()->routeIs('vocabulary.sessions.master-review') ? 'active' : 'text-dark' }}"
                   style="border-radius: 10px; font-size: 14px; padding: 10px 12px;">
                  <span>🧠</span>
                  <span>Bảng Tổng Ôn (SRS)</span>
                </a>
              </li>
            </ul>
          </div>
        </div>

        <!-- Main Content Column -->
        <div class="col-lg-9 col-xl-10">
          @yield('content_voca')
        </div>
      </div>
    </div>
  @endif
</main>
<!-- ======== main-wrapper end =========== -->
<!-- Footer -->
@include("layouts/footer")