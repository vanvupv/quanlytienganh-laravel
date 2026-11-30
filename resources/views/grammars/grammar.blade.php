@php
  $isAdmin = request()->is('*-admin*') || request()->is('admin*');
  $currentGrammarView = $viewMode ?? request()->query('view', 'my');
  $isPeriodicActive = request()->routeIs('grammar.periodic.*');
  $isMyGrammarActive = !$isPeriodicActive && (
      request()->routeIs('grammar.lesson.show', 'grammar.lessons.review', 'grammar.reviews.show')
      || (request()->routeIs('grammar.index') && $currentGrammarView !== 'roadmap')
  );
  $isRoadmapGrammarActive = !$isPeriodicActive && request()->routeIs('grammar.index') && $currentGrammarView === 'roadmap';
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
  .grammar-sticky-sidebar {
    position: -webkit-sticky !important;
    position: sticky !important;
    top: 88px !important;
    z-index: 10;
  }
  .grammar-side-stage-link {
    transition: all 0.16s ease;
    border-radius: 10px;
    font-size: 13px;
    padding: 8px 10px;
    color: #475569;
  }
  .grammar-side-stage-link:hover {
    background: #eff6ff;
    color: #2563eb;
  }
  .grammar-sidebar-notice {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px;
    font-size: 12px;
    line-height: 1.5;
    color: #475569;
    text-align: left;
  }
  .grammar-sidebar-notice strong {
    color: #0f172a !important;
  }
</style>

