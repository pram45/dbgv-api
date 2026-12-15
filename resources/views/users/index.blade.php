@extends('layouts.gridvoice')

@section('title', 'User Management')

@push('page-styles')
    <link rel="stylesheet" href="{{ asset('assets/gridvoice/gridvoice-users.css') }}">
@endpush

@section('content')
<section id="gv-users" class="gvu" data-assets="{{ asset('assets/gridvoice') }}">
    <div class="gvu-heading">
        <div>
            <h1>User Management</h1>
            <p>Kelola akun dan izin akses pengguna database.</p>
        </div>
        @if ($canManage)
            <button type="button" class="gvu-primary" id="gvu-create">＋ Create New User</button>
        @endif
    </div>

    @if (session('success'))
        <p class="gvu-result" role="status">{{ session('success') }}</p>
    @endif
    @if (session('error'))
        <p class="gvu-error" role="alert">{{ session('error') }}</p>
    @endif
    @if ($errors->any())
        <p class="gvu-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <div class="gvu-panel">
        <div class="gvu-toolbar">
            <div class="gvu-tabs" role="group" aria-label="User status">
                <a href="{{ route('users.preview', array_merge(request()->except('status', 'page'), ['status' => 'active'])) }}"
                   aria-pressed="{{ $status === 'active' ? 'true' : 'false' }}">Active <span>{{ $counts['active'] }}</span></a>
                <a href="{{ route('users.preview', array_merge(request()->except('status', 'page'), ['status' => 'inactive'])) }}"
                   aria-pressed="{{ $status === 'inactive' ? 'true' : 'false' }}">Inactive <span>{{ $counts['inactive'] }}</span></a>
                <a href="{{ route('users.preview', array_merge(request()->except('status', 'page'), ['status' => 'all'])) }}"
                   aria-pressed="{{ $status === 'all' ? 'true' : 'false' }}">All</a>
            </div>

            <form method="GET" action="{{ route('users.preview') }}" class="gvu-tools">
                <input type="hidden" name="status" value="{{ $status }}">
                <label class="gvu-search">
                    <input type="search" name="q" value="{{ $q }}" placeholder="Search username or email" aria-label="Search by username or email">
                </label>
                <select name="role_id" aria-label="Filter role">
                    <option value="">All roles</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected((string) $roleId === (string) $role->id)>{{ $role->role_name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="gvu-secondary">Filter</button>
                <a href="{{ route('users.preview') }}" class="gvu-text">Reset filter</a>
            </form>
        </div>

        <div class="gvu-table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Privileges</th>
                        <th>Status</th>
                        <th>Created Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="gvu-body">
                    @forelse ($users as $managedUser)
                        <tr>
                            <td>
                                <strong>{{ $managedUser->username }}</strong>
                                @if ($managedUser->nama_lengkap)
                                    <br><small>{{ $managedUser->nama_lengkap }}</small>
                                @endif
                            </td>
                            <td>{{ $managedUser->email }}</td>
                            <td>{{ $managedUser->role?->role_name ?? '-' }}</td>
                            <td>{{ $managedUser->is_active ? 'Active' : 'Inactive' }}</td>
                            <td>{{ $managedUser->created_at?->format('d-m-Y') }}</td>
                            <td>
                                @if ($canManage)
                                    <button type="button" class="gvu-secondary" data-edit-user="{{ $managedUser->id }}">Edit</button>
                                    <form method="POST" action="{{ route('users.destroy', $managedUser) }}" style="display:inline"
                                          onsubmit="return confirm('Hapus user {{ $managedUser->username }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="gvu-text">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">Tidak ada user yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="gvu-table-footer">
            <span id="gvu-count">Menampilkan {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} dari {{ $users->total() }} user</span>
            <div class="gvu-pagination">{{ $users->links() }}</div>
        </div>
    </div>

    @if ($canManage)
        <dialog id="gvu-dialog" class="gvu-dialog">
            <form method="POST" action="{{ route('users.store') }}" autocomplete="off">
                @csrf
                <h2 id="gvu-form-title">Create New User</h2>
                <button type="button" class="gvu-close" data-close aria-label="Close">×</button>
                <div class="gvu-form-fields">
                    <label>Username
                        <input name="username" required maxlength="100" placeholder="Enter username" value="{{ old('username') }}">
                    </label>
                    <label>Nama lengkap
                        <input name="nama_lengkap" maxlength="150" placeholder="Nama lengkap" value="{{ old('nama_lengkap') }}">
                    </label>
                    <label>Role
                        <select name="role_id" required>
                            <option value="">Select role</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" @selected((string) old('role_id') === (string) $role->id)>{{ $role->role_name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Email
                        <input name="email" type="email" required placeholder="name@example.com" value="{{ old('email') }}">
                    </label>
                    <label>Password
                        <input name="password" type="password" autocomplete="new-password" required minlength="8">
                    </label>
                    <label>Re-type password
                        <input name="password_confirmation" type="password" autocomplete="new-password" required minlength="8">
                    </label>
                </div>
                <div class="gvu-confirm-actions">
                    <button type="button" class="gvu-secondary" data-close>Cancel</button>
                    <button type="submit" class="gvu-primary">Submit</button>
                </div>
            </form>
        </dialog>

        @foreach ($users as $managedUser)
            <dialog id="gvu-edit-{{ $managedUser->id }}" class="gvu-dialog">
                <form method="POST" action="{{ route('users.update', $managedUser) }}" autocomplete="off">
                    @csrf
                    @method('PUT')
                    <h2>Edit User: {{ $managedUser->username }}</h2>
                    <button type="button" class="gvu-close" data-close aria-label="Close">×</button>
                    <div class="gvu-form-fields">
                        <label>Nama lengkap
                            <input name="nama_lengkap" maxlength="150" value="{{ $managedUser->nama_lengkap }}">
                        </label>
                        <label>Role
                            <select name="role_id" required>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->id }}" @selected($managedUser->role_id === $role->id)>{{ $role->role_name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Email
                            <input name="email" type="email" required value="{{ $managedUser->email }}">
                        </label>
                        <label>Status
                            <select name="is_active" required>
                                <option value="1" @selected($managedUser->is_active)>Active</option>
                                <option value="0" @selected(! $managedUser->is_active)>Inactive</option>
                            </select>
                        </label>
                        <label>Password baru (kosongkan bila tidak diganti)
                            <input name="password" type="password" autocomplete="new-password" minlength="8">
                        </label>
                        <label>Re-type password
                            <input name="password_confirmation" type="password" autocomplete="new-password" minlength="8">
                        </label>
                    </div>
                    <div class="gvu-confirm-actions">
                        <button type="button" class="gvu-secondary" data-close>Cancel</button>
                        <button type="submit" class="gvu-primary">Save</button>
                    </div>
                </form>
            </dialog>
        @endforeach
    @endif
</section>
@endsection

@push('page-scripts')
    <script>
        document.getElementById('gvu-create')?.addEventListener('click', function () {
            document.getElementById('gvu-dialog')?.showModal();
        });
        document.querySelectorAll('[data-edit-user]').forEach(function (button) {
            button.addEventListener('click', function () {
                document.getElementById('gvu-edit-' + button.dataset.editUser)?.showModal();
            });
        });
        document.querySelectorAll('dialog.gvu-dialog [data-close]').forEach(function (button) {
            button.addEventListener('click', function () {
                button.closest('dialog')?.close();
            });
        });
    </script>
@endpush
