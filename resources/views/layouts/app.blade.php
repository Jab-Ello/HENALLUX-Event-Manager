<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if (env('APP_URL') == 'http://localhost:8000')
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @else
        <link rel="stylesheet" href='https://events.henallux.be/css/app.css' />
    @endif
</head>
<body>
    <div class="app-shell">
        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        <aside class="sidebar" id="sidebar">
            @php
                // Initiales calculees a partir du nom du site (configurable
                // depuis Admin\SiteSettingsController) plutot qu'un texte fige,
                // pour ne jamais se retrouver desynchronisees d'un renommage.
                $brandInitials = collect(explode(' ', config('app.name')))
                    ->filter()
                    ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
                    ->take(2)
                    ->implode('');
            @endphp
            <div class="sidebar__brand">
                <div class="logo-dot">{{ $brandInitials }}</div>
                <span>{{ config('app.name') }}</span>
            </div>

            <nav class="sidebar__nav">
                @auth
                    @if (auth()->user()->isAdmin())
                        <div class="sidebar__section-label">Pilotage</div>
                        <a href="{{ route('admin.dashboard.index') }}" class="sidebar__link {{ request()->routeIs('admin.dashboard.*') ? 'active' : '' }}">
                            @include('partials.icon', ['name' => 'home']) Tableau de bord
                        </a>

                        <div class="sidebar__section-label">Gestion</div>
                        <a href="{{ route('admin.evenements.index') }}" class="sidebar__link {{ request()->routeIs('admin.evenements.*') ? 'active' : '' }}">
                            @include('partials.icon', ['name' => 'calendar']) Évènements
                        </a>
                        <a href="{{ route('admin.professeurs.index') }}" class="sidebar__link {{ request()->routeIs('admin.professeurs.*') ? 'active' : '' }}">
                            @include('partials.icon', ['name' => 'users']) Professeurs
                        </a>
                        <a href="{{ route('admin.domaines.index') }}" class="sidebar__link {{ request()->routeIs('admin.domaines.*') || request()->routeIs('admin.sections.*') ? 'active' : '' }}">
                            @include('partials.icon', ['name' => 'building']) Domaines &amp; sections
                        </a>
                        <a href="{{ route('admin.mails.index') }}" class="sidebar__link {{ request()->routeIs('admin.mails.*') ? 'active' : '' }}">
                            @include('partials.icon', ['name' => 'mail']) Gestion des mails
                        </a>

                        <div class="sidebar__section-label">Suivi</div>
                        <a href="{{ route('admin.statistics.index') }}" class="sidebar__link {{ request()->routeIs('admin.statistics.*') ? 'active' : '' }}">
                            @include('partials.icon', ['name' => 'chart-bar']) Statistiques
                        </a>

                        <div class="sidebar__section-label">Système</div>
                        <a href="{{ route('admin.parametres.edit') }}" class="sidebar__link {{ request()->routeIs('admin.parametres.*') ? 'active' : '' }}">
                            @include('partials.icon', ['name' => 'settings']) Configuration du site
                        </a>
                    @else
                        <div class="sidebar__section-label">Mon espace</div>
                        <a href="{{ route('professeur.events.index') }}" class="sidebar__link {{ request()->routeIs('professeur.events.*') ? 'active' : '' }}">
                            @include('partials.icon', ['name' => 'calendar']) Mes évènements
                        </a>
                    @endif
                @endauth
            </nav>

            @auth
                <div class="sidebar__footer">
                    <div class="sidebar__user">
                        <div class="sidebar__avatar">{{ auth()->user()->initials }}</div>
                        <div class="sidebar__user-info">
                            <div class="sidebar__user-name">{{ auth()->user()->full_name }}</div>
                            <div class="sidebar__user-role">{{ auth()->user()->role->label() }}</div>
                        </div>
                    </div>
                    <a href="{{ route('profile.edit') }}" class="btn btn-secondary btn-sm btn-block {{ request()->routeIs('profile.*') ? 'active' : '' }}" style="margin-bottom: 0.5rem;">
                        @include('partials.icon', ['name' => 'settings']) Mon profil
                    </a>

                @if( env('APP_URL') == 'http://localhost:8000')
                    <form method="POST" action="{{ route('logout') }}">
                @else
                    <form method="POST" action="{{ 'https' . substr(route('logout'),4) }}">
                @endif

                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm btn-block">
                            @include('partials.icon', ['name' => 'logout']) Déconnexion
                        </button>
                    </form>
                </div>
            @endauth
        </aside>

        <div class="main">
            <header class="topbar">
                <div style="display:flex; align-items:center; gap:0.85rem; min-width:0;">
                    <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Ouvrir le menu">
                        @include('partials.icon', ['name' => 'menu'])
                    </button>
                    <div class="topbar__title">@yield('title', config('app.name'))</div>
                </div>
            </header>

            <main class="content">
                @include('partials.flash')
                @yield('content')
            </main>
        </div>
    </div>

    {{--
        Modale de confirmation generique, partagee par toute action marquee
        d'un attribut data-confirm="..." sur son <form> (voir le script
        ci-dessous) -- remplace les confirm() natifs du navigateur, qui
        tranchaient visuellement avec le reste de l'interface.
        data-confirm-variant="primary" (optionnel) rend le bouton neutre
        plutot que rouge, pour une action confirmee mais non destructrice
        (ex : lancer une sauvegarde).
    --}}
    <dialog id="confirm-modal" class="app-modal">
        <div class="app-modal__header">
            <h3>Confirmer</h3>
            <button type="button" class="app-modal__close" id="confirm-modal-cancel-x" aria-label="Fermer">
                @include('partials.icon', ['name' => 'x'])
            </button>
        </div>
        <p id="confirm-modal-message" style="margin: 0 0 1.25rem;"></p>
        <div class="actions">
            <button type="button" class="btn btn-danger" id="confirm-modal-accept">Confirmer</button>
            <button type="button" class="btn btn-secondary" id="confirm-modal-cancel">Annuler</button>
        </div>
    </dialog>

    <script>
        (function () {
            var sidebar = document.getElementById('sidebar');
            var backdrop = document.getElementById('sidebarBackdrop');
            var toggle = document.getElementById('sidebarToggle');

            function closeSidebar() {
                sidebar.classList.remove('open');
                backdrop.classList.remove('open');
            }

            if (toggle) {
                toggle.addEventListener('click', function () {
                    sidebar.classList.toggle('open');
                    backdrop.classList.toggle('open');
                });
            }
            if (backdrop) {
                backdrop.addEventListener('click', closeSidebar);
            }
        })();

        (function () {
            var modal = document.getElementById('confirm-modal');
            if (! modal) { return; }

            var messageEl = document.getElementById('confirm-modal-message');
            var acceptBtn = document.getElementById('confirm-modal-accept');
            var cancelBtn = document.getElementById('confirm-modal-cancel');
            var cancelX = document.getElementById('confirm-modal-cancel-x');
            var pendingForm = null;

            function cancel() {
                modal.close();
                pendingForm = null;
            }

            // Delegation globale (plutot qu'un listener par formulaire) :
            // fonctionne aussi pour des formulaires ajoutes dynamiquement.
            // "submit" remonte (bubble) jusqu'au document par defaut.
            document.addEventListener('submit', function (event) {
                var form = event.target;
                if (! (form instanceof HTMLFormElement) || ! form.hasAttribute('data-confirm')) {
                    return;
                }
                if (form.dataset.confirmed === '1') {
                    // Deja confirme (voir acceptBtn plus bas) : on laisse partir.
                    return;
                }

                event.preventDefault();
                pendingForm = form;
                messageEl.textContent = form.getAttribute('data-confirm');
                acceptBtn.className = 'btn ' + (form.dataset.confirmVariant === 'primary' ? '' : 'btn-danger');
                modal.showModal();
            });

            acceptBtn.addEventListener('click', function () {
                var form = pendingForm;
                modal.close();
                pendingForm = null;
                if (form) {
                    form.dataset.confirmed = '1';
                    if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); }
                }
            });

            cancelBtn.addEventListener('click', cancel);
            cancelX.addEventListener('click', cancel);
        })();
    </script>
</body>
</html>
