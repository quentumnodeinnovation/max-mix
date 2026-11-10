import 'dart:convert';
import 'package:http/http.dart' as http;
import '../models/category.dart';
import '../models/product.dart';
import '../models/ingredient.dart';
import '../models/order.dart';
import '../models/cart_item.dart';

class ApiService {
  // Use 127.0.0.1:8000 for local desktop/web and 10.0.2.2:8000 for Android emulator
  static String baseUrl = 'http://127.0.0.1:8000/api';

  static void setBaseUrl(String url) {
    baseUrl = url;
  }

  // 1. Fetch Categories
  static Future<List<Category>> getCategories() async {
    try {
      final response = await http
          .get(Uri.parse('$baseUrl/categories'))
          .timeout(const Duration(seconds: 4));

      if (response.statusCode == 200) {
        final data = json.decode(response.body);
        if (data['success'] == true) {
          final List list = data['data'];
          return list.map((json) => Category.fromJson(json)).toList();
        }
      }
    } catch (_) {
      // Fallback to local default categories
    }

    return _fallbackCategories;
  }

  // 2. Fetch Products
  static Future<List<Product>> getProducts({int? categoryId, String? search}) async {
    try {
      var uri = Uri.parse('$baseUrl/products');
      Map<String, String> queryParams = {};
      if (categoryId != null && categoryId > 0) {
        queryParams['category_id'] = categoryId.toString();
      }
      if (search != null && search.isNotEmpty) {
        queryParams['search'] = search;
      }
      if (queryParams.isNotEmpty) {
        uri = uri.replace(queryParameters: queryParams);
      }

      final response = await http.get(uri).timeout(const Duration(seconds: 4));

      if (response.statusCode == 200) {
        final data = json.decode(response.body);
        if (data['success'] == true) {
          final List list = data['data'];
          return list.map((json) => Product.fromJson(json)).toList();
        }
      }
    } catch (_) {
      // Fallback
    }

    var list = _fallbackProducts;
    if (categoryId != null && categoryId > 0) {
      list = list.where((p) => p.categoryId == categoryId).toList();
    }
    if (search != null && search.isNotEmpty) {
      list = list
          .where((p) =>
              p.name.toLowerCase().contains(search.toLowerCase()) ||
              p.description.toLowerCase().contains(search.toLowerCase()))
          .toList();
    }
    return list;
  }

  // 3. Fetch Ingredients for Mix Studio
  static Future<Map<String, List<Ingredient>>> getIngredients() async {
    try {
      final response = await http
          .get(Uri.parse('$baseUrl/ingredients'))
          .timeout(const Duration(seconds: 4));

      if (response.statusCode == 200) {
        final data = json.decode(response.body);
        if (data['success'] == true) {
          final Map<String, dynamic> raw = data['data'];
          return {
            'bases': (raw['bases'] as List)
                .map((i) => Ingredient.fromJson(i))
                .toList(),
            'mixers': (raw['mixers'] as List)
                .map((i) => Ingredient.fromJson(i))
                .toList(),
            'boosters': (raw['boosters'] as List)
                .map((i) => Ingredient.fromJson(i))
                .toList(),
            'toppings': (raw['toppings'] as List)
                .map((i) => Ingredient.fromJson(i))
                .toList(),
            'sweetness': (raw['sweetness'] as List)
                .map((i) => Ingredient.fromJson(i))
                .toList(),
          };
        }
      }
    } catch (_) {
      // Fallback
    }

    return _fallbackIngredients;
  }

  // 4. Fetch Orders
  static Future<List<Order>> getOrders() async {
    try {
      final response = await http
          .get(Uri.parse('$baseUrl/orders'))
          .timeout(const Duration(seconds: 4));

      if (response.statusCode == 200) {
        final data = json.decode(response.body);
        if (data['success'] == true) {
          final List list = data['data'];
          return list.map((json) => Order.fromJson(json)).toList();
        }
      }
    } catch (_) {
      // Fallback
    }

    return _fallbackOrders;
  }

