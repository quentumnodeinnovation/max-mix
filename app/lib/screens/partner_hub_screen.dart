import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:image_picker/image_picker.dart';
import 'package:latlong2/latlong.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';
import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';
import '../utils/po_pdf_downloader.dart';
import 'make_order_screen.dart';

Route<T> _slideRoute<T>(Widget page) {
  return PageRouteBuilder<T>(
    transitionDuration: const Duration(milliseconds: 280),
    reverseTransitionDuration: const Duration(milliseconds: 220),
    pageBuilder: (_, _, _) => page,
    transitionsBuilder: (_, animation, _, child) {
      final curved = CurvedAnimation(parent: animation, curve: Curves.easeOutCubic);
      return FadeTransition(
        opacity: curved,
        child: SlideTransition(
          position: Tween<Offset>(
            begin: const Offset(0.06, 0),
            end: Offset.zero,
          ).animate(curved),
          child: child,
        ),
      );
    },
  );
}

class _StaggeredEntrance extends StatelessWidget {
  final int index;
  final Widget child;

  const _StaggeredEntrance({required this.index, required this.child});

  @override
  Widget build(BuildContext context) {
    final delayMs = (index * 55).clamp(0, 300);
    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0, end: 1),
      duration: Duration(milliseconds: 300 + delayMs),
      curve: Curves.easeOutCubic,
      builder: (context, value, child) {
        return Opacity(
          opacity: value,
          child: Transform.translate(
            offset: Offset(0, (1 - value) * 16),
            child: child,
          ),
        );
      },
      child: child,
    );
  }
}

class PartnerHubScreen extends StatefulWidget {
  final VoidCallback? onBack;
  final VoidCallback? onOpenOrderTab;

  const PartnerHubScreen({
    super.key,
    this.onBack,
    this.onOpenOrderTab,
  });

  @override
  State<PartnerHubScreen> createState() => _PartnerHubScreenState();
}

class _PartnerHubScreenState extends State<PartnerHubScreen> {
  String? _activeSubView; // null | 'become_family' | 'see_family' | 'feedback'
  AgentModel? _selectedVisitForAdd;
  String? _selectedVisitNo;
  AgentModel? _addedPartnerSuccess;

