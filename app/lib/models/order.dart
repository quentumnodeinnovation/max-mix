class Order {
  final int id;
  final String orderNumber;
  final String customerName;
  final String customerPhone;
  final String deliveryAddress;
  final double totalAmount;
  final String status;
  final String paymentMethod;
  final String? notes;
  final DateTime createdAt;
  final List<OrderItemModel> items;

  Order({
    required this.id,
    required this.orderNumber,
    required this.customerName,
    required this.customerPhone,
    required this.deliveryAddress,
    required this.totalAmount,
    required this.status,
    required this.paymentMethod,
    this.notes,
    required this.createdAt,
    this.items = const [],
  });

  factory Order.fromJson(Map<String, dynamic> json) {
    var rawItems = json['items'] as List? ?? [];
    List<OrderItemModel> parsedItems = rawItems
        .map((item) => OrderItemModel.fromJson(item as Map<String, dynamic>))
        .toList();

    return Order(
      id: json['id'] as int,
      orderNumber: json['order_number'] as String,
      customerName: json['customer_name'] as String,
      customerPhone: json['customer_phone'] as String,
      deliveryAddress: json['delivery_address'] as String,
      totalAmount: (json['total_amount'] as num).toDouble(),
      status: json['status'] as String? ?? 'received',
      paymentMethod: json['payment_method'] as String? ?? 'COD',
      notes: json['notes'] as String?,
      createdAt: json['created_at'] != null
          ? DateTime.tryParse(json['created_at'].toString()) ?? DateTime.now()
          : DateTime.now(),
      items: parsedItems,
    );
  }
}

class OrderItemModel {
  final int id;
  final String name;
  final int quantity;
  final double price;
  final Map<String, dynamic>? customizations;

  OrderItemModel({
    required this.id,
    required this.name,
    required this.quantity,
    required this.price,
    this.customizations,
  });

  factory OrderItemModel.fromJson(Map<String, dynamic> json) {
    return OrderItemModel(
      id: json['id'] as int,
      name: json['name'] as String,
      quantity: json['quantity'] as int? ?? 1,
      price: (json['price'] as num).toDouble(),
      customizations: json['customizations'] as Map<String, dynamic>?,
    );
  }
}
