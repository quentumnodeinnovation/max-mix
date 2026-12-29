@include('master.partials.simple-master', [
    'singular' => 'Fabric',
    'plural' => 'Fabrics',
    'routePrefix' => 'master.fabrics',
    'placeholder' => 'e.g. Cotton, Linen, Denim',
    'items' => $fabrics,
    'search' => $search ?? '',
    'fromDate' => $fromDate ?? '',
    'toDate' => $toDate ?? '',
])
