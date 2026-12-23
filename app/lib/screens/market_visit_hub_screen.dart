import 'dart:async';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../models/distributor_models.dart';
import '../providers/distributor_provider.dart';
import '../services/distributor_api_service.dart';
import '../widgets/redyon_sub_header.dart';
import 'gps_navigate_screen.dart';
import 'market_plan_screen.dart';

class MarketVisitHubScreen extends StatefulWidget {
  final VoidCallback? onBack;

  const MarketVisitHubScreen({super.key, this.onBack});

  @override
  State<MarketVisitHubScreen> createState() => _MarketVisitHubScreenState();
}

class _MarketVisitHubScreenState extends State<MarketVisitHubScreen> {
  void _openLiveVisitMap(BuildContext context) {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => const GpsNavigateScreen(),
      ),
    );
  }

  void _openMarketingPlan(BuildContext context) {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => MarketPlanScreen(
          onStartVisit: () {
            Navigator.of(context).pop();
            _openLiveVisitMap(context);
          },
        ),
      ),
    );
  }

  void _openVisitHistory(BuildContext context) {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => const VisitHistoryScreen(),
      ),
    );
  }

  void _openRatingAndRewards(BuildContext context) {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => const _YourRatingScreen(),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final activeLive = provider.activeSession != null;
    final visitCount = provider.visitOnlyShops.length;

    return RefreshIndicator(
      onRefresh: provider.refreshAll,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.only(bottom: 24),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Clean Market Visit Toolbar (with Back Icon)
            RedyonSubHeader(
              title: 'Market Visit',
              icon: Icons.location_on_outlined,
              onBack: widget.onBack,
            ),

            Padding(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Padding(
                    padding: EdgeInsets.only(bottom: 12),
                    child: Text(
                      'Visit Actions',
                      style: TextStyle(
                        color: Color(0xFF1E293B),
                        fontSize: 15.5,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),

                  // 1. Featured Hero Action Card: TAP YOUR VISIT
                  Material(
                    color: Colors.transparent,
                    borderRadius: BorderRadius.circular(18),
                    child: InkWell(
                      onTap: () => _openLiveVisitMap(context),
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
                                Icons.add_location_alt_rounded,
                                color: Colors.white,
                                size: 28,
                              ),
                            ),
                            const SizedBox(width: 14),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    children: [
                                      const Flexible(
                                        child: Text(
                                          'TAP YOUR VISIT',
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: TextStyle(
                                            color: Colors.white,
                                            fontSize: 15,
                                            fontWeight: FontWeight.w800,
                                            letterSpacing: 0.4,
                                          ),
                                        ),
                                      ),
                                      if (activeLive) ...[
                                        const SizedBox(width: 8),
                                        Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                          decoration: BoxDecoration(
                                            color: const Color(0xFF22C55E),
                                            borderRadius: BorderRadius.circular(999),
                                          ),
                                          child: const Text(
                                            'LIVE',
                                            style: TextStyle(
                                              color: Colors.white,
                                              fontSize: 9,
                                              fontWeight: FontWeight.w800,
                                            ),
                                          ),
                                        ),
                                      ],
                                    ],
                                  ),
                                  const SizedBox(height: 4),
                                  Text(
                                    'Record shop visit details and submit.',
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

                  // 2. Two Side-by-Side Accent Cards: MARKETING PLAN & SEE YOUR VISIT
                  GridView.count(
                    padding: EdgeInsets.zero,
                    crossAxisCount: 2,
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    crossAxisSpacing: 12,
                    mainAxisSpacing: 12,
                    childAspectRatio: 0.92,
                    children: [
                      _VisitActionBox(
                        title: 'MARKETING PLAN',
                        description: 'Plan your marketing & shop visit route.',
                        icon: Icons.route_rounded,
                        accentColor: const Color(0xFF4F46E5),
                        accentBg: const Color(0xFFEEF2FF),
                        footerTag: 'Plan Route',
                        onTap: () => _openMarketingPlan(context),
                      ),
                      _VisitActionBox(
                        title: 'SEE YOUR VISIT',
                        description: 'Review your visit history and targets.',
                        badgeText: visitCount > 0 ? '$visitCount' : null,
                        icon: Icons.fact_check_rounded,
                        accentColor: const Color(0xFF059669),
                        accentBg: const Color(0xFFECFDF5),
                        footerTag: 'View History',
                        onTap: () => _openVisitHistory(context),
                      ),
                    ],
                  ),

                  const SizedBox(height: 12),

                  // 3. Full-width Accent Card: YOUR RATING
                  Material(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    child: InkWell(
                      onTap: () => _openRatingAndRewards(context),
                      borderRadius: BorderRadius.circular(16),
                      child: Container(
                        padding: const EdgeInsets.all(15),
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: const Color(0xFFFDE68A), width: 1.2),
                          gradient: const LinearGradient(
                            colors: [Color(0xFFFFFBEB), Colors.white],
                            begin: Alignment.centerLeft,
                            end: Alignment.centerRight,
                          ),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black.withValues(alpha: 0.03),
                              blurRadius: 10,
                              offset: const Offset(0, 3),
                            ),
                          ],
                        ),
                        child: Row(
                          children: [
                            Container(
                              width: 46,
                              height: 46,
                              decoration: BoxDecoration(
                                color: const Color(0xFFFEF3C7),
                                borderRadius: BorderRadius.circular(13),
                              ),
                              child: const Icon(
                                Icons.star_rounded,
                                color: Color(0xFFD97706),
                                size: 26,
                              ),
                            ),
                            const SizedBox(width: 14),
                            const Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    'MY RATING',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      fontSize: 13.5,
                                      fontWeight: FontWeight.w700,
                                      color: Color(0xFF1E293B),
                                    ),
                                  ),
                                  SizedBox(height: 3),
                                  Text(
                                    'Area cover & monthly admin target rating.',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      fontSize: 11.5,
                                      color: Color(0xFF64748B),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(width: 8),
                            Container(
                              width: 30,
                              height: 30,
                              decoration: BoxDecoration(
                                shape: BoxShape.circle,
                                color: const Color(0xFFFEF3C7),
                              ),
                              child: const Icon(
                                Icons.arrow_forward_rounded,
                                size: 16,
                                color: Color(0xFFD97706),
                              ),
                            ),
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

class _VisitActionBox extends StatelessWidget {
  final String title;
  final String description;
  final String? badgeText;
  final IconData icon;
  final Color accentColor;
  final Color accentBg;
  final String footerTag;
  final VoidCallback onTap;

  const _VisitActionBox({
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
            border: Border.all(color: const Color(0xFFE2E8F0), width: 1),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.03),
                blurRadius: 10,
                offset: const Offset(0, 3),
              ),
            ],
          ),
          child: Stack(
            children: [
              if (badgeText != null)
                Positioned(
                  top: 0,
                  right: 0,
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                    decoration: BoxDecoration(
                      color: accentColor,
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      badgeText!,
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 9.5,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                ),
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    width: 44,
                    height: 44,
                    decoration: BoxDecoration(
                      color: accentBg,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Icon(icon, color: accentColor, size: 23),
                  ),
                  const SizedBox(height: 12),
                  Text(
                    title,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w700,
                      color: Color(0xFF1E293B),
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    description,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 11.5,
                      color: Color(0xFF64748B),
                      height: 1.3,
                    ),
                  ),
                  const Spacer(),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Expanded(
                        child: Text(
                          footerTag,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w600,
                            color: accentColor,
                          ),
                        ),
                      ),
                      const SizedBox(width: 4),
                      Icon(
                        Icons.arrow_forward_rounded,
                        size: 15,
                        color: accentColor,
                      ),
                    ],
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


class _ComingSoonScreen extends StatelessWidget {
  final String title;
  final String message;
  final IconData icon;

  const _ComingSoonScreen({
    required this.title,
    required this.message,
    required this.icon,
  });

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF6F8FC),
      appBar: AppBar(
        title: Text(
          title,
          style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 16.5, color: Color(0xFF1E293B)),
        ),
        backgroundColor: Colors.white,
        foregroundColor: const Color(0xFF1E293B),
        elevation: 0,
      ),
      body: Center(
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
                    color: const Color(0xFFEFF6FF),
                    borderRadius: BorderRadius.circular(18),
                  ),
                  child: Icon(
                    icon,
                    size: 36,
                    color: const Color(0xFF2E5AAC),
                  ),
                ),
                const SizedBox(height: 18),
                const Text(
                  'Coming Soon',
                  style: TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.w600,
                    color: Color(0xFF1E293B),
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  message,
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 13,
                    color: Color(0xFF64748B),
                    height: 1.4,
                  ),
                ),
                const SizedBox(height: 22),
                FilledButton.icon(
                  onPressed: () => Navigator.of(context).pop(),
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFF2E5AAC),
                    padding: const EdgeInsets.symmetric(horizontal: 22, vertical: 12),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  icon: const Icon(Icons.arrow_back_rounded, size: 18),
                  label: const Text(
                    'Go Back',
                    style: TextStyle(fontWeight: FontWeight.w600),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class VisitHistoryScreen extends StatefulWidget {
  const VisitHistoryScreen({super.key});

  @override
  State<VisitHistoryScreen> createState() => _VisitHistoryScreenState();
}

class _VisitHistoryScreenState extends State<VisitHistoryScreen> {
  final GlobalKey<ScaffoldState> _scaffoldKey = GlobalKey<ScaffoldState>();
  final TextEditingController _searchController = TextEditingController();
  final ScrollController _scrollController = ScrollController();

  String _searchQuery = '';
  String _statusFilter = 'all'; // 'all', 'pending', 'approved', 'rejected', 'cancelled'
  DateTime? _fromDate;
  DateTime? _toDate;
  String _areaFilter = 'all'; // 'all', 'green', 'yellow'
  bool _isFiltering = false;
  bool _isFetchingServer = false;
  bool _isLoadingMore = false;
  bool _hasMore = false;
  int _currentPage = 1;
  List<AgentModel>? _serverVisits;
  int _fetchSeq = 0;
  Timer? _filterSkeletonTimer;

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) _fetchVisitsFromServer();
    });
  }

  @override
  void dispose() {
    _filterSkeletonTimer?.cancel();
    _scrollController.dispose();
    _searchController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_scrollController.hasClients) return;
    final pos = _scrollController.position;
    if (pos.pixels >= pos.maxScrollExtent - 160 &&
        !_isFetchingServer &&
        !_isLoadingMore &&
        _hasMore) {
      _loadMoreVisits();
    }
  }

  Future<void> _fetchVisitsFromServer() async {
    final seq = ++_fetchSeq;
    setState(() {
      _isFetchingServer = true;
      _currentPage = 1;
      _hasMore = false;
      _isLoadingMore = false;
    });
    try {
      final res = await DistributorApiService().getAgentsPaginated(
        page: 1,
        perPage: 20,
        status: _statusFilter,
        fromDate: _fromDate,
        toDate: _toDate,
        area: _areaFilter,
        search: _searchQuery,
        visitOnly: true,
      );
      if (mounted && seq == _fetchSeq) {
        setState(() {
          _serverVisits = res.items;
          _hasMore = res.hasMore;
          _currentPage = 1;
          _isFetchingServer = false;
        });
      }
    } catch (_) {
      if (mounted && seq == _fetchSeq) {
        setState(() => _isFetchingServer = false);
      }
    }
  }

  Future<void> _loadMoreVisits() async {
    if (_isLoadingMore || !_hasMore) return;
    final seq = _fetchSeq;
    final nextPage = _currentPage + 1;
    setState(() => _isLoadingMore = true);
    try {
      final res = await DistributorApiService().getAgentsPaginated(
        page: nextPage,
        perPage: 20,
        status: _statusFilter,
        fromDate: _fromDate,
        toDate: _toDate,
        area: _areaFilter,
        search: _searchQuery,
        visitOnly: true,
      );
      if (mounted && seq == _fetchSeq) {
        setState(() {
          final current = _serverVisits ?? [];
          final existingIds = current.map((e) => e.id).toSet();
          final appended = res.items.where((e) => !existingIds.contains(e.id)).toList();
          _serverVisits = [...current, ...appended];
          _currentPage = nextPage;
          _hasMore = res.hasMore;
          _isLoadingMore = false;
        });
      }
    } catch (_) {
      if (mounted && seq == _fetchSeq) {
        setState(() => _isLoadingMore = false);
      }
    }
  }

  void _triggerFilterSkeleton() {
    _filterSkeletonTimer?.cancel();
    setState(() => _isFiltering = true);
    _filterSkeletonTimer = Timer(const Duration(milliseconds: 280), () {
      if (mounted) {
        setState(() => _isFiltering = false);
        _fetchVisitsFromServer();
      }
    });
  }

  bool get _hasActiveFilters =>
      _statusFilter != 'all' ||
      _fromDate != null ||
      _toDate != null ||
      _areaFilter != 'all' ||
      _searchQuery.isNotEmpty;

  void _resetAllFilters() {
    setState(() {
      _searchController.clear();
      _searchQuery = '';
      _statusFilter = 'all';
      _fromDate = null;
      _toDate = null;
      _areaFilter = 'all';
    });
    _fetchVisitsFromServer();
  }

  bool _matchesDate(DateTime? createdAt) {
    if (_fromDate == null && _toDate == null) return true;
    if (createdAt == null) return false;
    final visitDate = createdAt.toLocal();

    if (_fromDate != null && _toDate == null) {
      return visitDate.year == _fromDate!.year &&
          visitDate.month == _fromDate!.month &&
          visitDate.day == _fromDate!.day;
    }
    if (_fromDate == null && _toDate != null) {
      return visitDate.year == _toDate!.year &&
          visitDate.month == _toDate!.month &&
          visitDate.day == _toDate!.day;
    }
    final start = DateTime(_fromDate!.year, _fromDate!.month, _fromDate!.day);
    final end = DateTime(_toDate!.year, _toDate!.month, _toDate!.day, 23, 59, 59);
    return !visitDate.isBefore(start) && !visitDate.isAfter(end);
  }

  String _formatVisitNo(AgentModel visit) {
    final dt = (visit.createdAt ?? DateTime.now()).toLocal();
    return 'VST-${dt.day.toString().padLeft(2, '0')}${dt.month.toString().padLeft(2, '0')}${(dt.year % 100).toString().padLeft(2, '0')}-${visit.id.toString().padLeft(3, '0')}';
  }

  bool _matchesSearch(AgentModel visit) {
    if (_searchQuery.isEmpty) return true;
    final q = _searchQuery.toLowerCase().trim();
    final visitNo = _formatVisitNo(visit).toLowerCase();
    final agentCode = visit.agentCode.toLowerCase();
    final serial1 = (visit.serialNumber1 ?? '').toLowerCase();
    final visitId = visit.id.toString();
    final shop = visit.shopName.toLowerCase();
    final owner = visit.ownerName.toLowerCase();
    final phone = visit.phone.toLowerCase();
    final city = (visit.city ?? '').toLowerCase();
    final address = visit.address.toLowerCase();
    return visitNo.contains(q) ||
        agentCode.contains(q) ||
        serial1.contains(q) ||
        visitId == q ||
        shop.contains(q) ||
        owner.contains(q) ||
        phone.contains(q) ||
        city.contains(q) ||
        address.contains(q);
  }

  bool _matchesStatus(AgentModel visit) {
    if (_statusFilter == 'all') return true;
    return visit.status.toLowerCase() == _statusFilter.toLowerCase();
  }

  bool _matchesArea(AgentModel visit) {
    if (_areaFilter == 'all') return true;
    if (_areaFilter == 'green') return visit.isGreenMark;
    if (_areaFilter == 'yellow') return visit.isYellowMark;
    return true;
  }

  void _openDetailsModal(AgentModel visit) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      sheetAnimationStyle: const AnimationStyle(
        duration: Duration(milliseconds: 380),
        reverseDuration: Duration(milliseconds: 280),
      ),
      builder: (ctx) => _VisitDetailsSheet(
        visit: visit,
        onOpenImage: (url, title) => _openImageDialog(context, url, title),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final allVisits = provider.visitOnlyShops;
    final filteredVisits = _serverVisits ??
        allVisits.where((v) {
          return _matchesStatus(v) && _matchesDate(v.createdAt) && _matchesArea(v) && _matchesSearch(v);
        }).toList();

    return Scaffold(
      key: _scaffoldKey,
      backgroundColor: const Color(0xFFF8FAFC),
      body: RefreshIndicator(
        onRefresh: () async {
          await Future.wait([
            provider.refreshAll(),
            _fetchVisitsFromServer(),
          ]);
        },
        child: Column(
          children: [
            // Sub Header matching all Visit screens
            const RedyonSubHeader(
              title: 'See Your Visit',
              icon: Icons.fact_check_outlined,
              iconColor: Color(0xFF059669),
              iconBgColor: Color(0xFFECFDF5),
            ),

            // Search + Filter Bar
            Padding(
              padding: const EdgeInsets.fromLTRB(12, 10, 12, 4),
              child: Column(
                children: [
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 6),
                    child: Container(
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
                              controller: _searchController,
                              onChanged: (val) {
                                _searchQuery = val;
                                _triggerFilterSkeleton();
                              },
                              style: const TextStyle(fontSize: 13, color: Color(0xFF1E293B), fontWeight: FontWeight.w400),
                              decoration: const InputDecoration(
                                hintText: 'Search by visit no, shop, agent or phone...',
                                hintStyle: TextStyle(fontSize: 13, color: Color(0xFF94A3B8), fontWeight: FontWeight.w400),
                                border: InputBorder.none,
                                isDense: true,
                              ),
                            ),
                          ),
                          if (_searchQuery.isNotEmpty)
                            IconButton(
                              icon: const Icon(Icons.clear_rounded, size: 18, color: Color(0xFF94A3B8)),
                              onPressed: () {
                                _searchController.clear();
                                setState(() => _searchQuery = '');
                              },
                            ),
                          Container(height: 22, width: 1, color: const Color(0xFFE2E8F0)),
                          IconButton(
                            tooltip: 'Filter Visits',
                            onPressed: () => _openFilterSheet(context),
                            icon: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(
                                  Icons.filter_alt_rounded,
                                  size: 20,
                                  color: _hasActiveFilters ? const Color(0xFF0052CC) : const Color(0xFF475569),
                                ),
                                if (_hasActiveFilters) ...[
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
                  ),

                  // Active Filter Pills
                  if (_hasActiveFilters) ...[
                    const SizedBox(height: 8),
                    Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 6),
                      child: SingleChildScrollView(
                        scrollDirection: Axis.horizontal,
                        child: Row(
                          children: [
                            if (_statusFilter != 'all')
                              _buildActivePill(
                                label: 'Status: ${_statusFilter.toUpperCase()}',
                                onRemove: () {
                                  setState(() => _statusFilter = 'all');
                                  _fetchVisitsFromServer();
                                },
                              ),
                            if (_fromDate != null || _toDate != null)
                              _buildActivePill(
                                label: (_fromDate != null && _toDate != null)
                                    ? 'Range: ${_formatDateOnly(_fromDate)} - ${_formatDateOnly(_toDate)}'
                                    : 'Date: ${_formatDateOnly(_fromDate ?? _toDate)}',
                                onRemove: () {
                                  setState(() {
                                    _fromDate = null;
                                    _toDate = null;
                                  });
                                  _fetchVisitsFromServer();
                                },
                              ),
                            if (_areaFilter != 'all')
                              _buildActivePill(
                                label: _areaFilter == 'green' ? '🟢 In Area' : '🟡 Out of Area',
                                onRemove: () {
                                  setState(() => _areaFilter = 'all');
                                  _fetchVisitsFromServer();
                                },
                              ),
                            if (_searchQuery.isNotEmpty)
                              _buildActivePill(
                                label: 'Search: $_searchQuery',
                                onRemove: () {
                                  _searchController.clear();
                                  setState(() => _searchQuery = '');
                                  _fetchVisitsFromServer();
                                },
                              ),
                            TextButton(
                              onPressed: _resetAllFilters,
                              style: TextButton.styleFrom(
                                padding: const EdgeInsets.symmetric(horizontal: 8),
                                minimumSize: Size.zero,
                                tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                              ),
                              child: const Text('Reset All', style: TextStyle(fontSize: 11.5, color: Color(0xFFEF4444), fontWeight: FontWeight.w600)),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ],
              ),
            ),

            const SizedBox(height: 8),

            // Visit List Cards (with Skeleton Loader while loading from DB or filtering)
            Expanded(
              child: (_isFetchingServer || _isFiltering || (provider.isLoading && allVisits.isEmpty))
                  ? const _VisitHistorySkeletonList()
                  : (filteredVisits.isEmpty
                  ? Center(
                      child: Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 32),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Container(
                              width: 64,
                              height: 64,
                              decoration: BoxDecoration(
                                color: const Color(0xFFEFF6FF),
                                borderRadius: BorderRadius.circular(20),
                              ),
                              child: const Icon(Icons.storefront_outlined, size: 34, color: Color(0xFF1E3A8A)),
                            ),
                            const SizedBox(height: 16),
                            Text(
                              _hasActiveFilters ? 'No visits match filters' : 'No visits logged yet',
                              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                            ),
                            const SizedBox(height: 6),
                            Text(
                              _hasActiveFilters
                                  ? 'Try adjusting or clearing your date, status, or search filters.'
                                  : 'Open "Tap Your Visit" to onboard agents and log visits.',
                              textAlign: TextAlign.center,
                              style: const TextStyle(fontSize: 12.5, color: Color(0xFF64748B)),
                            ),
                            if (_hasActiveFilters) ...[
                              const SizedBox(height: 14),
                              FilledButton.tonal(
                                onPressed: _resetAllFilters,
                                child: const Text('Clear All Filters', style: TextStyle(fontWeight: FontWeight.w700)),
                              ),
                            ],
                          ],
                        ),
                      ),
                    )
                  : ListView.builder(
                      controller: _scrollController,
                      physics: const AlwaysScrollableScrollPhysics(),
                      padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                      itemCount: filteredVisits.length + (_isLoadingMore ? 1 : 0),
                      itemBuilder: (context, index) {
                        if (index >= filteredVisits.length) {
                          return const _VisitHistorySkeletonList(
                            itemCount: 2,
                            embedded: true,
                          );
                        }
                        final visit = filteredVisits[index];
                        return _buildVisitCard(visit);
                      },
                    )),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildActivePill({required String label, required VoidCallback onRemove}) {
    return Container(
      margin: const EdgeInsets.only(right: 6),
      padding: const EdgeInsets.fromLTRB(8, 3, 4, 3),
      decoration: BoxDecoration(
        color: const Color(0xFFEFF6FF),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: const Color(0xFFBFDBFE)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(label, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF1E40AF))),
          const SizedBox(width: 4),
          InkWell(
            onTap: onRemove,
            child: const Icon(Icons.close_rounded, size: 14, color: Color(0xFF1E40AF)),
          ),
        ],
      ),
    );
  }

  Widget _buildVisitCard(AgentModel visit) {
    final isGreen = visit.isGreenMark;
    final isRejectedOrCancelled = visit.isRejected || visit.isCancelled;
    final dt = (visit.createdAt ?? DateTime.now()).toLocal();
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    final dateStr = '${dt.day.toString().padLeft(2, '0')} ${months[dt.month - 1]} ${dt.year}';
    final hr = dt.hour % 12 == 0 ? 12 : dt.hour % 12;
    final min = dt.minute.toString().padLeft(2, '0');
    final ampm = dt.hour >= 12 ? 'PM' : 'AM';
    final timeStr = '${hr.toString().padLeft(2, '0')}:$min $ampm';
    final visitNo = _formatVisitNo(visit);

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: isRejectedOrCancelled ? const Color(0xFFFCA5A5) : const Color(0xFFE2E8F0),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        borderRadius: BorderRadius.circular(14),
        child: InkWell(
          onTap: () => _openDetailsModal(visit),
          borderRadius: BorderRadius.circular(14),
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Top Row: Visit No. + Date & Time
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

                // Middle Row: Storefront Icon + Shop Name / Owner (No Approved badge)
                Row(
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    Container(
                      width: 42,
                      height: 42,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        color: isGreen ? const Color(0xFFF0FDF4) : const Color(0xFFFFFBEB),
                      ),
                      child: Icon(
                        Icons.storefront_outlined,
                        color: isGreen ? const Color(0xFF16A34A) : const Color(0xFFD97706),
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
                              fontWeight: FontWeight.w600,
                              fontSize: 14.5,
                              color: Color(0xFF1E293B),
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            '${visit.ownerName} • ${visit.phone}',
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
                const SizedBox(height: 10),

                // Location Line: Icon centered directly under Shop Icon, text aligned with Shop Name
                Row(
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    const SizedBox(
                      width: 42,
                      child: Center(
                        child: Icon(Icons.location_on_outlined, size: 16, color: Color(0xFF64748B)),
                      ),
                    ),
                    const SizedBox(width: 11),
                    Expanded(
                      child: Text(
                        '${visit.address}${visit.city != null ? ", ${visit.city}" : ""}',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 12, color: Color(0xFF475569)),
                      ),
                    ),
                  ],
                ),

                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 10),
                  child: Divider(height: 1, color: Color(0xFFF1F5F9)),
                ),

                // Bottom Row: Mark Tag + Compact View Button
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(
                        color: isGreen ? const Color(0xFFF0FDF4) : const Color(0xFFFFFBEB),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            Icons.my_location_rounded,
                            size: 13,
                            color: isGreen ? const Color(0xFF16A34A) : const Color(0xFFD97706),
                          ),
                          const SizedBox(width: 4),
                          Text(
                            isGreen ? 'Green Mark (In Area)' : 'Yellow Mark (Out of Area)',
                            style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w600,
                              color: isGreen ? const Color(0xFF15803D) : const Color(0xFFB45309),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const Spacer(),
                    OutlinedButton.icon(
                      onPressed: () => _openDetailsModal(visit),
                      icon: const Icon(Icons.visibility_outlined, size: 15),
                      label: const Text('View', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700)),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: const Color(0xFF2E5AAC),
                        side: const BorderSide(color: Color(0xFF93C5FD)),
                        backgroundColor: const Color(0xFFF8FAFC),
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                        minimumSize: Size.zero,
                        tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                      ),
                    ),
                  ],
                ),

              // Rejection / Cancellation Remark Banner
              if (isRejectedOrCancelled) ...[
                const SizedBox(height: 10),
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: const Color(0xFFFEF2F2),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: const Color(0xFFFCA5A5)),
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Icon(
                        visit.status == 'cancelled' ? Icons.cancel_outlined : Icons.report_problem_rounded,
                        color: const Color(0xFFDC2626),
                        size: 18,
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              visit.status == 'cancelled' ? 'Visit Cancelled by Admin' : 'Visit Rejected by Admin',
                              style: const TextStyle(
                                fontWeight: FontWeight.w800,
                                fontSize: 12,
                                color: Color(0xFF991B1B),
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              visit.adminRemark?.isNotEmpty == true
                                  ? 'Remark: "${visit.adminRemark}"'
                                  : 'No remark entered. Please check with your area manager.',
                              style: const TextStyle(
                                fontSize: 11.5,
                                color: Color(0xFF7F1D1D),
                                height: 1.3,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
      ),
    );
  }

  Future<void> _pickSingleRangeDate({required bool isFrom}) async {
    final now = DateTime.now();
    final initial = isFrom
        ? (_fromDate ?? _toDate ?? now)
        : (_toDate ?? _fromDate ?? now);
    final picked = await showDatePicker(
      context: context,
      initialDate: initial.isAfter(now) ? now : initial,
      firstDate: DateTime(now.year - 2),
      lastDate: now,
    );
    if (picked != null && mounted) {
      setState(() {
        if (isFrom) {
          _fromDate = picked;
          if (_toDate != null && _toDate!.isBefore(picked)) {
            _toDate = picked;
          }
        } else {
          _toDate = picked;
          if (_fromDate != null && picked.isBefore(_fromDate!)) {
            _fromDate = picked;
          }
        }
      });
    }
  }

  // Bottom Filter Sheet (Slide-Up Panel)
  void _openFilterSheet(BuildContext context) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      sheetAnimationStyle: AnimationStyle(
        duration: const Duration(milliseconds: 350),
        reverseDuration: const Duration(milliseconds: 250),
      ),
      builder: (sheetCtx) {
        DateTime? draftFromDate = _fromDate;
        DateTime? draftToDate = _toDate;
        String draftStatus = _statusFilter;
        String draftArea = _areaFilter;

        return StatefulBuilder(
          builder: (sheetCtx, setSheetState) {
            return Container(
              constraints: BoxConstraints(
                maxHeight: MediaQuery.of(context).size.height * 0.78,
              ),
              decoration: const BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
              ),
              child: SafeArea(
                top: false,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    // Drag Handle
                    Center(
                      child: Container(
                        width: 40,
                        height: 4,
                        margin: const EdgeInsets.only(top: 12, bottom: 6),
                        decoration: BoxDecoration(
                          color: const Color(0xFFCBD5E1),
                          borderRadius: BorderRadius.circular(2),
                        ),
                      ),
                    ),
                    // Sheet Header
                    Container(
                      padding: const EdgeInsets.fromLTRB(20, 8, 12, 14),
                      decoration: const BoxDecoration(
                        border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0))),
                      ),
                      child: Row(
                        children: [
                          const Icon(Icons.filter_alt_rounded, color: Color(0xFF2E5AAC), size: 21),
                          const SizedBox(width: 10),
                          const Text(
                            'Filters',
                            style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                          ),
                          const Spacer(),
                          IconButton(
                            icon: const Icon(Icons.close_rounded, size: 22, color: Color(0xFF64748B)),
                            onPressed: () => Navigator.of(sheetCtx).pop(),
                          ),
                        ],
                      ),
                    ),

                    // Filter Options Body
                    Flexible(
                      child: ListView(
                        shrinkWrap: true,
                        padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
                        children: [
                          // 1. Date Range (Top)
                          const Text(
                            'DATE RANGE',
                            style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF64748B), letterSpacing: 0.8),
                          ),
                          const SizedBox(height: 8),
                          Row(
                            children: [
                              Expanded(
                                child: InkWell(
                                  onTap: () async {
                                    final now = DateTime.now();
                                    final initial = draftFromDate ?? draftToDate ?? now;
                                    final picked = await showDatePicker(
                                      context: sheetCtx,
                                      initialDate: initial.isAfter(now) ? now : initial,
                                      firstDate: DateTime(now.year - 2),
                                      lastDate: now,
                                    );
                                    if (picked != null) {
                                      setSheetState(() {
                                        draftFromDate = picked;
                                        if (draftToDate != null && draftToDate!.isBefore(picked)) {
                                          draftToDate = picked;
                                        }
                                      });
                                    }
                                  },
                                  borderRadius: BorderRadius.circular(12),
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
                                    decoration: BoxDecoration(
                                      color: const Color(0xFFF8FAFC),
                                      borderRadius: BorderRadius.circular(12),
                                      border: Border.all(
                                        color: draftFromDate != null ? const Color(0xFF2563EB) : const Color(0xFFE2E8F0),
                                      ),
                                    ),
                                    child: Row(
                                      children: [
                                        const Icon(Icons.calendar_today_rounded, size: 15, color: Color(0xFF64748B)),
                                        const SizedBox(width: 8),
                                        Expanded(
                                          child: Text(
                                            draftFromDate != null ? _formatDateOnly(draftFromDate) : 'From Date',
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: TextStyle(
                                              fontSize: 13,
                                              fontWeight: draftFromDate != null ? FontWeight.w600 : FontWeight.w400,
                                              color: draftFromDate != null ? const Color(0xFF1E293B) : const Color(0xFF94A3B8),
                                            ),
                                          ),
                                        ),
                                        if (draftFromDate != null)
                                          GestureDetector(
                                            onTap: () => setSheetState(() => draftFromDate = null),
                                            child: const Icon(Icons.close_rounded, size: 16, color: Color(0xFF64748B)),
                                          ),
                                      ],
                                    ),
                                  ),
                                ),
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                child: InkWell(
                                  onTap: () async {
                                    final now = DateTime.now();
                                    final initial = draftToDate ?? draftFromDate ?? now;
                                    final picked = await showDatePicker(
                                      context: sheetCtx,
                                      initialDate: initial.isAfter(now) ? now : initial,
                                      firstDate: DateTime(now.year - 2),
                                      lastDate: now,
                                    );
                                    if (picked != null) {
                                      setSheetState(() {
                                        draftToDate = picked;
                                        if (draftFromDate != null && picked.isBefore(draftFromDate!)) {
                                          draftFromDate = picked;
                                        }
                                      });
                                    }
                                  },
                                  borderRadius: BorderRadius.circular(12),
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
                                    decoration: BoxDecoration(
                                      color: const Color(0xFFF8FAFC),
                                      borderRadius: BorderRadius.circular(12),
                                      border: Border.all(
                                        color: draftToDate != null ? const Color(0xFF2563EB) : const Color(0xFFE2E8F0),
                                      ),
                                    ),
                                    child: Row(
                                      children: [
                                        const Icon(Icons.calendar_today_rounded, size: 15, color: Color(0xFF64748B)),
                                        const SizedBox(width: 8),
                                        Expanded(
                                          child: Text(
                                            draftToDate != null ? _formatDateOnly(draftToDate) : 'To Date',
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: TextStyle(
                                              fontSize: 13,
                                              fontWeight: draftToDate != null ? FontWeight.w600 : FontWeight.w400,
                                              color: draftToDate != null ? const Color(0xFF1E293B) : const Color(0xFF94A3B8),
                                            ),
                                          ),
                                        ),
                                        if (draftToDate != null)
                                          GestureDetector(
                                            onTap: () => setSheetState(() => draftToDate = null),
                                            child: const Icon(Icons.close_rounded, size: 16, color: Color(0xFF64748B)),
                                          ),
                                      ],
                                    ),
                                  ),
                                ),
                              ),
                            ],
                          ),

                          const SizedBox(height: 18),

                          // 2. Visit Status Dropdown
                          const Text(
                            'VISIT STATUS',
                            style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF64748B), letterSpacing: 0.8),
                          ),
                          const SizedBox(height: 8),
                          _buildCleanDropdownField(
                            value: draftStatus,
                            options: const [
                              ('all', 'All Visits'),
                              ('approved', 'Approved Visit'),
                              ('pending', 'Conflict Visit'),
                              ('rejected', 'Rejected / Excluded'),
                            ],
                            onChanged: (val) {
                              setSheetState(() => draftStatus = val);
                            },
                          ),

                          const SizedBox(height: 18),

                          // 3. Geofence Territory Dropdown Filter
                          const Text(
                            'TERRITORY GEOFENCE',
                            style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF64748B), letterSpacing: 0.8),
                          ),
                          const SizedBox(height: 8),
                          _buildCleanDropdownField(
                            value: draftArea,
                            options: const [
                              ('all', 'All Areas'),
                              ('green', 'Green Mark (In Area)'),
                              ('yellow', 'Yellow Mark (Out of Area)'),
                            ],
                            onChanged: (val) {
                              setSheetState(() => draftArea = val);
                            },
                          ),
                        ],
                      ),
                    ),

                    // Footer Actions
                    Container(
                      padding: const EdgeInsets.fromLTRB(20, 14, 20, 16),
                      decoration: const BoxDecoration(
                        border: Border(top: BorderSide(color: Color(0xFFE2E8F0))),
                      ),
                      child: Row(
                        children: [
                          Expanded(
                            child: OutlinedButton(
                              onPressed: () {
                                Navigator.of(sheetCtx).pop();
                                _resetAllFilters();
                              },
                              style: OutlinedButton.styleFrom(
                                foregroundColor: const Color(0xFF64748B),
                                side: const BorderSide(color: Color(0xFFCBD5E1)),
                                padding: const EdgeInsets.symmetric(vertical: 12),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                              ),
                              child: const Text('Reset', style: TextStyle(fontWeight: FontWeight.w600)),
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: FilledButton(
                              onPressed: () {
                                setState(() {
                                  _fromDate = draftFromDate;
                                  _toDate = draftToDate;
                                  _statusFilter = draftStatus;
                                  _areaFilter = draftArea;
                                });
                                Navigator.of(sheetCtx).pop();
                                _fetchVisitsFromServer();
                              },
                              style: FilledButton.styleFrom(
                                backgroundColor: const Color(0xFF2E5AAC),
                                foregroundColor: Colors.white,
                                padding: const EdgeInsets.symmetric(vertical: 12),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                              ),
                              child: const Text('Apply', style: TextStyle(fontWeight: FontWeight.w600)),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }

  Widget _buildCleanDropdownField({
    required String value,
    required List<(String, String)> options,
    required ValueChanged<String> onChanged,
  }) {
    final selectedLabel = options
        .firstWhere((e) => e.$1 == value, orElse: () => options.first)
        .$2;

    return LayoutBuilder(
      builder: (context, constraints) {
        return PopupMenuButton<String>(
          initialValue: value,
          onSelected: onChanged,
          position: PopupMenuPosition.under,
          offset: const Offset(0, 4),
          color: Colors.white,
          surfaceTintColor: Colors.white,
          elevation: 4,
          shadowColor: Colors.black.withValues(alpha: 0.12),
          constraints: BoxConstraints(
            minWidth: constraints.maxWidth,
            maxWidth: constraints.maxWidth,
            maxHeight: 240,
          ),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
            side: const BorderSide(color: Color(0xFFCBD5E1), width: 1),
          ),
          itemBuilder: (context) => [
            for (int i = 0; i < options.length; i++)
              PopupMenuItem<String>(
                value: options[i].$1,
                height: 40,
                padding: const EdgeInsets.symmetric(horizontal: 14),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        options[i].$2,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: options[i].$1 == value ? FontWeight.w600 : FontWeight.w500,
                          color: options[i].$1 == value ? const Color(0xFF2E5AAC) : const Color(0xFF1E293B),
                        ),
                      ),
                    ),
                    if (options[i].$1 == value)
                      const Icon(Icons.check_rounded, size: 16, color: Color(0xFF2E5AAC)),
                  ],
                ),
              ),
          ],
          child: Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
            decoration: BoxDecoration(
              color: const Color(0xFFF8FAFC),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: const Color(0xFFCBD5E1), width: 1),
            ),
            child: Row(
              children: [
                Expanded(
                  child: Text(
                    selectedLabel,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w500,
                      color: Color(0xFF1E293B),
                    ),
                  ),
                ),
                const Icon(Icons.keyboard_arrow_down_rounded, size: 20, color: Color(0xFF64748B)),
              ],
            ),
          ),
        );
      },
    );
  }

  String _formatDateOnly(DateTime? dt) {
    if (dt == null) return 'Select Date';
    final local = dt.toLocal();
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    return '${local.day} ${months[local.month - 1]} ${local.year}';
  }

  void _openImageDialog(BuildContext context, String imageUrl, String title) {
    showDialog<void>(
      context: context,
      builder: (ctx) => Dialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Padding(
              padding: const EdgeInsets.all(12),
              child: Row(
                children: [
                  Expanded(child: Text(title, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13))),
                  IconButton(onPressed: () => Navigator.pop(ctx), icon: const Icon(Icons.close, size: 20)),
                ],
              ),
            ),
            ClipRRect(
              borderRadius: const BorderRadius.vertical(bottom: Radius.circular(16)),
              child: Image.network(
                imageUrl,
                fit: BoxFit.cover,
                errorBuilder: (context, error, stackTrace) => const Padding(
                  padding: EdgeInsets.all(30),
                  child: Center(child: Text('Image not available')),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

// Slide-Up Modal Bottom Sheet for Visit More Details
class _VisitDetailsSheet extends StatelessWidget {
  final AgentModel visit;
  final void Function(String url, String title) onOpenImage;

  const _VisitDetailsSheet({required this.visit, required this.onOpenImage});

  @override
  Widget build(BuildContext context) {
    final isGreen = visit.isGreenMark;
    final isRejectedOrCancelled = visit.isRejected || visit.isCancelled;

    return Container(
      constraints: BoxConstraints(
        maxHeight: MediaQuery.of(context).size.height * 0.88,
      ),
      decoration: const BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      child: SafeArea(
        top: false,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            // Top Drag Handle
            Center(
              child: Container(
                margin: const EdgeInsets.only(top: 10, bottom: 8),
                width: 44,
                height: 4.5,
                decoration: BoxDecoration(
                  color: const Color(0xFFCBD5E1),
                  borderRadius: BorderRadius.circular(2.5),
                ),
              ),
            ),

            // Header Row
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 6, 12, 12),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          visit.shopName,
                          style: const TextStyle(
                            fontSize: 17,
                            fontWeight: FontWeight.w600,
                            color: Color(0xFF1E293B),
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          'Code: ${visit.agentCode} • ${visit.ownerName}',
                          style: const TextStyle(fontSize: 12.5, color: Color(0xFF64748B), fontWeight: FontWeight.w500),
                        ),
                      ],
                    ),
                  ),
                  _buildDetailsStatusBadge(visit.status),
                  const SizedBox(width: 4),
                  IconButton(
                    icon: const Icon(Icons.close_rounded, size: 22, color: Color(0xFF64748B)),
                    onPressed: () => Navigator.pop(context),
                  ),
                ],
              ),
            ),

            const Divider(height: 1, color: Color(0xFFE2E8F0)),

            // Scrollable Details Body
            Expanded(
              child: ListView(
                padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 14),
                children: [
                  // Prominent Status / Remark Box
                  if (isRejectedOrCancelled) ...[
                    Container(
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: const Color(0xFFFEF2F2),
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(color: const Color(0xFFFCA5A5), width: 1.2),
                      ),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Icon(
                            visit.status == 'cancelled' ? Icons.cancel_outlined : Icons.report_problem_rounded,
                            color: const Color(0xFFDC2626),
                            size: 22,
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  visit.status == 'cancelled' ? 'Visit Cancelled by Admin' : 'Visit Rejected by Admin',
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w600,
                                    fontSize: 13.5,
                                    color: Color(0xFF991B1B),
                                  ),
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  visit.adminRemark?.isNotEmpty == true
                                      ? 'Remark: "${visit.adminRemark}"'
                                      : 'No reason provided by admin.',
                                  style: const TextStyle(
                                    fontSize: 13,
                                    color: Color(0xFF7F1D1D),
                                    fontWeight: FontWeight.w500,
                                    height: 1.35,
                                  ),
                                ),
                                const SizedBox(height: 4),
                                const Text(
                                  'Please consult with your distributor manager to rectify and re-submit if required.',
                                  style: TextStyle(fontSize: 11, color: Color(0xFF991B1B)),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 14),
                  ] else if (visit.isApproved) ...[
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: const Color(0xFFF8FAFC),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                      ),
                      child: const Row(
                        children: [
                          Icon(Icons.verified_outlined, color: Color(0xFF2E5AAC), size: 19),
                          SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              'Verified & Approved by Distributor Admin',
                              style: TextStyle(fontWeight: FontWeight.w500, fontSize: 12.5, color: Color(0xFF334155)),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 14),
                  ] else ...[
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: const Color(0xFFFFFBEB),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: const Color(0xFFFDE68A)),
                      ),
                      child: const Row(
                        children: [
                          Icon(Icons.hourglass_top_rounded, color: Color(0xFFD97706), size: 20),
                          SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              'Visit Logged - Awaiting Admin Verification',
                              style: TextStyle(fontWeight: FontWeight.w800, fontSize: 12.5, color: Color(0xFF92400E)),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 14),
                  ],

                  // 1. Agent & Shop Details Section
                  _buildSectionHeader(Icons.storefront_rounded, 'Shop & Agent Details'),
                  const SizedBox(height: 8),
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF8FAFC),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: const Color(0xFFE2E8F0)),
                    ),
                    child: Column(
                      children: [
                        _buildDetailRow('Shop Name', visit.shopName),
                        const Divider(height: 14, color: Color(0xFFE2E8F0)),
                        _buildDetailRow('Owner / Agent', visit.ownerName),
                        const Divider(height: 14, color: Color(0xFFE2E8F0)),
                        _buildDetailRow('Phone Number', visit.phone),
                        const Divider(height: 14, color: Color(0xFFE2E8F0)),
                        _buildDetailRow('Email', visit.email?.isNotEmpty == true ? visit.email! : 'Not specified'),
                        const Divider(height: 14, color: Color(0xFFE2E8F0)),
                        _buildDetailRow('Shop Address', visit.address),
                        const Divider(height: 14, color: Color(0xFFE2E8F0)),
                        _buildDetailRow('City & Pincode', '${visit.city ?? "-"}, ${visit.pincode ?? "-"}'),
                        if (visit.district?.isNotEmpty == true) ...[
                          const Divider(height: 14, color: Color(0xFFE2E8F0)),
                          _buildDetailRow('District', visit.district!),
                        ],
                      ],
                    ),
                  ),

                  const SizedBox(height: 18),

                  // 2. GPS Location & Geofence Section
                  _buildSectionHeader(Icons.location_on_rounded, 'Live Location & Geofence'),
                  const SizedBox(height: 8),
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF8FAFC),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: const Color(0xFFE2E8F0)),
                    ),
                    child: Column(
                      children: [
                        Row(
                          children: [
                            const Text('Geofence Area', style: TextStyle(fontSize: 12.5, color: Color(0xFF64748B), fontWeight: FontWeight.w500)),
                            const Spacer(),
                            Text(
                              isGreen ? 'In Area (Green Mark)' : 'Out of Area (Yellow Mark)',
                              style: TextStyle(
                                fontSize: 12.5,
                                fontWeight: FontWeight.w600,
                                color: isGreen ? const Color(0xFF334155) : const Color(0xFFB45309),
                              ),
                            ),
                          ],
                        ),
                        const Divider(height: 14, color: Color(0xFFE2E8F0)),
                        _buildDetailRow('GPS Coordinates', '${visit.latitude.toStringAsFixed(5)}, ${visit.longitude.toStringAsFixed(5)}'),
                        const Divider(height: 14, color: Color(0xFFE2E8F0)),
                        _buildDetailRow('Territory Distance', '${visit.distanceFromDistributorKm?.toStringAsFixed(2) ?? "0.0"} km'),
                        const Divider(height: 14, color: Color(0xFFE2E8F0)),
                        _buildDetailRow('Date & Time Logged', _formatFullDateTime(visit.createdAt)),
                      ],
                    ),
                  ),

                  const SizedBox(height: 18),

                  // 3. Captured Photos Section
                  _buildSectionHeader(Icons.photo_camera_rounded, 'Visit Photos Captured'),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Expanded(
                        child: _buildPhotoTile(
                          title: 'Shop Photo',
                          url: visit.shopPhotoUrl,
                          onTap: visit.shopPhotoUrl != null
                              ? () => onOpenImage(visit.shopPhotoUrl!, 'Shop Photo - ${visit.shopName}')
                              : null,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: _buildPhotoTile(
                          title: 'Distributor Selfie',
                          url: visit.selfiePhotoUrl,
                          onTap: visit.selfiePhotoUrl != null
                              ? () => onOpenImage(visit.selfiePhotoUrl!, 'Selfie Photo - ${visit.ownerName}')
                              : null,
                        ),
                      ),
                    ],
                  ),

                  const SizedBox(height: 24),

                  // Close Details Button
                  FilledButton(
                    onPressed: () => Navigator.pop(context),
                    style: FilledButton.styleFrom(
                      backgroundColor: const Color(0xFF0F172A),
                      foregroundColor: Colors.white,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    child: const Text('Close Details', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 14)),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSectionHeader(IconData icon, String title) {
    return Row(
      children: [
        Icon(icon, size: 16, color: const Color(0xFF1E3A8A)),
        const SizedBox(width: 6),
        Text(
          title,
          style: const TextStyle(
            fontSize: 13,
            fontWeight: FontWeight.w800,
            color: Color(0xFF0F172A),
          ),
        ),
      ],
    );
  }

  Widget _buildDetailRow(String label, String value) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          width: 110,
          child: Text(
            label,
            style: const TextStyle(fontSize: 12.5, color: Color(0xFF64748B), fontWeight: FontWeight.w600),
          ),
        ),
        Expanded(
          child: Text(
            value,
            textAlign: TextAlign.end,
            style: const TextStyle(
              fontSize: 12.5,
              fontWeight: FontWeight.w700,
              color: Color(0xFF0F172A),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildPhotoTile({required String title, required String? url, VoidCallback? onTap}) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        height: 120,
        decoration: BoxDecoration(
          color: const Color(0xFFF1F5F9),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: const Color(0xFFE2E8F0)),
        ),
        child: url != null && url.isNotEmpty
            ? ClipRRect(
                borderRadius: BorderRadius.circular(12),
                child: Stack(
                  fit: StackFit.expand,
                  children: [
                    Image.network(
                      url,
                      fit: BoxFit.cover,
                      errorBuilder: (context, error, stackTrace) => const Center(
                        child: Icon(Icons.broken_image_rounded, color: Color(0xFF94A3B8), size: 30),
                      ),
                    ),
                    Positioned(
                      bottom: 0,
                      left: 0,
                      right: 0,
                      child: Container(
                        padding: const EdgeInsets.symmetric(vertical: 4, horizontal: 6),
                        color: Colors.black54,
                        child: Text(
                          title,
                          textAlign: TextAlign.center,
                          style: const TextStyle(color: Colors.white, fontSize: 10.5, fontWeight: FontWeight.w700),
                        ),
                      ),
                    ),
                  ],
                ),
              )
            : Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const Icon(Icons.add_photo_alternate_outlined, color: Color(0xFF94A3B8), size: 28),
                  const SizedBox(height: 6),
                  Text(
                    title,
                    style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF64748B)),
                  ),
                  const SizedBox(height: 2),
                  const Text('No photo', style: TextStyle(fontSize: 9.5, color: Color(0xFF94A3B8))),
                ],
              ),
      ),
    );
  }

  Widget _buildDetailsStatusBadge(String status) {
    Color bg;
    Color fg;
    String text;

    switch (status.toLowerCase()) {
      case 'approved':
        bg = const Color(0xFFDCFCE7);
        fg = const Color(0xFF15803D);
        text = '✓ Approved';
        break;
      case 'rejected':
        bg = const Color(0xFFFEE2E2);
        fg = const Color(0xFFB91C1C);
        text = '✗ Rejected';
        break;
      case 'cancelled':
        bg = const Color(0xFFF1F5F9);
        fg = const Color(0xFF475569);
        text = '🚫 Cancelled';
        break;
      case 'pending':
      default:
        bg = const Color(0xFFFEF3C7);
        fg = const Color(0xFFB45309);
        text = '⏳ Pending';
        break;
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        text,
        style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: fg),
      ),
    );
  }

  String _formatFullDateTime(DateTime? dt) {
    if (dt == null) return 'N/A';
    final local = dt.toLocal();
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    final hour = local.hour > 12 ? local.hour - 12 : (local.hour == 0 ? 12 : local.hour);
    final period = local.hour >= 12 ? 'PM' : 'AM';
    final min = local.minute.toString().padLeft(2, '0');
    return '${local.day} ${months[local.month - 1]} ${local.year}, ${hour.toString().padLeft(2, '0')}:$min $period';
  }
}