  // 5. Place Order
  static Future<Order?> placeOrder({
    required String name,
    required String phone,
    required String address,
    required String paymentMethod,
    String? notes,
    required List<CartItem> items,
  }) async {
    try {
      final body = {
        'customer_name': name,
        'customer_phone': phone,
        'delivery_address': address,
        'payment_method': paymentMethod,
        'notes': notes,
        'items': items.map((item) {
          return {
            'product_id': item.productId,
            'name': item.name,
            'quantity': item.quantity,
            'price': item.price,
            'customizations': item.customizations,
          };
        }).toList(),
      };

      final response = await http
          .post(
            Uri.parse('$baseUrl/orders'),
            headers: {'Content-Type': 'application/json'},
            body: json.encode(body),
          )
          .timeout(const Duration(seconds: 6));

      if (response.statusCode == 201 || response.statusCode == 200) {
        final data = json.decode(response.body);
        if (data['success'] == true && data['data'] != null) {
          return Order.fromJson(data['data']);
        }
      }
    } catch (_) {
      // Network error or offline
    }

    // Local fallback order creation
    double total = items.fold(0, (sum, i) => sum + i.totalPrice);
    return Order(
      id: DateTime.now().millisecondsSinceEpoch,
      orderNumber: 'MM-${DateTime.now().millisecondsSinceEpoch.toString().substring(7)}',
      customerName: name,
      customerPhone: phone,
      deliveryAddress: address,
      totalAmount: total,
      status: 'received',
      paymentMethod: paymentMethod,
      notes: notes,
      createdAt: DateTime.now(),
      items: items.map((i) => OrderItemModel(
        id: 1,
        name: i.name,
        quantity: i.quantity,
        price: i.price,
        customizations: i.customizations,
      )).toList(),
    );
  }

  // Fallback Dummy Data
  static final List<Category> _fallbackCategories = [
    Category(id: 1, name: 'Signature Blends', slug: 'signature-blends', icon: 'local_fire_department', productsCount: 2),
    Category(id: 2, name: 'Protein & Fitness', slug: 'protein-fitness', icon: 'fitness_center', productsCount: 2),
    Category(id: 3, name: 'Sparkling Mocktails', slug: 'sparkling-mocktails', icon: 'local_bar', productsCount: 1),
    Category(id: 4, name: 'Superfood Mix Bowls', slug: 'superfood-mix-bowls', icon: 'rice_bowl', productsCount: 1),
  ];

  static final List<Product> _fallbackProducts = [
    Product(
      id: 1,
      categoryId: 1,
      name: 'Berry Max Explosion',
      slug: 'berry-max-explosion',
      description: 'Wild strawberries, blueberries, blackberries blended with chilled almond milk and honey.',
      price: 299.00,
      image: 'https://images.unsplash.com/photo-1553530666-ba11a7da3888?w=500&auto=format&fit=crop',
      rating: 4.9,
      calories: 210,
      isFeatured: true,
    ),
    Product(
      id: 2,
      categoryId: 1,
      name: 'Tropical Mango Sunset',
      slug: 'tropical-mango-sunset',
      description: 'Fresh Alphonso mango, passion fruit puree, and organic coconut water with a hint of mint.',
      price: 279.00,
      image: 'https://images.unsplash.com/photo-1623065422902-30a2d299bbe4?w=500&auto=format&fit=crop',
      rating: 4.8,
      calories: 190,
      isFeatured: true,
    ),
    Product(
      id: 3,
      categoryId: 2,
      name: 'Choco Beast Whey Shake',
      slug: 'choco-beast-whey-shake',
      description: '32g premium whey isolate, Belgian dark cocoa, peanut butter, and sliced bananas in oat milk.',
      price: 349.00,
      image: 'https://images.unsplash.com/photo-1579954115545-a95591f28bfc?w=500&auto=format&fit=crop',
      rating: 4.95,
      calories: 420,
      isFeatured: true,
    ),
    Product(
      id: 4,
      categoryId: 2,
      name: 'Green Power Matcha Mix',
      slug: 'green-power-matcha-mix',
      description: 'Ceremonial Uji matcha, baby spinach, vanilla plant protein, and chia seeds.',
      price: 329.00,
      image: 'https://images.unsplash.com/photo-1536256263959-770b48d82b0a?w=500&auto=format&fit=crop',
      rating: 4.7,
      calories: 260,
      isFeatured: false,
    ),
    Product(
      id: 5,
      categoryId: 3,
      name: 'Electric Blue Mojito',
      slug: 'electric-blue-mojito',
      description: 'Blue curacao citrus notes, crushed garden mint, fresh lime juice, topped with sparkling club soda.',
      price: 249.00,
      image: 'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?w=500&auto=format&fit=crop',
      rating: 4.85,
      calories: 120,
      isFeatured: true,
    ),
    Product(
      id: 6,
      categoryId: 4,
      name: 'Max Acai Super Bowl',
      slug: 'max-acai-super-bowl',
      description: 'Organic Brazilian acai puree base, topped with crispy granola, blueberries, kiwi, and chia seeds.',
      price: 379.00,
      image: 'https://images.unsplash.com/photo-1590080875515-8a3a8dc5735e?w=500&auto=format&fit=crop',
      rating: 4.9,
      calories: 380,
      isFeatured: true,
    ),
  ];

