import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';

import 'package:max_mix_app/models/distributor_models.dart';
import 'package:max_mix_app/providers/distributor_provider.dart';
import 'package:max_mix_app/screens/exchange_stock_screen.dart';
import 'package:max_mix_app/screens/make_order_screen.dart';
import 'package:max_mix_app/screens/market_visit_hub_screen.dart';
import 'package:max_mix_app/services/distributor_api_service.dart';

class _VerifyMockApiService extends DistributorApiService {
  @override
  Future<List<AgentModel>> getAgents() async => [];

  @override
  Future<List<DistributorStockModel>> getDistributorStocks() async => [];

  @override
  Future<Map<String, dynamic>> getExchanges() async => {
        'success': true,
        'data': {
          'available': [],
          'my_listings': [],
          'exchange_purchases': [],
          'exchange_sales_pending': [],
          'exchange_sales_history': [],
        },
      };
}

void main() {
  test('DistributorProvider.becomeFamilyEligibleVisits includes Admin-approved conflict visits', () {
    final provider = DistributorProvider(api: _VerifyMockApiService());
    provider.agents = [
      AgentModel(
        id: 1,
        agentCode: 'DIST-AG-01',
        shopName: 'Approved Conflict Shop',
        ownerName: 'Amit',
        phone: '9999999999',
        address: 'Market',
        latitude: 26.9,
        longitude: 75.8,
        isWithinGeofence: true,
        distanceRadiusCheckedM: 500,
        verificationStatus: 'conflict',
        approvalStatus: 'approved',
        status: 'approved',
        isPartner: false,
        stocks: [],
        discussions: [],
      ),
      AgentModel(
        id: 2,
        agentCode: 'DIST-AG-02',
        shopName: 'Pending Conflict Shop',
        ownerName: 'Suresh',
        phone: '8888888888',
        address: 'Market',
        latitude: 26.9,
        longitude: 75.8,
        isWithinGeofence: true,
        distanceRadiusCheckedM: 500,
        verificationStatus: 'conflict',
        approvalStatus: 'pending_discussion',
        status: 'pending',
        isPartner: false,
        stocks: [],
        discussions: [],
      ),
    ];

    final eligible = provider.becomeFamilyEligibleVisits;
    expect(eligible.length, 1);
    expect(eligible.first.id, 1);
  });

  testWidgets('See Your Visit searches by Visit No. (VST-...) and agentCode', (tester) async {
    final provider = DistributorProvider(api: _VerifyMockApiService());
    provider.agents = [
      AgentModel(
        id: 7,
        agentCode: 'DIST-AG-07',
        serialNumber1: 'DIST-AG-07',
        shopName: 'Alpha Textiles',
        ownerName: 'Raj',
        phone: '9876543210',
        address: 'Bazar',
        latitude: 26.9,
        longitude: 75.8,
        distanceRadiusCheckedM: 500,
        verificationStatus: 'verified',
        approvalStatus: 'approved',
        status: 'approved',
        createdAt: DateTime(2026, 12, 12, 10, 0),
        isPartner: false,
        stocks: [],
        discussions: [],
      ),
      AgentModel(
        id: 8,
        agentCode: 'DIST-AG-08',
        serialNumber1: 'DIST-AG-08',
        shopName: 'Beta Garments',
        ownerName: 'Mohan',
        phone: '9876543211',
        address: 'Road',
        latitude: 26.9,
        longitude: 75.8,
        distanceRadiusCheckedM: 500,
        verificationStatus: 'verified',
        approvalStatus: 'approved',
        status: 'approved',
        createdAt: DateTime(2026, 12, 12, 11, 0),
        isPartner: false,
        stocks: [],
        discussions: [],
      ),
    ];

    await tester.pumpWidget(
      ChangeNotifierProvider<DistributorProvider>.value(
        value: provider,
        child: const MaterialApp(home: VisitHistoryScreen()),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Alpha Textiles'), findsOneWidget);
    expect(find.text('Beta Garments'), findsOneWidget);

    await tester.enterText(find.byType(TextField), 'VST-121226-007');
    await tester.pump(const Duration(milliseconds: 350));
    await tester.pumpAndSettle();

    expect(find.text('Alpha Textiles'), findsOneWidget);
    expect(find.text('Beta Garments'), findsNothing);
  });

  testWidgets('MakeOrderScreen with initialPartner opens Select Products directly with search bar', (tester) async {
    final provider = DistributorProvider(api: _VerifyMockApiService());
    final partner = AgentModel(
      id: 10,
      agentCode: 'DIST-AG-10',
      partnerCode: 'RPF00010',
      shopName: 'Direct Order Shop',
      ownerName: 'Karan',
      phone: '9876500000',
      address: 'Main Road',
      latitude: 26.9,
      longitude: 75.8,
      distanceRadiusCheckedM: 500,
      verificationStatus: 'verified',
      approvalStatus: 'approved',
      status: 'approved',
      isPartner: true,
      stocks: [],
      discussions: [],
    );

    await tester.pumpWidget(
      ChangeNotifierProvider<DistributorProvider>.value(
        value: provider,
        child: MaterialApp(home: MakeOrderScreen(initialPartner: partner)),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Direct Order Shop'), findsOneWidget);
    expect(find.text('Search by product name, SKU or fabric...'), findsOneWidget);
  });

  testWidgets('ExchangeHubScreen shows Requested Purchase List without separate Exchange Sale/Delivered Sales cards', (tester) async {
    final provider = DistributorProvider(api: _VerifyMockApiService());

    await tester.pumpWidget(
      ChangeNotifierProvider<DistributorProvider>.value(
        value: provider,
        child: const MaterialApp(home: ExchangeHubScreen()),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('My Exchanges'), findsOneWidget);
    expect(find.text('Requested Purchase List'), findsOneWidget);
    expect(find.text('Exchange Sale'), findsNothing);
    expect(find.text('Delivered Sales'), findsNothing);
  });
}
