@php
    $authUser = Auth::user();
    $isAccd = $authUser->hasRole('accd');
    // RP = uniquement FNL | TR (poste supérieur) = menu complet inchangé
    $isRpUser = $authUser->isRecettePerception();

    $isDamefRole = $authUser->hasAnyRole(['direction', 'damef']);

    $dashboardUrl = $authUser->hasRole('admin') ? route('dashboard.admin')
        : ($isDamefRole ? route('damef.dashboard')
        : ($isRpUser ? route('fnl.paiements.index')
        : ($authUser->hasRole('tresorier') ? route('dashboard.tresorier')
        : ($authUser->hasRole('superviseur') ? route('superviseur.dashboard')
        : ($isAccd ? route('dashboard.accd')
        : route('dashboard.acct'))))));

    $isDashboardActive = request()->routeIs('dashboard.*') || request()->routeIs('superviseur.dashboard') || request()->routeIs('damef.dashboard');

    $fondsActive = request()->routeIs('demandes-fonds.*') || request()->routeIs('virements.*');
    $pcsActive = request()->routeIs('pcs.*') && !request()->routeIs('pcs.etats-consolides.*');
    $autresDemandesActive = request()->routeIs('pcs.autres-demandes.*');
    $trieActive = request()->routeIs('trie.*');
    $fnlActive = request()->routeIs('fnl.*');
    $damefActive = request()->routeIs('damef.*');
    $adminActive = request()->routeIs('users.*') || request()->routeIs('postes.*') || request()->routeIs('banques.*') || request()->routeIs('alertes-mail.*');
    $etatsConsolidesActive = request()->routeIs('pcs.etats-consolides.*');
@endphp

@if ($isDamefRole)
    {{-- Menu dédié Direction / DAMEF — Plan de trésorerie uniquement --}}
    <li class="menu-item {{ $isDashboardActive ? 'active' : '' }}">
        <a href="{{ route('damef.dashboard') }}" class="menu-link">
            <i class="menu-icon icon-base ti tabler-dashboard"></i>
            <div>Tableau de Bord</div>
        </a>
    </li>
    <li class="menu-item {{ $damefActive && !request()->routeIs('damef.dashboard') ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <i class="menu-icon icon-base ti tabler-report-money"></i>
            <div>Plan de trésorerie</div>
        </a>
        <ul class="menu-sub">
            @if ($authUser->peutSaisirDamef() || $authUser->peutPublierDamef())
                <li class="menu-item {{ request()->routeIs('damef.situations.*') ? 'active' : '' }}">
                    <a href="{{ route('damef.situations.index') }}" class="menu-link"><div>Situations</div></a>
                </li>
                <li class="menu-item {{ request()->routeIs('damef.import.*') ? 'active' : '' }}">
                    <a href="{{ route('damef.import.create') }}" class="menu-link"><div>Import Excel</div></a>
                </li>
            @endif
            <li class="menu-item {{ request()->routeIs('damef.etats.*') ? 'active' : '' }}">
                <a href="{{ route('damef.etats.index') }}" class="menu-link"><div>États consolidés</div></a>
            </li>
        </ul>
    </li>
@elseif ($isRpUser)
    {{-- Menu restreint RP : uniquement FNL --}}
    <li class="menu-item {{ $fnlActive ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <i class="menu-icon icon-base ti tabler-home"></i>
            <div>Paiement FNL</div>
        </a>
        <ul class="menu-sub">
            <li class="menu-item {{ request()->routeIs('fnl.paiements.create') ? 'active' : '' }}">
                <a href="{{ route('fnl.paiements.create') }}" class="menu-link"><div>Nouveau paiement</div></a>
            </li>
            <li class="menu-item {{ request()->routeIs('fnl.paiements.index') || request()->routeIs('fnl.paiements.show') || request()->routeIs('fnl.paiements.edit') ? 'active' : '' }}">
                <a href="{{ route('fnl.paiements.index') }}" class="menu-link"><div>Paiements</div></a>
            </li>
        </ul>
    </li>
