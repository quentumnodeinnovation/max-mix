import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../providers/app_provider.dart';
import '../providers/cart_provider.dart';
import '../models/ingredient.dart';
import '../models/cart_item.dart';

class MixBuilderScreen extends StatefulWidget {
  const MixBuilderScreen({super.key});

  @override
  State<MixBuilderScreen> createState() => _MixBuilderScreenState();
}

class _MixBuilderScreenState extends State<MixBuilderScreen> {
  final double _basePrice = 120.0; // Base Cup Price
  Ingredient? _selectedBase;
  final List<Ingredient> _selectedMixers = [];
  final List<Ingredient> _selectedBoosters = [];
  final List<Ingredient> _selectedToppings = [];
  Ingredient? _selectedSweetness;
  String _selectedIce = 'Regular Ice';
  final TextEditingController _customNameController = TextEditingController(text: 'My Signature Mix');

  double get _calculatedPrice {
    double total = _basePrice;
    if (_selectedBase != null) total += _selectedBase!.price;
    for (var m in _selectedMixers) {
      total += m.price;
    }
    for (var b in _selectedBoosters) {
      total += b.price;
    }
    for (var t in _selectedToppings) {
      total += t.price;
    }
    if (_selectedSweetness != null) total += _selectedSweetness!.price;
    return total;
  }

