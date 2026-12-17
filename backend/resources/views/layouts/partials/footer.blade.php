<footer class="app-footer">
    <div>
        &copy; {{ date('Y') }} <strong>REDYON</strong> &bull; User &amp; Distributor Management
    </div>
    <div class="footer-links">
        <a href="{{ route('dashboard') }}">Dashboard</a>
        <a href="{{ route('users.index') }}">User List</a>
        @if (auth()->check() && auth()->user()->isAdmin())
            <a href="{{ route('users.create') }}">New User / Distributor</a>
        @endif
        <a href="{{ url('/api/health') }}" target="_blank">API Health</a>
    </div>
</footer>