class _YourRatingScreen extends StatelessWidget {
  const _YourRatingScreen();

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<DistributorProvider>();
    final summary = provider.summary;
    final user = provider.user;
    final now = DateTime.now();

    // 1. Area Cover calculation
    final totalKm = summary?.totalDistanceKm ?? 0.0;
    final uniqueAreas = provider.agents
        .map((a) => (a.city ?? a.district ?? '').trim().toLowerCase())
        .where((e) => e.isNotEmpty)
        .toSet()
        .length;
    final targetRadiusKm = (user?.radiusKm ?? 50.0).clamp(10.0, 500.0);
    final areaCoverProgress = ((totalKm / targetRadiusKm) * 0.6 + (uniqueAreas / 10.0) * 0.4).clamp(0.0, 1.0);
    final areaCoverRating = (areaCoverProgress * 5.0).clamp(0.0, 5.0);

    // 2. Admin Panel Monthly Target calculation
    final monthlyVisits = provider.agents.where((a) {
      final dt = a.createdAt;
      return dt != null && dt.year == now.year && dt.month == now.month;
    }).length;
    const int monthlyTarget = 30;
    final targetProgress = (monthlyVisits / monthlyTarget).clamp(0.0, 1.0);
    final targetRating = (targetProgress * 5.0).clamp(0.0, 5.0);

