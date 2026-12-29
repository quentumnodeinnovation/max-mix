@include('master.partials.simple-master', [
    'singular' => 'Fit',
    'plural' => 'Fits',
    'routePrefix' => 'master.fits',
    'placeholder' => 'e.g. Slim Fit, Regular Fit, Relaxed',
    'items' => $fits,
    'search' => $search ?? '',
    'fromDate' => $fromDate ?? '',
    'toDate' => $toDate ?? '',
])
