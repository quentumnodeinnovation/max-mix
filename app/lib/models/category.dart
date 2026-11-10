class Category {
  final int id;
  final String name;
  final String slug;
  final String icon;
  final String? description;
  final int productsCount;

  Category({
    required this.id,
    required this.name,
    required this.slug,
    required this.icon,
    this.description,
    this.productsCount = 0,
  });

  factory Category.fromJson(Map<String, dynamic> json) {
    return Category(
      id: json['id'] as int,
      name: json['name'] as String,
      slug: json['slug'] as String,
      icon: json['icon'] as String? ?? 'local_drink',
      description: json['description'] as String?,
      productsCount: json['products_count'] as int? ?? 0,
    );
  }
}
