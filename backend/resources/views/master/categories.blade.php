@include('master.partials.simple-master', [
    'singular' => 'Category',
    'plural' => 'Categories',
    'routePrefix' => 'master.categories',
    'placeholder' => 'e.g. Shirts, Jeans, Kurta',
    'items' => $categories,
    'search' => $search ?? '',
    'fromDate' => $fromDate ?? '',
    'toDate' => $toDate ?? '',
])