@elseif ($isAccd)
    {{-- ========================================================= --}}
    {{--  MENU SPÉCIFIQUE ACCD                                    --}}
    {{--  Dashboard + Paiements FNL + Autres Demandes + États     --}}
    {{-- ========================================================= --}}

    <li class="menu-item {{ $isDashboardActive ? 'active' : '' }}">
        <a href="{{ $dashboardUrl }}" class="menu-link">
            <i class="menu-icon icon-base ti tabler-dashboard"></i>
            <div>Tableau de Bord</div>
        </a>
    </li>

    {{-- 1. Paiement FNL (1er menu ACCD) - lien direct, PAS de toggle pour éviter l'erreur Menu._getItem --}}
    <li class="menu-item {{ request()->routeIs('fnl.paiements.index') || request()->routeIs('fnl.paiements.show') || request()->routeIs('fnl.paiements.situation-mensuelle') ? 'active' : '' }}">
        <a href="{{ route('fnl.paiements.index') }}" class="menu-link">
            <i class="menu-icon icon-base ti tabler-home"></i>
            <div>Paiements FNL</div>
        </a>
    </li>
    <li class="menu-item {{ request()->routeIs('fnl.paiements.retenues-non-versees*') ? 'active' : '' }}">
        <a href="{{ route('fnl.paiements.retenues-non-versees') }}" class="menu-link">
            <i class="menu-icon icon-base ti tabler-alert-triangle"></i>
            <div>Retenues non versées</div>
        </a>
    </li>

    {{-- 2. Autres Demandes (ACCD : uniquement ses propres demandes) --}}
    <li class="menu-item {{ $autresDemandesActive ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <i class="menu-icon icon-base ti tabler-file-description"></i>
            <div>Autres Demandes</div>
        </a>
        <ul class="menu-sub">
            @if ($authUser->poste_id)
                <li class="menu-item {{ request()->routeIs('pcs.autres-demandes.create') ? 'active' : '' }}">
                    <a href="{{ route('pcs.autres-demandes.create') }}" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-circle-plus"></i>
                        <div>Nouvelle Demande</div>
                    </a>
                </li>
            @endif
            <li class="menu-item {{ request()->routeIs('pcs.autres-demandes.index') || request()->routeIs('pcs.autres-demandes.show') || request()->routeIs('pcs.autres-demandes.edit') ? 'active' : '' }}">
                <a href="{{ route('pcs.autres-demandes.index') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-list"></i>
                    <div>Mes Demandes</div>
                </a>
            </li>
        </ul>
    </li>

    {{-- 3. États Consolidés (menu ACCD : comprend PCS + Destockages + TRIE) --}}
    <li class="menu-item {{ $etatsConsolidesActive ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <i class="menu-icon icon-base ti tabler-chart-line"></i>
            <div>États Consolidés</div>
        </a>
        <ul class="menu-sub">
            <li class="menu-item {{ request()->routeIs('pcs.etats-consolides.index') || request()->routeIs('pcs.etats-consolides.apercu') ? 'active' : '' }}">
                <a href="{{ route('pcs.etats-consolides.index') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-file-invoice"></i>
                    <div>États PC Consolidés</div>
                </a>
            </li>
            <li class="menu-item {{ request()->routeIs('pcs.destockages.etats') || request()->routeIs('pcs.destockages.pdf.etat-consolide') ? 'active' : '' }}">
                <a href="{{ route('pcs.destockages.etats') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-receipt"></i>
                    <div>États Règlements PCS</div>
                </a>
            </li>
            @if (Auth::user()->hasAnyRole(['acct', 'admin', 'accd', 'superviseur']))
                <li class="menu-item {{ request()->routeIs('demandes-fonds.situation-mensuelle') ? 'active' : '' }}">
                    <a href="{{ route('demandes-fonds.situation-mensuelle') }}" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-coins"></i>
                        <div>États Mensuels Demandes Fonds</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('demandes-fonds.consolide') || request()->routeIs('demandes-fonds.consolide-detaille') ? 'active' : '' }}">
                    <a href="{{ route('demandes-fonds.consolide') }}" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-chart-area"></i>
                        <div>États Consolidés Demandes Fonds</div>
                    </a>
                </li>
            @endif
            <li class="menu-item {{ request()->routeIs('trie.etats.*') ? 'active' : '' }}">
                <a href="{{ route('trie.etats.index') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-building-bank"></i>
                    <div>États TRIE</div>
                </a>
            </li>
        </ul>
    </li>

