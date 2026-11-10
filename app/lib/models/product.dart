class Product {
  final int id;
  final int categoryId;
  final String name;
  final String slug;
  final String description;
  final double price;
  final String? image;
  final double rating;
  final int calories;
  final bool isFeatured;
  final bool isAvailable;

  Product({
    required this.id,
    required this.categoryId,
    required this.name,
    required this.slug,
    required this.description,
    required this.price,
    this.image,
    this.rating = 4.8,
    this.calories = 250,
    this.isFeatured = false,
    this.isAvailable = true,
  });

  factory Product.fromJson(Map<String, dynamic> json) {
    return Product(
      id: json['id'] as int,
      categoryId: json['category_id'] as int,
      name: json['name'] as String,
      slug: json['slug'] as String,
      description: json['description'] as String? ?? '',
      price: (json['price'] as num).toDouble(),
      image: json['image'] as String?,
      rating: (json['rating'] as num?)?.toDouble() ?? 4.8,
      calories: json['calories'] as int? ?? 250,
      isFeatured: json['is_featured'] == 1 || json['is_featured'] == true,
      isAvailable: json['is_available'] == 1 || json['is_available'] == true,
    );
  }
}
