<x-layout :title="trim($__env->yieldContent('title', 'Laporan Masyarakat'))" :breadcrumb="trim($__env->yieldContent('breadcrumb', 'Laporan Saya'))" :workspace="true" :show-heading="false" module="reports">
    @yield('content')
</x-layout>