@else
    {{-- ========================================================= --}}
    {{--  MENU DES AUTRES RÔLES (admin, tresorier TR, acct, superviseur) --}}
    {{-- ========================================================= --}}

    {{-- Tableau de bord --}}
    <li class="menu-item {{ $isDashboardActive ? 'active' : '' }}">
        <a href="{{ $dashboardUrl }}" class="menu-link">
            <i class="menu-icon icon-base ti tabler-dashboard"></i>
            <div>Tableau de Bord</div>
        </a>
    </li>

    {{-- Demande de fonds --}}
    @if (Auth::user()->hasAnyRole(['tresorier', 'admin', 'acct', 'superviseur']))
    <li class="menu-item {{ $fondsActive ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <i class="menu-icon icon-base ti tabler-coins"></i>
            <div>Demande de fonds</div>
        </a>
        <ul class="menu-sub">
            @if (Auth::user()->hasAnyRole(['tresorier', 'admin']))
                <li class="menu-item {{ request()->routeIs('demandes-fonds.create') ? 'active' : '' }}">
                    <a href="{{ route('demandes-fonds.create') }}" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-circle-plus"></i>
                        <div>Nouvelle Demande</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('demandes-fonds.index') ? 'active' : '' }}">
                    <a href="{{ route('demandes-fonds.index') }}" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-list"></i>
                        <div>Liste des Demandes</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('demandes-fonds.situation') ? 'active' : '' }}">
                    <a href="{{ route('demandes-fonds.situation') }}" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-chart-bar"></i>
                        <div>Situation</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('virements.poste.*') ? 'active' : '' }}">
                    <a href="{{ route('virements.poste.index') }}" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-building-bank"></i>
                        <div>Propositions de virements</div>
                    </a>
                </li>
            @endif
            @if (Auth::user()->hasAnyRole(['acct', 'admin']))
                <li class="menu-item {{ request()->routeIs('demandes-fonds.envois') ? 'active' : '' }}">
                    <a href="{{ route('demandes-fonds.envois') }}" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-send"></i>
                        <div>Envoi de Fonds</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('virements.acct.index') || request()->routeIs('virements.acct.show') ? 'active' : '' }}">
                    <a href="{{ route('virements.acct.index') }}" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-building-bank"></i>
                        <div>Virements salaires</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('virements.acct.consolidation*') ? 'active' : '' }}">
                    <a href="{{ route('virements.acct.consolidation') }}" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-chart-dots"></i>
                        <div>Consolidation VIR</div>
                    </a>
                </li>
            @endif
            @if (Auth::user()->hasAnyRole(['admin', 'acct', 'superviseur']))
                <li class="menu-item {{ request()->routeIs('demandes-fonds.situation-mensuelle') ? 'active' : '' }}">
                    <a href="{{ route('demandes-fonds.situation-mensuelle') }}" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-printer"></i>
                        <div>Situation Mensuelle</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('demandes-fonds.etat-detaille-avant-envoi') ? 'active' : '' }}">
                    <a href="{{ route('demandes-fonds.etat-detaille-avant-envoi') }}" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-file-spreadsheet"></i>
                        <div>Situation Détaillée</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('demandes-fonds.consolide') ? 'active' : '' }}">
                    <a href="{{ route('demandes-fonds.consolide') }}" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-chart-area"></i>
                        <div>État / Poste</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('demandes-fonds.consolide-detaille') ? 'active' : '' }}">
                    <a href="{{ route('demandes-fonds.consolide-detaille') }}" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-users"></i>
                        <div>État / Personnel</div>
                    </a>
                </li>
            @endif
        </ul>
    </li>
    @endif

    {{-- Déclaration PC --}}
    @php
        $showPcsPoste = (Auth::user()->peut_saisir_pcs || Auth::user()->poste_id) && !Auth::user()->peut_valider_pcs && !Auth::user()->hasRole('acct') && !Auth::user()->hasRole('admin');
        $showPcsAcct = Auth::user()->peut_valider_pcs || Auth::user()->hasRole('acct') || Auth::user()->hasRole('admin');
        $pcsMenuActive = $showPcsPoste
            ? request()->routeIs('pcs.declarations.*')
            : $pcsActive;
    @endphp
    @if ($showPcsPoste || $showPcsAcct)
    <li class="menu-item {{ $pcsMenuActive ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <i class="menu-icon icon-base ti tabler-file-invoice"></i>
            <div>Déclaration PC</div>
        </a>
        <ul class="menu-sub">
            @if ($showPcsPoste)
                @if (Auth::user()->peut_saisir_pcs || Auth::user()->poste_id)
                    <li class="menu-item {{ request()->routeIs('pcs.declarations.create') ? 'active' : '' }}">
                        <a href="{{ route('pcs.declarations.create') }}" class="menu-link"><div>Nouvelle Déclaration PC</div></a>
                    </li>
                @endif
                <li class="menu-item {{ request()->routeIs('pcs.declarations.index') ? 'active' : '' }}">
                    <a href="{{ route('pcs.declarations.index') }}" class="menu-link"><div>Mes Déclarations</div></a>
                </li>
            @endif
            @if ($showPcsAcct)
                <li class="menu-item {{ request()->routeIs('pcs.declarations.index') || request()->routeIs('pcs.declarations.show') ? 'active' : '' }}">
                    <a href="{{ route('pcs.declarations.index') }}" class="menu-link"><div>Déclarations PC</div></a>
                </li>
                <li class="menu-item {{ request()->routeIs('pcs.autres-demandes.index') ? 'active' : '' }}">
                    <a href="{{ route('pcs.autres-demandes.index') }}" class="menu-link"><div>Autres Demandes</div></a>
                </li>
                <li class="menu-item {{ request()->routeIs('pcs.autres-demandes.statistiques') ? 'active' : '' }}">
                    <a href="{{ route('pcs.autres-demandes.statistiques') }}" class="menu-link"><div>Statistiques Autres Demandes</div></a>
                </li>
                <li class="menu-item {{ request()->routeIs('pcs.destockages.create') ? 'active' : '' }}">
                    <a href="{{ route('pcs.destockages.create') }}" class="menu-link"><div>Nouveau Règlement</div></a>
                </li>
                <li class="menu-item {{ request()->routeIs('pcs.destockages.index') ? 'active' : '' }}">
                    <a href="{{ route('pcs.destockages.index') }}" class="menu-link"><div>Règlements</div></a>
                </li>
                <li class="menu-item {{ request()->routeIs('pcs.destockages.etats') ? 'active' : '' }}">
                    <a href="{{ route('pcs.destockages.etats') }}" class="menu-link"><div>États Règlements</div></a>
                </li>
                @if (Auth::user()->hasRole('admin'))
                    <li class="menu-item {{ request()->routeIs('pcs.bureaux.*') ? 'active' : '' }}">
                        <a href="{{ route('pcs.bureaux.index') }}" class="menu-link"><div>Bureaux de Douanes</div></a>
                    </li>
                @endif
            @endif
        </ul>
    </li>
    @endif

    {{-- Autres Demandes (postes) --}}
    @if ($showPcsPoste)
    <li class="menu-item {{ $autresDemandesActive ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <i class="menu-icon icon-base ti tabler-file-description"></i>
            <div>Autres Demandes</div>
        </a>
        <ul class="menu-sub">
            @if (Auth::user()->peut_saisir_pcs || Auth::user()->poste_id)
                <li class="menu-item {{ request()->routeIs('pcs.autres-demandes.create') ? 'active' : '' }}">
                    <a href="{{ route('pcs.autres-demandes.create') }}" class="menu-link">
                        <i class="menu-icon icon-base ti tabler-circle-plus"></i>
                        <div>Nouvelle Demande</div>
                    </a>
                </li>
            @endif
            <li class="menu-item {{ request()->routeIs('pcs.autres-demandes.index') || request()->routeIs('pcs.autres-demandes.show') ? 'active' : '' }}">
                <a href="{{ route('pcs.autres-demandes.index') }}" class="menu-link">
                    <i class="menu-icon icon-base ti tabler-list"></i>
                    <div>Mes Demandes</div>
                </a>
            </li>
        </ul>
    </li>
    @endif

    {{-- Fonds de garantie (TRIE) --}}
    <li class="menu-item {{ $trieActive ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <i class="menu-icon icon-base ti tabler-building-bank"></i>
            <div>Fonds Triés</div>
        </a>
        <ul class="menu-sub">
            <li class="menu-item {{ request()->routeIs('trie.bureaux.*') ? 'active' : '' }}">
                <a href="{{ route('trie.bureaux.index') }}" class="menu-link"><div>Bureaux TRIE</div></a>
            </li>
            @if (Auth::user()->poste_id && !Auth::user()->hasRole('acct'))
                <li class="menu-item {{ request()->routeIs('trie.cotisations.create') ? 'active' : '' }}">
                    <a href="{{ route('trie.cotisations.create') }}" class="menu-link"><div>Nouvelle Cotisation</div></a>
                </li>
            @endif
            <li class="menu-item {{ request()->routeIs('trie.cotisations.*') ? 'active' : '' }}">
                <a href="{{ route('trie.cotisations.index') }}" class="menu-link"><div>Cotisations</div></a>
            </li>
        </ul>
    </li>

    {{-- Paiement FNL --}}
    @if (Auth::user()->hasAnyRole(['admin']) || (Auth::user()->hasRole('tresorier') && Auth::user()->poste_id))
    <li class="menu-item {{ $fnlActive ? 'active open' : '' }}">
        <a href="javascript:void(0);" class="menu-link menu-toggle">
            <i class="menu-icon icon-base ti tabler-home"></i>
            <div>Paiement FNL</div>
        </a>
        <ul class="menu-sub">
            @if (Auth::user()->hasRole('tresorier') && Auth::user()->poste_id)
                <li class="menu-item {{ request()->routeIs('fnl.paiements.create') ? 'active' : '' }}">
                    <a href="{{ route('fnl.paiements.create') }}" class="menu-link"><div>Nouveau paiement</div></a>
                </li>
            @endif
            <li class="menu-item {{ request()->routeIs('fnl.paiements.index') || request()->routeIs('fnl.paiements.show') ? 'active' : '' }}">
                <a href="{{ route('fnl.paiements.index') }}" class="menu-link"><div>Paiements</div></a>
            </li>
            @if (Auth::user()->hasRole('admin'))
                <li class="menu-item {{ request()->routeIs('fnl.paiements.retenues-non-versees*') ? 'active' : '' }}">
                    <a href="{{ route('fnl.paiements.retenues-non-versees') }}" class="menu-link"><div>Retenues non versées</div></a>
                </li>
            @endif
        </ul>
    </li>
    @endif

    {{-- États consolidés (ACCT / Admin) --}}
    @if (Auth::user()->hasAnyRole(['acct', 'admin']))
    <li class="menu-item {{ $etatsConsolidesActive ? 'active' : '' }}">
        <a href="{{ route('pcs.etats-consolides.index') }}" class="menu-link">
            <i class="menu-icon icon-base ti tabler-chart-line"></i>
            <div>États Consolidés</div>
        </a>
    </li>
    @endif

