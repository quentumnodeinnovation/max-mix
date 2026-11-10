import 'package:flutter/foundation.dart' hide Category;
import '../models/category.dart';
import '../models/product.dart';
import '../models/ingredient.dart';
import '../models/order.dart';
import '../services/api_service.dart';
import '../models/cart_item.dart';

class AppProvider extends ChangeNotifier {
  List<Category> _categories = [];
  List<Product> _products = [];
  Map<String, List<Ingredient>> _ingredients = {};
  List<Order> _orders = [];

  int _selectedCategoryId = 0; // 0 for "All"
  String _searchQuery = '';
  bool _isLoading = false;
  String? _errorMessage;

  List<Category> get categories => _categories;
  List<Product> get products => _products;
  Map<String, List<Ingredient>> get ingredients => _ingredients;
  List<Order> get orders => _orders;
  int get selectedCategoryId => _selectedCategoryId;
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;

  AppProvider() {
    init();
  }

  Future<void> init() async {
    _isLoading = true;
    notifyListeners();

    try {
      _categories = await ApiService.getCategories();
      _products = await ApiService.getProducts();
      _ingredients = await ApiService.getIngredients();
      _orders = await ApiService.getOrders();
    } catch (e) {
      _errorMessage = e.toString();
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  void selectCategory(int categoryId) async {
    _selectedCategoryId = categoryId;
    _isLoading = true;
    notifyListeners();

    _products = await ApiService.getProducts(
      categoryId: categoryId == 0 ? null : categoryId,
      search: _searchQuery.isEmpty ? null : _searchQuery,
    );

    _isLoading = false;
    notifyListeners();
  }

  void search(String query) async {
    _searchQuery = query;
    _isLoading = true;
    notifyListeners();

    _products = await ApiService.getProducts(
      categoryId: _selectedCategoryId == 0 ? null : _selectedCategoryId,
      search: query.isEmpty ? null : query,
    );

    _isLoading = false;
    notifyListeners();
  }

  Future<void> refreshOrders() async {
    _orders = await ApiService.getOrders();
    notifyListeners();
  }

  Future<Order?> placeOrder({
    required String name,
    required String phone,
    required String address,
    required String paymentMethod,
    String? notes,
    required List<CartItem> items,
  }) async {
    final newOrder = await ApiService.placeOrder(
      name: name,
      phone: phone,
      address: address,
      paymentMethod: paymentMethod,
      notes: notes,
      items: items,
    );

    if (newOrder != null) {
      _orders.insert(0, newOrder);
      notifyListeners();
    }

    return newOrder;
  }
}