    final overallRating = ((areaCoverRating + targetRating) / 2.0);

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        elevation: 0.5,
        title: const Text(
          'MY RATING',
          style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
        ),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Overall Monthly Rating Card
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [Color(0xFF1E3A8A), Color(0xFF2563EB)],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(18),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'MONTHLY PERFORMANCE',
                          style: TextStyle(
                            color: Colors.white70,
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                            letterSpacing: 0.6,
                          ),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          '${overallRating.toStringAsFixed(1)} / 5.0',
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 28,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        const SizedBox(height: 4),
                        const Text(
                          'Based on Area Cover & Admin Monthly Target',
                          style: TextStyle(color: Colors.white70, fontSize: 12),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    width: 60,
                    height: 60,
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.16),
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(Icons.star_rounded, color: Color(0xFFFACC15), size: 36),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),

            // 1. Area Cover Rating Card
            _RatingMetricCard(
              title: '1. AREA COVER',
              subtitle: 'Territory distance covered & unique areas visited',
              rating: areaCoverRating,
              progress: areaCoverProgress,
              accentColor: const Color(0xFF059669),
              icon: Icons.map_outlined,
              metrics: [
                ('Distance Covered', '${totalKm.toStringAsFixed(1)} km'),
                ('Areas Covered', '$uniqueAreas Areas'),
                ('Territory Radius', '${targetRadiusKm.toStringAsFixed(0)} km'),
              ],
            ),
            const SizedBox(height: 14),

            // 2. Admin Panel Monthly Target Card
            _RatingMetricCard(
              title: '2. ADMIN PANEL MONTHLY TARGET',
              subtitle: 'Monthly visits & partners achieved vs Admin target',
              rating: targetRating,
              progress: targetProgress,
              accentColor: const Color(0xFF2563EB),
              icon: Icons.track_changes_rounded,
              metrics: [
                ('This Month Visits', '$monthlyVisits'),
                ('Monthly Target', '$monthlyTarget'),
                ('Achievement', '${(targetProgress * 100).round()}%'),
              ],
            ),
            const SizedBox(height: 16),

            // Upcoming Future Updates Info Card
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: const Color(0xFFFFFBEB),
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: const Color(0xFFFDE68A)),
              ),
              child: const Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Icon(Icons.upcoming_rounded, size: 18, color: Color(0xFFD97706)),
                      SizedBox(width: 8),
                      Text(
                        'Upcoming Rating Parameters',
                        style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFF92400E)),
                      ),
                    ],
                  ),
                  SizedBox(height: 6),
                  Text(
                    '• Total Area / Partner ratio\n• Population-based Partner target',
                    style: TextStyle(fontSize: 12, color: Color(0xFF78350F), height: 1.4),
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

class _RatingMetricCard extends StatelessWidget {
  final String title;
  final String subtitle;
  final double rating;
  final double progress;
  final Color accentColor;
  final IconData icon;
  final List<(String, String)> metrics;

  const _RatingMetricCard({
    required this.title,
    required this.subtitle,
    required this.rating,
    required this.progress,
    required this.accentColor,
    required this.icon,
    required this.metrics,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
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
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: accentColor.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(icon, color: accentColor, size: 22),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                    ),
                    Text(
                      subtitle,
                      style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B)),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: accentColor.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.star_rounded, size: 15, color: Color(0xFFF59E0B)),
                    const SizedBox(width: 3),
                    Text(
                      rating.toStringAsFixed(1),
                      style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: accentColor),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          ClipRRect(
            borderRadius: BorderRadius.circular(999),
            child: LinearProgressIndicator(
              value: progress,
              minHeight: 8,
              backgroundColor: const Color(0xFFF1F5F9),
              valueColor: AlwaysStoppedAnimation<Color>(accentColor),
            ),
          ),
          const SizedBox(height: 14),
          Row(
            children: metrics
                .map(
                  (m) => Expanded(
                    child: Column(
                      children: [
                        Text(m.$1, style: const TextStyle(fontSize: 10.5, color: Color(0xFF64748B))),
                        const SizedBox(height: 2),
                        Text(
                          m.$2,
                          style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Color(0xFF0F172A)),
                        ),
                      ],
                    ),
                  ),
                )
                .toList(),
          ),
        ],
      ),
    );
  }
}