  static final Map<String, List<Ingredient>> _fallbackIngredients = {
    'bases': [
      Ingredient(id: 1, name: 'Almond Milk Base', type: 'base', price: 40.0, icon: 'opacity'),
      Ingredient(id: 2, name: 'Coconut Water Base', type: 'base', price: 35.0, icon: 'water_drop'),
      Ingredient(id: 3, name: 'Greek Yogurt Base', type: 'base', price: 50.0, icon: 'breakfast_dining'),
      Ingredient(id: 4, name: 'Oat Milk Base', type: 'base', price: 45.0, icon: 'grain'),
      Ingredient(id: 5, name: 'Sparkling Club Soda', type: 'base', price: 30.0, icon: 'bubble_chart'),
    ],
    'mixers': [
      Ingredient(id: 6, name: 'Wild Strawberry Puree', type: 'mixer', price: 50.0, icon: 'favorite'),
      Ingredient(id: 7, name: 'Alphonso Mango Pulp', type: 'mixer', price: 45.0, icon: 'eco'),
      Ingredient(id: 8, name: 'Belgian Dark Cocoa', type: 'mixer', price: 60.0, icon: 'cookie'),
      Ingredient(id: 9, name: 'Japanese Matcha Green Tea', type: 'mixer', price: 65.0, icon: 'local_florist'),
    ],
    'boosters': [
      Ingredient(id: 10, name: 'Whey Protein Isolate (25g)', type: 'booster', price: 80.0, icon: 'fitness_center'),
      Ingredient(id: 11, name: 'Organic Chia Seeds', type: 'booster', price: 30.0, icon: 'grass'),
      Ingredient(id: 12, name: 'Peanut Butter Scoop', type: 'booster', price: 35.0, icon: 'lunch_dining'),
    ],
    'toppings': [
      Ingredient(id: 13, name: 'Crunchy Honey Granola', type: 'topping', price: 30.0, icon: 'grain'),
      Ingredient(id: 14, name: 'Chewy Boba Tapioca Pearls', type: 'topping', price: 40.0, icon: 'lens'),
      Ingredient(id: 15, name: 'Toasted Coconut Flakes', type: 'topping', price: 25.0, icon: 'flare'),
    ],
    'sweetness': [
      Ingredient(id: 16, name: 'Zero Sugar (Stevia)', type: 'sweetness', price: 0.0, icon: 'check'),
      Ingredient(id: 17, name: 'Organic Honey', type: 'sweetness', price: 20.0, icon: 'hive'),
      Ingredient(id: 18, name: '50% Mild Sweetness', type: 'sweetness', price: 0.0, icon: 'star_half'),
    ],
  };

  static final List<Order> _fallbackOrders = [
    Order(
      id: 1,
      orderNumber: 'MM-SAMPLE',
      customerName: 'Alex Johnson',
      customerPhone: '+91 9876543210',
      deliveryAddress: 'Sunshine Heights, Tech Park',
      totalAmount: 548.0,
      status: 'blending',
      paymentMethod: 'UPI',
      createdAt: DateTime.now().subtract(const Duration(minutes: 15)),
      items: [
        OrderItemModel(id: 1, name: 'Berry Max Explosion', quantity: 1, price: 299.0),
        OrderItemModel(id: 2, name: 'Electric Blue Mojito', quantity: 1, price: 249.0),
      ],
    )
  ];
}