  @override
  Widget build(BuildContext context) {
    if (_addedPartnerSuccess != null) {
      return PopScope(
        canPop: false,
        onPopInvokedWithResult: (didPop, _) {
          if (!didPop) {
            setState(() {
              _addedPartnerSuccess = null;
              _selectedVisitForAdd = null;
              _activeSubView = 'become_family';
            });
          }
        },
        child: PartnerAddedSuccessScreen(
          partner: _addedPartnerSuccess!,
          onBack: () => setState(() {
            _addedPartnerSuccess = null;
            _selectedVisitForAdd = null;
            _activeSubView = 'become_family';
          }),
          onOpenOrderTab: widget.onOpenOrderTab,
        ),
      );
    }
    if (_selectedVisitForAdd != null) {
      return PopScope(
        canPop: false,
        onPopInvokedWithResult: (didPop, _) {
          if (!didPop) setState(() => _selectedVisitForAdd = null);
        },
        child: AddPartnerDetailScreen(
          visit: _selectedVisitForAdd!,
          visitNo: _selectedVisitNo ?? '',
          onBack: () => setState(() => _selectedVisitForAdd = null),
          onSuccess: (partner) => setState(() {
            _addedPartnerSuccess = partner;
            _selectedVisitForAdd = null;
          }),
          onOpenOrderTab: widget.onOpenOrderTab,
        ),
      );
    }
    if (_activeSubView == 'become_family') {
      return PopScope(
        canPop: false,
        onPopInvokedWithResult: (didPop, _) {
          if (!didPop) setState(() => _activeSubView = null);
        },
        child: BecomeFamilyScreen(
          onBack: () => setState(() => _activeSubView = null),
          onOpenOrderTab: widget.onOpenOrderTab,
          onSelectVisit: (visit, visitNo) => setState(() {
            _selectedVisitForAdd = visit;
            _selectedVisitNo = visitNo;
          }),
        ),
      );
    }
    if (_activeSubView == 'see_family') {
      return PopScope(
        canPop: false,
        onPopInvokedWithResult: (didPop, _) {
          if (!didPop) setState(() => _activeSubView = null);
        },
        child: _SeeYourFamilyScreen(
          onBack: () => setState(() => _activeSubView = null),
          onOpenOrderTab: widget.onOpenOrderTab,
        ),
      );
    }
    if (_activeSubView == 'feedback') {
      return PopScope(
        canPop: false,
        onPopInvokedWithResult: (didPop, _) {
          if (!didPop) setState(() => _activeSubView = null);
        },
        child: _PartnerFeedbackScreen(
          onBack: () => setState(() => _activeSubView = null),
        ),
      );
    }

    final provider = context.watch<DistributorProvider>();
    final pendingVisitCount = provider.becomeFamilyEligibleVisits.length;
    final partnersCount = provider.partners.length;

    return RefreshIndicator(
      onRefresh: provider.refreshAll,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.only(bottom: 24),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Clean Toolbar matching MarketVisitHubScreen
            Container(
              width: double.infinity,
              padding: const EdgeInsets.fromLTRB(10, 6, 16, 14),
              decoration: const BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.vertical(bottom: Radius.circular(18)),
                border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0))),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  IconButton(
                    onPressed: widget.onBack ??
                        () {
                          if (Navigator.of(context).canPop()) {
                            Navigator.of(context).pop();
                          }
                        },
                    icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Color(0xFF334155), size: 18),
                    padding: EdgeInsets.zero,
                    constraints: const BoxConstraints(minWidth: 34, minHeight: 34),
                  ),
                  const SizedBox(width: 4),
                  Container(
                    width: 38,
                    height: 38,
                    decoration: BoxDecoration(
                      color: const Color(0xFFFEF2F2),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: const Icon(
                      Icons.person_add_alt_1_rounded,
                      color: Color(0xFFDC2626),
                      size: 21,
                    ),
                  ),
                  const SizedBox(width: 10),
                  const Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Add Partner',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 16.5,
                            fontWeight: FontWeight.w600,
                            color: Color(0xFF1E293B),
                          ),
                        ),
                        Text(
                          'Add new partners, manage your partner family and grow together.',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 11.5,
                            fontWeight: FontWeight.w400,
                            color: Color(0xFF64748B),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),

            Padding(
              padding: const EdgeInsets.fromLTRB(16, 18, 16, 0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // 01 BECOME FAMILY
                  _StaggeredEntrance(
                    index: 0,
                    child: _PartnerOptionCard(
                      number: '01',
                      title: 'BECOME FAMILY',
                      description:
                          'Register new partner or dealer. Select a visited shop and verify to become a part of Redyon family.',
                      icon: Icons.verified_user_rounded,
                      accentColor: const Color(0xFFDC2626),
                      badgeText: pendingVisitCount > 0 ? '$pendingVisitCount Visits' : null,
                      onTap: () => setState(() => _activeSubView = 'become_family'),
                    ),
                  ),
                  const SizedBox(height: 14),

                  // 02 SEE YOUR FAMILY
                  _StaggeredEntrance(
                    index: 1,
                    child: _PartnerOptionCard(
                      number: '02',
                      title: 'SEE YOUR FAMILY',
                      description:
                          'View your partner network in list or map view. Check details, status, performance and contact easily.',
                      icon: Icons.groups_rounded,
                      accentColor: const Color(0xFF2E5AAC),
                      badgeText: partnersCount > 0 ? '$partnersCount Partners' : null,
                      onTap: () => setState(() => _activeSubView = 'see_family'),
                    ),
                  ),
                  const SizedBox(height: 14),

                  // 03 FEEDBACK & REVIEW FROM FAMILY
                  _StaggeredEntrance(
                    index: 2,
                    child: _PartnerOptionCard(
                      number: '03',
                      title: 'FEEDBACK & REVIEW FROM FAMILY',
                      description:
                          'Collect feedback and reviews from your partners. Upload forms and help us serve you better.',
                      icon: Icons.rate_review_rounded,
                      accentColor: const Color(0xFF059669),
                      onTap: () => setState(() => _activeSubView = 'feedback'),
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

class _PartnerOptionCard extends StatelessWidget {
  final String number;
  final String title;
  final String description;
  final IconData icon;
  final Color accentColor;
  final String? badgeText;
  final VoidCallback onTap;

  const _PartnerOptionCard({
    required this.number,
    required this.title,
    required this.description,
    required this.icon,
    required this.accentColor,
    this.badgeText,
    required this.onTap,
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
          padding: const EdgeInsets.all(18),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: const Color(0xFFE2E8F0)),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.03),
                blurRadius: 10,
                offset: const Offset(0, 4),
              ),
            ],
          ),
          child: Row(
            children: [
              Container(
                width: 56,
                height: 56,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: accentColor.withValues(alpha: 0.1),
                  border: Border.all(color: accentColor.withValues(alpha: 0.25)),
                ),
                child: Icon(icon, color: accentColor, size: 28),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Text(
                          number,
                          style: TextStyle(
                            color: accentColor,
                            fontSize: 13,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        if (badgeText != null) ...[
                          const Spacer(),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                            decoration: BoxDecoration(
                              color: accentColor.withValues(alpha: 0.1),
                              borderRadius: BorderRadius.circular(999),
                            ),
                            child: Text(
                              badgeText!,
                              style: TextStyle(
                                color: accentColor,
                                fontSize: 10.5,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                          ),
                        ],
                      ],
                    ),
                    const SizedBox(height: 2),
                    Text(
                      title,
                      style: const TextStyle(
                        color: Color(0xFF1E293B),
                        fontSize: 13.5,
                        fontWeight: FontWeight.w700,
                        letterSpacing: 0.2,
                      ),
                    ),
                    Container(
                      width: 28,
                      height: 2,
                      margin: const EdgeInsets.symmetric(vertical: 5),
                      color: accentColor,
                    ),
                    Text(
                      description,
                      style: const TextStyle(
                        color: Color(0xFF64748B),
                        fontSize: 11.5,
                        fontWeight: FontWeight.w400,
                        height: 1.35,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 10),
              Container(
                width: 34,
                height: 34,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                  color: const Color(0xFFF8FAFC),
                ),
                child: Icon(Icons.arrow_forward_rounded, color: accentColor, size: 18),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _SeeYourFamilyScreen extends StatefulWidget {
  final VoidCallback? onBack;
  final VoidCallback? onOpenOrderTab;

  const _SeeYourFamilyScreen({this.onBack, this.onOpenOrderTab});

  @override
  State<_SeeYourFamilyScreen> createState() => _SeeYourFamilyScreenState();
}

class _SeeYourFamilyScreenState extends State<_SeeYourFamilyScreen> {
  final ScrollController _scrollController = ScrollController();
  Timer? _searchDebounce;

  bool _isMapView = false;
  final String _statusFilter = 'all';
  bool _showSearch = false;
  String _search = '';
  AgentModel? _selectedPartner;
  final MapController _mapController = MapController();
  double _currentZoom = 13.5;

  List<AgentModel> _apiPartners = [];
  int _currentPage = 1;
  bool _hasMore = false;
  bool _isInitialLoading = false;
  bool _isLoadingMore = false;
  bool _useApiPagination = false;

  bool _isActivePartner(AgentModel a) => !a.isDisabled;

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      final provider = context.read<DistributorProvider>();
      if (provider.isAuthenticated) {
        _useApiPagination = true;
        _fetchPartners(reset: true);
      }
    });
  }

  @override
  void dispose() {
    _searchDebounce?.cancel();
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_useApiPagination || _isLoadingMore || !_hasMore) return;
    if (_scrollController.position.pixels >= _scrollController.position.maxScrollExtent - 160) {
      _fetchPartners(reset: false);
    }
  }

  Future<void> _fetchPartners({required bool reset}) async {
    final provider = context.read<DistributorProvider>();
    if (!provider.isAuthenticated) return;

    if (reset) {
      setState(() {
        _isInitialLoading = true;
        _currentPage = 1;
      });
    } else {
      if (_isLoadingMore || !_hasMore) return;
      setState(() => _isLoadingMore = true);
    }

    try {
      final pageToLoad = reset ? 1 : _currentPage + 1;
      final res = await provider.api.getSeeYourFamilyPartners(
        page: pageToLoad,
        perPage: 10,
        search: _search,
        status: _statusFilter,
      );
      if (!mounted) return;
      setState(() {
        if (reset) {
          _apiPartners = res.items;
        } else {
          final existingIds = _apiPartners.map((e) => e.id).toSet();
          _apiPartners = [..._apiPartners, ...res.items.where((e) => !existingIds.contains(e.id))];
        }
        _currentPage = pageToLoad;
        _hasMore = res.hasMore;
        _isInitialLoading = false;
        _isLoadingMore = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _useApiPagination = false;
        _isInitialLoading = false;
        _isLoadingMore = false;
      });
    }
  }

  void _onSearchChanged(String val) {
    setState(() => _search = val.trim());
    if (_useApiPagination) {
      _searchDebounce?.cancel();
      _searchDebounce = Timer(const Duration(milliseconds: 350), () {
        if (mounted) _fetchPartners(reset: true);
      });
    }
  }

  String? _resolvePhotoUrl(String baseUrl, String? rawUrl) {
    if (rawUrl == null || rawUrl.isEmpty) return null;
    if (rawUrl.startsWith('http://') || rawUrl.startsWith('https://')) return rawUrl;
    final host = baseUrl.replaceFirst(RegExp(r'/api$'), '');
    return rawUrl.startsWith('/') ? '$host$rawUrl' : '$host/$rawUrl';
  }

  void _openPartnerDetailSheet(AgentModel partner, String? photoUrl) {
    final provider = context.read<DistributorProvider>();
    final addedAt = partner.partnerAddedAt ?? partner.createdAt ?? DateTime.now();
    final insidePhotoUrl = _resolvePhotoUrl(provider.api.baseUrl, partner.shopInsidePhotoUrl);
    final addressStr = [
      partner.address,
      partner.addressLine2,
      partner.city,
      partner.district,
      partner.state,
      partner.pincode,
    ].where((e) => e != null && e.trim().isNotEmpty).join(', ');

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      sheetAnimationStyle: const AnimationStyle(
        duration: Duration(milliseconds: 360),
        reverseDuration: Duration(milliseconds: 260),
      ),
      builder: (ctx) => Container(
        decoration: const BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
        ),
        padding: EdgeInsets.fromLTRB(18, 12, 18, MediaQuery.of(ctx).padding.bottom + 18),
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Center(
                child: Container(
                  width: 42,
                  height: 4,
                  decoration: BoxDecoration(
                    color: const Color(0xFFCBD5E1),
                    borderRadius: BorderRadius.circular(999),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              Row(
                children: [
                  ClipRRect(
                    borderRadius: BorderRadius.circular(14),
                    child: photoUrl != null
                        ? Image.network(
                            photoUrl,
                            width: 60,
                            height: 60,
                            fit: BoxFit.cover,
                            errorBuilder: (_, _, _) => _partnerAvatarFallback(),
                          )
                        : _partnerAvatarFallback(),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2.5),
                          decoration: BoxDecoration(
                            color: const Color(0xFFEFF6FF),
                            borderRadius: BorderRadius.circular(6),
                          ),
                          child: Text(
                            partner.partnerCode ?? partner.agentCode,
                            style: const TextStyle(
                              fontSize: 11.5,
                              fontWeight: FontWeight.w700,
                              color: Color(0xFF0052CC),
                            ),
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          partner.shopName,
                          style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700, color: Color(0xFF1E293B)),
                        ),
                        Text(
                          partner.ownerName,
                          style: const TextStyle(fontSize: 13, color: Color(0xFF64748B)),
                        ),
                      ],
                    ),
                  ),
                  IconButton(
                    tooltip: 'Download Partner Certificate',
                    onPressed: () {
                      final pId = partner.partnerCode ?? partner.agentCode;
                      PoPdfDownloader.downloadAndOpen(
                        context,
                        orderId: partner.id,
                        orderNumber: pId,
                        customUrl: provider.api.partnerCertificatePdfUrl(partner.id),
                        filePrefix: 'Partner_Certificate',
                        title: 'Downloading Certificate PDF...',
                      );
                    },
                    icon: const Icon(Icons.download_rounded, color: Color(0xFF1D4ED8), size: 22),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              const Divider(height: 1, color: Color(0xFFE2E8F0)),
              const SizedBox(height: 14),
              if (photoUrl != null || insidePhotoUrl != null) ...[
                Row(
                  children: [
                    if (photoUrl != null)
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text('Shop Outside Photo', style: TextStyle(fontSize: 10.5, color: Color(0xFF64748B), fontWeight: FontWeight.w600)),
                            const SizedBox(height: 5),
                            ClipRRect(
                              borderRadius: BorderRadius.circular(10),
                              child: Image.network(
                                photoUrl,
                                height: 84,
                                width: double.infinity,
                                fit: BoxFit.cover,
                                errorBuilder: (_, _, _) => Container(
                                  height: 84,
                                  color: const Color(0xFFF1F5F9),
                                  child: const Icon(Icons.broken_image_outlined, color: Color(0xFF94A3B8)),
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    if (photoUrl != null && insidePhotoUrl != null) const SizedBox(width: 10),
                    if (insidePhotoUrl != null)
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text('Shop Inside Photo', style: TextStyle(fontSize: 10.5, color: Color(0xFF64748B), fontWeight: FontWeight.w600)),
                            const SizedBox(height: 5),
                            ClipRRect(
                              borderRadius: BorderRadius.circular(10),
                              child: Image.network(
                                insidePhotoUrl,
                                height: 84,
                                width: double.infinity,
                                fit: BoxFit.cover,
                                errorBuilder: (_, _, _) => Container(
                                  height: 84,
                                  color: const Color(0xFFF1F5F9),
                                  child: const Icon(Icons.broken_image_outlined, color: Color(0xFF94A3B8)),
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                  ],
                ),
                const SizedBox(height: 12),
              ],
              Row(
                children: [
                  Expanded(
                    child: _InfoTile(icon: Icons.qr_code_2_rounded, label: 'Visit No.', value: partner.serialNumber1 ?? partner.agentCode),
                  ),
                  Expanded(
                    child: _InfoTile(icon: Icons.work_outline, label: 'Partner Type', value: partner.partnerType ?? 'Partner'),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(
                    child: _InfoTile(icon: Icons.phone_outlined, label: 'Primary Phone', value: partner.phone.isNotEmpty ? partner.phone : 'N/A'),
                  ),
                  if ((partner.secondaryPhone ?? '').trim().isNotEmpty)
                    Expanded(
                      child: _InfoTile(icon: Icons.phone_in_talk_outlined, label: 'Secondary Phone', value: partner.secondaryPhone!),
                    ),
                ],
              ),
              if ((partner.email ?? '').trim().isNotEmpty) ...[
                const SizedBox(height: 10),
                _InfoTile(icon: Icons.email_outlined, label: 'Email Address', value: partner.email!),
              ],
              if ((partner.aadhaarNumber ?? '').trim().isNotEmpty) ...[
                const SizedBox(height: 10),
                _InfoTile(icon: Icons.badge_outlined, label: 'Aadhaar Number', value: partner.aadhaarNumber!),
              ],
              const SizedBox(height: 10),
              _InfoTile(icon: Icons.location_on_outlined, label: 'Full Address', value: addressStr.isNotEmpty ? addressStr : 'N/A'),
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(
                    child: _InfoTile(icon: Icons.description_outlined, label: 'GST No.', value: (partner.gstNumber ?? '').isNotEmpty ? partner.gstNumber! : 'Not Provided'),
                  ),
                  Expanded(
                    child: _InfoTile(icon: Icons.credit_card_outlined, label: 'PAN No.', value: (partner.panNumber ?? '').isNotEmpty ? partner.panNumber! : 'Not Provided'),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              _InfoTile(icon: Icons.event_available_outlined, label: 'Added On', value: '${_fmtDate(addedAt)} • ${_fmtTime(addedAt)}'),
              const SizedBox(height: 18),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () => _launchCall(partner.phone),
                      icon: const Icon(Icons.phone_outlined, size: 16, color: Color(0xFF0052CC)),
                      label: const Text('CALL', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700)),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: const Color(0xFF0052CC),
                        side: const BorderSide(color: Color(0xFFCBD5E1)),
                        padding: const EdgeInsets.symmetric(vertical: 10),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () => _launchWhatsApp(partner.phone, partner.shopName),
                      icon: const Icon(Icons.chat_outlined, size: 16, color: Color(0xFF16A34A)),
                      label: const Text('WHATSAPP', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700)),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: const Color(0xFF16A34A),
                        side: const BorderSide(color: Color(0xFFBBF7D0)),
                        padding: const EdgeInsets.symmetric(vertical: 10),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: ElevatedButton.icon(
                      onPressed: () {
                        Navigator.of(ctx).pop();
                        Navigator.of(context).push(
                          _slideRoute(MakeOrderScreen(initialPartner: partner)),
                        );
                      },
                      icon: const Icon(Icons.shopping_cart_outlined, size: 16),
                      label: const Text('MAKE ORDER', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700)),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0052CC),
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 10),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _partnerAvatarFallback() {
    return Container(
      width: 60,
      height: 60,
      decoration: BoxDecoration(
        color: const Color(0xFFEFF6FF),
        borderRadius: BorderRadius.circular(14),
      ),
      child: const Icon(Icons.storefront_rounded, color: Color(0xFF2E5AAC), size: 28),
    );
  }

  Future<void> _launchCall(String phone) async {
    final clean = phone.replaceAll(RegExp(r'[^0-9+]'), '');
    if (clean.isEmpty) return;
    final uri = Uri.parse('tel:$clean');
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri);
    }
  }

  Future<void> _launchWhatsApp(String phone, String shopName) async {
    final digits = phone.replaceAll(RegExp(r'[^0-9]'), '');
    if (digits.isEmpty) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Phone number not available for WhatsApp')),
        );
      }
      return;
    }
    final waDigits = digits.length == 10 ? '91$digits' : digits;
    final msg = Uri.encodeComponent('Hello $shopName, reaching out from Redyon.');

    final nativeUri = Uri.parse('whatsapp://send?phone=$waDigits&text=$msg');
    final webUri = Uri.parse('https://wa.me/$waDigits?text=$msg');

    bool launched = false;
    try {
      launched = await launchUrl(nativeUri, mode: LaunchMode.externalApplication);
    } catch (_) {}

    if (!launched) {
      try {
        launched = await launchUrl(webUri, mode: LaunchMode.externalApplication);
      } catch (_) {}
    }

    if (!launched && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Could not open WhatsApp on this device')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final localPartners = provider.partners.where((p) {
      if (_statusFilter == 'active' && !_isActivePartner(p)) return false;
      if (_statusFilter == 'disabled' && _isActivePartner(p)) return false;
      if (_search.isNotEmpty) {
        final q = _search.toLowerCase();
        return p.shopName.toLowerCase().contains(q) ||
            p.ownerName.toLowerCase().contains(q) ||
            (p.partnerCode ?? '').toLowerCase().contains(q) ||
            (p.city ?? '').toLowerCase().contains(q);
      }
      return true;
    }).toList();

    final filtered = _useApiPagination ? _apiPartners : localPartners;

    final user = provider.user;
    final rawPoly = user?.coveragePolygon;
    final List<LatLng> polygonPoints = [];
    if (rawPoly != null) {
      for (final pt in rawPoly) {
        if (pt is Map) {
          final lat = (pt['lat'] as num?)?.toDouble();
          final lng = (pt['lng'] as num?)?.toDouble();
          if (lat != null && lng != null) polygonPoints.add(LatLng(lat, lng));
        }
      }
    }
    final hasPolygon = polygonPoints.length >= 3;
    final hubLat = user?.latitude;
    final hubLng = user?.longitude;
    final hubRadiusKm = user?.radiusKm ?? 50.0;

    final mapCenter = filtered.isNotEmpty
        ? LatLng(filtered.first.latitude, filtered.first.longitude)
        : (hubLat != null && hubLng != null ? LatLng(hubLat, hubLng) : provider.currentPosition);

    final content = Column(
      children: [
        if (widget.onBack != null)
          Container(
            width: double.infinity,
            padding: const EdgeInsets.fromLTRB(10, 4, 12, 6),
            decoration: const BoxDecoration(
              color: Colors.white,
              border: Border(bottom: BorderSide(color: Color(0xFFF1F5F9))),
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
                Expanded(
                  child: _showSearch
                      ? TextField(
                          autofocus: true,
                          onChanged: _onSearchChanged,
                          decoration: const InputDecoration(
                            hintText: 'Search partner name, ID, city...',
                            border: InputBorder.none,
                            isDense: true,
                          ),
                        )
                      : const Text(
                          'SEE YOUR FAMILY',
                          style: TextStyle(fontSize: 16, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                        ),
                ),
                IconButton(
                  icon: Icon(_showSearch ? Icons.close : Icons.search_rounded, color: const Color(0xFF334155)),
                  onPressed: () {
                    setState(() {
                      _showSearch = !_showSearch;
                      if (!_showSearch) {
                        _search = '';
                        if (_useApiPagination) _fetchPartners(reset: true);
                      }
                    });
                  },
                ),
              ],
            ),
          ),
        // Compact IN LIST | IN MAP Segmented Toggle
          Container(
            color: Colors.white,
            padding: const EdgeInsets.fromLTRB(16, 6, 16, 8),
            child: Container(
              height: 34,
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(9),
                border: Border.all(color: const Color(0xFFCBD5E1)),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: InkWell(
                      borderRadius: BorderRadius.circular(8),
                      onTap: () => setState(() => _isMapView = false),
                      child: Container(
                        alignment: Alignment.center,
                        decoration: BoxDecoration(
                          color: !_isMapView ? const Color(0xFF0052CC) : Colors.transparent,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Text(
                          'IN LIST',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: !_isMapView ? Colors.white : const Color(0xFF334155),
                          ),
                        ),
                      ),
                    ),
                  ),
                  Expanded(
                    child: InkWell(
                      borderRadius: BorderRadius.circular(8),
                      onTap: () => setState(() {
                        _isMapView = true;
                        _selectedPartner = null;
                      }),
                      child: Container(
                        alignment: Alignment.center,
                        decoration: BoxDecoration(
                          color: _isMapView ? const Color(0xFF0052CC) : Colors.transparent,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Text(
                          'IN MAP',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: _isMapView ? Colors.white : const Color(0xFF334155),
                          ),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
          const Divider(height: 1, color: Color(0xFFE2E8F0)),

          // Body: List View (with Skeleton + 10-per-page Preload) or Map View
          Expanded(
            child: !_isMapView
                ? (_isInitialLoading
                    ? const _BecomeFamilySkeletonList()
                    : RefreshIndicator(
                        onRefresh: () => _useApiPagination ? _fetchPartners(reset: true) : provider.refreshAll(),
                        child: filtered.isEmpty
                            ? ListView(
                                physics: const AlwaysScrollableScrollPhysics(),
                                children: const [
                                  SizedBox(height: 110),
                                  Padding(
                                    padding: EdgeInsets.all(28),
                                    child: Column(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Icon(Icons.groups_outlined, size: 52, color: Color(0xFF94A3B8)),
                                        SizedBox(height: 12),
                                        Text(
                                          'No partners found',
                                          style: TextStyle(fontSize: 15, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                                        ),
                                        SizedBox(height: 6),
                                        Text(
                                          'Add partners from Partner > Become Family to see them here.',
                                          textAlign: TextAlign.center,
                                          style: TextStyle(fontSize: 12.5, color: Color(0xFF64748B)),
                                        ),
                                      ],
                                    ),
                                  ),
                                ],
                              )
                            : ListView.separated(
                                controller: _scrollController,
                                physics: const AlwaysScrollableScrollPhysics(),
                                padding: const EdgeInsets.all(14),
                                itemCount: filtered.length + (_isLoadingMore ? 1 : 0),
                                separatorBuilder: (_, _) => const SizedBox(height: 10),
                                itemBuilder: (context, index) {
                                  if (index >= filtered.length) {
                                    return const _BecomeFamilyPreloadTile();
                                  }
                                  final partner = filtered[index];
                                  final photoUrl = _resolvePhotoUrl(provider.api.baseUrl, partner.shopPhotoUrl);
                                  final partnerId = partner.partnerCode ?? partner.agentCode;
                                  return _StaggeredEntrance(
                                    index: index,
                                    child: Material(
                                      color: Colors.white,
                                      borderRadius: BorderRadius.circular(14),
                                      child: InkWell(
                                        borderRadius: BorderRadius.circular(14),
                                        onTap: () => _openPartnerDetailSheet(partner, photoUrl),
                                        child: Container(
                                          padding: const EdgeInsets.all(12),
                                          decoration: BoxDecoration(
                                            borderRadius: BorderRadius.circular(14),
                                            border: Border.all(color: const Color(0xFFE2E8F0)),
                                          ),
                                          child: Row(
                                            children: [
                                              ClipRRect(
                                                borderRadius: BorderRadius.circular(12),
                                                child: photoUrl != null
                                                    ? Image.network(
                                                        photoUrl,
                                                        width: 50,
                                                        height: 50,
                                                        fit: BoxFit.cover,
                                                        errorBuilder: (_, _, _) => Container(
                                                          width: 50,
                                                          height: 50,
                                                          color: const Color(0xFFEFF6FF),
                                                          child: const Icon(Icons.storefront_rounded, color: Color(0xFF2E5AAC), size: 24),
                                                        ),
                                                      )
                                                    : Container(
                                                        width: 50,
                                                        height: 50,
                                                        decoration: BoxDecoration(
                                                          color: const Color(0xFFEFF6FF),
                                                          borderRadius: BorderRadius.circular(12),
                                                        ),
                                                        child: const Icon(Icons.storefront_rounded, color: Color(0xFF2E5AAC), size: 24),
                                                      ),
                                              ),
                                              const SizedBox(width: 12),
                                              Expanded(
                                                child: Column(
                                                  crossAxisAlignment: CrossAxisAlignment.start,
                                                  children: [
                                                    Container(
                                                      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                                      decoration: BoxDecoration(
                                                        color: const Color(0xFFEFF6FF),
                                                        borderRadius: BorderRadius.circular(5),
                                                      ),
                                                      child: Text(
                                                        partnerId,
                                                        style: const TextStyle(
                                                          fontSize: 10.5,
                                                          fontWeight: FontWeight.w700,
                                                          color: Color(0xFF0052CC),
                                                        ),
                                                      ),
                                                    ),
                                                    const SizedBox(height: 4),
                                                    Text(
                                                      partner.shopName,
                                                      maxLines: 1,
                                                      overflow: TextOverflow.ellipsis,
                                                      style: const TextStyle(
                                                        fontSize: 14.5,
                                                        fontWeight: FontWeight.w600,
                                                        color: Color(0xFF1E293B),
                                                      ),
                                                    ),
                                                    Text(
                                                      partner.ownerName,
                                                      maxLines: 1,
                                                      overflow: TextOverflow.ellipsis,
                                                      style: const TextStyle(
                                                        fontSize: 12,
                                                        color: Color(0xFF64748B),
                                                      ),
                                                    ),
                                                  ],
                                                ),
                                              ),
                                              const SizedBox(width: 8),
                                              OutlinedButton.icon(
                                                onPressed: () => _openPartnerDetailSheet(partner, photoUrl),
                                                icon: const Icon(Icons.visibility_outlined, size: 15),
                                                label: const Text(
                                                  'View',
                                                  style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700),
                                                ),
                                                style: OutlinedButton.styleFrom(
                                                  foregroundColor: const Color(0xFF0052CC),
                                                  side: const BorderSide(color: Color(0xFF93C5FD)),
                                                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                                                  minimumSize: Size.zero,
                                                  tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                      ),
                                    ),
                                  );
                                },
                              ),
                      ))
                : Stack(
                    children: [
                      FlutterMap(
                        mapController: _mapController,
                        options: MapOptions(
                          initialCenter: mapCenter,
                          initialZoom: hasPolygon ? 9.8 : 12.5,
                          initialCameraFit: hasPolygon
                              ? CameraFit.bounds(
                                  bounds: LatLngBounds.fromPoints(polygonPoints),
                                  padding: const EdgeInsets.all(28),
                                )
                              : null,
                          onTap: (_, _) => setState(() => _selectedPartner = null),
                        ),
                        children: [
                          TileLayer(
                            urlTemplate: 'https://mt{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}',
                            subdomains: const ['0', '1', '2', '3'],
                            userAgentPackageName: 'com.redyon.app',
                          ),
                          // Distributor Territory Draw (Polygon or Radius Circle)
                          if (hasPolygon)
                            PolygonLayer(
                              polygons: [
                                Polygon(
                                  points: polygonPoints,
                                  color: const Color(0xFFDC2626).withValues(alpha: 0.14),
                                  borderColor: const Color(0xFFDC2626),
                                  borderStrokeWidth: 2.5,
                                ),
                              ],
                            )
                          else if (hubLat != null && hubLng != null)
                            CircleLayer(
                              circles: [
                                CircleMarker(
                                  point: LatLng(hubLat, hubLng),
                                  radius: hubRadiusKm * 1000.0,
                                  useRadiusInMeter: true,
                                  color: const Color(0xFFDC2626).withValues(alpha: 0.08),
                                  borderColor: const Color(0xFFDC2626).withValues(alpha: 0.75),
                                  borderStrokeWidth: 2.0,
                                ),
                              ],
                            ),
                          MarkerLayer(
                            markers: [
                              // Distributor Hub Dot
                              if (hubLat != null && hubLng != null)
                                Marker(
                                  point: LatLng(hubLat, hubLng),
                                  width: 28,
                                  height: 28,
                                  child: Container(
                                    decoration: BoxDecoration(
                                      shape: BoxShape.circle,
                                      color: const Color(0xFF0F172A).withValues(alpha: 0.2),
                                    ),
                                    child: Center(
                                      child: Container(
                                        width: 13,
                                        height: 13,
                                        decoration: BoxDecoration(
                                          shape: BoxShape.circle,
                                          color: const Color(0xFF0F172A),
                                          border: Border.all(color: Colors.white, width: 2.5),
                                        ),
                                      ),
                                    ),
                                  ),
                                ),
                              // All Partner Pins as compact GREEN dots
                              ...filtered.map((partner) {
                                final isSelected = _selectedPartner?.id == partner.id;
                                return Marker(
                                  point: LatLng(partner.latitude, partner.longitude),
                                  width: isSelected ? 34 : 26,
                                  height: isSelected ? 34 : 26,
                                  child: GestureDetector(
                                    onTap: () => setState(() => _selectedPartner = partner),
                                    child: Container(
                                      decoration: BoxDecoration(
                                        shape: BoxShape.circle,
                                        color: const Color(0xFF16A34A).withValues(alpha: isSelected ? 0.30 : 0.18),
                                      ),
                                      child: Center(
                                        child: Container(
                                          width: isSelected ? 18 : 14,
                                          height: isSelected ? 18 : 14,
                                          decoration: BoxDecoration(
                                            shape: BoxShape.circle,
                                            color: const Color(0xFF16A34A),
                                            border: Border.all(
                                              color: isSelected ? const Color(0xFF0052CC) : Colors.white,
                                              width: isSelected ? 2.5 : 2,
                                            ),
                                            boxShadow: [
                                              BoxShadow(
                                                color: Colors.black.withValues(alpha: 0.25),
                                                blurRadius: 4,
                                                offset: const Offset(0, 1),
                                              ),
                                            ],
                                          ),
                                        ),
                                      ),
                                    ),
                                  ),
                                );
                              }),
                            ],
                          ),
                        ],
                      ),

                      // Right-side Map Controls (Recenter, +, -)
                      Positioned(
                        right: 12,
                        top: 120,
                        child: Column(
                          children: [
                            _MapControlBtn(
                              icon: Icons.my_location_rounded,
                              onTap: () {
                                _mapController.move(mapCenter, _currentZoom);
                              },
                            ),
                            const SizedBox(height: 8),
                            _MapControlBtn(
                              icon: Icons.add,
                              onTap: () {
                                _currentZoom = (_currentZoom + 1).clamp(4.0, 19.0);
                                _mapController.move(_mapController.camera.center, _currentZoom);
                              },
                            ),
                            const SizedBox(height: 4),
                            _MapControlBtn(
                              icon: Icons.remove,
                              onTap: () {
                                _currentZoom = (_currentZoom - 1).clamp(4.0, 19.0);
                                _mapController.move(_mapController.camera.center, _currentZoom);
                              },
                            ),
                          ],
                        ),
                      ),

                      // Bottom Selected Partner Card + Info Strip
                      Positioned(
                        left: 0,
                        right: 0,
                        bottom: 0,
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            if (_selectedPartner != null)
                              _SelectedPartnerMapCard(
                                partner: _selectedPartner!,
                                isActive: _isActivePartner(_selectedPartner!),
                                onClose: () => setState(() => _selectedPartner = null),
                                onCall: () => _launchCall(_selectedPartner!.phone),
                                onWhatsApp: () => _launchWhatsApp(
                                  _selectedPartner!.phone,
                                  _selectedPartner!.shopName,
                                ),
                                onMakeOrder: () {
                                  final partner = _selectedPartner!;
                                  Navigator.of(context).push(
                                    _slideRoute(MakeOrderScreen(initialPartner: partner)),
                                  );
                                },
                              ),
                            Container(
                              width: double.infinity,
                              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                              color: const Color(0xFFEFF6FF),
                              child: Row(
                                children: [
                                  const Icon(Icons.info_outline_rounded, size: 17, color: Color(0xFF2E5AAC)),
                                  const SizedBox(width: 8),
                                  const Expanded(
                                    child: Text(
                                      'Tap on any pin to view partner details',
                                      style: TextStyle(fontSize: 11.5, color: Color(0xFF334155)),
                                    ),
                                  ),
                                  Text(
                                    _statusFilter == 'all'
                                        ? 'Showing all partners'
                                        : (_statusFilter == 'active'
                                            ? 'Showing active'
                                            : 'Showing inactive'),
                                    style: const TextStyle(
                                      fontSize: 11.5,
                                      fontWeight: FontWeight.w600,
                                      color: Color(0xFF1E293B),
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
          ),
        ],
      );

    if (widget.onBack != null) {
      return content;
    }
    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        elevation: 0.5,
        title: const Text(
          'SEE YOUR FAMILY',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
        ),
      ),
      body: content,
    );
  }
}

class _MapControlBtn extends StatelessWidget {
  final IconData icon;
  final VoidCallback onTap;

  const _MapControlBtn({required this.icon, required this.onTap});

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white,
      elevation: 2,
      borderRadius: BorderRadius.circular(10),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(10),
        child: SizedBox(
          width: 40,
          height: 40,
          child: Icon(icon, size: 20, color: const Color(0xFF334155)),
        ),
      ),
    );
  }
}

class _SelectedPartnerMapCard extends StatelessWidget {
  final AgentModel partner;
  final bool isActive;
  final VoidCallback onClose;
  final VoidCallback onCall;
  final VoidCallback onWhatsApp;
  final VoidCallback onMakeOrder;

  const _SelectedPartnerMapCard({
    required this.partner,
    required this.isActive,
    required this.onClose,
    required this.onCall,
    required this.onWhatsApp,
    required this.onMakeOrder,
  });

  @override
  Widget build(BuildContext context) {
    final addressStr = [partner.address, partner.city, partner.pincode]
        .where((e) => e != null && e.trim().isNotEmpty)
        .join(', ');

    return Container(
      margin: const EdgeInsets.fromLTRB(12, 0, 12, 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.12),
            blurRadius: 14,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: isActive ? const Color(0xFFF0FDF4) : const Color(0xFFFFFBEB),
                ),
                child: Icon(
                  Icons.storefront_outlined,
                  color: isActive ? const Color(0xFF16A34A) : const Color(0xFFD97706),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      partner.shopName,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                    ),
                    const SizedBox(height: 2),
                    RichText(
                      text: TextSpan(
                        style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                        children: [
                          const TextSpan(text: 'Partner ID : '),
                          TextSpan(
                            text: partner.partnerCode ?? partner.agentCode,
                            style: const TextStyle(color: Color(0xFF0052CC), fontWeight: FontWeight.w700),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      partner.ownerName,
                      style: const TextStyle(fontSize: 12.5, color: Color(0xFF334155)),
                    ),
                    const SizedBox(height: 3),
                    Row(
                      children: [
                        const Icon(Icons.location_on_outlined, size: 13, color: Color(0xFF64748B)),
                        const SizedBox(width: 3),
                        Expanded(
                          child: Text(
                            addressStr,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 6),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                decoration: BoxDecoration(
                  color: isActive ? const Color(0xFFDCFCE7) : const Color(0xFFFEF3C7),
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  isActive ? 'Active' : 'Inactive',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                    color: isActive ? const Color(0xFF15803D) : const Color(0xFFB45309),
                  ),
                ),
              ),
              const SizedBox(width: 4),
              InkWell(
                onTap: onClose,
                child: const Icon(Icons.close, size: 18, color: Color(0xFF64748B)),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: onCall,
                  icon: const Icon(Icons.phone_outlined, size: 15, color: Color(0xFF0052CC)),
                  label: const Text('CALL', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700)),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: const Color(0xFF0052CC),
                    side: const BorderSide(color: Color(0xFFCBD5E1)),
                    padding: const EdgeInsets.symmetric(vertical: 8),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: onWhatsApp,
                  icon: const Icon(Icons.chat_outlined, size: 15, color: Color(0xFF16A34A)),
                  label: const Text('WHATSAPP', style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700)),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: const Color(0xFF16A34A),
                    side: const BorderSide(color: Color(0xFFBBF7D0)),
                    padding: const EdgeInsets.symmetric(vertical: 8),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: onMakeOrder,
                  icon: const Icon(Icons.shopping_cart_outlined, size: 15, color: Color(0xFF0052CC)),
                  label: const Text('MAKE ORDER', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w700)),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: const Color(0xFF0052CC),
                    side: const BorderSide(color: Color(0xFF93C5FD)),
                    padding: const EdgeInsets.symmetric(vertical: 8),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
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

/// Screen 2: BECOME FAMILY — Lists Market Visits ready to be added as Partners.
class BecomeFamilyScreen extends StatefulWidget {
  final VoidCallback? onBack;
  final VoidCallback? onOpenOrderTab;
  final void Function(AgentModel visit, String visitNo)? onSelectVisit;

  const BecomeFamilyScreen({
    super.key,
    this.onBack,
    this.onOpenOrderTab,
    this.onSelectVisit,
  });

  @override
  State<BecomeFamilyScreen> createState() => _BecomeFamilyScreenState();
}

class _BecomeFamilyScreenState extends State<BecomeFamilyScreen> {
  final ScrollController _scrollController = ScrollController();
  Timer? _searchDebounce;

  String _search = '';
  DateTime? _fromDate;
  DateTime? _toDate;

  List<AgentModel> _apiVisits = [];
  int _currentPage = 1;
  bool _hasMore = false;
  bool _isInitialLoading = false;
  bool _isLoadingMore = false;
  bool _useApiPagination = false;

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      final provider = context.read<DistributorProvider>();
      if (provider.isAuthenticated) {
        _useApiPagination = true;
        _fetchVisits(reset: true);
      }
    });
  }

  @override
  void dispose() {
    _searchDebounce?.cancel();
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_useApiPagination || _isLoadingMore || !_hasMore) return;
    if (_scrollController.position.pixels >= _scrollController.position.maxScrollExtent - 160) {
      _fetchVisits(reset: false);
    }
  }

  Future<void> _fetchVisits({required bool reset}) async {
    final provider = context.read<DistributorProvider>();
    if (!provider.isAuthenticated) return;

    if (reset) {
      setState(() {
        _isInitialLoading = true;
        _currentPage = 1;
      });
    } else {
      if (_isLoadingMore || !_hasMore) return;
      setState(() => _isLoadingMore = true);
    }

    try {
      final pageToLoad = reset ? 1 : _currentPage + 1;
      final res = await provider.api.getBecomeFamilyVisits(
        page: pageToLoad,
        perPage: 10,
        search: _search,
        fromDate: _fromDate,
        toDate: _toDate,
      );
      if (!mounted) return;
      setState(() {
        if (reset) {
          _apiVisits = res.items;
        } else {
          final existingIds = _apiVisits.map((e) => e.id).toSet();
          _apiVisits = [..._apiVisits, ...res.items.where((e) => !existingIds.contains(e.id))];
        }
        _currentPage = pageToLoad;
        _hasMore = res.hasMore;
        _isInitialLoading = false;
        _isLoadingMore = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _useApiPagination = false;
        _isInitialLoading = false;
        _isLoadingMore = false;
      });
    }
  }

  void _onSearchChanged(String val) {
    setState(() => _search = val.trim());
    if (_useApiPagination) {
      _searchDebounce?.cancel();
      _searchDebounce = Timer(const Duration(milliseconds: 350), () {
        if (mounted) _fetchVisits(reset: true);
      });
    }
  }

  List<AgentModel> _filterVisits(List<AgentModel> visits) {
    return visits.where((v) {
      if (_search.isNotEmpty) {
        final q = _search.toLowerCase();
        final visitNo = _formatVisitNo(v).toLowerCase();
        final matches = v.shopName.toLowerCase().contains(q) ||
            v.ownerName.toLowerCase().contains(q) ||
            (v.city ?? '').toLowerCase().contains(q) ||
            visitNo.contains(q);
        if (!matches) return false;
      }

      if (_fromDate != null || _toDate != null) {
        final dt = v.createdAt;
        if (dt == null) return false;
        final d = DateTime(dt.year, dt.month, dt.day);
        if (_fromDate != null) {
          final from = DateTime(_fromDate!.year, _fromDate!.month, _fromDate!.day);
          if (d.isBefore(from)) return false;
        }
        if (_toDate != null) {
          final to = DateTime(_toDate!.year, _toDate!.month, _toDate!.day);
          if (d.isAfter(to)) return false;
        }
      }
      return true;
    }).toList();
  }

  Future<void> _openDateFilterSheet() async {
    DateTime? tempFrom = _fromDate;
    DateTime? tempTo = _toDate;

    await showModalBottomSheet<void>(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(18)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) => Padding(
          padding: const EdgeInsets.fromLTRB(18, 16, 18, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text(
                    'Filter by Custom Date',
                    style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w700, color: Color(0xFF1E293B)),
                  ),
                  TextButton(
                    onPressed: () {
                      setState(() {
                        _fromDate = null;
                        _toDate = null;
                      });
                      Navigator.of(ctx).pop();
                      if (_useApiPagination) _fetchVisits(reset: true);
                    },
                    child: const Text('Clear'),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () async {
                        final picked = await showDatePicker(
                          context: ctx,
                          initialDate: tempFrom ?? DateTime.now(),
                          firstDate: DateTime(2020),
                          lastDate: DateTime.now().add(const Duration(days: 1)),
                        );
                        if (picked != null) setSheetState(() => tempFrom = picked);
                      },
                      icon: const Icon(Icons.calendar_today_outlined, size: 16),
                      label: Text(
                        tempFrom != null ? _fmtDate(tempFrom!) : 'From Date',
                        style: const TextStyle(fontSize: 12.5),
                      ),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () async {
                        final picked = await showDatePicker(
                          context: ctx,
                          initialDate: tempTo ?? tempFrom ?? DateTime.now(),
                          firstDate: DateTime(2020),
                          lastDate: DateTime.now().add(const Duration(days: 1)),
                        );
                        if (picked != null) setSheetState(() => tempTo = picked);
                      },
                      icon: const Icon(Icons.calendar_today_outlined, size: 16),
                      label: Text(
                        tempTo != null ? _fmtDate(tempTo!) : 'To Date',
                        style: const TextStyle(fontSize: 12.5),
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              SizedBox(
                width: double.infinity,
                height: 44,
                child: ElevatedButton(
                  onPressed: () {
                    setState(() {
                      _fromDate = tempFrom;
                      _toDate = tempTo;
                    });
                    Navigator.of(ctx).pop();
                    if (_useApiPagination) _fetchVisits(reset: true);
                  },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF0052CC),
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                  child: const Text('Apply Date Filter', style: TextStyle(fontWeight: FontWeight.w700)),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  String _formatVisitNo(AgentModel a) {
    final dt = a.createdAt ?? DateTime.now();
    final d = dt.day.toString().padLeft(2, '0');
    final m = dt.month.toString().padLeft(2, '0');
    final y = (dt.year % 100).toString().padLeft(2, '0');
    final seq = a.id.toString().padLeft(3, '0');
    return 'VST-$d$m$y-$seq';
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final allUnconverted = _useApiPagination ? _apiVisits : provider.becomeFamilyEligibleVisits;
    final filtered = _useApiPagination ? _apiVisits : _filterVisits(allUnconverted);

    final bodyContent = Column(
      children: [
        if (widget.onBack != null)
          Container(
            width: double.infinity,
            padding: const EdgeInsets.fromLTRB(10, 6, 16, 10),
            decoration: const BoxDecoration(
              color: Colors.white,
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
                const Text(
                  'BECOME FAMILY',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                ),
              ],
            ),
          ),
        // Unified Search + Settings/Filter Icon Bar (No Today/Weekly/Monthly/6 Months tabs)
          Container(
            color: Colors.white,
            padding: const EdgeInsets.fromLTRB(14, 10, 14, 12),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  height: 44,
                  decoration: BoxDecoration(
                    color: const Color(0xFFF8FAFC),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  child: Row(
                    children: [
                      const SizedBox(width: 12),
                      const Icon(Icons.search_rounded, size: 20, color: Color(0xFF64748B)),
                      const SizedBox(width: 8),
                      Expanded(
                        child: TextField(
                          onChanged: _onSearchChanged,
                          decoration: const InputDecoration(
                            hintText: 'Search shop, owner, visit no...',
                            hintStyle: TextStyle(fontSize: 13, color: Color(0xFF94A3B8)),
                            border: InputBorder.none,
                            isDense: true,
                          ),
                        ),
                      ),
                      Container(height: 22, width: 1, color: const Color(0xFFE2E8F0)),
                      IconButton(
                        tooltip: 'Filter by Date',
                        onPressed: _openDateFilterSheet,
                        icon: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(
                              Icons.tune_rounded,
                              size: 20,
                              color: (_fromDate != null || _toDate != null)
                                  ? const Color(0xFF0052CC)
                                  : const Color(0xFF475569),
                            ),
                            if (_fromDate != null || _toDate != null) ...[
                              const SizedBox(width: 3),
                              Container(
                                width: 6,
                                height: 6,
                                decoration: const BoxDecoration(
                                  shape: BoxShape.circle,
                                  color: Color(0xFF0052CC),
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                if (_fromDate != null || _toDate != null) ...[
                  const SizedBox(height: 8),
                  Chip(
                    label: Text(
                      'Date: ${_fromDate != null ? _fmtDate(_fromDate!) : '...'} → ${_toDate != null ? _fmtDate(_toDate!) : '...'}',
                      style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600, color: Color(0xFF1D4ED8)),
                    ),
                    backgroundColor: const Color(0xFFEFF6FF),
                    deleteIcon: const Icon(Icons.close, size: 16, color: Color(0xFF1D4ED8)),
                    onDeleted: () {
                      setState(() {
                        _fromDate = null;
                        _toDate = null;
                      });
                      if (_useApiPagination) _fetchVisits(reset: true);
                    },
                  ),
                ],
              ],
            ),
          ),
          const Divider(height: 1, color: Color(0xFFE2E8F0)),

          // Visit List (Green Visits only) with Initial Skeleton & Scroll Preload (10 per page)
          Expanded(
            child: _isInitialLoading
                ? const _BecomeFamilySkeletonList()
                : RefreshIndicator(
                    onRefresh: () => _useApiPagination ? _fetchVisits(reset: true) : provider.refreshAll(),
                    child: filtered.isEmpty
                        ? ListView(
                            physics: const AlwaysScrollableScrollPhysics(),
                            children: [
                              const SizedBox(height: 110),
                              Padding(
                                padding: const EdgeInsets.all(28),
                                child: Column(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    const Icon(Icons.storefront_outlined, size: 52, color: Color(0xFF94A3B8)),
                                    const SizedBox(height: 12),
                                    Text(
                                      allUnconverted.isEmpty
                                          ? 'No Green Visits to add as Partner'
                                          : 'No Green Visits match your filter',
                                      textAlign: TextAlign.center,
                                      style: const TextStyle(
                                        fontSize: 15,
                                        fontWeight: FontWeight.w600,
                                        color: Color(0xFF1E293B),
                                      ),
                                    ),
                                    const SizedBox(height: 6),
                                    Text(
                                      allUnconverted.isEmpty
                                          ? 'Complete a Green Market Visit first, then come here to add the shop as a Partner.'
                                          : 'Try clearing the search or custom date filter.',
                                      textAlign: TextAlign.center,
                                      style: const TextStyle(fontSize: 12.5, color: Color(0xFF64748B)),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          )
                        : ListView.separated(
                            controller: _scrollController,
                            physics: const AlwaysScrollableScrollPhysics(),
                            padding: const EdgeInsets.all(14),
                            itemCount: filtered.length + (_isLoadingMore ? 1 : 0),
                            separatorBuilder: (_, _) => const SizedBox(height: 12),
                            itemBuilder: (context, index) {
                              if (index >= filtered.length) {
                                return const _BecomeFamilyPreloadTile();
                              }
                              final visit = filtered[index];
                        final visitNo = _formatVisitNo(visit);
                        final dt = visit.createdAt ?? DateTime.now();
                        final dateStr = _fmtDate(dt);
                        final timeStr = _fmtTime(dt);
                        final locationStr = [visit.city, visit.state]
                            .where((e) => e != null && e.trim().isNotEmpty)
                            .join(', ');

                        return Container(
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(14),
                            border: Border.all(color: const Color(0xFFE2E8F0)),
                            boxShadow: [
                              BoxShadow(
                                color: Colors.black.withValues(alpha: 0.02),
                                blurRadius: 8,
                                offset: const Offset(0, 2),
                              ),
                            ],
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              // Top Row: Visit ID + Date & Time
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3.5),
                                    decoration: BoxDecoration(
                                      color: const Color(0xFFEFF6FF),
                                      borderRadius: BorderRadius.circular(6),
                                    ),
                                    child: Text(
                                      visitNo,
                                      style: const TextStyle(
                                        color: Color(0xFF2E5AAC),
                                        fontSize: 11,
                                        fontWeight: FontWeight.w700,
                                      ),
                                    ),
                                  ),
                                  Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      const Icon(Icons.schedule_rounded, size: 13, color: Color(0xFF64748B)),
                                      const SizedBox(width: 4),
                                      Text(
                                        '$dateStr • $timeStr',
                                        style: const TextStyle(
                                          color: Color(0xFF475569),
                                          fontSize: 11,
                                          fontWeight: FontWeight.w500,
                                        ),
                                      ),
                                    ],
                                  ),
                                ],
                              ),
                              const SizedBox(height: 11),

                              // Shop Info Row
                              Row(
                                children: [
                                  Container(
                                    width: 42,
                                    height: 42,
                                    decoration: const BoxDecoration(
                                      shape: BoxShape.circle,
                                      color: Color(0xFFF0FDF4),
                                    ),
                                    child: const Icon(
                                      Icons.storefront_outlined,
                                      color: Color(0xFF16A34A),
                                      size: 21,
                                    ),
                                  ),
                                  const SizedBox(width: 11),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          visit.shopName,
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(
                                            fontSize: 14.5,
                                            fontWeight: FontWeight.w600,
                                            color: Color(0xFF1E293B),
                                          ),
                                        ),
                                        const SizedBox(height: 2),
                                        Text(
                                          visit.ownerName,
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(
                                            fontSize: 12,
                                            color: Color(0xFF64748B),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                              const Padding(
                                padding: EdgeInsets.symmetric(vertical: 10),
                                child: Divider(height: 1, color: Color(0xFFF1F5F9)),
                              ),

                              // Bottom Row: Location + Compact + ADD PARTNER Button
                              Row(
                                children: [
                                  const Icon(Icons.location_on_outlined, size: 14, color: Color(0xFF64748B)),
                                  const SizedBox(width: 4),
                                  Expanded(
                                    child: Text(
                                      locationStr.isNotEmpty ? locationStr : visit.address,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(fontSize: 11.5, color: Color(0xFF475569)),
                                    ),
                                  ),
                                  const SizedBox(width: 10),
                                  OutlinedButton.icon(
                                    onPressed: () {
                                      if (widget.onSelectVisit != null) {
                                        widget.onSelectVisit!(visit, visitNo);
                                      } else {
                                        Navigator.of(context).push(
                                          _slideRoute(
                                            AddPartnerDetailScreen(
                                              visit: visit,
                                              visitNo: visitNo,
                                              onOpenOrderTab: widget.onOpenOrderTab,
                                            ),
                                          ),
                                        );
                                      }
                                    },
                                    icon: const Icon(Icons.add, size: 14),
                                    label: const Text(
                                      'ADD PARTNER',
                                      style: TextStyle(fontWeight: FontWeight.w700, fontSize: 10.5),
                                    ),
                                    style: OutlinedButton.styleFrom(
                                      foregroundColor: const Color(0xFF2E5AAC),
                                      side: const BorderSide(color: Color(0xFF93C5FD)),
                                      backgroundColor: const Color(0xFFF8FAFC),
                                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                                      minimumSize: Size.zero,
                                      tapTargetSize: MaterialTapTargetSize.shrinkWrap,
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
          ),

          // Bottom Info Banner
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            color: const Color(0xFFEFF6FF),
            child: const Row(
              children: [
                Icon(Icons.info_outline_rounded, size: 18, color: Color(0xFF2E5AAC)),
                SizedBox(width: 8),
                Expanded(
                  child: Text(
                    'Add partner to grow your partner family and strengthen your network.',
                    style: TextStyle(fontSize: 11.5, color: Color(0xFF1E3A8A)),
                  ),
                ),
              ],
            ),
          ),
        ],
      );

    if (widget.onBack != null) {
      return bodyContent;
    }
    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        elevation: 0.5,
        title: const Text(
          'BECOME FAMILY',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
        ),
      ),
      body: bodyContent,
    );
  }
}

/// Screen 3: ADD PARTNER Detail Screen
class AddPartnerDetailScreen extends StatefulWidget {
  final AgentModel visit;
  final String visitNo;
  final VoidCallback? onBack;
  final void Function(AgentModel partner)? onSuccess;
  final VoidCallback? onOpenOrderTab;

  const AddPartnerDetailScreen({
    super.key,
    required this.visit,
    required this.visitNo,
    this.onBack,
    this.onSuccess,
    this.onOpenOrderTab,
  });

  @override
  State<AddPartnerDetailScreen> createState() => _AddPartnerDetailScreenState();
}

class _AddPartnerDetailScreenState extends State<AddPartnerDetailScreen> {
  String _partnerType = 'Partner';
  bool _submitting = false;

  Future<void> _confirmAddPartner() async {
    if (_submitting) return;
    setState(() => _submitting = true);

    try {
      final updated = await context.read<DistributorProvider>().convertToPartner(
            widget.visit,
            partnerType: _partnerType,
          );
      if (!mounted) return;
      if (widget.onSuccess != null) {
        widget.onSuccess!(updated);
      } else {
        Navigator.of(context).pushReplacement(
          _slideRoute(
            PartnerAddedSuccessScreen(
              partner: updated,
              onOpenOrderTab: widget.onOpenOrderTab,
            ),
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      setState(() => _submitting = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Failed to add partner: $e')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final v = widget.visit;
    final dt = v.createdAt ?? DateTime.now();
    final dateStr = _fmtDate(dt);
    final notesText = v.discussions.isNotEmpty
        ? v.discussions.last.message
        : 'Visited shop and verified details on field.';

    final detailBody = Column(
      children: [
        if (widget.onBack != null)
          Container(
            width: double.infinity,
            padding: const EdgeInsets.fromLTRB(10, 6, 16, 10),
            decoration: const BoxDecoration(
              color: Colors.white,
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
                const Text(
                  'ADD PARTNER',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                ),
              ],
            ),
          ),
        Expanded(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(14),
            child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Main Shop Header Card
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: const Color(0xFFE2E8F0)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Container(
                              width: 46,
                              height: 46,
                              decoration: const BoxDecoration(
                                shape: BoxShape.circle,
                                color: Color(0xFFF0FDF4),
                              ),
                              child: const Icon(
                                Icons.storefront_outlined,
                                color: Color(0xFF16A34A),
                                size: 23,
                              ),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    v.shopName,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(
                                      fontSize: 16,
                                      fontWeight: FontWeight.w700,
                                      color: Color(0xFF0F172A),
                                    ),
                                  ),
                                  const SizedBox(height: 2),
                                  Text(
                                    v.ownerName,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(
                                      fontSize: 13,
                                      color: Color(0xFF64748B),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                          decoration: BoxDecoration(
                            color: const Color(0xFFEFF6FF),
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  const Text(
                                    'Visit No: ',
                                    style: TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                                  ),
                                  Text(
                                    widget.visitNo,
                                    style: const TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w700,
                                      color: Color(0xFF2E5AAC),
                                    ),
                                  ),
                                  const SizedBox(width: 5),
                                  GestureDetector(
                                    onTap: () {
                                      Clipboard.setData(ClipboardData(text: widget.visitNo));
                                      ScaffoldMessenger.of(context).showSnackBar(
                                        const SnackBar(content: Text('Visit No. copied')),
                                      );
                                    },
                                    child: const Icon(Icons.copy_rounded, size: 13.5, color: Color(0xFF2E5AAC)),
                                  ),
                                ],
                              ),
                              Text(
                                dateStr,
                                style: const TextStyle(
                                  fontSize: 11.5,
                                  fontWeight: FontWeight.w600,
                                  color: Color(0xFF475569),
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 16),
                        const Divider(height: 1, color: Color(0xFFF1F5F9)),
                        const SizedBox(height: 14),
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Expanded(
                              child: _InfoTile(
                                icon: Icons.phone_outlined,
                                label: 'Mobile Number',
                                value: v.phone.isNotEmpty ? v.phone : 'N/A',
                              ),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: _InfoTile(
                                icon: Icons.person_outline,
                                label: 'Contact Person',
                                value: v.ownerName,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 14),
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Expanded(
                              child: _InfoTile(
                                icon: Icons.location_on_outlined,
                                label: 'Address',
                                value: [v.address, v.city, v.state]
                                    .where((e) => e != null && e.trim().isNotEmpty)
                                    .join(', '),
                              ),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: _InfoTile(
                                icon: Icons.description_outlined,
                                label: 'GST No.',
                                value: (v.gstNumber != null && v.gstNumber!.isNotEmpty)
                                    ? v.gstNumber!
                                    : 'Not Provided',
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),

                  // BUSINESS INFORMATION
                  Container(
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: const Color(0xFFE2E8F0)),
                    ),
                    child: Column(
                      children: [
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                          decoration: const BoxDecoration(
                            color: Color(0xFFF5F3FF),
                            borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
                          ),
                          child: const Row(
                            children: [
                              Icon(Icons.work_outline_rounded, size: 18, color: Color(0xFF6D28D9)),
                              SizedBox(width: 8),
                              Text(
                                'BUSINESS INFORMATION',
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w700,
                                  color: Color(0xFF5B21B6),
                                  letterSpacing: 0.4,
                                ),
                              ),
                            ],
                          ),
                        ),
                        Padding(
                          padding: const EdgeInsets.all(14),
                          child: Column(
                            children: [
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  const Text('Partner Type', style: TextStyle(color: Color(0xFF475569), fontSize: 13)),
                                  DropdownButton<String>(
                                    value: _partnerType,
                                    isDense: true,
                                    underline: const SizedBox.shrink(),
                                    style: const TextStyle(
                                      color: Color(0xFF6D28D9),
                                      fontWeight: FontWeight.w700,
                                      fontSize: 13,
                                    ),
                                    items: const [
                                      DropdownMenuItem(value: 'Partner', child: Text('Partner')),
                                      DropdownMenuItem(value: 'Dealer', child: Text('Dealer')),
                                      DropdownMenuItem(value: 'Sub-Distributor', child: Text('Sub-Distributor')),
                                    ],
                                    onChanged: (val) {
                                      if (val != null) setState(() => _partnerType = val);
                                    },
                                  ),
                                ],
                              ),
                              const Divider(height: 18, color: Color(0xFFF1F5F9)),
                              _KVRow(label: 'Visit Code', value: v.agentCode),
                              const Divider(height: 18, color: Color(0xFFF1F5F9)),
                              _KVRow(label: 'City / District', value: v.city ?? v.district ?? 'Local Area'),
                              const Divider(height: 18, color: Color(0xFFF1F5F9)),
                              _KVRow(label: 'State / Pincode', value: [v.state, v.pincode].where((e) => e != null && e.isNotEmpty).join(' - ').ifEmpty('N/A')),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),

                  // NOTES
                  Container(
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: const Color(0xFFE2E8F0)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                          decoration: const BoxDecoration(
                            color: Color(0xFFFFFBEB),
                            borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
                          ),
                          child: const Row(
                            children: [
                              Icon(Icons.sticky_note_2_outlined, size: 18, color: Color(0xFFD97706)),
                              SizedBox(width: 8),
                              Text(
                                'NOTES',
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w700,
                                  color: Color(0xFFB45309),
                                  letterSpacing: 0.4,
                                ),
                              ),
                            ],
                          ),
                        ),
                        Padding(
                          padding: const EdgeInsets.all(14),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                notesText,
                                style: const TextStyle(fontSize: 13, color: Color(0xFF334155)),
                              ),
                              const SizedBox(height: 6),
                              Text(
                                '${_fmtDate(dt)} • ${_fmtTime(dt)}',
                                style: const TextStyle(fontSize: 11, color: Color(0xFF94A3B8)),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),

          // Bottom + ADD PARTNER Button (compact padding, no extra gap above footer)
          Container(
            width: double.infinity,
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
            decoration: const BoxDecoration(
              color: Colors.white,
              border: Border(top: BorderSide(color: Color(0xFFE2E8F0))),
            ),
            child: SizedBox(
              width: double.infinity,
              height: 46,
              child: ElevatedButton.icon(
                onPressed: _submitting ? null : _confirmAddPartner,
                icon: _submitting
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                      )
                    : const Icon(Icons.add),
                label: Text(
                  _submitting ? 'ADDING PARTNER...' : 'ADD PARTNER',
                  style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
                ),
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF1D4ED8),
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
            ),
          ),
        ],
      );

    if (widget.onBack != null) {
      return detailBody;
    }
    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        elevation: 0.5,
        title: const Text(
          'ADD PARTNER',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
        ),
      ),
      body: detailBody,
    );
  }
}

/// Screen 4: Congratulations! Partner added successfully
class PartnerAddedSuccessScreen extends StatelessWidget {
  final AgentModel partner;
  final VoidCallback? onBack;
  final VoidCallback? onOpenOrderTab;

  const PartnerAddedSuccessScreen({
    super.key,
    required this.partner,
    this.onBack,
    this.onOpenOrderTab,
  });

  void _showCertificateDialog(BuildContext context, String partnerId, String addedDate) {
    final api = context.read<DistributorProvider>().api;
    PoPdfDownloader.downloadAndOpen(
      context,
      orderId: partner.id,
      orderNumber: partnerId,
      customUrl: api.partnerCertificatePdfUrl(partner.id),
      filePrefix: 'Partner_Certificate',
      title: 'Downloading Certificate PDF...',
    );
  }

  @override
  Widget build(BuildContext context) {
    final partnerId = partner.partnerCode ?? 'RPF00001';
    final addedAt = partner.partnerAddedAt ?? DateTime.now();
    final addedStr = '${_fmtDate(addedAt)}, ${_fmtTime(addedAt)}';
    final isRedyon = partner.isGreenMark;

    final successBody = Column(
      children: [
        if (onBack != null)
          Container(
            width: double.infinity,
            padding: const EdgeInsets.fromLTRB(10, 6, 10, 8),
            decoration: const BoxDecoration(
              color: Colors.white,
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
                const Expanded(
                  child: Text(
                    'ADD PARTNER',
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                  ),
                ),
                IconButton(
                  tooltip: 'Download Certificate',
                  onPressed: () => _showCertificateDialog(context, partnerId, addedStr),
                  icon: const Icon(Icons.download_rounded, color: Color(0xFF1D4ED8), size: 22),
                  padding: EdgeInsets.zero,
                  constraints: const BoxConstraints(minWidth: 36, minHeight: 36),
                ),
              ],
            ),
          ),
        Expanded(
          child: SingleChildScrollView(
            padding: const EdgeInsets.fromLTRB(14, 10, 14, 10),
            child: Container(
              width: double.infinity,
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 14),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: Column(
                children: [
                  TweenAnimationBuilder<double>(
                    tween: Tween(begin: 0.0, end: 1.0),
                    duration: const Duration(milliseconds: 650),
                    curve: Curves.elasticOut,
                    builder: (context, scale, child) {
                      return Transform.scale(scale: scale, child: child);
                    },
                    child: Container(
                      width: 54,
                      height: 54,
                      decoration: const BoxDecoration(
                        shape: BoxShape.circle,
                        color: Color(0xFFDCFCE7),
                      ),
                      child: const Icon(
                        Icons.check_circle_outline_rounded,
                        color: Color(0xFF16A34A),
                        size: 34,
                      ),
                    ),
                  ),
                  const SizedBox(height: 10),
                  _StaggeredEntrance(
                    index: 1,
                    child: const Text(
                      'Congratulations!',
                      style: TextStyle(
                        fontSize: 19,
                        fontWeight: FontWeight.w700,
                        color: Color(0xFF15803D),
                      ),
                    ),
                  ),
                  const SizedBox(height: 2),
                  const Text(
                    'Partner added successfully',
                    style: TextStyle(fontSize: 12.5, color: Color(0xFF64748B)),
                  ),
                  const SizedBox(height: 12),

                  // Compact Shop Card
                  Container(
                    padding: const EdgeInsets.all(11),
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: const Color(0xFFE2E8F0)),
                    ),
                    child: Row(
                      children: [
                        Container(
                          width: 40,
                          height: 40,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            color: isRedyon ? const Color(0xFFF0FDF4) : const Color(0xFFFFFBEB),
                          ),
                          child: Icon(
                            Icons.storefront_outlined,
                            size: 20,
                            color: isRedyon ? const Color(0xFF16A34A) : const Color(0xFFD97706),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                partner.shopName,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                              ),
                              Text(
                                partner.ownerName,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 12),

                  const Text('Partner ID', style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Text(
                        partnerId,
                        style: const TextStyle(
                          fontSize: 22,
                          fontWeight: FontWeight.w700,
                          color: Color(0xFF16A34A),
                          letterSpacing: 0.8,
                        ),
                      ),
                      const SizedBox(width: 4),
                      IconButton(
                        padding: EdgeInsets.zero,
                        constraints: const BoxConstraints(minWidth: 32, minHeight: 32),
                        icon: const Icon(Icons.copy_rounded, color: Color(0xFF475569), size: 18),
                        onPressed: () {
                          Clipboard.setData(ClipboardData(text: partnerId));
                          ScaffoldMessenger.of(context).showSnackBar(
                            const SnackBar(content: Text('Partner ID copied')),
                          );
                        },
                      ),
                    ],
                  ),
                  const Divider(height: 16, color: Color(0xFFE2E8F0)),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      const Icon(Icons.event_available_outlined, size: 15, color: Color(0xFF16A34A)),
                      const SizedBox(width: 5),
                      Text(
                        'Added on $addedStr',
                        style: const TextStyle(fontSize: 11.5, color: Color(0xFF475569)),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),

                  // DOWNLOAD CERTIFICATE
                  Material(
                    color: const Color(0xFFEFF6FF),
                    borderRadius: BorderRadius.circular(10),
                    child: InkWell(
                      borderRadius: BorderRadius.circular(10),
                      onTap: () => _showCertificateDialog(context, partnerId, addedStr),
                      child: const Padding(
                        padding: EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                        child: Row(
                          children: [
                            Icon(Icons.download_rounded, size: 20, color: Color(0xFF1D4ED8)),
                            SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    'DOWNLOAD CERTIFICATE',
                                    style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w700,
                                      color: Color(0xFF1D4ED8),
                                    ),
                                  ),
                                  Text(
                                    'Download partner certificate',
                                    style: TextStyle(fontSize: 11, color: Color(0xFF475569)),
                                  ),
                                ],
                              ),
                            ),
                            Icon(Icons.chevron_right_rounded, size: 20, color: Color(0xFF475569)),
                          ],
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 8),

                  // MAKE ORDER
                  Material(
                    color: const Color(0xFFF0FDF4),
                    borderRadius: BorderRadius.circular(10),
                    child: InkWell(
                      borderRadius: BorderRadius.circular(10),
                      onTap: () {
                        Navigator.of(context).push(
                          _slideRoute(MakeOrderScreen(initialPartner: partner)),
                        );
                      },
                      child: const Padding(
                        padding: EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                        child: Row(
                          children: [
                            Icon(Icons.shopping_cart_outlined, size: 20, color: Color(0xFF15803D)),
                            SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    'MAKE ORDER',
                                    style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w700,
                                      color: Color(0xFF15803D),
                                    ),
                                  ),
                                  Text(
                                    'Place order for this partner',
                                    style: TextStyle(fontSize: 11, color: Color(0xFF475569)),
                                  ),
                                ],
                              ),
                            ),
                            Icon(Icons.chevron_right_rounded, size: 20, color: Color(0xFF475569)),
                          ],
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 14),

                  // DONE Button
                  SizedBox(
                    width: double.infinity,
                    height: 44,
                    child: ElevatedButton(
                      onPressed: onBack ?? () => Navigator.of(context).pop(),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0052CC),
                        foregroundColor: Colors.white,
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                      child: const Text(
                        'DONE',
                        style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ],
    );

    if (onBack != null) {
      return successBody;
    }
    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        elevation: 0.5,
        title: const Text(
          'ADD PARTNER',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
        ),
        actions: [
          IconButton(
            tooltip: 'Download Certificate',
            onPressed: () => _showCertificateDialog(context, partnerId, addedStr),
            icon: const Icon(Icons.download_rounded, color: Color(0xFF1D4ED8)),
          ),
        ],
      ),
      body: successBody,
    );
  }
}

class _PartnerFeedbackScreen extends StatefulWidget {
  final VoidCallback? onBack;

  const _PartnerFeedbackScreen({this.onBack});

  @override
  State<_PartnerFeedbackScreen> createState() => _PartnerFeedbackScreenState();
}

class _PartnerFeedbackScreenState extends State<_PartnerFeedbackScreen> {
  String _search = '';
  String _statusFilter = 'all';
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _loadFeedbacks();
  }

  Future<void> _loadFeedbacks() async {
    await context.read<DistributorProvider>().loadPartnerFeedbacks();
    if (!mounted) return;
    setState(() => _loading = false);
  }

  Color _statusBg(String s) {
    switch (s) {
      case 'In Progress':
        return const Color(0xFFDBEAFE);
      case 'Replied':
        return const Color(0xFFFEF3C7);
      case 'Closed':
      case 'New':
      default:
        return const Color(0xFFDCFCE7);
    }
  }

  Color _statusFg(String s) {
    switch (s) {
      case 'In Progress':
        return const Color(0xFF1D4ED8);
      case 'Replied':
        return const Color(0xFFB45309);
      case 'Closed':
      case 'New':
      default:
        return const Color(0xFF15803D);
    }
  }

  @override
  Widget build(BuildContext context) {
    final items = context.watch<DistributorProvider>().partnerFeedbacks;
    final filtered = items.where((f) {
      if (_statusFilter != 'all' && f.status != _statusFilter) return false;
      if (_search.isNotEmpty) {
        final q = _search.toLowerCase();
        return f.partnerCode.toLowerCase().contains(q) ||
            f.shopName.toLowerCase().contains(q) ||
            f.ownerName.toLowerCase().contains(q) ||
            f.subject.toLowerCase().contains(q);
      }
      return true;
    }).toList();

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        elevation: 0.5,
        title: const Text(
          'FEEDBACK & REVIEW FROM FAMILY',
          style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
        ),
        actions: [
          PopupMenuButton<String>(
            icon: Icon(
              Icons.filter_alt_outlined,
              color: _statusFilter == 'all' ? const Color(0xFF334155) : const Color(0xFF0052CC),
            ),
            onSelected: (val) => setState(() => _statusFilter = val),
            itemBuilder: (_) => const [
              PopupMenuItem(value: 'all', child: Text('All Feedbacks')),
              PopupMenuItem(value: 'New', child: Text('New')),
              PopupMenuItem(value: 'In Progress', child: Text('In Progress')),
              PopupMenuItem(value: 'Replied', child: Text('Replied')),
              PopupMenuItem(value: 'Closed', child: Text('Closed')),
            ],
          ),
        ],
      ),
      body: Column(
        children: [
          // Search + NEW FEEDBACK row
          Container(
            color: Colors.white,
            padding: const EdgeInsets.fromLTRB(14, 10, 14, 12),
            child: Row(
              children: [
                Expanded(
                  child: TextField(
                    onChanged: (v) => setState(() => _search = v.trim()),
                    decoration: InputDecoration(
                      hintText: 'Search by Partner ID, Name or Subject...',
                      hintStyle: const TextStyle(fontSize: 12.5, color: Color(0xFF94A3B8)),
                      prefixIcon: const Icon(Icons.search_rounded, size: 20, color: Color(0xFF64748B)),
                      filled: true,
                      fillColor: const Color(0xFFF8FAFC),
                      isDense: true,
                      contentPadding: const EdgeInsets.symmetric(vertical: 10, horizontal: 10),
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(10),
                        borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                      ),
                      enabledBorder: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(10),
                        borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                ElevatedButton.icon(
                  onPressed: () {
                    Navigator.of(context).push(
                      _slideRoute(const _NewPartnerFeedbackScreen()),
                    );
                  },
                  icon: const Icon(Icons.add, size: 17),
                  label: const Text(
                    'NEW FEEDBACK',
                    style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700),
                  ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF0052CC),
                    foregroundColor: Colors.white,
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
              ],
            ),
          ),
          const Divider(height: 1, color: Color(0xFFE2E8F0)),

          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : filtered.isEmpty
                    ? Center(
                        child: Padding(
                          padding: const EdgeInsets.all(28),
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              const Icon(Icons.rate_review_outlined, size: 52, color: Color(0xFF94A3B8)),
                              const SizedBox(height: 12),
                              const Text(
                                'No partner feedbacks yet',
                                style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Color(0xFF334155)),
                              ),
                              const SizedBox(height: 6),
                              const Text(
                                'Tap "+ NEW FEEDBACK" to collect feedback & review from your partners.',
                                textAlign: TextAlign.center,
                                style: TextStyle(fontSize: 12.5, color: Color(0xFF64748B)),
                              ),
                            ],
                          ),
                        ),
                      )
                    : RefreshIndicator(
                        onRefresh: _loadFeedbacks,
                        child: ListView.separated(
                          padding: const EdgeInsets.all(14),
                          itemCount: filtered.length,
                          separatorBuilder: (_, _) => const SizedBox(height: 12),
                          itemBuilder: (context, idx) {
                            final f = filtered[idx];
                            final dtStr = '${_fmtDate(f.createdAt)}, ${_fmtTime(f.createdAt)}';
                            return _StaggeredEntrance(
                              index: idx,
                              child: Container(
                                padding: const EdgeInsets.all(14),
                                decoration: BoxDecoration(
                                  color: Colors.white,
                                  borderRadius: BorderRadius.circular(14),
                                  border: Border.all(color: const Color(0xFFE2E8F0)),
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Container(
                                          width: 42,
                                          height: 42,
                                          decoration: const BoxDecoration(
                                            shape: BoxShape.circle,
                                            color: Color(0xFFF0FDF4),
                                          ),
                                          child: const Icon(Icons.storefront_outlined, color: Color(0xFF16A34A)),
                                        ),
                                        const SizedBox(width: 12),
                                        Expanded(
                                          child: Column(
                                            crossAxisAlignment: CrossAxisAlignment.start,
                                            children: [
                                              Text(
                                                f.shopName,
                                                style: const TextStyle(
                                                  fontSize: 15,
                                                  fontWeight: FontWeight.w700,
                                                  color: Color(0xFF0F172A),
                                                ),
                                              ),
                                              Text(
                                                f.partnerCode,
                                                style: const TextStyle(
                                                  fontSize: 12,
                                                  fontWeight: FontWeight.w700,
                                                  color: Color(0xFF16A34A),
                                                ),
                                              ),
                                              Text(
                                                f.ownerName,
                                                style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                                              ),
                                            ],
                                          ),
                                        ),
                                        Column(
                                          crossAxisAlignment: CrossAxisAlignment.end,
                                          children: [
                                            Text(dtStr, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                                            const SizedBox(height: 6),
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                                              decoration: BoxDecoration(
                                                color: _statusBg(f.status),
                                                borderRadius: BorderRadius.circular(6),
                                              ),
                                              child: Text(
                                                f.status,
                                                style: TextStyle(
                                                  fontSize: 11,
                                                  fontWeight: FontWeight.w700,
                                                  color: _statusFg(f.status),
                                                ),
                                              ),
                                            ),
                                          ],
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 12),
                                    Row(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        const SizedBox(
                                          width: 80,
                                          child: Text('Subject:', style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                                        ),
                                        Expanded(
                                          child: Text(
                                            f.subject,
                                            style: const TextStyle(
                                              fontSize: 12.5,
                                              fontWeight: FontWeight.w600,
                                              color: Color(0xFF0F172A),
                                            ),
                                          ),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 4),
                                    Row(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        const SizedBox(
                                          width: 80,
                                          child: Text('Review:', style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                                        ),
                                        Expanded(
                                          child: Text(
                                            f.review,
                                            maxLines: 2,
                                            overflow: TextOverflow.ellipsis,
                                            style: const TextStyle(fontSize: 12.5, color: Color(0xFF334155)),
                                          ),
                                        ),
                                      ],
                                    ),
                                    if (f.attachmentName != null) ...[
                                      const SizedBox(height: 6),
                                      Row(
                                        children: [
                                          const SizedBox(
                                            width: 80,
                                            child: Text('Attachment:', style: TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                                          ),
                                          const Icon(Icons.image_outlined, size: 16, color: Color(0xFF0052CC)),
                                          const SizedBox(width: 4),
                                          Expanded(
                                            child: Text(
                                              f.attachmentName!,
                                              maxLines: 1,
                                              overflow: TextOverflow.ellipsis,
                                              style: const TextStyle(
                                                fontSize: 12,
                                                fontWeight: FontWeight.w600,
                                                color: Color(0xFF0F172A),
                                              ),
                                            ),
                                          ),
                                        ],
                                      ),
                                    ],
                                  ],
                                ),
                              ),
                            );
                          },
                        ),
                      ),
          ),

          if (filtered.isNotEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 8),
              child: Text(
                'Showing 1 to ${filtered.length} of ${items.length} feedbacks',
                style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
              ),
            ),
        ],
      ),
    );
  }
}

class _NewPartnerFeedbackScreen extends StatefulWidget {
  const _NewPartnerFeedbackScreen();

  @override
  State<_NewPartnerFeedbackScreen> createState() => _NewPartnerFeedbackScreenState();
}

class _NewPartnerFeedbackScreenState extends State<_NewPartnerFeedbackScreen> {
  int? _selectedPartnerId;
  final _subjectController = TextEditingController();
  final _reviewController = TextEditingController();
  Uint8List? _photoBytes;
  String? _photoName;
  bool _submitting = false;

  @override
  void dispose() {
    _subjectController.dispose();
    _reviewController.dispose();
    super.dispose();
  }

  Future<void> _pickPhoto() async {
    final picker = ImagePicker();
    final picked = await picker.pickImage(source: ImageSource.gallery, imageQuality: 80);
    if (picked == null) return;
    final bytes = await picked.readAsBytes();
    if (!mounted) return;
    setState(() {
      _photoBytes = bytes;
      _photoName = picked.name;
    });
  }

  Future<void> _submit() async {
    final partners = context.read<DistributorProvider>().partners;
    final partner = partners.where((p) => p.id == _selectedPartnerId).firstOrNull;
    if (partner == null || _subjectController.text.trim().isEmpty || _reviewController.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please select a partner and fill Subject & Review.')),
      );
      return;
    }

    setState(() => _submitting = true);
    final subject = _subjectController.text.trim();
    final review = _reviewController.text.trim();

    try {
      await context.read<DistributorProvider>().submitPartnerFeedback(
            partner: partner,
            subject: subject,
            review: review,
            attachmentBytes: _photoBytes,
            attachmentFilename: _photoName,
          );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Feedback submitted successfully!')),
      );
      Navigator.of(context).pop();
    } catch (e) {
      if (!mounted) return;
      setState(() => _submitting = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Failed to submit feedback: $e')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final partners = context.watch<DistributorProvider>().partners;
    if (_selectedPartnerId == null && partners.isNotEmpty) {
      _selectedPartnerId = partners.first.id;
    }
    final selected = partners.where((p) => p.id == _selectedPartnerId).firstOrNull;

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        elevation: 0.5,
        title: const Text(
          'FEEDBACK & REVIEW FROM FAMILY',
          style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
        ),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(14),
        child: Column(
          children: [
            // Partner ID & Partner Name header card
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: partners.isEmpty
                  ? const Text(
                      'No partners found. Add a partner first from Become Family.',
                      style: TextStyle(color: Color(0xFF64748B), fontSize: 13),
                    )
                  : Row(
                      children: [
                        Container(
                          width: 42,
                          height: 42,
                          decoration: const BoxDecoration(
                            shape: BoxShape.circle,
                            color: Color(0xFFF0FDF4),
                          ),
                          child: const Icon(Icons.storefront_outlined, color: Color(0xFF16A34A)),
                        ),
                        const SizedBox(width: 12),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text('Partner ID', style: TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                            Text(
                              selected?.partnerCode ?? selected?.agentCode ?? 'RPF00001',
                              style: const TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.w700,
                                color: Color(0xFF16A34A),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(width: 16),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text('Partner Name', style: TextStyle(fontSize: 11, color: Color(0xFF64748B))),
                              DropdownButton<int>(
                                value: _selectedPartnerId,
                                isExpanded: true,
                                isDense: true,
                                underline: const SizedBox.shrink(),
                                style: const TextStyle(
                                  fontSize: 14,
                                  fontWeight: FontWeight.w700,
                                  color: Color(0xFF0F172A),
                                ),
                                items: partners
                                    .map((p) => DropdownMenuItem(value: p.id, child: Text(p.shopName, overflow: TextOverflow.ellipsis)))
                                    .toList(),
                                onChanged: (val) => setState(() => _selectedPartnerId = val),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
            ),
            const SizedBox(height: 14),

            // Form Card
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('1. SUBJECT *', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
                  const SizedBox(height: 8),
                  TextField(
                    controller: _subjectController,
                    decoration: InputDecoration(
                      hintText: 'Enter subject',
                      hintStyle: const TextStyle(color: Color(0xFF94A3B8), fontSize: 13),
                      isDense: true,
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                  const SizedBox(height: 16),
                  const Text('2. REVIEW *', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A))),
                  const SizedBox(height: 8),
                  TextField(
                    controller: _reviewController,
                    maxLines: 5,
                    maxLength: 1000,
                    decoration: InputDecoration(
                      hintText: 'Write your review or feedback here...',
                      hintStyle: const TextStyle(color: Color(0xFF94A3B8), fontSize: 13),
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    '3. ADD PHOTO / FILE (Optional)',
                    style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                  ),
                  const SizedBox(height: 8),
                  InkWell(
                    onTap: _pickPhoto,
                    borderRadius: BorderRadius.circular(12),
                    child: Container(
                      width: double.infinity,
                      padding: const EdgeInsets.symmetric(vertical: 20, horizontal: 12),
                      decoration: BoxDecoration(
                        color: const Color(0xFFF8FAFC),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: const Color(0xFFCBD5E1)),
                      ),
                      child: const Column(
                        children: [
                          CircleAvatar(
                            radius: 20,
                            backgroundColor: Color(0xFFDBEAFE),
                            child: Icon(Icons.camera_alt_rounded, color: Color(0xFF0052CC), size: 20),
                          ),
                          SizedBox(height: 8),
                          Text(
                            'Tap to add photo or file',
                            style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFF0052CC)),
                          ),
                          SizedBox(height: 2),
                          Text(
                            'You can upload image, PDF or other files\n(Max size 10MB)',
                            textAlign: TextAlign.center,
                            style: TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                          ),
                        ],
                      ),
                    ),
                  ),
                  if (_photoBytes != null) ...[
                    const SizedBox(height: 10),
                    Container(
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                      ),
                      child: Row(
                        children: [
                          ClipRRect(
                            borderRadius: BorderRadius.circular(6),
                            child: Image.memory(_photoBytes!, width: 44, height: 44, fit: BoxFit.cover),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  _photoName ?? 'attachment.jpg',
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600),
                                ),
                                Text(
                                  '${(_photoBytes!.length / (1024 * 1024)).toStringAsFixed(2)} MB',
                                  style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                                ),
                              ],
                            ),
                          ),
                          IconButton(
                            icon: const Icon(Icons.close, size: 18),
                            onPressed: () => setState(() {
                              _photoBytes = null;
                              _photoName = null;
                            }),
                          ),
                        ],
                      ),
                    ),
                  ],
                  const SizedBox(height: 14),
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: const Color(0xFFEFF6FF),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: const Row(
                      children: [
                        CircleAvatar(
                          radius: 14,
                          backgroundColor: Color(0xFF0052CC),
                          child: Icon(Icons.chat_bubble_outline, size: 14, color: Colors.white),
                        ),
                        SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            'You can also describe your feedback in the review box above.\nOur team will get back to you soon!',
                            style: TextStyle(fontSize: 11.5, color: Color(0xFF334155)),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),
                  SizedBox(
                    width: double.infinity,
                    height: 48,
                    child: ElevatedButton.icon(
                      onPressed: _submitting ? null : _submit,
                      icon: const Icon(Icons.send_rounded, size: 18),
                      label: Text(
                        _submitting ? 'SUBMITTING...' : 'SUBMIT FEEDBACK',
                        style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF0052CC),
                        foregroundColor: Colors.white,
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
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

class _InfoTile extends StatelessWidget {
  final IconData icon;
  final String label;
  final String value;

  const _InfoTile({required this.icon, required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(
          width: 30,
          height: 30,
          decoration: BoxDecoration(
            color: const Color(0xFFEFF6FF),
            borderRadius: BorderRadius.circular(8),
          ),
          child: Icon(icon, size: 16, color: const Color(0xFF2E5AAC)),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(label, style: const TextStyle(fontSize: 11, color: Color(0xFF64748B))),
              const SizedBox(height: 2),
              Text(
                value,
                style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Color(0xFF0F172A)),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class _KVRow extends StatelessWidget {
  final String label;
  final String value;

  const _KVRow({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(label, style: const TextStyle(color: Color(0xFF475569), fontSize: 13)),
        Text(value, style: const TextStyle(color: Color(0xFF0F172A), fontWeight: FontWeight.w600, fontSize: 13)),
      ],
    );
  }
}

extension on String {
  String ifEmpty(String fallback) => trim().isEmpty ? fallback : this;
}

const _months = [
  'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
  'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec',
];

String _fmtDate(DateTime dt) {
  final d = dt.day.toString().padLeft(2, '0');
  final m = _months[dt.month - 1];
  return '$d $m ${dt.year}';
}

String _fmtTime(DateTime dt) {
  final h = dt.hour % 12 == 0 ? 12 : dt.hour % 12;
  final min = dt.minute.toString().padLeft(2, '0');
  final ampm = dt.hour >= 12 ? 'PM' : 'AM';
  return '${h.toString().padLeft(2, '0')}:$min $ampm';
}

class _BecomeFamilySkeletonList extends StatefulWidget {
  const _BecomeFamilySkeletonList();

  @override
  State<_BecomeFamilySkeletonList> createState() => _BecomeFamilySkeletonListState();
}

class _BecomeFamilySkeletonListState extends State<_BecomeFamilySkeletonList>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 950),
    )..repeat(reverse: true);
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, _) {
        final shade = Color.lerp(const Color(0xFFE2E8F0), const Color(0xFFF1F5F9), _controller.value)!;
        return ListView.separated(
          padding: const EdgeInsets.all(14),
          itemCount: 5,
          separatorBuilder: (_, _) => const SizedBox(height: 12),
          itemBuilder: (_, _) => Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Container(width: 95, height: 18, decoration: BoxDecoration(color: shade, borderRadius: BorderRadius.circular(6))),
                    Container(width: 110, height: 14, decoration: BoxDecoration(color: shade, borderRadius: BorderRadius.circular(6))),
                  ],
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Container(width: 42, height: 42, decoration: BoxDecoration(shape: BoxShape.circle, color: shade)),
                    const SizedBox(width: 11),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Container(width: 160, height: 15, decoration: BoxDecoration(color: shade, borderRadius: BorderRadius.circular(6))),
                          const SizedBox(height: 6),
                          Container(width: 110, height: 12, decoration: BoxDecoration(color: shade, borderRadius: BorderRadius.circular(6))),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Container(width: 140, height: 13, decoration: BoxDecoration(color: shade, borderRadius: BorderRadius.circular(6))),
                    Container(width: 96, height: 28, decoration: BoxDecoration(color: shade, borderRadius: BorderRadius.circular(8))),
                  ],
                ),
              ],
            ),
          ),
        );
      },
    );
  }
}

class _BecomeFamilyPreloadTile extends StatelessWidget {
  const _BecomeFamilyPreloadTile();

  @override
  Widget build(BuildContext context) {
    return const Padding(
      padding: EdgeInsets.symmetric(vertical: 12),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          SizedBox(
            width: 18,
            height: 18,
            child: CircularProgressIndicator(strokeWidth: 2.2, color: Color(0xFF2E5AAC)),
          ),
          SizedBox(width: 10),
          Text(
            'Loading next 10 visits...',
            style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF64748B)),
          ),
        ],
      ),
    );
  }
}