@endif {{-- FIN du @else (rôles autres que ACCD) --}}

{{-- DAMEF — visible admin (+ flags) ; direction/damef ont déjà leur menu dédié --}}
@if (!$isRpUser && !$isDamefRole && Auth::user()->peutVoirDamef())
<li class="menu-item {{ $damefActive ? 'active open' : '' }}">
    <a href="javascript:void(0);" class="menu-link menu-toggle">
        <i class="menu-icon icon-base ti tabler-report-money"></i>
        <div>DAMEF</div>
    </a>
    <ul class="menu-sub">
        <li class="menu-item {{ request()->routeIs('damef.dashboard') ? 'active' : '' }}">
            <a href="{{ route('damef.dashboard') }}" class="menu-link"><div>Dashboard</div></a>
        </li>
        @if (Auth::user()->peutSaisirDamef() || Auth::user()->peutPublierDamef() || Auth::user()->hasRole('admin'))
            <li class="menu-item {{ request()->routeIs('damef.situations.*') ? 'active' : '' }}">
                <a href="{{ route('damef.situations.index') }}" class="menu-link"><div>Situations</div></a>
            </li>
            <li class="menu-item {{ request()->routeIs('damef.import.*') ? 'active' : '' }}">
                <a href="{{ route('damef.import.create') }}" class="menu-link"><div>Import Excel</div></a>
            </li>
        @endif
        <li class="menu-item {{ request()->routeIs('damef.etats.*') ? 'active' : '' }}">
            <a href="{{ route('damef.etats.index') }}" class="menu-link"><div>États consolidés</div></a>
        </li>
        @if (Auth::user()->peutParametrerDamef())
            <li class="menu-item {{ request()->routeIs('damef.parametres.*') || request()->routeIs('damef.programmes.*') || request()->routeIs('damef.rubriques.*') ? 'active' : '' }}">
                <a href="{{ route('damef.parametres.index') }}" class="menu-link"><div>Paramétrage</div></a>
            </li>
        @endif
    </ul>
