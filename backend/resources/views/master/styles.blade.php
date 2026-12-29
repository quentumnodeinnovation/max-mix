@include('master.partials.simple-master', [
    'singular' => 'Style',
    'plural' => 'Styles',
    'routePrefix' => 'master.styles',
    'placeholder' => 'e.g. Casual, Formal, Oversized',
    'items' => $styles,
    'search' => $search ?? '',
    'fromDate' => $fromDate ?? '',
    'toDate' => $toDate ?? '',
])
