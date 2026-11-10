class Ingredient {
  final int id;
  final String name;
  final String type; // base, mixer, booster, topping, sweetness
  final double price;
  final String? icon;

  Ingredient({
    required this.id,
    required this.name,
    required this.type,
    required this.price,
    this.icon,
  });

  factory Ingredient.fromJson(Map<String, dynamic> json) {
    return Ingredient(
      id: json['id'] as int,
      name: json['name'] as String,
      type: json['type'] as String,
      price: (json['price'] as num).toDouble(),
      icon: json['icon'] as String?,
    );
  }
}
