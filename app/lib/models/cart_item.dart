class CartItem {
  final String id;
  final int? productId;
  final String name;
  final double price;
  int quantity;
  final String? image;
  final Map<String, dynamic>? customizations;
  final bool isCustomMix;

  CartItem({
    required this.id,
    this.productId,
    required this.name,
    required this.price,
    this.quantity = 1,
    this.image,
    this.customizations,
    this.isCustomMix = false,
  });

  double get totalPrice => price * quantity;
}
