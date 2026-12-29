import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:url_launcher/url_launcher.dart';
import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';
import '../widgets/redyon_sub_header.dart';
import 'agents_list_screen.dart';
import 'all_partners_table_screen.dart';
import 'exchange_stock_screen.dart';
import 'performance_screen.dart';
import 'make_order_screen.dart';
import 'make_purchase_screen.dart';
import 'market_visit_hub_screen.dart';
import 'partner_hub_screen.dart';
import 'purchase_list_screen.dart';
import 'stock_management_screen.dart';
import 'stock_summary_screen.dart';
import 'view_orders_screen.dart';

class MainShellScreen extends StatefulWidget {
  const MainShellScreen({super.key});

  @override
  State<MainShellScreen> createState() => _MainShellScreenState();
}

class _MainShellScreenState extends State<MainShellScreen> {
  final GlobalKey<ScaffoldState> _scaffoldKey = GlobalKey<ScaffoldState>();

  /// Footer tabs:
  /// 0 = Visit, 1 = Add Partner, 2 = CENTER HOME DASHBOARD, 3 = Order, 4 = Setting
  int _footerIndex = 2;

  /// Optional pushed hub sub-section:
  /// null | 'feedback' | 'profile' | 'partners' | 'order_book' | 'mix_max_order' | 'performance'
  String? _hubSubView;

  @override
  void initState() {
    super.initState();
    _footerIndex = 2;
    _hubSubView = null;
  }

  void _selectFooter(int idx) {
    setState(() {
      _footerIndex = idx;
      _hubSubView = null;
    });
  }

  void _openHubSection(String key) {
    setState(() {
      _footerIndex = 2;
      _hubSubView = key;
    });
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final user = provider.user;
    final distId = user?.distributorCode ?? 'ADMIN';
    final ordersCount = provider.summary?.ordersTotal ?? 0;

    Widget activeBody;

    if (_footerIndex == 0) {
      activeBody = MarketVisitHubScreen(onBack: () => _selectFooter(2));
    } else if (_footerIndex == 1) {
      activeBody = PartnerHubScreen(
        onBack: () => _selectFooter(2),
        onOpenOrderTab: () => _selectFooter(3),
      );
    } else if (_footerIndex == 3) {
      activeBody = _OrderHubView(
        onBack: () => _selectFooter(2),
      );
    } else if (_footerIndex == 4) {
      activeBody = _SettingsView(
        onOpenProfile: () => _openHubSection('profile'),
      );
    } else {
      // Center Home Dashboard (or sub-views opened from cards/drawer)
      switch (_hubSubView) {
        case 'feedback':
          activeBody = _FeedbackHubBody(
            onBack: () => _selectFooter(2),
          );
          break;
        case 'profile':
          activeBody = _UserProfileView(
            onBack: () => _selectFooter(2),
            onOpenSupport: () => _openHubSection('support'),
          );
          break;
        case 'support':
          activeBody = _SupportView(
            onBack: () => _selectFooter(2),
          );
          break;
        case 'partners':
          activeBody = const AgentsListScreen(
            key: ValueKey('agents-green-hub'),
            initialFilter: 'green',
          );
          break;
        case 'order_book':
          activeBody = const StockManagementScreen(
            key: ValueKey('stock-tab-1'),
            initialTabIndex: 1,
          );
          break;
        case 'mix_max_order':
          activeBody = _RedyonOrderHubBody(
            onBack: () => _selectFooter(2),
          );
          break;
        case 'performance':
          activeBody = PerformanceOverviewScreen(
            onBack: () => _selectFooter(2),
          );
          break;
        case 'user_list':
          activeBody = _UserManagementListView(
            onOpenNewDistributor: () => _openHubSection('new_distributor'),
          );
          break;
        case 'all_partners':
          activeBody = const AllPartnersTableScreen();
          break;
        case 'new_distributor':
          activeBody = _NewDistributorView(
            onSuccess: () => _openHubSection('user_list'),
          );
          break;
        default:
          activeBody = _DistributorDashboardView(
            onOpenSection: _openHubSection,
            onSelectFooter: _selectFooter,
          );
      }
    }

    final showMainHeader = _footerIndex != 0 &&
        _footerIndex != 1 &&
        _footerIndex != 3 &&
        !(_footerIndex == 2 &&
            (_hubSubView == 'mix_max_order' ||
                _hubSubView == 'performance' ||
                _hubSubView == 'feedback'));

    return Scaffold(
      key: _scaffoldKey,
      backgroundColor: const Color(0xFFF8FAFC),
      endDrawer: Drawer(
        backgroundColor: Colors.white,
        child: SafeArea(
          child: Column(
            children: [
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(20),
                decoration: const BoxDecoration(
                  color: Color(0xFF0F172A),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'REDYON',
                      style: TextStyle(
                        color: Colors.white,
                        fontSize: 26,
                        fontWeight: FontWeight.w900,
                        letterSpacing: 2.2,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      user?.name ?? 'Distributor',
                      style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w700),
                    ),
                    Text(
                      'ID: $distId • ${user?.territoryName ?? 'Territory'}',
                      style: const TextStyle(color: Color(0xFF94A3B8), fontSize: 12),
                    ),
                  ],
                ),
              ),
              Expanded(
                child: ListView(
                  padding: EdgeInsets.zero,
                  children: [
                    ListTile(
                      leading: const Icon(Icons.sync_rounded, color: Color(0xFF0F172A)),
                      title: const Text('Sync Latest Data', style: TextStyle(fontWeight: FontWeight.w600)),
                      onTap: () {
                        Navigator.pop(context);
                        provider.refreshAll();
                      },
                    ),
                    ListTile(
                      leading: const Icon(Icons.dashboard_rounded, color: Color(0xFF0F172A)),
                      title: const Text('Dashboard Home', style: TextStyle(fontWeight: FontWeight.w600)),
                      onTap: () {
                        Navigator.pop(context);
                        _selectFooter(2);
                      },
                    ),
                    ListTile(
                      leading: const Icon(Icons.receipt_long_rounded, color: Color(0xFF0F172A)),
                      title: const Text('Order Book', style: TextStyle(fontWeight: FontWeight.w600)),
                      onTap: () {
                        Navigator.pop(context);
                        _selectFooter(3);
                      },
                    ),
                    ListTile(
                      leading: const Icon(Icons.inventory_2_outlined, color: Color(0xFF0F172A)),
                      title: const Text('REDYON Order', style: TextStyle(fontWeight: FontWeight.w600)),
                      onTap: () {
                        Navigator.pop(context);
                        _openHubSection('mix_max_order');
                      },
                    ),
                    ListTile(
                      leading: const Icon(Icons.person_add_alt_1_outlined, color: Color(0xFF0F172A)),
                      title: const Text('Add Partner / Shops', style: TextStyle(fontWeight: FontWeight.w600)),
                      onTap: () {
                        Navigator.pop(context);
                        _selectFooter(1);
                      },
                    ),
                    ListTile(
                      leading: const Icon(Icons.map_outlined, color: Color(0xFF0F172A)),
                      title: const Text('Market Visit', style: TextStyle(fontWeight: FontWeight.w600)),
                      onTap: () {
                        Navigator.pop(context);
                        _selectFooter(0);
                      },
                    ),
                    ListTile(
                      leading: const Icon(Icons.chat_bubble_outline_rounded, color: Color(0xFF1565C0)),
                      title: const Text('Feedback & Conflicts', style: TextStyle(fontWeight: FontWeight.w600)),
                      onTap: () {
                        Navigator.pop(context);
                        _openHubSection('feedback');
                      },
                    ),
                    ListTile(
                      leading: const Icon(Icons.bar_chart_rounded, color: Color(0xFF1565C0)),
                      title: const Text('Performance Analytics', style: TextStyle(fontWeight: FontWeight.w600)),
                      onTap: () {
                        Navigator.pop(context);
                        _openHubSection('performance');
                      },
                    ),
                    ListTile(
                      leading: const Icon(Icons.person_outline_rounded, color: Color(0xFF1565C0)),
                      title: const Text('User Profile', style: TextStyle(fontWeight: FontWeight.w600)),
                      onTap: () {
                        Navigator.pop(context);
                        _openHubSection('profile');
                      },
                    ),
                    ListTile(
                      leading: const Icon(Icons.people_alt_rounded, color: Color(0xFF1565C0)),
                      title: const Text('Distributor / User List', style: TextStyle(fontWeight: FontWeight.w600)),
                      onTap: () {
                        Navigator.pop(context);
                        _openHubSection('user_list');
                      },
                    ),
                    ListTile(
                      leading: const Icon(Icons.storefront_rounded, color: Color(0xFF1565C0)),
                      title: const Text('Partner', style: TextStyle(fontWeight: FontWeight.w600)),
                      onTap: () {
                        Navigator.pop(context);
                        _openHubSection('all_partners');
                      },
                    ),
                    ListTile(
                      leading: const Icon(Icons.person_add_alt_1_rounded, color: Color(0xFF1565C0)),
                      title: const Text('New Distributor', style: TextStyle(fontWeight: FontWeight.w600)),
                      onTap: () {
                        Navigator.pop(context);
                        _openHubSection('new_distributor');
                      },
                    ),
                    ListTile(
                      leading: const Icon(Icons.settings_outlined, color: Color(0xFF1565C0)),
                      title: const Text('Settings', style: TextStyle(fontWeight: FontWeight.w600)),
                      onTap: () {
                        Navigator.pop(context);
                        _selectFooter(4);
                      },
                    ),
                  ],
                ),
              ),
              const Divider(),
              ListTile(
                leading: const Icon(Icons.logout_rounded, color: Colors.red),
                title: const Text('Sign Out', style: TextStyle(color: Colors.red, fontWeight: FontWeight.w700)),
                onTap: () {
                  Navigator.pop(context);
                  provider.logout();
                },
              ),
            ],
          ),
        ),
      ),
      body: Column(
        children: [
          // Identical REDYON Header across the entire app (hidden on Visit, Partner, Order Book & Redyon Order)
          if (showMainHeader)
            Container(
              width: double.infinity,
              decoration: const BoxDecoration(
                color: Colors.white,
                border: Border(bottom: BorderSide(color: Color(0xFFF1F5F9), width: 1)),
              ),
              child: SafeArea(
                bottom: false,
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(16, 8, 16, 10),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.center,
                    children: [
                      const Expanded(
                        child: Text(
                          'redyon',
                          style: TextStyle(
                            color: Color(0xFF1E293B),
                            fontSize: 21,
                            fontWeight: FontWeight.w700,
                            letterSpacing: 1.4,
                            height: 1.05,
                          ),
                        ),
                      ),
                      Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          if (provider.isLoading)
                            const Padding(
                              padding: EdgeInsets.only(right: 10),
                              child: SizedBox(
                                width: 16,
                                height: 16,
                                child: CircularProgressIndicator(strokeWidth: 2, color: Color(0xFF1E293B)),
                              ),
                            ),
                          InkWell(
                            onTap: () => _openHubSection('support'),
                            borderRadius: BorderRadius.circular(10),
                            child: Container(
                              width: 34,
                              height: 34,
                              decoration: BoxDecoration(
                                color: const Color(0xFFF8FAFC),
                                borderRadius: BorderRadius.circular(10),
                                border: Border.all(color: const Color(0xFFE2E8F0)),
                              ),
                              child: const Icon(Icons.headset_mic_outlined, color: Color(0xFF334155), size: 19),
                            ),
                          ),
                          const SizedBox(width: 10),
                          InkWell(
                            onTap: () => _openHubSection('profile'),
                            borderRadius: BorderRadius.circular(999),
                            child: Container(
                              width: 34,
                              height: 34,
                              decoration: const BoxDecoration(
                                shape: BoxShape.circle,
                                color: Color(0xFF334155),
                              ),
                              child: const Icon(Icons.person_rounded, color: Colors.white, size: 20),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              ),
            ),
          Expanded(
            child: MediaQuery.removePadding(
              context: context,
              removeTop: showMainHeader,
              child: activeBody,
            ),
          ),
        ],
      ),
      bottomNavigationBar: _SimpleFooterNav(
        selectedIndex: _footerIndex,
        ordersBadge: ordersCount,
        onSelect: _selectFooter,
      ),
    );
  }
}

class _SimpleFooterNav extends StatelessWidget {
  final int selectedIndex;
  final int ordersBadge;
  final ValueChanged<int> onSelect;

  const _SimpleFooterNav({
    required this.selectedIndex,
    required this.ordersBadge,
    required this.onSelect,
  });

  @override
  Widget build(BuildContext context) {
    final bottomInset = MediaQuery.of(context).padding.bottom;

    return Container(
      height: 60 + bottomInset,
      padding: EdgeInsets.only(bottom: bottomInset, left: 6, right: 6),
      decoration: const BoxDecoration(
        color: Colors.white,
        border: Border(top: BorderSide(color: Color(0xFFE2E8F0), width: 1)),
      ),
      child: Row(
        children: [
          Expanded(
            child: _FooterItem(
              label: 'Home',
              icon: Icons.home_outlined,
              activeIcon: Icons.home_rounded,
              selected: selectedIndex == 2,
              onTap: () => onSelect(2),
            ),
          ),
          Expanded(
            child: _FooterItem(
              label: 'Visit',
              icon: Icons.map_outlined,
              activeIcon: Icons.map_rounded,
              selected: selectedIndex == 0,
              onTap: () => onSelect(0),
            ),
          ),
          Expanded(
            child: _FooterItem(
              label: 'Partner',
              icon: Icons.person_add_alt_1_outlined,
              activeIcon: Icons.person_add_alt_1_rounded,
              selected: selectedIndex == 1,
              onTap: () => onSelect(1),
            ),
          ),
          Expanded(
            child: _FooterItem(
              label: 'Order',
              icon: Icons.inventory_2_outlined,
              activeIcon: Icons.inventory_2_rounded,
              badgeCount: ordersBadge,
              selected: selectedIndex == 3,
              onTap: () => onSelect(3),
            ),
          ),
          Expanded(
            child: _FooterItem(
              label: 'Setting',
              icon: Icons.settings_outlined,
              activeIcon: Icons.settings_rounded,
              selected: selectedIndex == 4,
              onTap: () => onSelect(4),
            ),
          ),
        ],
      ),
    );
  }
}

class _FooterItem extends StatelessWidget {
  final String label;
  final IconData icon;
  final IconData activeIcon;
  final int badgeCount;
  final bool selected;
  final VoidCallback onTap;

