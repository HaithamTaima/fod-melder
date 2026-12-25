<x-layout title="Benutzer">
    <div class="page__head">
        <div>
            <h1>Benutzer</h1>
            <p class="muted">Neue Konten sind Mitarbeiter. Hier können Sie jemanden zur Leitung machen oder zurückstufen.</p>
        </div>
    </div>

    <x-error name="role" />

    <div class="card table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>E-Mail</th>
                    <th>Meldungen</th>
                    <th>Registriert</th>
                    <th>Rolle</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->reports_count }}</td>
                        <td>{{ $user->created_at->format('d.m.Y') }}</td>
                        <td>
                            @if ($user->is(auth()->user()))
                                {{ $user->role->label() }} <small class="muted">(Sie selbst)</small>
                            @else
                                <form method="POST" action="{{ route('users.update', $user) }}" class="inline-form">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" aria-label="Rolle von {{ $user->name }}">
                                        @foreach ($roles as $role)
                                            <option value="{{ $role->value }}" @selected($user->role === $role)>{{ $role->label() }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn--small btn--line">OK</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $users->links('partials.pagination') }}
</x-layout>