</li>
@endif

{{-- Messagerie --}}
{{-- <li class="menu-item {{ request()->routeIs('messages.*') ? 'active' : '' }}">
    <a href="{{ route('messages.index') }}" class="menu-link">
        <i class="menu-icon icon-base ti tabler-mail"></i>
        <div>Messagerie</div>
    </a>
</li> --}}

{{-- Alertes e-mail (ACCT / Admin) --}}
@if (Auth::user()->hasAnyRole(['acct', 'admin']))
<li class="menu-item {{ request()->routeIs('alertes-mail.*') ? 'active' : '' }}">
    <a href="{{ route('alertes-mail.index') }}" class="menu-link">
        <i class="menu-icon icon-base ti tabler-mail-cog"></i>
        <div>Alertes e-mail</div>
    </a>
</li>
@endif

{{-- Administration (ADMIN SEUL - pour tous les rôles si admin) --}}
@if (Auth::user()->hasRole('admin'))
<li class="menu-item {{ $adminActive ? 'active open' : '' }}">
    <a href="javascript:void(0);" class="menu-link menu-toggle">
        <i class="menu-icon icon-base ti tabler-settings"></i>
        <div>Administration</div>
    </a>
    <ul class="menu-sub">
        <li class="menu-item {{ request()->routeIs('users.create') ? 'active' : '' }}">
            <a href="{{ route('users.create') }}" class="menu-link"><div>Créer un Compte</div></a>
        </li>
        <li class="menu-item {{ request()->routeIs('users.index') ? 'active' : '' }}">
            <a href="{{ route('users.index') }}" class="menu-link"><div>Utilisateurs</div></a>
        </li>
        <li class="menu-item {{ request()->routeIs('postes.index') ? 'active' : '' }}">
            <a href="{{ route('postes.index') }}" class="menu-link"><div>Postes</div></a>
        </li>
        <li class="menu-item {{ request()->routeIs('banques.*') ? 'active' : '' }}">
            <a href="{{ route('banques.index') }}" class="menu-link"><div>Banques</div></a>
        </li>
        <li class="menu-item {{ request()->routeIs('alertes-mail.*') ? 'active' : '' }}">
            <a href="{{ route('alertes-mail.index') }}" class="menu-link"><div>Alertes e-mail</div></a>
        </li>
    </ul>
</li>
@endif