  const _FooterItem({
    required this.label,
    required this.icon,
    required this.activeIcon,
    this.badgeCount = 0,
    required this.selected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final color = selected ? const Color(0xFF1D4ED8) : const Color(0xFF64748B);

    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 6),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Stack(
              clipBehavior: Clip.none,
              children: [
                Icon(selected ? activeIcon : icon, color: color, size: 22),
                if (badgeCount > 0)
                  Positioned(
                    right: -8,
                    top: -4,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                      decoration: BoxDecoration(
                        color: const Color(0xFF1D4ED8),
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Text(
                        '$badgeCount',
                        style: const TextStyle(color: Colors.white, fontSize: 9, fontWeight: FontWeight.w600),
                      ),
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 3),
            Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                color: color,
                fontSize: 11,
                fontWeight: selected ? FontWeight.w600 : FontWeight.w500,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _UserProfileView extends StatefulWidget {
  final VoidCallback onBack;
  final VoidCallback onOpenSupport;

  const _UserProfileView({
    required this.onBack,
    required this.onOpenSupport,
  });

  @override
  State<_UserProfileView> createState() => _UserProfileViewState();
}

class _UserProfileViewState extends State<_UserProfileView> {
  Uint8List? _photoBytes;
  final ImagePicker _picker = ImagePicker();

  @override
  void initState() {
    super.initState();
    _loadSavedPhoto();
  }

  Future<void> _loadSavedPhoto() async {
    try {
      final userId = context.read<DistributorProvider>().user?.id ?? 0;
      final prefs = await SharedPreferences.getInstance();
      final b64 = prefs.getString('mm_profile_photo_$userId');
      if (b64 != null && b64.isNotEmpty && mounted) {
        setState(() => _photoBytes = base64Decode(b64));
      }
    } catch (_) {}
  }

  Future<void> _pickProfilePhoto() async {
    final source = await showModalBottomSheet<ImageSource>(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 18, 20, 16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Update Profile Photo',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: Color(0xFF1E293B)),
              ),
              const SizedBox(height: 14),
              ListTile(
                contentPadding: EdgeInsets.zero,
                leading: Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(color: const Color(0xFFEFF6FF), borderRadius: BorderRadius.circular(12)),
                  child: const Icon(Icons.camera_alt_rounded, color: Color(0xFF2E5AAC)),
                ),
                title: const Text('Take Photo', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 14)),
                onTap: () => Navigator.of(ctx).pop(ImageSource.camera),
              ),
              ListTile(
                contentPadding: EdgeInsets.zero,
                leading: Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(color: const Color(0xFFF8FAFC), borderRadius: BorderRadius.circular(12)),
                  child: const Icon(Icons.photo_library_rounded, color: Color(0xFF475569)),
                ),
                title: const Text('Choose from Gallery', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 14)),
                onTap: () => Navigator.of(ctx).pop(ImageSource.gallery),
              ),
            ],
          ),
        ),
      ),
    );

    if (source == null || !mounted) return;
    final userId = context.read<DistributorProvider>().user?.id ?? 0;
    try {
      final picked = await _picker.pickImage(source: source, imageQuality: 85, maxWidth: 600);
      if (picked != null && mounted) {
        final bytes = await picked.readAsBytes();
        final prefs = await SharedPreferences.getInstance();
        await prefs.setString('mm_profile_photo_$userId', base64Encode(bytes));
        if (mounted) {
          setState(() => _photoBytes = bytes);
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Profile photo updated!'), duration: Duration(seconds: 2)),
          );
        }
      }
    } catch (_) {}
  }

  TableRow _profileTableRow(IconData icon, String label, String value) {
    return TableRow(
      children: [
        Container(
          color: const Color(0xFFF8FAFC),
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 11),
          child: Row(
            children: [
              Icon(icon, size: 15, color: const Color(0xFF2E5AAC)),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  label,
                  style: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: Color(0xFF475569),
                  ),
                ),
              ),
            ],
          ),
        ),
        Container(
          color: Colors.white,
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
          child: Text(
            value,
            style: const TextStyle(
              fontSize: 12.5,
              fontWeight: FontWeight.w600,
              color: Color(0xFF1E293B),
            ),
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final user = provider.user;
    final initials = (user?.name.trim().isNotEmpty == true)
        ? user!.name.trim().split(RegExp(r'\s+')).take(2).map((p) => p[0].toUpperCase()).join()
        : 'RD';

    return RefreshIndicator(
      onRefresh: provider.refreshAll,
      child: ListView(
        padding: EdgeInsets.zero,
        children: [
          // Flush My Profile Toolbar with Back Icon
          Container(
            width: double.infinity,
            padding: const EdgeInsets.fromLTRB(10, 6, 16, 12),
            decoration: const BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.vertical(bottom: Radius.circular(18)),
              border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0))),
            ),
            child: Row(
              children: [
                IconButton(
                  onPressed: widget.onBack,
                  icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Color(0xFF334155), size: 18),
                  padding: EdgeInsets.zero,
                  constraints: const BoxConstraints(minWidth: 34, minHeight: 34),
                ),
                const SizedBox(width: 4),
                Container(
                  width: 36,
                  height: 36,
                  decoration: BoxDecoration(
                    color: const Color(0xFFEFF6FF),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: const Icon(Icons.person_outline_rounded, color: Color(0xFF2E5AAC), size: 20),
                ),
                const SizedBox(width: 10),
                const Expanded(
                  child: Text(
                    'My Profile',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                  ),
                ),
              ],
            ),
          ),

          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                // Profile Avatar & Identity Card
                Container(
                  padding: const EdgeInsets.all(20),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  child: Column(
                    children: [
                      Stack(
                        children: [
                          GestureDetector(
                            onTap: _pickProfilePhoto,
                            child: Container(
                              width: 84,
                              height: 84,
                              decoration: BoxDecoration(
                                shape: BoxShape.circle,
                                color: const Color(0xFF1E3A8A),
                                border: Border.all(color: const Color(0xFFE2E8F0), width: 2),
                                image: _photoBytes != null
                                    ? DecorationImage(image: MemoryImage(_photoBytes!), fit: BoxFit.cover)
                                    : null,
                              ),
                              child: _photoBytes == null
                                  ? Center(
                                      child: Text(
                                        initials,
                                        style: const TextStyle(color: Colors.white, fontSize: 26, fontWeight: FontWeight.w700),
                                      ),
                                    )
                                  : null,
                            ),
                          ),
                          Positioned(
                            right: 0,
                            bottom: 0,
                            child: GestureDetector(
                              onTap: _pickProfilePhoto,
                              child: Container(
                                width: 28,
                                height: 28,
                                decoration: BoxDecoration(
                                  shape: BoxShape.circle,
                                  color: const Color(0xFF2E5AAC),
                                  border: Border.all(color: Colors.white, width: 2),
                                ),
                                child: const Icon(Icons.camera_alt_rounded, color: Colors.white, size: 14),
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      Text(
                        user?.name ?? 'Distributor',
                        style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700, color: Color(0xFF1E293B)),
                      ),
                      const SizedBox(height: 6),
                      Wrap(
                        spacing: 8,
                        runSpacing: 6,
                        alignment: WrapAlignment.center,
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3.5),
                            decoration: BoxDecoration(
                              color: const Color(0xFFEFF6FF),
                              borderRadius: BorderRadius.circular(999),
                            ),
                            child: Text(
                              'ID: ${user?.distributorCode ?? 'ADMIN'}',
                              style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600, color: Color(0xFF2E5AAC)),
                            ),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3.5),
                            decoration: BoxDecoration(
                              color: user?.isVerified == true ? const Color(0xFFDCFCE7) : const Color(0xFFFEF3C7),
                              borderRadius: BorderRadius.circular(999),
                            ),
                            child: Text(
                              user?.isVerified == true ? 'Verified & Allowed' : 'Pending Verify',
                              style: TextStyle(
                                fontSize: 11.5,
                                fontWeight: FontWeight.w600,
                                color: user?.isVerified == true ? const Color(0xFF166534) : const Color(0xFF92400E),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),

                const SizedBox(height: 14),

                // Personal & Territory Details (Bordered Table Format)
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFCBD5E1), width: 1.2),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Row(
                        children: [
                          Icon(Icons.table_chart_outlined, size: 17, color: Color(0xFF2E5AAC)),
                          SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              'Account & Territory Details',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      ClipRRect(
                        borderRadius: BorderRadius.circular(12),
                        child: Table(
                          border: TableBorder.all(
                            color: const Color(0xFFCBD5E1),
                            width: 1,
                            borderRadius: BorderRadius.circular(12),
                          ),
                          columnWidths: const {
                            0: FlexColumnWidth(1.15),
                            1: FlexColumnWidth(1.45),
                          },
                          defaultVerticalAlignment: TableCellVerticalAlignment.middle,
                          children: [
                            _profileTableRow(Icons.badge_outlined, 'Distributor ID', user?.distributorCode ?? 'N/A'),
                            _profileTableRow(Icons.person_outline_rounded, 'Full Name', user?.name ?? '-'),
                            _profileTableRow(Icons.email_outlined, 'Email', user?.email ?? '-'),
                            _profileTableRow(Icons.phone_outlined, 'Mobile Number', user?.phone ?? 'Not added'),
                            _profileTableRow(Icons.location_city_outlined, 'Territory / Hub', user?.territoryName ?? 'General Territory'),
                            _profileTableRow(
                              Icons.radar_rounded,
                              'Geofence Radius',
                              '${provider.summary?.minDistanceM ?? user?.effectiveRadiusM ?? 500} meters',
                            ),
                            _profileTableRow(
                              Icons.route_outlined,
                              'Total Distance',
                              '${(provider.summary?.totalDistanceKm ?? 0).toStringAsFixed(2)} km',
                            ),
                            _profileTableRow(
                              Icons.inventory_2_outlined,
                              'Current Stock',
                              '${provider.summary?.distributorStockUnits ?? 0} pcs',
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),

                const SizedBox(height: 14),

                // Read-Only Info Notice + Contact Admin Button
                Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: const Color(0xFFF8FAFC),
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Icon(Icons.lock_outline_rounded, size: 17, color: Color(0xFF64748B)),
                          SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              'Only profile photo can be updated here. To change any account or territory details, please contact Admin.',
                              style: TextStyle(fontSize: 12, color: Color(0xFF64748B), height: 1.35),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      SizedBox(
                        height: 46,
                        child: ElevatedButton.icon(
                          onPressed: widget.onOpenSupport,
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF2E5AAC),
                            foregroundColor: Colors.white,
                            elevation: 0,
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                          icon: const Icon(Icons.support_agent_rounded, size: 19),
                          label: const Text(
                            'Contact Admin / Support',
                            style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w600),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _SupportView extends StatelessWidget {
  final VoidCallback onBack;

  const _SupportView({required this.onBack});

  static const String _supportWhatsApp = '919829011223';
  static const String _supportEmail = 'support@redyon.com';

  Future<void> _openWhatsApp(BuildContext context, DistributorUser? user) async {
    final msg = Uri.encodeComponent(
      'Hello REDYON Admin Support,\nName: ${user?.name ?? 'Distributor'}\nID: ${user?.distributorCode ?? 'N/A'}\nEmail: ${user?.email ?? ''}\n\nI need help with:',
    );
    final uri = Uri.parse('https://wa.me/$_supportWhatsApp?text=$msg');
    try {
      final launched = await launchUrl(uri, mode: LaunchMode.externalApplication);
      if (!launched && context.mounted) {
        await Clipboard.setData(const ClipboardData(text: '+$_supportWhatsApp'));
        if (context.mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('WhatsApp number copied: +91 9829011223')),
          );
        }
      }
    } catch (_) {
      await Clipboard.setData(const ClipboardData(text: '+$_supportWhatsApp'));
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('WhatsApp number copied: +91 9829011223')),
        );
      }
    }
  }

  Future<void> _openEmail(BuildContext context, DistributorUser? user) async {
    final subject = Uri.encodeComponent('REDYON Support Request (${user?.distributorCode ?? 'Distributor'})');
    final body = Uri.encodeComponent(
      'Hello REDYON Admin Team,\n\nName: ${user?.name ?? ''}\nDistributor ID: ${user?.distributorCode ?? ''}\nPhone: ${user?.phone ?? ''}\n\nDetails:\n',
    );
    final uri = Uri.parse('mailto:$_supportEmail?subject=$subject&body=$body');
    try {
      final launched = await launchUrl(uri);
      if (!launched && context.mounted) {
        await Clipboard.setData(const ClipboardData(text: _supportEmail));
        if (context.mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Support email copied: support@redyon.com')),
          );
        }
      }
    } catch (_) {
      await Clipboard.setData(const ClipboardData(text: _supportEmail));
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Support email copied: support@redyon.com')),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = context.watch<DistributorProvider>().user;

    return ListView(
      padding: EdgeInsets.zero,
      children: [
        // Flush Help & Support Toolbar with Back Icon
        Container(
          width: double.infinity,
          padding: const EdgeInsets.fromLTRB(10, 6, 16, 12),
          decoration: const BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.vertical(bottom: Radius.circular(18)),
            border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0))),
          ),
          child: Row(
            children: [
              IconButton(
                onPressed: onBack,
                icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Color(0xFF334155), size: 18),
                padding: EdgeInsets.zero,
                constraints: const BoxConstraints(minWidth: 34, minHeight: 34),
              ),
              const SizedBox(width: 4),
              Container(
                width: 36,
                height: 36,
                decoration: BoxDecoration(
                  color: const Color(0xFFEFF6FF),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Icon(Icons.headset_mic_outlined, color: Color(0xFF2E5AAC), size: 20),
              ),
              const SizedBox(width: 10),
              const Expanded(
                child: Text(
                  'Help & Support',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                ),
              ),
            ],
          ),
        ),

        Padding(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              // Support Hero Card
              Container(
                padding: const EdgeInsets.all(20),
                decoration: BoxDecoration(
                  gradient: const LinearGradient(
                    colors: [Color(0xFF1E3A8A), Color(0xFF2563EB)],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                  borderRadius: BorderRadius.circular(16),
                ),
                child: Row(
                  children: [
                    Container(
                      width: 50,
                      height: 50,
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.16),
                        borderRadius: BorderRadius.circular(14),
                      ),
                      child: const Icon(Icons.support_agent_rounded, color: Colors.white, size: 28),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'REDYON Admin Support',
                            style: TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w700),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            'Need to update profile details, territory, or report an issue? Connect directly below.',
                            style: TextStyle(color: Colors.white.withValues(alpha: 0.88), fontSize: 12, height: 1.35),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),

              const SizedBox(height: 16),

              // Direct WhatsApp Support Card
              Material(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                child: InkWell(
                  onTap: () => _openWhatsApp(context, user),
                  borderRadius: BorderRadius.circular(16),
                  child: Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: const Color(0xFFBBF7D0)),
                    ),
                    child: Row(
                      children: [
                        Container(
                          width: 48,
                          height: 48,
                          decoration: BoxDecoration(
                            color: const Color(0xFFDCFCE7),
                            borderRadius: BorderRadius.circular(13),
                          ),
                          child: const Icon(Icons.chat_rounded, color: Color(0xFF16A34A), size: 24),
                        ),
                        const SizedBox(width: 14),
                        const Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'WhatsApp Support',
                                style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                              ),
                              SizedBox(height: 2),
                              Text(
                                'Direct chat with Admin (+91 98290 11223)',
                                style: TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                              ),
                            ],
                          ),
                        ),
                        const Icon(Icons.arrow_forward_ios_rounded, size: 16, color: Color(0xFF16A34A)),
                      ],
                    ),
                  ),
                ),
              ),

              const SizedBox(height: 12),

              // Direct Email Support Card
              Material(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                child: InkWell(
                  onTap: () => _openEmail(context, user),
                  borderRadius: BorderRadius.circular(16),
                  child: Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: const Color(0xFFBFDBFE)),
                    ),
                    child: Row(
                      children: [
                        Container(
                          width: 48,
                          height: 48,
                          decoration: BoxDecoration(
                            color: const Color(0xFFEFF6FF),
                            borderRadius: BorderRadius.circular(13),
                          ),
                          child: const Icon(Icons.email_outlined, color: Color(0xFF2E5AAC), size: 24),
                        ),
                        const SizedBox(width: 14),
                        const Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'Email Support',
                                style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                              ),
                              SizedBox(height: 2),
                              Text(
                                'Send email to $_supportEmail',
                                style: TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                              ),
                            ],
                          ),
                        ),
                        const Icon(Icons.arrow_forward_ios_rounded, size: 16, color: Color(0xFF2E5AAC)),
                      ],
                    ),
                  ),
                ),
              ),

              const SizedBox(height: 16),

              // Your Account Reference Box
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Your Reference Details',
                      style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                    ),
                    const SizedBox(height: 8),
                    _ProfileInfoRow(icon: Icons.person_outline_rounded, label: 'Name', value: user?.name ?? '-'),
                    _ProfileInfoRow(icon: Icons.badge_outlined, label: 'Distributor ID', value: user?.distributorCode ?? 'N/A'),
                    _ProfileInfoRow(icon: Icons.location_on_outlined, label: 'Territory', value: user?.territoryName ?? 'Assigned Area'),
                  ],
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class _ProfileInfoRow extends StatelessWidget {
  final IconData icon;
  final String label;
  final String value;

  const _ProfileInfoRow({
    required this.icon,
    required this.label,
    required this.value,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 7),
      child: Row(
        children: [
          Icon(icon, size: 19, color: const Color(0xFF1565C0)),
          const SizedBox(width: 12),
          SizedBox(
            width: 132,
            child: Text(
              label,
              style: const TextStyle(fontSize: 12.5, color: Color(0xFF64748B), fontWeight: FontWeight.w600),
            ),
          ),
          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
            ),
          ),
        ],
      ),
    );
  }
}

class _SettingsView extends StatefulWidget {
  final VoidCallback onOpenProfile;

  const _SettingsView({required this.onOpenProfile});

  @override
  State<_SettingsView> createState() => _SettingsViewState();
}

class _SettingsViewState extends State<_SettingsView> {
  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final user = provider.user;

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
      children: [
        Card(
          elevation: 0,
          color: Colors.white,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(18),
            side: const BorderSide(color: Color(0xFFE2E8F0), width: 1.2),
          ),
          child: ListTile(
            onTap: widget.onOpenProfile,
            contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            leading: CircleAvatar(
              radius: 22,
              backgroundColor: const Color(0xFF2E5AAC),
              child: Text(
                (user?.name.trim().isNotEmpty == true)
                    ? user!.name.trim()[0].toUpperCase()
                    : 'M',
                style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w600),
              ),
            ),
            title: Text(
              user?.name ?? 'Distributor Profile',
              style: const TextStyle(
                fontSize: 15.5,
                fontWeight: FontWeight.w600,
                color: Color(0xFF1E293B),
              ),
            ),
            subtitle: Text(
              '${user?.distributorCode ?? 'ID'} • ${user?.email ?? ''} • Shops (${provider.agents.length})',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
            ),
            trailing: const Icon(Icons.chevron_right_rounded, color: Color(0xFF2E5AAC)),
          ),
        ),
        const SizedBox(height: 12),
        Card(
          elevation: 0,
          color: Colors.white,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(18),
            side: const BorderSide(color: Color(0xFFE2E8F0), width: 1.2),
          ),
          child: Column(
            children: [
              ListTile(
                onTap: () => _openChangePasswordSheet(context, provider),
                leading: const CircleAvatar(
                  backgroundColor: Color(0xFFEFF6FF),
                  child: Icon(Icons.lock_reset_rounded, color: Color(0xFF2E5AAC)),
                ),
                title: const Text(
                  'Change Password',
                  style: TextStyle(
                    fontSize: 14.5,
                    fontWeight: FontWeight.w600,
                    color: Color(0xFF1E293B),
                  ),
                ),
                subtitle: const Text(
                  'Update your account login password',
                  style: TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                ),
                trailing: const Icon(Icons.chevron_right_rounded, color: Color(0xFF64748B)),
              ),
              const Divider(height: 1, color: Color(0xFFE2E8F0)),
              ListTile(
                leading: const CircleAvatar(
                  backgroundColor: Color(0xFFEFF6FF),
                  child: Icon(Icons.radar_rounded, color: Color(0xFF2E5AAC)),
                ),
                title: const Text(
                  'Geofence Separation Rule',
                  style: TextStyle(
                    fontSize: 14.5,
                    fontWeight: FontWeight.w600,
                    color: Color(0xFF1E293B),
                  ),
                ),
                subtitle: Text(
                  'Minimum ${provider.summary?.minDistanceM ?? provider.user?.effectiveRadiusM ?? 500} meters required between shops',
                  style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),
        FilledButton.icon(
          onPressed: () => provider.logout(),
          style: FilledButton.styleFrom(
            backgroundColor: Colors.red.shade600,
            padding: const EdgeInsets.symmetric(vertical: 15),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
          ),
          icon: const Icon(Icons.logout_rounded),
          label: const Text('Sign Out', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 15)),
        ),
      ],
    );
  }

  Future<void> _openChangePasswordSheet(BuildContext context, DistributorProvider provider) async {
    final message = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (_) => _ChangePasswordSheet(provider: provider),
    );
    if (message != null && context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(message),
          backgroundColor: const Color(0xFF0F766E),
        ),
      );
    }
  }
}