<main class="main-wrapper" style="{{ $isAdmin ? 'margin-left: 300px;' : 'margin-left: 0px !important; width: 100% !important; background: #f8fafc; min-height: 100vh;' }}">
  @if($isAdmin)
    @yield('content_grammar')
  @else
    <div class="container-fluid px-3 px-lg-4 py-4">
      <!-- Mobile Sidebar Trigger (Bootstrap 5 Offcanvas) -->
      <div class="d-lg-none mb-3">
        <button class="btn btn-outline-primary btn-sm fw-semibold d-inline-flex align-items-center gap-2"
                type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#grammarSidebarOffcanvas"
                aria-controls="grammarSidebarOffcanvas"
                style="border-radius: 10px;">
          ☰ Danh mục Ngữ pháp
        </button>
      </div>

      <div class="row g-4">
        <!-- Left Sidebar (Desktop - Bootstrap 5 Sticky) -->
        <aside class="col-lg-3 col-xl-2 d-none d-lg-block">
          <div class="card border-0 shadow-sm p-3 grammar-sticky-sidebar"
               style="border-radius: 16px; border: 1px solid #e2e8f0 !important; background: #ffffff;">
            <div class="px-2 pb-2 mb-2 border-bottom text-start">
              <span class="text-uppercase fw-bold text-muted" style="font-size: 11px; letter-spacing: 0.8px;">
                Phân hệ Ngữ pháp
              </span>
            </div>
            <ul class="nav nav-pills flex-column gap-1">
              <li class="nav-item">
                <a href="{{ route('grammar.index', ['view' => 'my']) }}"
                   class="nav-link d-flex align-items-center gap-2 fw-semibold {{ $isMyGrammarActive ? 'active' : 'text-dark' }}"
                   style="border-radius: 10px; font-size: 13.5px; padding: 10px 12px;">
                  <span>📖</span>
                  <span>Ngữ pháp của tôi</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('grammar.index', ['view' => 'roadmap']) }}"
                   class="nav-link d-flex align-items-center gap-2 fw-semibold {{ $isRoadmapGrammarActive ? 'active' : 'text-dark' }}"
                   style="border-radius: 10px; font-size: 13.5px; padding: 10px 12px;">
                  <span>🗺️</span>
                  <span>Lộ trình / Giai đoạn</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('grammar.periodic.index') }}"
                   class="nav-link d-flex align-items-center gap-2 fw-semibold {{ $isPeriodicActive ? 'active' : 'text-dark' }}"
                   style="border-radius: 10px; font-size: 13.5px; padding: 10px 12px;">
                  <span>🎯</span>
                  <span>Đánh giá định kỳ</span>
                </a>
              </li>
            </ul>

            <!-- Thông báo hướng dẫn chế độ hiển thị -->
            <div class="grammar-sidebar-notice mt-3">
              <div class="fw-bold text-dark mb-1.5 d-flex align-items-center gap-1" style="font-size: 11.5px;">
                <span>ℹ️</span>
                <span>Chế độ hiển thị</span>
              </div>
              <div class="mb-2">
                <strong>• Ngữ pháp của tôi:</strong> Danh sách bài đã học &amp; chưa học, nhóm theo lộ trình hoặc cấp độ (Cơ bản / Trung bình / Nâng cao).
              </div>
              <div class="mb-2">
                <strong>• Lộ trình / Giai đoạn:</strong> Danh sách ngữ pháp sắp xếp theo từng giai đoạn học tập.
              </div>
              <div>
                <strong>• Đánh giá định kỳ:</strong> Buổi kiểm tra tổng hợp theo <strong>tuần / tháng</strong> (độ nặng cao) để đo năng lực &amp; lọc bài còn yếu.
              </div>
            </div>

            @if($isRoadmapGrammarActive && isset($categories) && $categories->isNotEmpty())
              <div class="px-2 pt-3 pb-2 mt-3 border-top text-start">
                <span class="text-uppercase fw-bold text-muted" style="font-size: 10.5px; letter-spacing: 0.8px;">
                  Nhảy nhanh Giai đoạn
                </span>
              </div>
              <div class="d-flex flex-column gap-1">
                @foreach($categories as $sideCat)
                  <a href="#grammar-category-{{ $sideCat->id }}"
                     class="text-decoration-none d-flex align-items-center justify-content-between gap-2 grammar-side-stage-link">
                    <span class="text-truncate fw-medium">{{ $loop->iteration }}. {{ $sideCat->name }}</span>
                    <span class="badge rounded-pill flex-shrink-0"
                          style="background: {{ ($sideCat->studied_count ?? 0) > 0 ? '#eff6ff' : '#f1f5f9' }}; color: {{ ($sideCat->studied_count ?? 0) > 0 ? '#1d4ed8' : '#475569' }}; font-size: 10.5px;"
                          title="{{ $sideCat->completed_count ?? 0 }} hoàn thành, {{ $sideCat->in_progress_count ?? 0 }} đang học">
                      {{ $sideCat->studied_count ?? 0 }}/{{ $sideCat->lessons_count ?? 0 }}
                    </span>
                  </a>
                @endforeach
              </div>
            @endif
          </div>
        </aside>

        <!-- Mobile Offcanvas Sidebar (Bootstrap 5) -->
        <div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="grammarSidebarOffcanvas" aria-labelledby="grammarSidebarOffcanvasLabel" style="width: 280px;">
          <div class="offcanvas-header border-bottom">
            <h6 class="offcanvas-title fw-bold text-uppercase text-muted" id="grammarSidebarOffcanvasLabel" style="font-size: 12px; letter-spacing: 0.8px;">
              Phân hệ Ngữ pháp
            </h6>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
          </div>
          <div class="offcanvas-body">
            <ul class="nav nav-pills flex-column gap-1">
              <li class="nav-item">
                <a href="{{ route('grammar.index', ['view' => 'my']) }}"
                   class="nav-link d-flex align-items-center gap-2 fw-semibold {{ $isMyGrammarActive ? 'active' : 'text-dark' }}"
                   style="border-radius: 10px; font-size: 14px; padding: 10px 12px;">
                  <span>📖</span>
                  <span>Ngữ pháp của tôi</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('grammar.index', ['view' => 'roadmap']) }}"
                   class="nav-link d-flex align-items-center gap-2 fw-semibold {{ $isRoadmapGrammarActive ? 'active' : 'text-dark' }}"
                   style="border-radius: 10px; font-size: 14px; padding: 10px 12px;">
                  <span>🗺️</span>
                  <span>Lộ trình / Giai đoạn</span>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('grammar.periodic.index') }}"
                   class="nav-link d-flex align-items-center gap-2 fw-semibold {{ $isPeriodicActive ? 'active' : 'text-dark' }}"
                   style="border-radius: 10px; font-size: 14px; padding: 10px 12px;">
                  <span>🎯</span>
                  <span>Đánh giá định kỳ</span>
                </a>
              </li>
            </ul>

            <div class="grammar-sidebar-notice mt-3">
              <div class="fw-bold text-dark mb-1.5 d-flex align-items-center gap-1" style="font-size: 11.5px;">
                <span>ℹ️</span>
                <span>Chế độ hiển thị</span>
              </div>
              <div class="mb-2">
                <strong>• Ngữ pháp của tôi:</strong> Danh sách bài đã học &amp; chưa học, nhóm theo lộ trình hoặc cấp độ (Cơ bản / Trung bình / Nâng cao).
              </div>
              <div class="mb-2">
                <strong>• Lộ trình / Giai đoạn:</strong> Danh sách ngữ pháp sắp xếp theo từng giai đoạn học tập.
              </div>
              <div>
                <strong>• Đánh giá định kỳ:</strong> Buổi kiểm tra tổng hợp theo <strong>tuần / tháng</strong> để đo năng lực &amp; lọc bài còn yếu.
              </div>
            </div>

            @if($isRoadmapGrammarActive && isset($categories) && $categories->isNotEmpty())
              <div class="px-2 pt-3 pb-2 mt-3 border-top text-start">
                <span class="text-uppercase fw-bold text-muted" style="font-size: 10.5px; letter-spacing: 0.8px;">
                  Nhảy nhanh Giai đoạn
                </span>
              </div>
              <div class="d-flex flex-column gap-1">
                @foreach($categories as $sideCat)
                  <a href="#grammar-category-{{ $sideCat->id }}"
                     data-bs-dismiss="offcanvas"
                     class="text-decoration-none d-flex align-items-center justify-content-between gap-2 grammar-side-stage-link">
                    <span class="text-truncate fw-medium">{{ $loop->iteration }}. {{ $sideCat->name }}</span>
                    <span class="badge rounded-pill flex-shrink-0"
                          style="background: {{ ($sideCat->studied_count ?? 0) > 0 ? '#eff6ff' : '#f1f5f9' }}; color: {{ ($sideCat->studied_count ?? 0) > 0 ? '#1d4ed8' : '#475569' }}; font-size: 10.5px;">
                      {{ $sideCat->studied_count ?? 0 }}/{{ $sideCat->lessons_count ?? 0 }}
                    </span>
                  </a>
                @endforeach
              </div>
            @endif
          </div>
        </div>

        <!-- Main Content Column -->
        <div class="col-lg-9 col-xl-10">
          @yield('content_grammar')
        </div>
      </div>
    </div>
  @endif
</main>
<!-- ======== main-wrapper end =========== -->
<!-- Footer -->
@include("layouts/footer")
