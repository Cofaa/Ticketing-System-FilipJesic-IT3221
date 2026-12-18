<x-app-layout>
    <x-slot name="title">Korisnici</x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold text-gray-800">Korisnici</h2>
                <p class="mt-0.5 text-sm text-gray-600">Nalozi korisnika, agenata i administratora</p>
            </div>

            <x-primary-button :href="route('users.create')">+ Novi korisnik</x-primary-button>
        </div>
    </x-slot>

    @php
        $roleClasses = [
            \App\Models\User::ROLE_ADMIN => 'bg-indigo-100 text-indigo-800',
            \App\Models\User::ROLE_AGENT => 'bg-amber-100 text-amber-800',
            \App\Models\User::ROLE_USER => 'bg-gray-100 text-gray-700',
        ];
    @endphp

    <div class="max-w-6xl mx-auto px-4 sm:px-0 py-8 space-y-6">
        <x-flash />

        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr class="text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                            <th class="px-6 py-3">Ime</th>
                            <th class="px-6 py-3">Email</th>
                            <th class="px-6 py-3 w-[140px]">Uloga</th>
                            <th class="px-6 py-3 w-[110px] text-right whitespace-nowrap">Prijavio/la</th>
                            <th class="px-6 py-3 w-[110px] text-right whitespace-nowrap">Dodeljeno</th>
                            <th class="px-6 py-3 w-[240px] text-right">Akcije</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($users as $user)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 font-medium text-gray-900">
                                    {{ $user->name }}
                                    @if ($user->is(auth()->user()))
                                        <span class="ms-1 text-xs font-normal text-gray-500">(vi)</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-gray-600">{{ $user->email }}</td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $roleClasses[$user->role] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ \App\Models\User::ROLES[$user->role] ?? $user->role }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right text-gray-700">{{ $user->tickets_count }}</td>
                                <td class="px-6 py-4 text-right text-gray-700">{{ $user->assigned_tickets_count }}</td>
                                <td class="px-6 py-3">
                                    <div class="flex justify-end gap-2">
                                        <x-secondary-button :href="route('users.edit', $user)">Izmeni</x-secondary-button>

                                        {{-- Sopstveni nalog se ne briše; server to svakako odbija. --}}
                                        @unless ($user->is(auth()->user()))
                                            <form method="POST" action="{{ route('users.destroy', $user) }}"
                                                  onsubmit="return confirm('Obrisati korisnika „{{ $user->name }}”?')">
                                                @csrf
                                                @method('DELETE')
                                                <x-danger-button>Obriši</x-danger-button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-gray-200 px-6 py-3 text-xs text-gray-500">
                Ukupno korisnika: {{ $users->count() }}
            </div>
        </div>
    </div>
</x-app-layout>