  @override
  void dispose() {
    _customNameController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final appProvider = Provider.of<AppProvider>(context);
    final cartProvider = Provider.of<CartProvider>(context, listen: false);

    final bases = appProvider.ingredients['bases'] ?? [];
    final mixers = appProvider.ingredients['mixers'] ?? [];
    final boosters = appProvider.ingredients['boosters'] ?? [];
    final toppings = appProvider.ingredients['toppings'] ?? [];
    final sweetnessList = appProvider.ingredients['sweetness'] ?? [];

    // Set defaults if not yet selected
    if (_selectedBase == null && bases.isNotEmpty) {
      _selectedBase = bases.first;
    }
    if (_selectedSweetness == null && sweetnessList.isNotEmpty) {
      _selectedSweetness = sweetnessList.first;
    }

    return Scaffold(
      backgroundColor: Colors.grey.shade50,
      appBar: AppBar(
        title: const Text('Max & Mix Studio', style: TextStyle(fontWeight: FontWeight.bold)),
        elevation: 0,
        backgroundColor: Colors.white,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Studio Header Banner
            Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  colors: [
                    theme.colorScheme.primary,
                    theme.colorScheme.secondary,
                  ],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(20),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          '🎨 Craft Your Own Blend',
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 18,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          'Choose your liquid base, mix in real fruit purees, and power up with boosters!',
                          style: TextStyle(
                            color: Colors.white.withOpacity(0.9),
                            fontSize: 12,
                            height: 1.3,
                          ),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: Colors.white.withOpacity(0.2),
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(Icons.blender_outlined, size: 36, color: Colors.white),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 20),

            // Custom Name input
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: Colors.grey.shade200),
              ),
              child: TextField(
                controller: _customNameController,
                decoration: const InputDecoration(
                  icon: Icon(Icons.edit_note, color: Colors.deepPurple),
                  border: InputBorder.none,
                  labelText: 'Name Your Mix',
                ),
              ),
            ),

            const SizedBox(height: 24),

            // Step 1: Base
            _buildSectionHeader('1. Select Your Base', 'Choose 1 liquid foundation'),
            _buildSingleSelectChips(
              items: bases,
              selected: _selectedBase,
              onSelected: (item) => setState(() => _selectedBase = item),
            ),

            const SizedBox(height: 24),

            // Step 2: Mixers / Flavors
            _buildSectionHeader('2. Mixers & Purees', 'Pick 1 or more delicious flavors'),
            _buildMultiSelectChips(
              items: mixers,
              selectedList: _selectedMixers,
            ),

            const SizedBox(height: 24),

            // Step 3: Boosters
            _buildSectionHeader('3. Energy & Protein Boosters', 'Supercharge your drink'),
            _buildMultiSelectChips(
              items: boosters,
              selectedList: _selectedBoosters,
            ),

            const SizedBox(height: 24),

            // Step 4: Toppings
            _buildSectionHeader('4. Crunchy & Chewy Toppings', 'Add texture and chew'),
            _buildMultiSelectChips(
              items: toppings,
              selectedList: _selectedToppings,
            ),

            const SizedBox(height: 24),

            // Step 5: Sweetness
            _buildSectionHeader('5. Sweetness Option', 'Tailor your sugar level'),
            _buildSingleSelectChips(
              items: sweetnessList,
              selected: _selectedSweetness,
              onSelected: (item) => setState(() => _selectedSweetness = item),
            ),

            const SizedBox(height: 24),

            // Step 6: Ice
            _buildSectionHeader('6. Ice Level', 'How chilled do you want it?'),
            Wrap(
              spacing: 8,
              children: ['No Ice', 'Less Ice', 'Regular Ice', 'Extra Ice'].map((ice) {
                final isSelected = _selectedIce == ice;
                return ChoiceChip(
                  label: Text(ice),
                  selected: isSelected,
                  onSelected: (_) => setState(() => _selectedIce = ice),
                );
              }).toList(),
            ),

            const SizedBox(height: 40),
          ],
        ),
      ),
      bottomNavigationBar: SafeArea(
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 14),
          decoration: BoxDecoration(
            color: Colors.white,
            boxShadow: [
              BoxShadow(
                color: Colors.black.withOpacity(0.08),
                blurRadius: 10,
                offset: const Offset(0, -4),
              ),
            ],
          ),
          child: Row(
            children: [
              Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Custom Mix Price', style: TextStyle(color: Colors.grey, fontSize: 12)),
                  Text(
                    '₹${_calculatedPrice.toStringAsFixed(0)}',
                    style: TextStyle(
                      fontSize: 22,
                      fontWeight: FontWeight.bold,
                      color: theme.colorScheme.primary,
                    ),
                  ),
                ],
              ),
              const SizedBox(width: 20),
              Expanded(
                child: ElevatedButton.icon(
                  onPressed: () {
                    final mixName = _customNameController.text.trim().isEmpty
                        ? 'Custom Max & Mix'
                        : _customNameController.text.trim();

                    final customizations = {
                      'base': _selectedBase?.name,
                      'mixers': _selectedMixers.map((m) => m.name).toList(),
                      'boosters': _selectedBoosters.map((b) => b.name).toList(),
                      'toppings': _selectedToppings.map((t) => t.name).toList(),
                      'sweetness': _selectedSweetness?.name,
                      'ice': _selectedIce,
                    };

                    cartProvider.addItem(
                      CartItem(
                        id: 'custom_${DateTime.now().millisecondsSinceEpoch}',
                        name: mixName,
                        price: _calculatedPrice,
                        isCustomMix: true,
                        customizations: customizations,
                      ),
                    );

                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text('✨ "$mixName" added to cart!'),
                        behavior: SnackBarBehavior.floating,
                      ),
                    );
                  },
                  icon: const Icon(Icons.add_shopping_cart),
                  label: const Text('Add Mix to Cart', style: TextStyle(fontSize: 16)),
                  style: ElevatedButton.styleFrom(
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    backgroundColor: theme.colorScheme.primary,
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(16),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildSectionHeader(String title, String subtitle) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(title, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
        const SizedBox(height: 2),
        Text(subtitle, style: TextStyle(color: Colors.grey.shade600, fontSize: 12)),
        const SizedBox(height: 10),
      ],
    );
  }

  Widget _buildSingleSelectChips({
    required List<Ingredient> items,
    required Ingredient? selected,
    required Function(Ingredient) onSelected,
  }) {
    return Wrap(
      spacing: 8,
      runSpacing: 8,
      children: items.map((item) {
        final isSelected = selected?.id == item.id;
        return ChoiceChip(
          label: Text('${item.name} (+₹${item.price.toStringAsFixed(0)})'),
          selected: isSelected,
          onSelected: (_) => onSelected(item),
        );
      }).toList(),
    );
  }

  Widget _buildMultiSelectChips({
    required List<Ingredient> items,
    required List<Ingredient> selectedList,
  }) {
    return Wrap(
      spacing: 8,
      runSpacing: 8,
      children: items.map((item) {
        final isSelected = selectedList.any((i) => i.id == item.id);
        return FilterChip(
          label: Text('${item.name} (+₹${item.price.toStringAsFixed(0)})'),
          selected: isSelected,
          onSelected: (selected) {
            setState(() {
              if (selected) {
                selectedList.add(item);
              } else {
                selectedList.removeWhere((i) => i.id == item.id);
              }
            });
          },
        );
      }).toList(),
    );
  }
}
