
<aside class="gv-sidebar" id="gv-sidebar" aria-label="Main navigation">

    <a href="{{ url('/dashboard-preview') }}" class="gv-editorial-brand">
        <img src="{{ asset('assets/gridvoice/gridvoice-logo.png') }}" alt="GridVoice">
        <span>Database</span>
    </a>

    <nav class="gv-nav" aria-label="Workspace">

        <a class="gv-nav-item{{ request()->is('dashboard-preview') ? ' is-active' : '' }}"
           @if(request()->is('dashboard-preview')) aria-current="page" @endif
           href="{{ url('/dashboard-preview') }}"
           title="Dashboard"
           aria-label="Dashboard">
            <svg>
                <use href="{{ asset('assets/gridvoice/icons.svg') }}#dashboard"/>
            </svg>
            <span>Overview</span>
        </a>

        <a class="gv-nav-item{{ request()->is('entry-preview') ? ' is-active' : '' }}"
           @if(request()->is('entry-preview')) aria-current="page" @endif
           href="{{ url('/entry-preview') }}"
           title="Entry Data"
           aria-label="Entry Data">
            <svg>
                <use href="{{ asset('assets/gridvoice/icons.svg') }}#entry"/>
            </svg>
            <span>Entry</span>
        </a>

        <a class="gv-nav-item{{ request()->is('database') ? ' is-active' : '' }}"
           @if(request()->is('database')) aria-current="page" @endif
           href="{{ route('database.index') }}"
           title="Database"
           aria-label="Database">
            <svg>
                <use href="{{ asset('assets/gridvoice/icons.svg') }}#database"/>
            </svg>
            <span>Database</span>
        </a>

        <button class="gv-nav-item"
                type="button"
                data-preview="Project"
                title="Project"
                aria-label="Project">
            <svg>
                <use href="{{ asset('assets/gridvoice/icons.svg') }}#project"/>
            </svg>
            <span>Project</span>
        </button>

    </nav>

    @if(\Illuminate\Support\Facades\Route::has('users.preview'))

        <div class="gv-dock-separator"></div>

        <nav class="gv-nav" aria-label="Management">

            <a class="gv-nav-item{{ request()->is('users-preview') ? ' is-active' : '' }}"
               @if(request()->is('users-preview')) aria-current="page" @endif
               href="{{ route('users.preview') }}"
               title="User Management"
               aria-label="User Management">
                <svg>
                    <use href="{{ asset('assets/gridvoice/icons.svg') }}#users"/>
                </svg>
                <span>Users</span>
            </a>

        </nav>

    @endif

    <div class="gv-sidebar-end">

        <button class="gv-nav-item"
                type="button"
                data-logout
                title="Logout"
                aria-label="Logout">
            <svg>
                <use href="{{ asset('assets/gridvoice/icons.svg') }}#logout"/>
            </svg>
            <span>Logout</span>
        </button>

    </div>

</aside>
