<body class="hold-transition sidebar-mini pace-primary layout-navbar-fixed layout-fixed">
  <div class="wrapper">
    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-dark navbar-light">
      <!-- Left navbar links -->
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
        </li>
        <li class="nav-item d-none d-sm-inline-block">
          <a href="{{ url('/') }}" class="nav-link">Home</a>
        </li>
        <li class="nav-item d-none d-sm-inline-block">
          <a href="{{ url('/contact') }}" class="nav-link">Contact</a>
        </li>
      </ul>

      <!-- Right navbar links -->
      <ul class="navbar-nav ml-auto">
        @auth
        @php $navCompanies = auth()->user()->companies()->orderBy('name')->get(); @endphp
        @if ($navCompanies->isNotEmpty())
        <li class="nav-item dropdown">
          <a class="nav-link" data-toggle="dropdown" href="#">
            {{ $navCompanies->firstWhere('id', \App\Support\CompanyContext::id())->name ?? $navCompanies->first()->name }}
          </a>
          @if ($navCompanies->count() > 1)
          <div class="dropdown-menu dropdown-menu-right">
            @foreach ($navCompanies as $navCompany)
            <form method="POST" action="{{ route('company.switch') }}">
              @csrf
              <input type="hidden" name="company_id" value="{{ $navCompany->id }}">
              <button type="submit" class="dropdown-item">{{ $navCompany->name }}</button>
            </form>
            @endforeach
          </div>
          @endif
        </li>
        @endif
        @endauth
        <li class="nav-item">
          <a class="nav-link" data-widget="fullscreen" href="#" role="button">
            <i class="fas fa-expand-arrows-alt"></i>
          </a>
        </li>
      </ul>
    </nav>
    <!-- /.navbar -->