class _ChangePasswordSheet extends StatefulWidget {
  final DistributorProvider provider;

  const _ChangePasswordSheet({required this.provider});

  @override
  State<_ChangePasswordSheet> createState() => _ChangePasswordSheetState();
}

class _ChangePasswordSheetState extends State<_ChangePasswordSheet> {
  final _currentCtrl = TextEditingController();
  final _newCtrl = TextEditingController();
  final _confirmCtrl = TextEditingController();
  bool _hideCurrent = true;
  bool _hideNew = true;
  bool _hideConfirm = true;
  bool _saving = false;
  String? _error;

  @override
  void dispose() {
    _currentCtrl.dispose();
    _newCtrl.dispose();
    _confirmCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final current = _currentCtrl.text;
    final next = _newCtrl.text;
    final confirm = _confirmCtrl.text;

    if (current.isEmpty) {
      setState(() => _error = 'Please enter your current password.');
      return;
    }
    if (next.length < 6) {
      setState(() => _error = 'New password must be at least 6 characters.');
      return;
    }
    if (next != confirm) {
      setState(() => _error = 'New password and confirm password do not match.');
      return;
    }

    setState(() {
      _saving = true;
      _error = null;
    });

    try {
      final msg = await widget.provider.changePassword(
        currentPassword: current,
        newPassword: next,
        confirmPassword: confirm,
      );
      if (!mounted) return;
      Navigator.of(context).pop(msg);
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _saving = false;
        _error = e.toString().replaceFirst('Exception: ', '');
      });
    }
  }

  Widget _passwordField({
    required TextEditingController controller,
    required String label,
    required bool obscure,
    required VoidCallback onToggle,
  }) {
    return TextField(
      controller: controller,
      obscureText: obscure,
      enabled: !_saving,
      decoration: InputDecoration(
        labelText: label,
        prefixIcon: const Icon(Icons.lock_outline_rounded, size: 20, color: Color(0xFF0A3D91)),
        suffixIcon: IconButton(
          onPressed: onToggle,
          icon: Icon(
            obscure ? Icons.visibility_off_outlined : Icons.visibility_outlined,
            size: 20,
            color: const Color(0xFF64748B),
          ),
        ),
        filled: true,
        fillColor: const Color(0xFFF8FAFC),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: Color(0xFFCBD5E1)),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: Color(0xFFCBD5E1)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: Color(0xFF2E5AAC), width: 1.6),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final bottomInset = MediaQuery.of(context).viewInsets.bottom;
    return Padding(
      padding: EdgeInsets.fromLTRB(20, 14, 20, 20 + bottomInset),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Center(
              child: Container(
                width: 42,
                height: 4,
                decoration: BoxDecoration(
                  color: const Color(0xFFCBD5E1),
                  borderRadius: BorderRadius.circular(99),
                ),
              ),
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                const CircleAvatar(
                  backgroundColor: Color(0xFFEFF6FF),
                  child: Icon(Icons.lock_reset_rounded, color: Color(0xFF0A3D91)),
                ),
                const SizedBox(width: 12),
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Change Password',
                        style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                      ),
                      Text(
                        'Minimum 6 characters required',
                        style: TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                      ),
                    ],
                  ),
                ),
                IconButton(
                  onPressed: _saving ? null : () => Navigator.of(context).pop(),
                  icon: const Icon(Icons.close_rounded, color: Color(0xFF64748B)),
                ),
              ],
            ),
            const SizedBox(height: 16),
            _passwordField(
              controller: _currentCtrl,
              label: 'Current Password',
              obscure: _hideCurrent,
              onToggle: () => setState(() => _hideCurrent = !_hideCurrent),
            ),
            const SizedBox(height: 12),
            _passwordField(
              controller: _newCtrl,
              label: 'New Password',
              obscure: _hideNew,
              onToggle: () => setState(() => _hideNew = !_hideNew),
            ),
            const SizedBox(height: 12),
            _passwordField(
              controller: _confirmCtrl,
              label: 'Confirm New Password',
              obscure: _hideConfirm,
              onToggle: () => setState(() => _hideConfirm = !_hideConfirm),
            ),
            if (_error != null) ...[
              const SizedBox(height: 12),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                decoration: BoxDecoration(
                  color: const Color(0xFFFEF2F2),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: const Color(0xFFFECACA)),
                ),
                child: Row(
                  children: [
                    const Icon(Icons.error_outline_rounded, color: Color(0xFFDC2626), size: 18),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        _error!,
                        style: const TextStyle(color: Color(0xFFDC2626), fontSize: 12.5, fontWeight: FontWeight.w600),
                      ),
                    ),
                  ],
                ),
              ),
            ],
            const SizedBox(height: 18),
            FilledButton(
              onPressed: _saving ? null : _submit,
              style: FilledButton.styleFrom(
                backgroundColor: const Color(0xFF2E5AAC),
                padding: const EdgeInsets.symmetric(vertical: 14),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
              ),
              child: _saving
                  ? const SizedBox(
                      width: 20,
                      height: 20,
                      child: CircularProgressIndicator(strokeWidth: 2.2, color: Colors.white),
                    )
                  : const Text(
                      'Update Password',
                      style: TextStyle(fontSize: 15, fontWeight: FontWeight.w600),
                    ),
            ),
          ],
        ),
      ),
    );
  }
}

class _ComingSoonBody extends StatelessWidget {
  final String title;
  final String message;
  final IconData icon;
  final Color accentColor;
  final Color bgTint;
  final String buttonLabel;
  final VoidCallback onAction;