class _VisitHistorySkeletonList extends StatefulWidget {
  final int itemCount;
  final bool embedded;

  const _VisitHistorySkeletonList({
    this.itemCount = 5,
    this.embedded = false,
  });

  @override
  State<_VisitHistorySkeletonList> createState() => _VisitHistorySkeletonListState();
}

class _VisitHistorySkeletonListState extends State<_VisitHistorySkeletonList>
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
          shrinkWrap: widget.embedded,
          physics: widget.embedded
              ? const NeverScrollableScrollPhysics()
              : const AlwaysScrollableScrollPhysics(),
          padding: widget.embedded
              ? const EdgeInsets.only(top: 4)
              : const EdgeInsets.fromLTRB(16, 8, 16, 24),
          itemCount: widget.itemCount,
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
                    Container(width: 150, height: 15, decoration: BoxDecoration(color: shade, borderRadius: BorderRadius.circular(6))),
                    Container(width: 72, height: 20, decoration: BoxDecoration(color: shade, borderRadius: BorderRadius.circular(999))),
                  ],
                ),
                const SizedBox(height: 8),
                Container(width: 190, height: 12, decoration: BoxDecoration(color: shade, borderRadius: BorderRadius.circular(6))),
                const SizedBox(height: 10),
                Container(width: 240, height: 12, decoration: BoxDecoration(color: shade, borderRadius: BorderRadius.circular(6))),
              ],
            ),
          ),
        );
      },
    );
  }
}
