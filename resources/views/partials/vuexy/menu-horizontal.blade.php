@php
    $menuContainerClass = Auth::user()?->hasRole('admin')
        ? 'container-fluid d-flex h-100 px-3'
        : 'container-xxl d-flex h-100';
@endphp
<aside id="layout-menu" class="layout-menu-horizontal menu-horizontal menu flex-grow-0">
    <div class="{{ $menuContainerClass }}">
        <ul class="menu-inner">
            @include('partials.vuexy.menu-items')
        </ul>
    </div>
</aside>