  const _ComingSoonBody({
    required this.title,
    required this.message,
    required this.icon,
    required this.accentColor,
    required this.bgTint,
    required this.buttonLabel,
    required this.onAction,
  });

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Container(
          width: double.infinity,
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 32),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(20),
            border: Border.all(color: const Color(0xFFE2E8F0)),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 68,
                height: 68,
                decoration: BoxDecoration(
                  color: bgTint,
                  borderRadius: BorderRadius.circular(18),
                ),
                child: Icon(icon, size: 36, color: accentColor),
              ),
              const SizedBox(height: 18),
              const Text(
                'Coming Soon',
                style: TextStyle(fontSize: 20, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
              ),
              const SizedBox(height: 8),
              Text(
                message,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 13, color: Color(0xFF64748B), height: 1.4),
              ),
              const SizedBox(height: 22),
              FilledButton.icon(
                onPressed: onAction,
                style: FilledButton.styleFrom(
                  backgroundColor: const Color(0xFF2E5AAC),
                  padding: const EdgeInsets.symmetric(horizontal: 22, vertical: 12),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
                icon: const Icon(Icons.arrow_back_rounded, size: 18),
                label: Text(buttonLabel, style: const TextStyle(fontWeight: FontWeight.w600)),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _OrderHubView extends StatelessWidget {
  final VoidCallback onBack;

  const _OrderHubView({required this.onBack});

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final ordersCount = provider.summary?.ordersTotal ?? 0;

    return RefreshIndicator(
      onRefresh: provider.refreshAll,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.only(bottom: 24),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Dynamic Sub Header (No subtitle)
            RedyonSubHeader(
              title: 'Order Book',
              icon: Icons.shopping_bag_outlined,
              iconColor: const Color(0xFF1D4ED8),
              iconBgColor: const Color(0xFFEFF6FF),
              onBack: onBack,
            ),

            Padding(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Padding(
                    padding: EdgeInsets.only(bottom: 12),
                    child: Text(
                      'Order Actions',
                      style: TextStyle(
                        color: Color(0xFF1E293B),
                        fontSize: 15.5,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),

                  // 1. Featured Hero Action Card: MAKE ORDER (matching Market Visit style)
                  Material(
                    color: Colors.transparent,
                    borderRadius: BorderRadius.circular(18),
                    child: InkWell(
                      onTap: () => Navigator.of(context).push(
                        MaterialPageRoute(builder: (_) => const MakeOrderScreen()),
                      ),
                      borderRadius: BorderRadius.circular(18),
                      child: Ink(
                        padding: const EdgeInsets.all(18),
                        decoration: BoxDecoration(
                          gradient: const LinearGradient(
                            colors: [Color(0xFF1E3A8A), Color(0xFF2563EB)],
                            begin: Alignment.topLeft,
                            end: Alignment.bottomRight,
                          ),
                          borderRadius: BorderRadius.circular(18),
                          boxShadow: [
                            BoxShadow(
                              color: const Color(0xFF2563EB).withValues(alpha: 0.28),
                              blurRadius: 16,
                              offset: const Offset(0, 6),
                            ),
                          ],
                        ),
                        child: Row(
                          children: [
                            Container(
                              width: 54,
                              height: 54,
                              decoration: BoxDecoration(
                                color: Colors.white.withValues(alpha: 0.16),
                                borderRadius: BorderRadius.circular(15),
                                border: Border.all(color: Colors.white.withValues(alpha: 0.25)),
                              ),
                              child: const Icon(
                                Icons.add_shopping_cart_rounded,
                                color: Colors.white,
                                size: 28,
                              ),
                            ),
                            const SizedBox(width: 14),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Text(
                                    'MAKE ORDER',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 15,
                                      fontWeight: FontWeight.w800,
                                      letterSpacing: 0.4,
                                    ),
                                  ),
                                  const SizedBox(height: 4),
                                  Text(
                                    'Create partner sales order & generate invoice.',
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      color: Colors.white.withValues(alpha: 0.88),
                                      fontSize: 12,
                                      height: 1.3,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(width: 10),
                            Container(
                              width: 36,
                              height: 36,
                              decoration: const BoxDecoration(
                                shape: BoxShape.circle,
                                color: Colors.white,
                              ),
                              child: const Icon(
                                Icons.arrow_forward_rounded,
                                color: Color(0xFF1E3A8A),
                                size: 19,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),

                  const SizedBox(height: 12),

                  // 2. Full-width Accent Card: ORDER SUMMARY (Only Make Order + Order Summary + Target & Goal)
                  Material(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    child: InkWell(
                      onTap: () => Navigator.of(context).push(
                        MaterialPageRoute(builder: (_) => const ViewOrdersScreen()),
                      ),
                      borderRadius: BorderRadius.circular(16),
                      child: Container(
                        padding: const EdgeInsets.all(15),
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: const Color(0xFFA7F3D0), width: 1.2),
                          gradient: const LinearGradient(
                            colors: [Color(0xFFECFDF5), Colors.white],
                            begin: Alignment.centerLeft,
                            end: Alignment.centerRight,
                          ),
                        ),
                        child: Row(
                          children: [
                            Container(
                              width: 46,
                              height: 46,
                              decoration: BoxDecoration(
                                color: const Color(0xFFD1FAE5),
                                borderRadius: BorderRadius.circular(13),
                              ),
                              child: const Icon(
                                Icons.receipt_long_rounded,
                                color: Color(0xFF059669),
                                size: 24,
                              ),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    children: [
                                      const Text(
                                        'ORDER SUMMARY',
                                        style: TextStyle(
                                          fontSize: 13.5,
                                          fontWeight: FontWeight.w800,
                                          color: Color(0xFF1E293B),
                                        ),
                                      ),
                                      if (ordersCount > 0) ...[
                                        const SizedBox(width: 8),
                                        Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                          decoration: BoxDecoration(
                                            color: const Color(0xFF059669),
                                            borderRadius: BorderRadius.circular(999),
                                          ),
                                          child: Text(
                                            '$ordersCount',
                                            style: const TextStyle(
                                              color: Colors.white,
                                              fontSize: 10,
                                              fontWeight: FontWeight.w700,
                                            ),
                                          ),
                                        ),
                                      ],
                                    ],
                                  ),
                                  const SizedBox(height: 3),
                                  const Text(
                                    'See all partner sales orders, status updates, edit & invoices.',
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      fontSize: 11.5,
                                      color: Color(0xFF64748B),
                                      height: 1.3,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(width: 8),
                            const Icon(Icons.chevron_right_rounded, color: Color(0xFF059669), size: 22),
                          ],
                        ),
                      ),
                    ),
                  ),

                  // 3. Real Target & Goal Card (Driven by Admin Sales Target + Live Sales Achieved)
                  Builder(
                    builder: (_) {
                      final achieved = provider.summary?.salesAchieved ??
                          provider.summary?.ordersTotalValue ??
                          0.0;
                      final target = provider.summary?.salesTarget ?? 0.0;
                      final pct = target > 0
                          ? ((achieved / target) * 100).round().clamp(0, 100)
                          : 0;
                      return Padding(
                        padding: const EdgeInsets.only(top: 12),
                        child: _OrderTargetGoalCard(
                          percent: pct,
                          achievedText: _formatRupees(achieved),
                          targetText: target > 0 ? _formatRupees(target) : 'Not Set',
                        ),
                      );
                    },
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  static String _formatRupees(double amount) {
    final rounded = amount.round().toString();
    if (rounded.length <= 3) return '₹$rounded';
    final last3 = rounded.substring(rounded.length - 3);
    var rest = rounded.substring(0, rounded.length - 3);
    final parts = <String>[];
    while (rest.length > 2) {
      parts.insert(0, rest.substring(rest.length - 2));
      rest = rest.substring(0, rest.length - 2);
    }
    if (rest.isNotEmpty) parts.insert(0, rest);
    return '₹${parts.join(',')},$last3';
  }

  void _openFactoryCatalogSheet(BuildContext context, DistributorProvider provider) {
    final catalog = provider.clothingItems;
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => DraggableScrollableSheet(
        initialChildSize: 0.72,
        maxChildSize: 0.92,
        minChildSize: 0.45,
        expand: false,
        builder: (_, ctrl) => Column(
          children: [
            const SizedBox(height: 10),
            Container(
              width: 40,
              height: 4,
              decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(2)),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 14, 20, 10),
              child: Row(
                children: [
                  const Expanded(
                    child: Text(
                      'REDYON Factory Catalog',
                      style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: const Color(0xFFFFF7ED),
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      '${catalog.length} Products',
                      style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Color(0xFFEA580C)),
                    ),
                  ),
                ],
              ),
            ),
            const Divider(height: 1, color: Color(0xFFE2E8F0)),
            Expanded(
              child: catalog.isEmpty
                  ? const Center(
                      child: Text('No factory products uploaded yet.', style: TextStyle(color: Color(0xFF64748B))),
                    )
                  : ListView.separated(
                      controller: ctrl,
                      padding: const EdgeInsets.all(16),
                      itemCount: catalog.length,
                      separatorBuilder: (_, index) => const SizedBox(height: 8),
                      itemBuilder: (_, i) {
                        final item = catalog[i];
                        return Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF8FAFC),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: const Color(0xFFE2E8F0)),
                          ),
                          child: Row(
                            children: [
                              ClipRRect(
                                borderRadius: BorderRadius.circular(8),
                                child: (item.imageUrl ?? '').isNotEmpty
                                    ? Image.network(
                                        item.imageUrl!,
                                        width: 48,
                                        height: 48,
                                        fit: BoxFit.cover,
                                        errorBuilder: (context, error, stackTrace) => Container(
                                          width: 48,
                                          height: 48,
                                          color: const Color(0xFFE2E8F0),
                                          child: const Icon(Icons.checkroom_rounded, color: Color(0xFF64748B)),
                                        ),
                                      )
                                    : Container(
                                        width: 48,
                                        height: 48,
                                        color: const Color(0xFFE2E8F0),
                                        child: const Icon(Icons.checkroom_rounded, color: Color(0xFF64748B)),
                                      ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(item.name, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: Color(0xFF0F172A))),
                                    Text(
                                      '${item.sku} • ${item.category} • Min ${item.minQty}',
                                      style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                                    ),
                                  ],
                                ),
                              ),
                              Column(
                                crossAxisAlignment: CrossAxisAlignment.end,
                                children: [
                                  Text(
                                    '₹${item.wholesalePrice.toStringAsFixed(0)}',
                                    style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5, color: Color(0xFF1D4ED8)),
                                  ),
                                  Container(
                                    margin: const EdgeInsets.only(top: 3),
                                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                    decoration: BoxDecoration(
                                      color: item.isForwardItem ? const Color(0xFFFFFBEB) : const Color(0xFFECFDF5),
                                      borderRadius: BorderRadius.circular(999),
                                    ),
                                    child: Text(
                                      item.isForwardItem ? 'FORWARD' : 'STOCK',
                                      style: TextStyle(
                                        fontSize: 9.5,
                                        fontWeight: FontWeight.w800,
                                        color: item.isForwardItem ? const Color(0xFFD97706) : const Color(0xFF16A34A),
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        );
                      },
                    ),
            ),
          ],
        ),
      ),
    );
  }

  void _openPurchaseListSheet(BuildContext context, DistributorProvider provider) {
    final purchases = provider.stockMovements
        .where((m) => m.toType == 'distributor')
        .toList();

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => DraggableScrollableSheet(
        initialChildSize: 0.72,
        maxChildSize: 0.92,
        minChildSize: 0.45,
        expand: false,
        builder: (_, ctrl) => Column(
          children: [
            const SizedBox(height: 10),
            Container(
              width: 40,
              height: 4,
              decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(2)),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 14, 20, 10),
              child: Row(
                children: [
                  const Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Purchase List (From Admin)',
                          style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                        ),
                        Text(
                          'Stock purchased / received from REDYON Factory',
                          style: TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF0F9FF),
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      '${purchases.length} Entries',
                      style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Color(0xFF0284C7)),
                    ),
                  ),
                ],
              ),
            ),
            const Divider(height: 1, color: Color(0xFFE2E8F0)),
            Expanded(
              child: purchases.isEmpty
                  ? const Center(
                      child: Padding(
                        padding: EdgeInsets.all(24),
                        child: Text(
                          'No purchases from Admin recorded yet.',
                          textAlign: TextAlign.center,
                          style: TextStyle(color: Color(0xFF64748B), fontSize: 13),
                        ),
                      ),
                    )
                  : ListView.separated(
                      controller: ctrl,
                      padding: const EdgeInsets.all(16),
                      itemCount: purchases.length,
                      separatorBuilder: (_, index) => const SizedBox(height: 8),
                      itemBuilder: (_, i) {
                        final p = purchases[i];
                        final dt = p.createdAt;
                        final dateStr = dt == null
                            ? ''
                            : '${dt.day.toString().padLeft(2, '0')}/${dt.month.toString().padLeft(2, '0')}/${dt.year}';
                        return InkWell(
                          onTap: () => _openPurchaseDetailSheet(context, p),
                          borderRadius: BorderRadius.circular(12),
                          child: Container(
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: const Color(0xFFF8FAFC),
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(color: const Color(0xFFE2E8F0)),
                            ),
                            child: Row(
                              children: [
                                ClipRRect(
                                  borderRadius: BorderRadius.circular(9),
                                  child: (p.itemImageUrl ?? '').isNotEmpty
                                      ? Image.network(
                                          p.itemImageUrl!,
                                          width: 48,
                                          height: 48,
                                          fit: BoxFit.cover,
                                          errorBuilder: (context, error, stackTrace) => Container(
                                            width: 48,
                                            height: 48,
                                            color: const Color(0xFFE2E8F0),
                                            child: const Icon(Icons.inventory_2_outlined, color: Color(0xFF0284C7), size: 22),
                                          ),
                                        )
                                      : Container(
                                          width: 48,
                                          height: 48,
                                          color: const Color(0xFFF0F9FF),
                                          child: const Icon(Icons.inventory_2_outlined, color: Color(0xFF0284C7), size: 22),
                                        ),
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        'Bill: ${p.billNumber}',
                                        style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF0284C7)),
                                      ),
                                      Text(
                                        p.itemName,
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: Color(0xFF0F172A)),
                                      ),
                                      Text(
                                        '${p.quantity} pcs${p.unitPrice > 0 ? ' • ₹${p.totalAmount.toStringAsFixed(0)}' : ''}${dateStr.isNotEmpty ? ' • $dateStr' : ''}',
                                        style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                                      ),
                                    ],
                                  ),
                                ),
                                const SizedBox(width: 8),
                                Container(
                                  width: 34,
                                  height: 34,
                                  decoration: BoxDecoration(
                                    color: Colors.white,
                                    borderRadius: BorderRadius.circular(8),
                                    border: Border.all(color: const Color(0xFFCBD5E1)),
                                  ),
                                  child: const Icon(Icons.visibility_outlined, size: 17, color: Color(0xFF0F172A)),
                                ),
                              ],
                            ),
                          ),
                        );
                      },
                    ),
            ),
          ],
        ),
      ),
    );
  }

  void _openPurchaseDetailSheet(BuildContext context, StockMovementModel p) {
    final dt = p.createdAt;
    final dateTimeStr = dt == null
        ? 'N/A'
        : '${dt.day.toString().padLeft(2, '0')}/${dt.month.toString().padLeft(2, '0')}/${dt.year}, ${dt.hour % 12 == 0 ? 12 : dt.hour % 12}:${dt.minute.toString().padLeft(2, '0')} ${dt.hour >= 12 ? 'PM' : 'AM'}';

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (ctx) => SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(2)),
                ),
              ),
              const SizedBox(height: 14),
              Row(
                children: [
                  const Icon(Icons.receipt_long_rounded, color: Color(0xFF0284C7), size: 22),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'Purchase Bill • ${p.billNumber}',
                      style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                      color: const Color(0xFFECFDF5),
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: const Text('RECEIVED', style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: Color(0xFF16A34A))),
                  ),
                ],
              ),
              const Divider(height: 22, color: Color(0xFFE2E8F0)),
              Row(
                children: [
                  ClipRRect(
                    borderRadius: BorderRadius.circular(12),
                    child: (p.itemImageUrl ?? '').isNotEmpty
                        ? Image.network(
                            p.itemImageUrl!,
                            width: 78,
                            height: 78,
                            fit: BoxFit.cover,
                            errorBuilder: (context, error, stackTrace) => Container(
                              width: 78,
                              height: 78,
                              color: const Color(0xFFF1F5F9),
                              child: const Icon(Icons.checkroom_rounded, color: Color(0xFF94A3B8), size: 32),
                            ),
                          )
                        : Container(
                            width: 78,
                            height: 78,
                            color: const Color(0xFFF1F5F9),
                            child: const Icon(Icons.checkroom_rounded, color: Color(0xFF94A3B8), size: 32),
                          ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(p.itemName, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                        if (p.itemSku.isNotEmpty)
                          Text('SKU: ${p.itemSku}', style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                        if (p.itemCategory.isNotEmpty || p.itemSize.isNotEmpty)
                          Text(
                            [p.itemCategory, if (p.itemSize.isNotEmpty) 'Size: ${p.itemSize}'].where((e) => e.isNotEmpty).join(' • '),
                            style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                          ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: const Color(0xFFF8FAFC),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                ),
                child: Column(
                  children: [
                    _PurchaseBillRow(label: 'Bill / Ref Number', value: p.billNumber),
                    const SizedBox(height: 6),
                    _PurchaseBillRow(label: 'Purchase Date', value: dateTimeStr),
                    const SizedBox(height: 6),
                    _PurchaseBillRow(label: 'Quantity Purchased', value: '${p.quantity} pcs'),
                    if (p.unitPrice > 0) ...[
                      const SizedBox(height: 6),
                      _PurchaseBillRow(label: 'Rate per Piece', value: '₹${p.unitPrice.toStringAsFixed(0)}'),
                      const Divider(height: 16, color: Color(0xFFE2E8F0)),
                      _PurchaseBillRow(
                        label: 'Total Bill Amount',
                        value: '₹${p.totalAmount.toStringAsFixed(0)}',
                        isBold: true,
                        valueColor: const Color(0xFF1D4ED8),
                      ),
                    ],
                    if ((p.performerName ?? '').isNotEmpty) ...[
                      const SizedBox(height: 6),
                      _PurchaseBillRow(label: 'Issued By', value: p.performerName!),
                    ],
                  ],
                ),
              ),
              if ((p.notes ?? '').trim().isNotEmpty) ...[
                const SizedBox(height: 10),
                Text('Note: ${p.notes}', style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
              ],
              const SizedBox(height: 16),
              SizedBox(
                width: double.infinity,
                child: FilledButton.icon(
                  onPressed: () => Navigator.of(ctx).pop(),
                  icon: const Icon(Icons.check_circle_outline_rounded, size: 18),
                  label: const Text('Close Bill', style: TextStyle(fontWeight: FontWeight.w700)),
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFF0284C7),
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _openSmartExchangeSheet(BuildContext context) {
    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 18, 20, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(2)),
              ),
              const SizedBox(height: 16),
              Container(
                width: 54,
                height: 54,
                decoration: const BoxDecoration(color: Color(0xFFFEF2F2), shape: BoxShape.circle),
                child: const Icon(Icons.sync_rounded, color: Color(0xFFDC2626), size: 28),
              ),
              const SizedBox(height: 12),
              const Text(
                'Smart Exchange (D2D)',
                style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
              ),
              const SizedBox(height: 6),
              const Text(
                'List your excess stock and exchange directly with nearby REDYON distributors.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 13, color: Color(0xFF64748B), height: 1.4),
              ),
              const SizedBox(height: 18),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: () => Navigator.of(ctx).pop(),
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFFDC2626),
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                  child: const Text('Got it', style: TextStyle(fontWeight: FontWeight.w700)),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _openStockSummarySheet(BuildContext context, DistributorProvider provider) {
    final stocks = List<DistributorStockModel>.from(provider.distributorStocks)
      ..sort((a, b) {
        if ((a.quantity > 0) != (b.quantity > 0)) {
          return a.quantity > 0 ? -1 : 1;
        }
        return b.quantity.compareTo(a.quantity);
      });
    final inStockCount = stocks.where((s) => s.quantity > 0).length;
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => DraggableScrollableSheet(
        initialChildSize: 0.7,
        maxChildSize: 0.9,
        minChildSize: 0.4,
        expand: false,
        builder: (_, ctrl) => Column(
          children: [
            const SizedBox(height: 10),
            Container(
              width: 40,
              height: 4,
              decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(2)),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 14, 20, 10),
              child: Row(
                children: [
                  const Text(
                    'Stock Summary',
                    style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                  ),
                  const Spacer(),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: const Color(0xFFECFDF5),
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      '$inStockCount In Stock • ${stocks.length} Total',
                      style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Color(0xFF059669)),
                    ),
                  ),
                ],
              ),
            ),
            const Divider(height: 1, color: Color(0xFFE2E8F0)),
            Expanded(
              child: stocks.isEmpty
                  ? const Center(
                      child: Text('No stock available yet.', style: TextStyle(color: Color(0xFF64748B))),
                    )
                  : ListView.separated(
                      controller: ctrl,
                      padding: const EdgeInsets.all(16),
                      itemCount: stocks.length,
                      separatorBuilder: (_, index) => const SizedBox(height: 8),
                      itemBuilder: (_, i) {
                        final stock = stocks[i];
                        final item = stock.item;
                        final isOutOfStock = stock.quantity <= 0;
                        return Opacity(
                          opacity: isOutOfStock ? 0.55 : 1.0,
                          child: InkWell(
                            onTap: () => _openStockProductDetailSheet(context, stock),
                            borderRadius: BorderRadius.circular(12),
                            child: Container(
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                color: isOutOfStock ? const Color(0xFFF1F5F9) : const Color(0xFFF8FAFC),
                                borderRadius: BorderRadius.circular(12),
                                border: Border.all(color: const Color(0xFFE2E8F0)),
                              ),
                              child: Row(
                                children: [
                                  ClipRRect(
                                    borderRadius: BorderRadius.circular(8),
                                    child: (item.imageUrl ?? '').isNotEmpty
                                        ? Image.network(
                                            item.imageUrl!,
                                            width: 44,
                                            height: 44,
                                            fit: BoxFit.cover,
                                            errorBuilder: (context, error, stackTrace) => Container(
                                              width: 44,
                                              height: 44,
                                              color: const Color(0xFFE2E8F0),
                                              child: const Icon(Icons.checkroom_rounded, color: Color(0xFF64748B), size: 20),
                                            ),
                                          )
                                        : Container(
                                            width: 44,
                                            height: 44,
                                            color: const Color(0xFFE2E8F0),
                                            child: const Icon(Icons.checkroom_rounded, color: Color(0xFF64748B), size: 20),
                                          ),
                                  ),
                                  const SizedBox(width: 10),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(item.name, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: Color(0xFF0F172A))),
                                        Text(
                                          '${item.sku} • ${item.category}',
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                                        ),
                                      ],
                                    ),
                                  ),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                                    decoration: BoxDecoration(
                                      color: isOutOfStock ? const Color(0xFFFEF2F2) : const Color(0xFFECFDF5),
                                      borderRadius: BorderRadius.circular(999),
                                    ),
                                    child: Text(
                                      isOutOfStock ? 'OUT' : '${stock.quantity} pcs',
                                      style: TextStyle(
                                        fontSize: 11,
                                        fontWeight: FontWeight.w800,
                                        color: isOutOfStock ? const Color(0xFFDC2626) : const Color(0xFF16A34A),
                                      ),
                                    ),
                                  ),
                                  const SizedBox(width: 8),
                                  Container(
                                    width: 32,
                                    height: 32,
                                    decoration: BoxDecoration(
                                      color: Colors.white,
                                      borderRadius: BorderRadius.circular(8),
                                      border: Border.all(color: const Color(0xFFCBD5E1)),
                                    ),
                                    child: const Icon(Icons.visibility_outlined, size: 16, color: Color(0xFF0F172A)),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        );
                      },
                    ),
            ),
          ],
        ),
      ),
    );
  }

  void _openStockProductDetailSheet(BuildContext context, DistributorStockModel stock) {
    final item = stock.item;
    final isOutOfStock = stock.quantity <= 0;
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (ctx) => SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(2)),
                ),
              ),
              const SizedBox(height: 14),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  ClipRRect(
                    borderRadius: BorderRadius.circular(12),
                    child: (item.imageUrl ?? '').isNotEmpty
                        ? Image.network(
                            item.imageUrl!,
                            width: 82,
                            height: 82,
                            fit: BoxFit.cover,
                            errorBuilder: (context, error, stackTrace) => Container(
                              width: 82,
                              height: 82,
                              color: const Color(0xFFF1F5F9),
                              child: const Icon(Icons.checkroom_rounded, color: Color(0xFF94A3B8), size: 34),
                            ),
                          )
                        : Container(
                            width: 82,
                            height: 82,
                            color: const Color(0xFFF1F5F9),
                            child: const Icon(Icons.checkroom_rounded, color: Color(0xFF94A3B8), size: 34),
                          ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(item.name, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
                        const SizedBox(height: 2),
                        Text('SKU: ${item.sku}', style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                        const SizedBox(height: 6),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                          decoration: BoxDecoration(
                            color: isOutOfStock ? const Color(0xFFFEF2F2) : const Color(0xFFECFDF5),
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            isOutOfStock ? 'OUT OF STOCK (0 pcs)' : 'Available: ${stock.quantity} pcs',
                            style: TextStyle(
                              fontSize: 11.5,
                              fontWeight: FontWeight.w800,
                              color: isOutOfStock ? const Color(0xFFDC2626) : const Color(0xFF16A34A),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: const Color(0xFFF8FAFC),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                ),
                child: Column(
                  children: [
                    _PurchaseBillRow(label: 'Category', value: item.category),
                    if ((item.style ?? '').isNotEmpty) ...[
                      const SizedBox(height: 6),
                      _PurchaseBillRow(label: 'Style', value: item.style!),
                    ],
                    if ((item.fabric ?? '').isNotEmpty) ...[
                      const SizedBox(height: 6),
                      _PurchaseBillRow(label: 'Fabric', value: item.fabric!),
                    ],
                    if ((item.fit ?? '').isNotEmpty) ...[
                      const SizedBox(height: 6),
                      _PurchaseBillRow(label: 'Fit', value: item.fit!),
                    ],
                    const SizedBox(height: 6),
                    _PurchaseBillRow(label: 'Size / Ratio', value: item.size),
                    if (item.colors.isNotEmpty) ...[
                      const SizedBox(height: 6),
                      _PurchaseBillRow(label: 'Colors', value: item.colors.join(', ')),
                    ],
                    const Divider(height: 16, color: Color(0xFFE2E8F0)),
                    _PurchaseBillRow(label: 'Wholesale Price', value: '₹${item.wholesalePrice.toStringAsFixed(0)}', isBold: true, valueColor: const Color(0xFF1D4ED8)),
                    const SizedBox(height: 6),
                    _PurchaseBillRow(label: 'MRP', value: '₹${item.mrp.toStringAsFixed(0)}'),
                    const SizedBox(height: 6),
                    _PurchaseBillRow(label: 'Minimum Order Qty', value: '${item.minQty} pcs'),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: () => Navigator.of(ctx).pop(),
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFF059669),
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                  child: const Text('Close', style: TextStyle(fontWeight: FontWeight.w700)),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _RedyonOrderHubBody extends StatelessWidget {
  final VoidCallback onBack;

  const _RedyonOrderHubBody({required this.onBack});

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();

    return RefreshIndicator(
      onRefresh: provider.refreshAll,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.only(bottom: 24),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Dynamic Sub Header (No main header, no subtitle)
            RedyonSubHeader(
              title: 'Redyon Order',
              icon: Icons.inventory_2_outlined,
              iconColor: const Color(0xFFEA580C),
              iconBgColor: const Color(0xFFFFF7ED),
              onBack: onBack,
            ),

            Padding(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Padding(
                    padding: EdgeInsets.only(bottom: 12),
                    child: Text(
                      'Redyon Order Actions',
                      style: TextStyle(
                        color: Color(0xFF1E293B),
                        fontSize: 15.5,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),

                  // 1. Featured Hero Card: MAKE PURCHASE
                  Material(
                    color: Colors.transparent,
                    borderRadius: BorderRadius.circular(18),
                    child: InkWell(
                      onTap: () => Navigator.of(context).push(
                        MaterialPageRoute(builder: (_) => const MakePurchaseScreen()),
                      ),
                      borderRadius: BorderRadius.circular(18),
                      child: Ink(
                        padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 18),
                        decoration: BoxDecoration(
                          gradient: const LinearGradient(
                            colors: [Color(0xFF1E3A8A), Color(0xFF2563EB)],
                            begin: Alignment.topLeft,
                            end: Alignment.bottomRight,
                          ),
                          borderRadius: BorderRadius.circular(18),
                          boxShadow: [
                            BoxShadow(
                              color: const Color(0xFF2563EB).withValues(alpha: 0.26),
                              blurRadius: 16,
                              offset: const Offset(0, 6),
                            ),
                          ],
                        ),
                        child: Row(
                          children: [
                            Container(
                              width: 50,
                              height: 50,
                              decoration: BoxDecoration(
                                color: Colors.white.withValues(alpha: 0.16),
                                borderRadius: BorderRadius.circular(14),
                                border: Border.all(color: Colors.white.withValues(alpha: 0.24)),
                              ),
                              child: const Icon(
                                Icons.add_shopping_cart_rounded,
                                color: Colors.white,
                                size: 26,
                              ),
                            ),
                            const SizedBox(width: 14),
                            const Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    'MAKE PURCHASE',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 15,
                                      fontWeight: FontWeight.w700,
                                      letterSpacing: 0.4,
                                    ),
                                  ),
                                  SizedBox(height: 3),
                                  Text(
                                    'Factory Catalog',
                                    style: TextStyle(
                                      color: Color(0xFFDBEAFE),
                                      fontSize: 11.5,
                                      fontWeight: FontWeight.w500,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(width: 10),
                            Container(
                              width: 34,
                              height: 34,
                              decoration: const BoxDecoration(
                                shape: BoxShape.circle,
                                color: Colors.white,
                              ),
                              child: const Icon(
                                Icons.arrow_forward_rounded,
                                color: Color(0xFF1E3A8A),
                                size: 18,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),

                  const SizedBox(height: 12),

                  // 2. Two Balanced Side-by-Side Cards: Purchase Summary & Stock Summary
                  Row(
                    children: [
                      Expanded(
                        child: _CompactRedyonTile(
                          title: 'Purchase Summary',
                          tag: 'View Purchases',
                          icon: Icons.receipt_long_rounded,
                          accentColor: const Color(0xFF0284C7),
                          accentBg: const Color(0xFFF0F9FF),
                          onTap: () => Navigator.of(context).push(
                            MaterialPageRoute(builder: (_) => const PurchaseListScreen()),
                          ),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: _CompactRedyonTile(
                          title: 'Stock Summary',
                          tag: 'View Stock',
                          icon: Icons.inventory_2_rounded,
                          accentColor: const Color(0xFF059669),
                          accentBg: const Color(0xFFECFDF5),
                          onTap: () => Navigator.of(context).push(
                            MaterialPageRoute(builder: (_) => const StockSummaryScreen()),
                          ),
                        ),
                      ),
                    ],
                  ),

                  const SizedBox(height: 12),

                  // 3. Full-width Accent Card: Smart Exchange
                  Material(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    child: InkWell(
                      onTap: () => Navigator.of(context).push(
                        MaterialPageRoute(builder: (_) => const ExchangeHubScreen()),
                      ),
                      borderRadius: BorderRadius.circular(16),
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 15, vertical: 14),
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: const Color(0xFFDDD6FE), width: 1.2),
                          gradient: const LinearGradient(
                            colors: [Color(0xFFF5F3FF), Colors.white],
                            begin: Alignment.centerLeft,
                            end: Alignment.centerRight,
                          ),
                        ),
                        child: Row(
                          children: [
                            Container(
                              width: 44,
                              height: 44,
                              decoration: BoxDecoration(
                                color: const Color(0xFFEDE9FE),
                                borderRadius: BorderRadius.circular(12),
                              ),
                              child: const Icon(
                                Icons.sync_rounded,
                                color: Color(0xFF7B1FA2),
                                size: 22,
                              ),
                            ),
                            const SizedBox(width: 12),
                            const Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    'Smart Exchange',
                                    style: TextStyle(
                                      fontSize: 14,
                                      fontWeight: FontWeight.w700,
                                      color: Color(0xFF1E293B),
                                    ),
                                  ),
                                  SizedBox(height: 2),
                                  Text(
                                    'D2D Stock Exchange',
                                    style: TextStyle(
                                      fontSize: 11.5,
                                      color: Color(0xFF7B1FA2),
                                      fontWeight: FontWeight.w500,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(width: 8),
                            const Icon(Icons.chevron_right_rounded, color: Color(0xFF7B1FA2), size: 22),
                          ],
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _FeedbackHubBody extends StatelessWidget {
  final VoidCallback onBack;

  const _FeedbackHubBody({required this.onBack});

  void _openComingSoonSheet(BuildContext context, String title, String subtitle) {
    showModalBottomSheet<void>(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 18, 20, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(2)),
              ),
              const SizedBox(height: 16),
              Container(
                width: 52,
                height: 52,
                decoration: BoxDecoration(
                  color: const Color(0xFFEFF6FF),
                  borderRadius: BorderRadius.circular(14),
                ),
                child: const Icon(Icons.rate_review_outlined, color: Color(0xFF1D4ED8), size: 26),
              ),
              const SizedBox(height: 12),
              Text(title, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Color(0xFF0F172A))),
              const SizedBox(height: 6),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                decoration: BoxDecoration(
                  color: const Color(0xFFFFFBEB),
                  borderRadius: BorderRadius.circular(999),
                  border: Border.all(color: const Color(0xFFFDE68A)),
                ),
                child: const Text('COMING SOON', style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: Color(0xFFD97706))),
              ),
              const SizedBox(height: 8),
              Text(
                subtitle,
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 12.5, color: Color(0xFF64748B), height: 1.4),
              ),
              const SizedBox(height: 18),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: () => Navigator.of(ctx).pop(),
                  style: FilledButton.styleFrom(backgroundColor: const Color(0xFF1D4ED8)),
                  child: const Text('OK', style: TextStyle(fontWeight: FontWeight.w700)),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final items = <({
      String title,
      String tag,
      IconData icon,
      Color accent,
      Color bg,
      String desc,
    })>[
      (
        title: 'My Report',
        tag: 'Daily Reporting',
        icon: Icons.assignment_turned_in_outlined,
        accent: const Color(0xFFDC2626),
        bg: const Color(0xFFFEF2F2),
        desc: 'Daily reporting, customer feedback and queries will be available soon.',
      ),
      (
        title: 'Item Wise Review',
        tag: 'Item Review',
        icon: Icons.inventory_2_outlined,
        accent: const Color(0xFF1D4ED8),
        bg: const Color(0xFFEFF6FF),
        desc: 'Item-wise rating and product quality feedback will be available soon.',
      ),
      (
        title: 'Your Valuable Suggestion',
        tag: 'Suggestion',
        icon: Icons.lightbulb_outline_rounded,
        accent: const Color(0xFFD97706),
        bg: const Color(0xFFFFFBEB),
        desc: 'Suggestion submission with details and photo uploads will be available soon.',
      ),
      (
        title: 'Customize Order',
        tag: 'Custom Request',
        icon: Icons.edit_note_rounded,
        accent: const Color(0xFF059669),
        bg: const Color(0xFFECFDF5),
        desc: 'Custom order request form with photo uploads will be available soon.',
      ),
    ];

    return SingleChildScrollView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(bottom: 24),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          RedyonSubHeader(
            title: 'Feedback & Review',
            icon: Icons.rate_review_outlined,
            iconColor: const Color(0xFF1D4ED8),
            iconBgColor: const Color(0xFFEFF6FF),
            onBack: onBack,
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
            child: Column(
              children: [
                for (final c in items) ...[
                  Material(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    child: InkWell(
                      borderRadius: BorderRadius.circular(16),
                      onTap: () => _openComingSoonSheet(context, c.title, c.desc),
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 15),
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: const Color(0xFFE2E8F0), width: 1.1),
                          boxShadow: [
                            BoxShadow(
                              color: const Color(0xFF0F172A).withValues(alpha: 0.03),
                              blurRadius: 10,
                              offset: const Offset(0, 3),
                            ),
                          ],
                        ),
                        child: Row(
                          children: [
                            Container(
                              width: 48,
                              height: 48,
                              decoration: BoxDecoration(
                                color: c.bg,
                                borderRadius: BorderRadius.circular(13),
                                border: Border.all(color: c.accent.withValues(alpha: 0.18)),
                              ),
                              child: Icon(c.icon, color: c.accent, size: 23),
                            ),
                            const SizedBox(width: 14),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    c.title,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(
                                      fontSize: 15,
                                      fontWeight: FontWeight.w700,
                                      color: Color(0xFF0F172A),
                                    ),
                                  ),
                                  const SizedBox(height: 5),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                    decoration: BoxDecoration(
                                      color: c.bg,
                                      borderRadius: BorderRadius.circular(6),
                                    ),
                                    child: Text(
                                      c.tag,
                                      style: TextStyle(
                                        fontSize: 11,
                                        fontWeight: FontWeight.w700,
                                        color: c.accent,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            Container(
                              width: 32,
                              height: 32,
                              decoration: BoxDecoration(
                                color: const Color(0xFFF8FAFC),
                                borderRadius: BorderRadius.circular(9),
                                border: Border.all(color: const Color(0xFFE2E8F0)),
                              ),
                              child: const Icon(
                                Icons.arrow_forward_ios_rounded,
                                size: 14,
                                color: Color(0xFF64748B),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _MyReportScreen extends StatefulWidget {
  const _MyReportScreen();

  @override
  State<_MyReportScreen> createState() => _MyReportScreenState();
}

class _MyReportScreenState extends State<_MyReportScreen> {
  String _reportType = 'daily'; // 'daily', 'weekly', 'monthly'
  final _formKey = GlobalKey<FormState>();
  final _field1Ctrl = TextEditingController();
  final _field2Ctrl = TextEditingController();
  final _field3Ctrl = TextEditingController();
  final _notesCtrl = TextEditingController();

  @override
  void dispose() {
    _field1Ctrl.dispose();
    _field2Ctrl.dispose();
    _field3Ctrl.dispose();
    _notesCtrl.dispose();
    super.dispose();
  }

  void _switchType(String type) {
    if (_reportType == type) return;
    setState(() {
      _reportType = type;
      _field1Ctrl.clear();
      _field2Ctrl.clear();
      _field3Ctrl.clear();
      _notesCtrl.clear();
    });
  }

  void _submitReport() {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    final label = _reportType == 'daily'
        ? 'Daily Report'
        : _reportType == 'weekly'
            ? 'Weekly Report'
            : 'Monthly Report';
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text('$label submitted successfully!'),
        backgroundColor: const Color(0xFF16A34A),
      ),
    );
    Navigator.of(context).pop();
  }

  @override
  Widget build(BuildContext context) {
    final isDaily = _reportType == 'daily';
    final isWeekly = _reportType == 'weekly';

    final field1Label = isDaily
        ? 'Today\'s Market Visits Count'
        : isWeekly
            ? 'Weekly New Partners Added'
            : 'Monthly Total Sales Achieved (₹)';
    final field2Label = isDaily
        ? 'Orders / Sales Closed Today (₹)'
        : isWeekly
            ? 'Weekly Target vs Achieved Summary'
            : 'Monthly Collection & Outstanding Summary';
    final field3Label = isDaily
        ? 'Customer Queries / Feedback'
        : isWeekly
            ? 'Competitor & Stock Movement Notes'
            : 'Top Performing Partners & Areas';
    final notesLabel = isDaily
        ? 'Additional Daily Remarks'
        : isWeekly
            ? 'Next Week Action Plan'
            : 'Territory Challenges & Support Needed';

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: Colors.white,
        elevation: 0,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Color(0xFF0F172A), size: 18),
          onPressed: () => Navigator.of(context).pop(),
        ),
        title: const Text(
          'My Report (Reporting)',
          style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
        ),
      ),
      body: Column(
        children: [
          Container(
            width: double.infinity,
            color: Colors.white,
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 14),
            child: Container(
              height: 44,
              padding: const EdgeInsets.all(3),
              decoration: BoxDecoration(
                color: const Color(0xFFF1F5F9),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: const Color(0xFFCBD5E1)),
              ),
              child: Row(
                children: [
                  for (final tab in const [
                    ('daily', 'Daily'),
                    ('weekly', 'Weekly'),
                    ('monthly', 'Monthly'),
                  ])
                    Expanded(
                      child: InkWell(
                        borderRadius: BorderRadius.circular(7),
                        onTap: () => _switchType(tab.$1),
                        child: Container(
                          decoration: BoxDecoration(
                            color: _reportType == tab.$1 ? const Color(0xFF1D4ED8) : Colors.transparent,
                            borderRadius: BorderRadius.circular(7),
                          ),
                          alignment: Alignment.center,
                          child: Text(
                            tab.$2,
                            style: TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.w700,
                              color: _reportType == tab.$1 ? Colors.white : const Color(0xFF0F172A),
                            ),
                          ),
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ),
          Expanded(
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(16),
              child: Form(
                key: _formKey,
                child: Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text(
                        isDaily
                            ? 'Daily Reporting Form'
                            : isWeekly
                                ? 'Weekly Reporting Form'
                                : 'Monthly Reporting Form',
                        style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                      ),
                      const SizedBox(height: 14),
                      TextFormField(
                        controller: _field1Ctrl,
                        decoration: InputDecoration(
                          labelText: field1Label,
                          border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                        validator: (v) => (v == null || v.trim().isEmpty) ? 'Required' : null,
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: _field2Ctrl,
                        decoration: InputDecoration(
                          labelText: field2Label,
                          border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                        validator: (v) => (v == null || v.trim().isEmpty) ? 'Required' : null,
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: _field3Ctrl,
                        maxLines: 2,
                        decoration: InputDecoration(
                          labelText: field3Label,
                          border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                      ),
                      const SizedBox(height: 12),
                      TextFormField(
                        controller: _notesCtrl,
                        maxLines: 3,
                        decoration: InputDecoration(
                          labelText: notesLabel,
                          border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                      ),
                      const SizedBox(height: 18),
                      SizedBox(
                        height: 48,
                        child: FilledButton(
                          onPressed: _submitReport,
                          style: FilledButton.styleFrom(
                            backgroundColor: const Color(0xFF1D4ED8),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                          child: Text(
                            'SUBMIT ${_reportType.toUpperCase()} REPORT',
                            style: const TextStyle(fontWeight: FontWeight.w800),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _CompactRedyonTile extends StatelessWidget {
  final String title;
  final String tag;
  final IconData icon;
  final Color accentColor;
  final Color accentBg;
  final VoidCallback onTap;

  const _CompactRedyonTile({
    required this.title,
    required this.tag,
    required this.icon,
    required this.accentColor,
    required this.accentBg,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      borderRadius: BorderRadius.circular(16),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: const Color(0xFFE2E8F0)),
            boxShadow: [
              BoxShadow(
                color: const Color(0xFF0F172A).withOpacity(0.03),
                blurRadius: 10,
                offset: const Offset(0, 4),
              ),
            ],
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: accentBg,
                  borderRadius: BorderRadius.circular(11),
                ),
                child: Icon(icon, color: accentColor, size: 20),
              ),
              const SizedBox(height: 14),
              Text(
                title,
                style: const TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF0F172A),
                  height: 1.2,
                ),
              ),
              const SizedBox(height: 6),
              Row(
                children: [
                  Expanded(
                    child: Text(
                      tag,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: accentColor,
                      ),
                    ),
                  ),
                  Icon(
                    Icons.arrow_forward_rounded,
                    size: 15,
                    color: accentColor,
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _OrderActionBox extends StatelessWidget {
  final String title;
  final String description;
  final String? badgeText;
  final IconData icon;
  final Color accentColor;
  final Color accentBg;
  final String footerTag;
  final VoidCallback onTap;

  const _OrderActionBox({
    required this.title,
    required this.description,
    this.badgeText,
    required this.icon,
    required this.accentColor,
    required this.accentBg,
    required this.footerTag,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      borderRadius: BorderRadius.circular(16),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: const Color(0xFFE2E8F0)),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.025),
                blurRadius: 10,
                offset: const Offset(0, 3),
              ),
            ],
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Container(
                    width: 42,
                    height: 42,
                    decoration: BoxDecoration(
                      color: accentBg,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Icon(icon, color: accentColor, size: 22),
                  ),
                  if (badgeText != null)
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(
                        color: accentBg,
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Text(
                        badgeText!,
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: accentColor,
                        ),
                      ),
                    ),
                ],
              ),
              const SizedBox(height: 12),
              Text(
                title,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  fontSize: 13.5,
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF1E293B),
                ),
              ),
              const SizedBox(height: 4),
              Expanded(
                child: Text(
                  description,
                  maxLines: 3,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 11.5,
                    color: Color(0xFF64748B),
                    height: 1.3,
                  ),
                ),
              ),
              const SizedBox(height: 6),
              Row(
                children: [
                  Text(
                    footerTag,
                    style: TextStyle(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w700,
                      color: accentColor,
                    ),
                  ),
                  const SizedBox(width: 4),
                  Icon(Icons.arrow_forward_rounded, size: 14, color: accentColor),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _OrderFeatureCard extends StatelessWidget {
  final String title;
  final String description;
  final String buttonLabel;
  final IconData icon;
  final Color accentColor;
  final Color iconBg;
  final String? badgeText;
  final VoidCallback onTap;

  const _OrderFeatureCard({
    required this.title,
    required this.description,
    required this.buttonLabel,
    required this.icon,
    required this.accentColor,
    required this.iconBg,
    required this.onTap,
    this.badgeText,
  });

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      borderRadius: BorderRadius.circular(18),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(18),
        child: Container(
          padding: const EdgeInsets.fromLTRB(13, 16, 13, 14),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: const Color(0xFFE2E8F0), width: 1.2),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.03),
                blurRadius: 10,
                offset: const Offset(0, 3),
              ),
            ],
          ),
          child: Column(
            children: [
              Stack(
                clipBehavior: Clip.none,
                children: [
                  Container(
                    width: 54,
                    height: 54,
                    decoration: BoxDecoration(
                      color: iconBg,
                      shape: BoxShape.circle,
                      border: Border.all(color: accentColor.withValues(alpha: 0.18)),
                    ),
                    child: Icon(icon, color: accentColor, size: 26),
                  ),
                  if (badgeText != null)
                    Positioned(
                      right: -4,
                      top: -2,
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                        decoration: BoxDecoration(
                          color: accentColor,
                          borderRadius: BorderRadius.circular(999),
                          border: Border.all(color: Colors.white, width: 1.5),
                        ),
                        child: Text(
                          badgeText!,
                          style: const TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.w800),
                        ),
                      ),
                    ),
                ],
              ),
              const SizedBox(height: 12),
              Text(
                title,
                textAlign: TextAlign.center,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF0F172A),
                ),
              ),
              const SizedBox(height: 6),
              Container(
                width: 26,
                height: 2.5,
                decoration: BoxDecoration(
                  color: accentColor,
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
              const Spacer(),
              const SizedBox(height: 14),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.symmetric(vertical: 9, horizontal: 10),
                decoration: BoxDecoration(
                  color: accentColor,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Flexible(
                      child: Text(
                        buttonLabel,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ),
                    const SizedBox(width: 5),
                    const Icon(Icons.arrow_forward_rounded, color: Colors.white, size: 15),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _OrderTargetGoalCard extends StatelessWidget {
  final int percent;
  final String achievedText;
  final String targetText;

  const _OrderTargetGoalCard({
    required this.percent,
    required this.achievedText,
    required this.targetText,
  });

  @override
  Widget build(BuildContext context) {
    final progress = (percent / 100.0).clamp(0.0, 1.0);

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: const Color(0xFFE2E8F0), width: 1.2),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 46,
                height: 46,
                decoration: BoxDecoration(
                  color: const Color(0xFFEFF6FF),
                  shape: BoxShape.circle,
                  border: Border.all(color: const Color(0xFFBFDBFE)),
                ),
                child: const Icon(Icons.track_changes_rounded, color: Color(0xFF1D4ED8), size: 24),
              ),
              const SizedBox(width: 12),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'TARGET & GOAL',
                      style: TextStyle(
                        fontSize: 14.5,
                        fontWeight: FontWeight.w800,
                        letterSpacing: 0.3,
                        color: Color(0xFF0F172A),
                      ),
                    ),
                    SizedBox(height: 2),
                    Text(
                      'Keep pushing, keep growing!',
                      style: TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                    ),
                  ],
                ),
              ),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text(
                    '$percent%',
                    style: const TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.w800,
                      color: Color(0xFF1D4ED8),
                    ),
                  ),
                  Text(
                    '$achievedText / $targetText',
                    style: const TextStyle(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w600,
                      color: Color(0xFF475569),
                    ),
                  ),
                ],
              ),
            ],
          ),
          const SizedBox(height: 14),
          ClipRRect(
            borderRadius: BorderRadius.circular(999),
            child: Container(
              height: 9,
              width: double.infinity,
              color: const Color(0xFFF1F5F9),
              child: FractionallySizedBox(
                alignment: Alignment.centerLeft,
                widthFactor: progress,
                child: Container(
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(999),
                    gradient: const LinearGradient(
                      colors: [Color(0xFF1D4ED8), Color(0xFF60A5FA)],
                    ),
                  ),
                ),
              ),
            ),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              const Expanded(
                child: Text(
                  "You're on the right track! Keep it up.",
                  style: TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                decoration: BoxDecoration(
                  color: const Color(0xFFECFDF5),
                  borderRadius: BorderRadius.circular(999),
                ),
                child: const Text(
                  '🎉 Goal in progress',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    color: Color(0xFF059669),
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _DistributorDashboardView extends StatefulWidget {
  final ValueChanged<String> onOpenSection;
  final ValueChanged<int> onSelectFooter;

  const _DistributorDashboardView({
    required this.onOpenSection,
    required this.onSelectFooter,
  });

  @override
  State<_DistributorDashboardView> createState() => _DistributorDashboardViewState();
}

class _DistributorDashboardViewState extends State<_DistributorDashboardView> {
  final TextEditingController _searchController = TextEditingController();
  final PageController _bannerController = PageController(viewportFraction: 0.92);
  Timer? _autoSlideTimer;
  int _currentBanner = 0;
  String _searchQuery = '';

  static const List<_PromoBannerData> _banners = [
    _PromoBannerData(
      title: 'Oxford Formal Shirts',
      subtitle: '100% Cotton • Bulk Distributor Offer',
      cta: 'Order now',
      assetPath: 'assets/images/shirt_banner_1.jpg',
      gradient: [Color(0xFF1E3A5F), Color(0xFF2E5AAC)],
    ),
    _PromoBannerData(
      title: 'Summer Linen Collection',
      subtitle: 'Breathable Casuals • New Drop',
      cta: 'Explore',
      assetPath: 'assets/images/shirt_banner_2.jpg',
      gradient: [Color(0xFF334155), Color(0xFF475569)],
    ),
    _PromoBannerData(
      title: 'Denim & Check Overshirts',
      subtitle: 'Premium Menswear • Fast Dispatch',
      cta: 'View stock',
      assetPath: 'assets/images/shirt_banner_3.jpg',
      gradient: [Color(0xFF0F172A), Color(0xFF1E293B)],
    ),
  ];

  @override
  void initState() {
    super.initState();
    if (!Platform.environment.containsKey('FLUTTER_TEST')) {
      _autoSlideTimer = Timer.periodic(const Duration(seconds: 4), (_) {
        if (!mounted || !_bannerController.hasClients) return;
        final count = context.read<DistributorProvider>().banners.isNotEmpty
            ? context.read<DistributorProvider>().banners.length
            : _banners.length;
        if (count <= 1) return;
        final next = (_currentBanner + 1) % count;
        _bannerController.animateToPage(
          next,
          duration: const Duration(milliseconds: 400),
          curve: Curves.easeInOut,
        );
      });
    }
  }

  @override
  void dispose() {
    _autoSlideTimer?.cancel();
    _bannerController.dispose();
    _searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final yellowCount = provider.agents.where((a) => a.isYellowConflict).length;
    final q = _searchQuery.trim().toLowerCase();

    final tiles = <({String title, String? badge, IconData icon, VoidCallback onTap})>[
      (
        title: 'Market Visit',
        badge: provider.activeSession != null ? 'LIVE' : null,
        icon: Icons.location_on_outlined,
        onTap: () => widget.onSelectFooter(0),
      ),
      (
        title: 'Add Partner',
        badge: null,
        icon: Icons.person_add_alt_1_outlined,
        onTap: () => widget.onSelectFooter(1),
      ),
      (
        title: 'Order Book',
        badge: null,
        icon: Icons.receipt_long_outlined,
        onTap: () => widget.onSelectFooter(3),
      ),
      (
        title: 'REDYON Order',
        badge: null,
        icon: Icons.inventory_2_outlined,
        onTap: () => widget.onOpenSection('mix_max_order'),
      ),
      (
        title: 'Feedback',
        badge: yellowCount > 0 ? '$yellowCount' : null,
        icon: Icons.chat_bubble_outline_rounded,
        onTap: () => widget.onOpenSection('feedback'),
      ),
      (
        title: 'Performance',
        badge: null,
        icon: Icons.bar_chart_rounded,
        onTap: () => widget.onOpenSection('performance'),
      ),
    ];

    final filteredTiles = q.isEmpty
        ? tiles
        : tiles.where((t) => t.title.toLowerCase().contains(q)).toList();

    return RefreshIndicator(
      onRefresh: provider.refreshAll,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.only(bottom: 24),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Search Bar right below Header
            Container(
              color: Colors.white,
              padding: const EdgeInsets.fromLTRB(16, 4, 16, 10),
              child: TextField(
                controller: _searchController,
                onChanged: (val) => setState(() => _searchQuery = val),
                style: const TextStyle(color: Color(0xFF334155), fontSize: 14, fontWeight: FontWeight.w400),
                decoration: InputDecoration(
                  hintText: 'Search',
                  hintStyle: const TextStyle(color: Color(0xFF94A3B8), fontSize: 14, fontWeight: FontWeight.w400),
                  prefixIcon: const Icon(Icons.search_rounded, color: Color(0xFF94A3B8), size: 20),
                  suffixIcon: _searchQuery.isNotEmpty
                      ? IconButton(
                          icon: const Icon(Icons.clear_rounded, size: 18, color: Color(0xFF94A3B8)),
                          onPressed: () {
                            _searchController.clear();
                            setState(() => _searchQuery = '');
                          },
                        )
                      : null,
                  isDense: true,
                  filled: true,
                  fillColor: Colors.white,
                  contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                    borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                  ),
                  enabledBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                    borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                  ),
                  focusedBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                    borderSide: const BorderSide(color: Color(0xFF1D4ED8), width: 1.3),
                  ),
                ),
              ),
            ),

            // Distributor Location Strip right below Search (matching reference screenshot)
            InkWell(
              onTap: () => widget.onOpenSection('profile'),
              child: Container(
                width: double.infinity,
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 9),
                decoration: const BoxDecoration(
                  color: Color(0xFFF8FAFC),
                  border: Border(
                    top: BorderSide(color: Color(0xFFF1F5F9)),
                    bottom: BorderSide(color: Color(0xFFE2E8F0)),
                  ),
                ),
                child: Row(
                  children: [
                    const Icon(Icons.location_on_outlined, size: 17, color: Color(0xFF475569)),
                    const SizedBox(width: 6),
                    Flexible(
                      child: Text(
                        'Location: ${provider.user?.territoryName?.isNotEmpty == true ? provider.user!.territoryName! : 'Assigned Area'}',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w500,
                          color: Color(0xFF334155),
                        ),
                      ),
                    ),
                    const SizedBox(width: 4),
                    const Icon(Icons.keyboard_arrow_down_rounded, size: 18, color: Color(0xFF64748B)),
                  ],
                ),
              ),
            ),

            // Show Skeleton Shimmer Effect while loading dashboard data
            if (provider.isLoading)
              const _DashboardSkeleton()
            else ...[
              // Ads / Promo Banner Slider (dynamic from backend Settings -> Banner, fallback to defaults)
            const SizedBox(height: 10),
            Builder(
              builder: (context) {
                final dynamicBanners = provider.banners;
                final int bannerCount = dynamicBanners.isNotEmpty ? dynamicBanners.length : _banners.length;
                final int safeIndex = _currentBanner.clamp(0, bannerCount - 1);

                return Column(
                  children: [
                    SizedBox(
                      height: 136,
                      child: PageView.builder(
                        controller: _bannerController,
                        itemCount: bannerCount,
                        onPageChanged: (index) => setState(() => _currentBanner = index),
                        itemBuilder: (context, index) {
                          if (dynamicBanners.isNotEmpty) {
                            final db = dynamicBanners[index];
                            final baseColor = _parseHexColor(db.bgColor);
                            return Padding(
                              padding: const EdgeInsets.symmetric(horizontal: 5),
                              child: ClipRRect(
                                borderRadius: BorderRadius.circular(14),
                                child: Stack(
                                  fit: StackFit.expand,
                                  children: [
                                    if (db.imageUrl != null && db.imageUrl!.isNotEmpty)
                                      Image.network(
                                        db.imageUrl!,
                                        fit: BoxFit.cover,
                                        errorBuilder: (_, _, _) => Image.asset(
                                          'assets/images/shirt_banner_${(index % 3) + 1}.jpg',
                                          fit: BoxFit.cover,
                                          errorBuilder: (_, _, _) => Container(color: baseColor),
                                        ),
                                      )
                                    else
                                      Container(
                                        decoration: BoxDecoration(
                                          gradient: LinearGradient(
                                            colors: [baseColor, baseColor.withValues(alpha: 0.78)],
                                            begin: Alignment.topLeft,
                                            end: Alignment.bottomRight,
                                          ),
                                        ),
                                      ),
                                    if ((db.title ?? '').isNotEmpty || (db.subtitle ?? '').isNotEmpty || (db.ctaText ?? '').isNotEmpty)
                                      Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 14),
                                        decoration: BoxDecoration(
                                          gradient: db.imageUrl != null && db.imageUrl!.isNotEmpty
                                              ? LinearGradient(
                                                  colors: [
                                                    Colors.black.withValues(alpha: 0.55),
                                                    Colors.black.withValues(alpha: 0.15),
                                                  ],
                                                  begin: Alignment.centerLeft,
                                                  end: Alignment.centerRight,
                                                )
                                              : null,
                                        ),
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          mainAxisAlignment: MainAxisAlignment.center,
                                          children: [
                                            if ((db.title ?? '').isNotEmpty)
                                              Text(
                                                db.title!,
                                                maxLines: 2,
                                                overflow: TextOverflow.ellipsis,
                                                style: const TextStyle(
                                                  color: Colors.white,
                                                  fontSize: 15.5,
                                                  fontWeight: FontWeight.w800,
                                                  height: 1.2,
                                                ),
                                              ),
                                            if ((db.subtitle ?? '').isNotEmpty) ...[
                                              const SizedBox(height: 4),
                                              Text(
                                                db.subtitle!,
                                                maxLines: 1,
                                                overflow: TextOverflow.ellipsis,
                                                style: TextStyle(
                                                  color: Colors.white.withValues(alpha: 0.88),
                                                  fontSize: 11.5,
                                                  fontWeight: FontWeight.w500,
                                                ),
                                              ),
                                            ],
                                            if ((db.ctaText ?? '').isNotEmpty) ...[
                                              const SizedBox(height: 10),
                                              Container(
                                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
                                                decoration: BoxDecoration(
                                                  color: Colors.white.withValues(alpha: 0.18),
                                                  borderRadius: BorderRadius.circular(999),
                                                  border: Border.all(color: Colors.white.withValues(alpha: 0.55)),
                                                ),
                                                child: Text(
                                                  db.ctaText!,
                                                  style: const TextStyle(
                                                    color: Colors.white,
                                                    fontSize: 11,
                                                    fontWeight: FontWeight.w700,
                                                  ),
                                                ),
                                              ),
                                            ],
                                          ],
                                        ),
                                      ),
                                  ],
                                ),
                              ),
                            );
                          }

                          final b = _banners[index];
                          return Padding(
                            padding: const EdgeInsets.symmetric(horizontal: 5),
                            child: InkWell(
                              onTap: () => widget.onOpenSection('mix_max_order'),
                              borderRadius: BorderRadius.circular(14),
                              child: ClipRRect(
                                borderRadius: BorderRadius.circular(14),
                                child: Stack(
                                  fit: StackFit.expand,
                                  children: [
                                    Image.asset(
                                      b.assetPath,
                                      fit: BoxFit.cover,
                                      errorBuilder: (_, _, _) => Container(
                                        decoration: BoxDecoration(
                                          gradient: LinearGradient(
                                            colors: b.gradient,
                                            begin: Alignment.topLeft,
                                            end: Alignment.bottomRight,
                                          ),
                                        ),
                                      ),
                                    ),
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 14),
                                      decoration: BoxDecoration(
                                        gradient: LinearGradient(
                                          colors: [
                                            Colors.black.withValues(alpha: 0.62),
                                            Colors.black.withValues(alpha: 0.10),
                                          ],
                                          begin: Alignment.centerLeft,
                                          end: Alignment.centerRight,
                                        ),
                                      ),
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        mainAxisAlignment: MainAxisAlignment.center,
                                        children: [
                                          Text(
                                            b.title,
                                            maxLines: 2,
                                            overflow: TextOverflow.ellipsis,
                                            style: const TextStyle(
                                              color: Colors.white,
                                              fontSize: 15.5,
                                              fontWeight: FontWeight.w700,
                                              height: 1.2,
                                            ),
                                          ),
                                          const SizedBox(height: 4),
                                          Text(
                                            b.subtitle,
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: TextStyle(
                                              color: Colors.white.withValues(alpha: 0.90),
                                              fontSize: 11.5,
                                              fontWeight: FontWeight.w500,
                                            ),
                                          ),
                                          const SizedBox(height: 10),
                                          Container(
                                            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
                                            decoration: BoxDecoration(
                                              color: Colors.white.withValues(alpha: 0.18),
                                              borderRadius: BorderRadius.circular(999),
                                              border: Border.all(color: Colors.white.withValues(alpha: 0.55)),
                                            ),
                                            child: Text(
                                              b.cta,
                                              style: const TextStyle(
                                                color: Colors.white,
                                                fontSize: 11,
                                                fontWeight: FontWeight.w600,
                                              ),
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          );
                        },
                      ),
                    ),
                    const SizedBox(height: 8),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: List.generate(bannerCount, (i) {
                        final active = i == safeIndex;
                        return Container(
                          margin: const EdgeInsets.symmetric(horizontal: 2.5),
                          width: 4.5,
                          height: 4.5,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            color: active ? const Color(0xFF0F172A) : const Color(0xFFCBD5E1),
                          ),
                        );
                      }),
                    ),
                  ],
                );
              },
            ),

            // 6-Card Dashboard Reference Grid - Above New Arrivals (Compact 3x2)
            const Padding(
              padding: EdgeInsets.fromLTRB(16, 16, 16, 10),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(
                    child: Text(
                      'Quick Actions',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        color: Color(0xFF1E293B),
                        fontSize: 15.5,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                  SizedBox(width: 8),
                  Text(
                    'All Services',
                    style: TextStyle(
                      color: Color(0xFF2E5AAC),
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 0),
              child: GridView.count(
                padding: EdgeInsets.zero,
                crossAxisCount: 3,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                crossAxisSpacing: 10,
                mainAxisSpacing: 10,
                childAspectRatio: 1.12,
                children: [
                  for (final tile in filteredTiles)
                    _DashboardTile(
                      title: tile.title,
                      badgeText: tile.badge,
                      icon: tile.icon,
                      onTap: tile.onTap,
                    ),
                ],
              ),
            ),

            // New Arrivals (Products marked "Show in App Home Page = Yes" or Demo fallback)
            Builder(
              builder: (context) {
                final homeProducts = provider.clothingItems
                    .where((item) => item.showOnHome)
                    .toList();
                final useBackendHome = homeProducts.isNotEmpty;

                return Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 20, 16, 10),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Expanded(
                            child: Text(
                              'New Arrivals',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                color: Color(0xFF1E293B),
                                fontSize: 15.5,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ),
                          const SizedBox(width: 8),
                          Text(
                            useBackendHome ? 'Featured' : 'Upcoming',
                            style: const TextStyle(
                              color: Color(0xFF2E5AAC),
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 0, 16, 0),
                      child: GridView.count(
                        padding: EdgeInsets.zero,
                        crossAxisCount: 3,
                        shrinkWrap: true,
                        physics: const NeverScrollableScrollPhysics(),
                        crossAxisSpacing: 10,
                        mainAxisSpacing: 10,
                        childAspectRatio: 0.78,
                        children: useBackendHome
                            ? [
                                for (final item in homeProducts)
                                  InkWell(
                                    onTap: () => widget.onOpenSection('mix_max_order'),
                                    borderRadius: BorderRadius.circular(12),
                                    child: Container(
                                      decoration: BoxDecoration(
                                        color: Colors.white,
                                        borderRadius: BorderRadius.circular(12),
                                        border: Border.all(color: const Color(0xFFE2E8F0)),
                                      ),
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Expanded(
                                            child: ClipRRect(
                                              borderRadius: const BorderRadius.vertical(top: Radius.circular(11)),
                                              child: SizedBox(
                                                width: double.infinity,
                                                child: Stack(
                                                  fit: StackFit.expand,
                                                  children: [
                                                    if (item.imageUrl != null && item.imageUrl!.trim().isNotEmpty)
                                                      Image.network(
                                                        item.imageUrl!,
                                                        fit: BoxFit.cover,
                                                        errorBuilder: (_, _, _) => Container(
                                                          color: const Color(0xFFF8FAFC),
                                                          child: const Icon(Icons.checkroom_outlined, color: Color(0xFF2E5AAC), size: 32),
                                                        ),
                                                      )
                                                    else
                                                      Container(
                                                        color: const Color(0xFFF8FAFC),
                                                        child: const Icon(Icons.checkroom_outlined, color: Color(0xFF2E5AAC), size: 32),
                                                      ),
                                                    Positioned(
                                                      top: 7,
                                                      left: 7,
                                                      child: Container(
                                                        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                                        decoration: BoxDecoration(
                                                          color: const Color(0xFFEFF6FF),
                                                          borderRadius: BorderRadius.circular(4),
                                                        ),
                                                        child: Text(
                                                          item.category.toUpperCase(),
                                                          maxLines: 1,
                                                          overflow: TextOverflow.ellipsis,
                                                          style: const TextStyle(
                                                            color: Color(0xFF2E5AAC),
                                                            fontSize: 8.5,
                                                            fontWeight: FontWeight.w600,
                                                            letterSpacing: 0.3,
                                                          ),
                                                        ),
                                                      ),
                                                    ),
                                                  ],
                                                ),
                                              ),
                                            ),
                                          ),
                                          Padding(
                                            padding: const EdgeInsets.fromLTRB(9, 7, 9, 8),
                                            child: Column(
                                              crossAxisAlignment: CrossAxisAlignment.start,
                                              children: [
                                                Text(
                                                  item.name,
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: const TextStyle(
                                                    color: Color(0xFF1E293B),
                                                    fontSize: 12,
                                                    fontWeight: FontWeight.w600,
                                                  ),
                                                ),
                                                const SizedBox(height: 2),
                                                Text(
                                                  '₹${item.wholesalePrice.toStringAsFixed(0)}',
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: const TextStyle(
                                                    color: Color(0xFF64748B),
                                                    fontSize: 10.5,
                                                    fontWeight: FontWeight.w500,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ),
                              ]
                            : [
                                for (final shirt in _upcomingShirts)
                                  InkWell(
                                    onTap: () => widget.onOpenSection('mix_max_order'),
                                    borderRadius: BorderRadius.circular(12),
                                    child: Container(
                                      decoration: BoxDecoration(
                                        color: Colors.white,
                                        borderRadius: BorderRadius.circular(12),
                                        border: Border.all(color: const Color(0xFFE2E8F0)),
                                      ),
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Expanded(
                                            child: ClipRRect(
                                              borderRadius: const BorderRadius.vertical(top: Radius.circular(11)),
                                              child: SizedBox(
                                                width: double.infinity,
                                                child: Stack(
                                                  fit: StackFit.expand,
                                                  children: [
                                                    Image.asset(
                                                      shirt.assetPath,
                                                      fit: BoxFit.cover,
                                                      errorBuilder: (_, _, _) => Container(
                                                        color: const Color(0xFFF8FAFC),
                                                        child: const Icon(Icons.checkroom_outlined, color: Color(0xFF2E5AAC), size: 32),
                                                      ),
                                                    ),
                                                    Positioned(
                                                      top: 7,
                                                      left: 7,
                                                      child: Container(
                                                        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                                        decoration: BoxDecoration(
                                                          color: const Color(0xFFEFF6FF),
                                                          borderRadius: BorderRadius.circular(4),
                                                        ),
                                                        child: const Text(
                                                          'UPCOMING',
                                                          style: TextStyle(
                                                            color: Color(0xFF2E5AAC),
                                                            fontSize: 8.5,
                                                            fontWeight: FontWeight.w600,
                                                            letterSpacing: 0.3,
                                                          ),
                                                        ),
                                                      ),
                                                    ),
                                                  ],
                                                ),
                                              ),
                                            ),
                                          ),
                                          Padding(
                                            padding: const EdgeInsets.fromLTRB(9, 7, 9, 8),
                                            child: Column(
                                              crossAxisAlignment: CrossAxisAlignment.start,
                                              children: [
                                                Text(
                                                  shirt.name,
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: const TextStyle(
                                                    color: Color(0xFF1E293B),
                                                    fontSize: 12,
                                                    fontWeight: FontWeight.w600,
                                                  ),
                                                ),
                                                const SizedBox(height: 2),
                                                Text(
                                                  shirt.tag,
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: const TextStyle(
                                                    color: Color(0xFF64748B),
                                                    fontSize: 10.5,
                                                    fontWeight: FontWeight.w400,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ),
                              ],
                      ),
                    ),
                  ],
                );
              },
            ),
            ],
          ],
        ),
      ),
    );
  }

  static const List<({String name, String tag, String assetPath})> _upcomingShirts = [
    (name: 'Oxford Formal Shirt', tag: '100% Cotton • Slim', assetPath: 'assets/images/new_shirt_1.jpg'),
    (name: 'Linen Breeze Shirt', tag: 'Summer Drop • Regular', assetPath: 'assets/images/new_shirt_2.jpg'),
    (name: 'Twill Check Shirt', tag: 'Wrinkle Free • Classic', assetPath: 'assets/images/new_shirt_3.jpg'),
    (name: 'Denim Overshirt', tag: 'Casual Wear • Indigo', assetPath: 'assets/images/new_shirt_4.jpg'),
    (name: 'Mandarin Collar', tag: 'Olive Cotton • Slim', assetPath: 'assets/images/new_shirt_5.jpg'),
    (name: 'Striped Dress Shirt', tag: 'Formal Edit • Cotton', assetPath: 'assets/images/new_shirt_6.jpg'),
  ];
}

Color _parseHexColor(String hex) {
  final clean = hex.replaceFirst('#', '').trim();
  if (clean.length == 6) {
    final val = int.tryParse('FF$clean', radix: 16);
    if (val != null) return Color(val);
  }
  return const Color(0xFF0F4C81);
}

class _PromoBannerData {
  final String title;
  final String subtitle;
  final String cta;
  final String assetPath;
  final List<Color> gradient;

  const _PromoBannerData({
    required this.title,
    required this.subtitle,
    required this.cta,
    required this.assetPath,
    required this.gradient,
  });
}

class _DashboardSkeleton extends StatefulWidget {
  const _DashboardSkeleton();

  @override
  State<_DashboardSkeleton> createState() => _DashboardSkeletonState();
}

class _DashboardSkeletonState extends State<_DashboardSkeleton> with SingleTickerProviderStateMixin {
  late final AnimationController _shimmerController;

  @override
  void initState() {
    super.initState();
    _shimmerController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1200),
    );
    if (!Platform.environment.containsKey('FLUTTER_TEST')) {
      _shimmerController.repeat();
    } else {
      _shimmerController.value = 0.5;
    }
  }

  @override
  void dispose() {
    _shimmerController.dispose();
    super.dispose();
  }

  Widget _shimmerBox({double? width, required double height, double radius = 10}) {
    return AnimatedBuilder(
      animation: _shimmerController,
      builder: (context, _) {
        final slide = (_shimmerController.value * 2) - 1;
        return Container(
          width: width,
          height: height,
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(radius),
            gradient: LinearGradient(
              begin: Alignment(-1.0 + slide, 0),
              end: Alignment(1.0 + slide, 0),
              colors: const [
                Color(0xFFE2E8F0),
                Color(0xFFF1F5F9),
                Color(0xFFE2E8F0),
              ],
            ),
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const SizedBox(height: 10),
        // Banner Slider Skeleton
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: _shimmerBox(height: 136, radius: 14),
        ),
        const SizedBox(height: 8),
        Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: List.generate(
            3,
            (_) => Padding(
              padding: const EdgeInsets.symmetric(horizontal: 2.5),
              child: _shimmerBox(width: 5, height: 5, radius: 99),
            ),
          ),
        ),

        // New Arrivals Skeleton (2x3 Grid)
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 18, 16, 10),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              _shimmerBox(width: 110, height: 16, radius: 6),
              _shimmerBox(width: 60, height: 12, radius: 6),
            ],
          ),
        ),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: GridView.count(
            padding: EdgeInsets.zero,
            crossAxisCount: 3,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            crossAxisSpacing: 10,
            mainAxisSpacing: 10,
            childAspectRatio: 0.78,
            children: List.generate(6, (_) => _shimmerBox(height: 120, radius: 12)),
          ),
        ),

        // Quick Actions Skeleton (3x2 Grid)
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 20, 16, 10),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              _shimmerBox(width: 105, height: 16, radius: 6),
              _shimmerBox(width: 68, height: 12, radius: 6),
            ],
          ),
        ),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: GridView.count(
            padding: EdgeInsets.zero,
            crossAxisCount: 3,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            crossAxisSpacing: 10,
            mainAxisSpacing: 10,
            childAspectRatio: 1.12,
            children: List.generate(6, (_) => _shimmerBox(height: 85, radius: 12)),
          ),
        ),
      ],
    );
  }
}

class _DashboardTile extends StatelessWidget {
  final String title;
  final String? badgeText;
  final IconData icon;
  final VoidCallback onTap;

  const _DashboardTile({
    required this.title,
    this.badgeText,
    required this.icon,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      borderRadius: BorderRadius.circular(12),
      elevation: 0,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: Ink(
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: const Color(0xFFE2E8F0), width: 1),
          ),
          child: Stack(
            children: [
              if (badgeText != null)
                Positioned(
                  top: 6,
                  right: 6,
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                    decoration: BoxDecoration(
                      color: const Color(0xFF2563EB),
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      badgeText!,
                      style: const TextStyle(color: Colors.white, fontSize: 9, fontWeight: FontWeight.w600),
                    ),
                  ),
                ),
              Center(
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 8),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        icon,
                        color: const Color(0xFF2E5AAC),
                        size: 26,
                      ),
                      const SizedBox(height: 7),
                      Text(
                        title,
                        textAlign: TextAlign.center,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          color: Color(0xFF1E293B),
                          fontSize: 11.5,
                          fontWeight: FontWeight.w500,
                          height: 1.2,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}



// ============================================================================
// 1. DISTRIBUTOR / USER LIST VIEW
// ============================================================================
class _UserManagementListView extends StatefulWidget {
  final VoidCallback onOpenNewDistributor;

  const _UserManagementListView({
    required this.onOpenNewDistributor,
  });

  @override
  State<_UserManagementListView> createState() => _UserManagementListViewState();
}

class _UserManagementListViewState extends State<_UserManagementListView> {
  final TextEditingController _searchController = TextEditingController();
  String _roleFilter = 'all';

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadUsers();
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void _loadUsers() {
    final provider = context.read<DistributorProvider>();
    provider.fetchUsers(
      role: _roleFilter == 'all' ? null : _roleFilter,
      search: _searchController.text.trim().isEmpty ? null : _searchController.text.trim(),
    );
  }

  Future<void> _handleToggleUser(ManagedUser u) async {
    final messenger = ScaffoldMessenger.of(context);
    try {
      await context.read<DistributorProvider>().toggleUserStatus(u.id);
      messenger.showSnackBar(
        SnackBar(
          content: Text('${u.name} status updated'),
          backgroundColor: const Color(0xFF0A3D91),
          duration: const Duration(seconds: 2),
        ),
      );
    } catch (e) {
      messenger.showSnackBar(
        SnackBar(content: Text('Error: $e'), backgroundColor: Colors.red),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final users = provider.managedUsers;
    final stats = provider.userStats;

    return RefreshIndicator(
      onRefresh: () async => _loadUsers(),
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Search & Add Distributor Header Row
            Row(
              children: [
                Expanded(
                  child: Container(
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: const Color(0xFFDBEAFE)),
                    ),
                    child: TextField(
                      controller: _searchController,
                      onChanged: (_) => _loadUsers(),
                      decoration: InputDecoration(
                        hintText: 'Search name, code, email...',
                        hintStyle: const TextStyle(fontSize: 13, color: Color(0xFF94A3B8)),
                        prefixIcon: const Icon(Icons.search_rounded, color: Color(0xFF1565C0), size: 20),
                        suffixIcon: _searchController.text.isNotEmpty
                            ? IconButton(
                                icon: const Icon(Icons.close_rounded, size: 18),
                                onPressed: () {
                                  _searchController.clear();
                                  _loadUsers();
                                },
                              )
                            : null,
                        border: InputBorder.none,
                        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                FilledButton.icon(
                  onPressed: widget.onOpenNewDistributor,
                  icon: const Icon(Icons.person_add_alt_1_rounded, size: 18),
                  label: const Text('New', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13)),
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFF1565C0),
                    padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),

            // Role Filter Chips
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [
                  _FilterChip(
                    label: 'All (${stats?.total ?? users.length})',
                    selected: _roleFilter == 'all',
                    onSelected: () {
                      setState(() => _roleFilter = 'all');
                      _loadUsers();
                    },
                  ),
                  const SizedBox(width: 8),
                  _FilterChip(
                    label: 'Distributors (${stats?.distributors ?? 0})',
                    selected: _roleFilter == 'distributor',
                    onSelected: () {
                      setState(() => _roleFilter = 'distributor');
                      _loadUsers();
                    },
                  ),
                  const SizedBox(width: 8),
                  _FilterChip(
                    label: 'Admins (${stats?.admins ?? 0})',
                    selected: _roleFilter == 'admin',
                    onSelected: () {
                      setState(() => _roleFilter = 'admin');
                      _loadUsers();
                    },
                  ),
                  const SizedBox(width: 8),
                  _FilterChip(
                    label: 'Staff',
                    selected: _roleFilter == 'staff',
                    onSelected: () {
                      setState(() => _roleFilter = 'staff');
                      _loadUsers();
                    },
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),

            if (provider.isLoadingUsers && users.isEmpty)
              const Center(
                child: Padding(
                  padding: EdgeInsets.all(40),
                  child: CircularProgressIndicator(color: Color(0xFF1565C0)),
                ),
              )
            else if (users.isEmpty)
              Container(
                padding: const EdgeInsets.all(32),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                ),
                child: Column(
                  children: [
                    const Icon(Icons.people_outline_rounded, size: 48, color: Color(0xFF94A3B8)),
                    const SizedBox(height: 12),
                    const Text(
                      'No Users or Distributors Found',
                      style: TextStyle(fontWeight: FontWeight.w700, fontSize: 16, color: Color(0xFF1E293B)),
                    ),
                    const SizedBox(height: 6),
                    const Text(
                      'Try adjusting your search query or add a new distributor.',
                      textAlign: TextAlign.center,
                      style: TextStyle(fontSize: 13, color: Color(0xFF64748B)),
                    ),
                    const SizedBox(height: 16),
                    FilledButton.icon(
                      onPressed: widget.onOpenNewDistributor,
                      icon: const Icon(Icons.add_rounded),
                      label: const Text('Add New Distributor'),
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFF1565C0),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                    ),
                  ],
                ),
              )
            else
              ListView.separated(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                itemCount: users.length,
                separatorBuilder: (context, index) => const SizedBox(height: 10),
                itemBuilder: (ctx, idx) {
                  final u = users[idx];
                  return _ManagedUserCard(
                    user: u,
                    onToggleStatus: () => _handleToggleUser(u),
                  );
                },
              ),
          ],
        ),
      ),
    );
  }
}

class _FilterChip extends StatelessWidget {
  final String label;
  final bool selected;
  final VoidCallback onSelected;

  const _FilterChip({
    required this.label,
    required this.selected,
    required this.onSelected,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onSelected,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
        decoration: BoxDecoration(
          color: selected ? const Color(0xFF0A3D91) : Colors.white,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(
            color: selected ? const Color(0xFF0A3D91) : const Color(0xFFCBD5E1),
          ),
          boxShadow: selected
              ? [
                  BoxShadow(
                    color: const Color(0xFF0A3D91).withValues(alpha: 0.2),
                    blurRadius: 6,
                    offset: const Offset(0, 2),
                  ),
                ]
              : null,
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 12.5,
            fontWeight: selected ? FontWeight.w700 : FontWeight.w600,
            color: selected ? Colors.white : const Color(0xFF475569),
          ),
        ),
      ),
    );
  }
}

class _ManagedUserCard extends StatelessWidget {
  final ManagedUser user;
  final VoidCallback onToggleStatus;

  const _ManagedUserCard({
    required this.user,
    required this.onToggleStatus,
  });

  String _getInitials(String name) {
    final parts = name.trim().split(RegExp(r'\s+'));
    if (parts.isEmpty || parts[0].isEmpty) return 'MM';
    if (parts.length == 1) return parts[0][0].toUpperCase();
    return (parts[0][0] + parts[1][0]).toUpperCase();
  }

  @override
  Widget build(BuildContext context) {
    final isDist = user.role == 'distributor';
    final roleColor = isDist
        ? const Color(0xFF1565C0)
        : (user.role == 'admin' ? const Color(0xFF7C3AED) : const Color(0xFF0D9488));
    final roleBg = roleColor.withValues(alpha: 0.1);

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFDBEAFE), width: 1.1),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF0A3D91).withValues(alpha: 0.04),
            blurRadius: 8,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      padding: const EdgeInsets.all(14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Initials Avatar
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    colors: [roleColor, roleColor.withValues(alpha: 0.8)],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Center(
                  child: Text(
                    _getInitials(user.name),
                    style: const TextStyle(
                      color: Colors.white,
                      fontWeight: FontWeight.w800,
                      fontSize: 16,
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Flexible(
                          child: Text(
                            user.name,
                            style: const TextStyle(
                              fontSize: 15.5,
                              fontWeight: FontWeight.w800,
                              color: Color(0xFF0F172A),
                            ),
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                        const SizedBox(width: 6),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                          decoration: BoxDecoration(
                            color: roleBg,
                            borderRadius: BorderRadius.circular(6),
                          ),
                          child: Text(
                            user.role.toUpperCase(),
                            style: TextStyle(
                              fontSize: 9.5,
                              fontWeight: FontWeight.w800,
                              color: roleColor,
                              letterSpacing: 0.3,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 3),
                    Text(
                      user.email,
                      style: const TextStyle(fontSize: 12.5, color: Color(0xFF64748B)),
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
              // Status Badge / Toggle
              GestureDetector(
                onTap: onToggleStatus,
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: user.isActive ? const Color(0xFFDCFCE7) : const Color(0xFFFEE2E2),
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(
                      color: user.isActive ? const Color(0xFF86EFAC) : const Color(0xFFFCA5A5),
                    ),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        Icons.circle,
                        size: 7,
                        color: user.isActive ? const Color(0xFF16A34A) : Colors.red,
                      ),
                      const SizedBox(width: 4),
                      Text(
                        user.isActive ? 'Active' : 'Inactive',
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: user.isActive ? const Color(0xFF15803D) : Colors.red.shade700,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          const Divider(height: 1, color: Color(0xFFF1F5F9)),
          const SizedBox(height: 10),
          // Details Chips Row
          Wrap(
            spacing: 8,
            runSpacing: 6,
            children: [
              _DetailPill(
                icon: Icons.tag_rounded,
                label: user.distributorCode != null && user.distributorCode!.isNotEmpty
                    ? user.distributorCode!
                    : 'ID: #${user.id}',
                color: const Color(0xFF1E293B),
                bgColor: const Color(0xFFF1F5F9),
              ),
              if (user.territoryName != null && user.territoryName!.isNotEmpty)
                _DetailPill(
                  icon: Icons.location_on_outlined,
                  label: user.territoryName!,
                  color: const Color(0xFF0369A1),
                  bgColor: const Color(0xFFE0F2FE),
                ),
              if (user.phone != null && user.phone!.isNotEmpty)
                _DetailPill(
                  icon: Icons.phone_outlined,
                  label: user.phone!,
                  color: const Color(0xFF334155),
                  bgColor: const Color(0xFFF8FAFC),
                ),
              _DetailPill(
                icon: Icons.storefront_outlined,
                label: '${user.agentsCount} Shops',
                color: const Color(0xFF4338CA),
                bgColor: const Color(0xFFEEF2FF),
              ),
              _DetailPill(
                icon: Icons.receipt_long_outlined,
                label: '${user.ordersCount} Orders',
                color: const Color(0xFFB45309),
                bgColor: const Color(0xFFFEF3C7),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _DetailPill extends StatelessWidget {
  final IconData icon;
  final String label;
  final Color color;
  final Color bgColor;

  const _DetailPill({
    required this.icon,
    required this.label,
    required this.color,
    required this.bgColor,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3.5),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 12, color: color),
          const SizedBox(width: 4),
          Text(
            label,
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w600,
              color: color,
            ),
          ),
        ],
      ),
    );
  }
}

// ============================================================================
// 2. NEW DISTRIBUTOR REGISTRATION VIEW
// ============================================================================
class _NewDistributorView extends StatefulWidget {
  final VoidCallback onSuccess;

  const _NewDistributorView({
    required this.onSuccess,
  });

  @override
  State<_NewDistributorView> createState() => _NewDistributorViewState();
}

class _NewDistributorViewState extends State<_NewDistributorView> {
  final _formKey = GlobalKey<FormState>();
  final _nameController = TextEditingController();
  final _emailController = TextEditingController();
  final _codeController = TextEditingController();
  final _phoneController = TextEditingController();
  final _territoryController = TextEditingController();
  final _radiusController = TextEditingController(text: '500');
  final _passwordController = TextEditingController(text: 'password123');

  bool _isSubmitting = false;
  bool _obscurePassword = true;

  @override
  void initState() {
    super.initState();
    _suggestNextCode();
  }

  void _suggestNextCode() {
    final provider = context.read<DistributorProvider>();
    final count = provider.managedUsers.where((u) => u.distributorCode != null).length + 1;
    _codeController.text = 'RD-DIST-${count.toString().padLeft(2, '0')}';
  }

  @override
  void dispose() {
    _nameController.dispose();
    _emailController.dispose();
    _codeController.dispose();
    _phoneController.dispose();
    _territoryController.dispose();
    _radiusController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() => _isSubmitting = true);

    final provider = context.read<DistributorProvider>();
    try {
      final data = {
        'name': _nameController.text.trim(),
        'email': _emailController.text.trim(),
        'distributor_code': _codeController.text.trim().isEmpty ? null : _codeController.text.trim(),
        'phone': _phoneController.text.trim().isEmpty ? null : _phoneController.text.trim(),
        'territory_name': _territoryController.text.trim().isEmpty ? null : _territoryController.text.trim(),
        'assigned_radius_m': int.tryParse(_radiusController.text.trim()) ?? 500,
        'password': _passwordController.text.trim().isEmpty ? 'password123' : _passwordController.text.trim(),
        'role': 'distributor',
      };

      final created = await provider.createDistributor(data);

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Distributor "${created.name}" created successfully! Code: ${created.displayCode}'),
            backgroundColor: const Color(0xFF16A34A),
            duration: const Duration(seconds: 3),
          ),
        );
        widget.onSuccess();
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(e.toString().replaceFirst('Exception: ', '')),
            backgroundColor: Colors.red.shade700,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
      child: Form(
        key: _formKey,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Header card
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [Color(0xFF0A3D91), Color(0xFF1565C0)],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(18),
                boxShadow: [
                  BoxShadow(
                    color: const Color(0xFF0A3D91).withValues(alpha: 0.2),
                    blurRadius: 10,
                    offset: const Offset(0, 4),
                  ),
                ],
              ),
              child: Row(
                children: [
                  Container(
                    width: 48,
                    height: 48,
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.15),
                      borderRadius: BorderRadius.circular(14),
                    ),
                    child: const Icon(Icons.person_add_alt_1_rounded, color: Colors.white, size: 26),
                  ),
                  const SizedBox(width: 14),
                  const Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Onboard New Distributor',
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 16.5,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        SizedBox(height: 3),
                        Text(
                          'Create official portal credentials & territory allocation.',
                          style: TextStyle(
                            color: Color(0xFFBFDBFE),
                            fontSize: 12,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 18),

            // Form Fields
            _FormFieldLabel(label: 'Full Name *', icon: Icons.person_outline_rounded),
            TextFormField(
              controller: _nameController,
              decoration: _inputDecoration('Enter distributor name', Icons.person_rounded),
              validator: (v) => (v == null || v.trim().isEmpty) ? 'Distributor name required hai' : null,
            ),
            const SizedBox(height: 14),

            _FormFieldLabel(label: 'Email Address *', icon: Icons.email_outlined),
            TextFormField(
              controller: _emailController,
              keyboardType: TextInputType.emailAddress,
              decoration: _inputDecoration('e.g. distributor@redyon.com', Icons.email_rounded),
              validator: (v) {
                if (v == null || v.trim().isEmpty) return 'Email required hai';
                if (!v.contains('@') || !v.contains('.')) return 'Valid email daalein';
                return null;
              },
            ),
            const SizedBox(height: 14),

            Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _FormFieldLabel(label: 'Distributor Code', icon: Icons.tag_rounded),
                      TextFormField(
                        controller: _codeController,
                        decoration: _inputDecoration('RD-DIST-04', Icons.badge_outlined),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _FormFieldLabel(label: 'Phone Number', icon: Icons.phone_outlined),
                      TextFormField(
                        controller: _phoneController,
                        keyboardType: TextInputType.phone,
                        decoration: _inputDecoration('+91 98765...', Icons.phone_rounded),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),

            Row(
              children: [
                Expanded(
                  flex: 2,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _FormFieldLabel(label: 'Assigned Territory', icon: Icons.location_on_outlined),
                      TextFormField(
                        controller: _territoryController,
                        decoration: _inputDecoration('e.g. Jaipur West', Icons.map_rounded),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  flex: 1,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _FormFieldLabel(label: 'Radius (m)', icon: Icons.radar_rounded),
                      TextFormField(
                        controller: _radiusController,
                        keyboardType: TextInputType.number,
                        decoration: _inputDecoration('500', Icons.social_distance_rounded),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),

            _FormFieldLabel(label: 'Login Password *', icon: Icons.lock_outline_rounded),
            TextFormField(
              controller: _passwordController,
              obscureText: _obscurePassword,
              decoration: _inputDecoration('Initial password', Icons.lock_rounded).copyWith(
                suffixIcon: IconButton(
                  icon: Icon(
                    _obscurePassword ? Icons.visibility_outlined : Icons.visibility_off_outlined,
                    color: const Color(0xFF64748B),
                  ),
                  onPressed: () => setState(() => _obscurePassword = !_obscurePassword),
                ),
              ),
              validator: (v) => (v == null || v.trim().length < 6) ? 'Minimum 6 characters required' : null,
            ),
            const SizedBox(height: 24),

            // Submit Button
            FilledButton.icon(
              onPressed: _isSubmitting ? null : _submit,
              icon: _isSubmitting
                  ? const SizedBox(
                      width: 20,
                      height: 20,
                      child: CircularProgressIndicator(strokeWidth: 2.2, color: Colors.white),
                    )
                  : const Icon(Icons.check_circle_rounded),
              label: Text(
                _isSubmitting ? 'Creating Distributor...' : 'Create & Onboard Distributor',
                style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800),
              ),
              style: FilledButton.styleFrom(
                backgroundColor: const Color(0xFF1565C0),
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 16),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                elevation: 2,
              ),
            ),
          ],
        ),
      ),
    );
  }

  InputDecoration _inputDecoration(String hint, IconData icon) {
    return InputDecoration(
      hintText: hint,
      hintStyle: const TextStyle(fontSize: 13, color: Color(0xFF94A3B8)),
      prefixIcon: Icon(icon, color: const Color(0xFF1565C0), size: 20),
      filled: true,
      fillColor: Colors.white,
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: Color(0xFFDBEAFE)),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: Color(0xFF1565C0), width: 1.8),
      ),
      errorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: Colors.red),
      ),
      focusedErrorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: Colors.red, width: 1.8),
      ),
    );
  }
}

class _FormFieldLabel extends StatelessWidget {
  final String label;
  final IconData icon;

  const _FormFieldLabel({
    required this.label,
    required this.icon,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        children: [
          Icon(icon, size: 14, color: const Color(0xFF1565C0)),
          const SizedBox(width: 5),
          Expanded(
            child: Text(
              label,
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: Color(0xFF334155),
              ),
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }
}

class _PurchaseBillRow extends StatelessWidget {
  final String label;
  final String value;
  final bool isBold;
  final Color? valueColor;

  const _PurchaseBillRow({
    required this.label,
    required this.value,
    this.isBold = false,
    this.valueColor,
  });

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Text(
          label,
          style: TextStyle(
            fontSize: isBold ? 13.5 : 12.5,
            fontWeight: isBold ? FontWeight.w800 : FontWeight.w500,
            color: const Color(0xFF475569),
          ),
        ),
        const Spacer(),
        Text(
          value,
          style: TextStyle(
            fontSize: isBold ? 15 : 12.5,
            fontWeight: isBold ? FontWeight.w800 : FontWeight.w700,
            color: valueColor ?? const Color(0xFF0F172A),
          ),
        ),
      ],
    );
  }
}
