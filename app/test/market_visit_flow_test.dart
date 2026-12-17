import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:max_mix_app/models/distributor_models.dart';
import 'package:max_mix_app/providers/distributor_provider.dart';
import 'package:max_mix_app/screens/field_tracking_map_screen.dart';
import 'package:max_mix_app/screens/gps_navigate_screen.dart';
import 'package:max_mix_app/screens/market_visit_hub_screen.dart';
import 'package:max_mix_app/screens/retailer_visit_wizard_screen.dart';
import 'package:max_mix_app/services/distributor_api_service.dart';

class _FakeVisitApiService extends DistributorApiService {
  final List<AgentModel> mockVisits = [
    AgentModel(
      id: 101,
      agentCode: 'AGT-001',
      shopName: 'Jaipur Trendz',
      ownerName: 'Sunil Meena',
      phone: '+91 9829011111',
      address: 'Shop 4, MI Road',
      city: 'Jaipur',
      latitude: 26.9124,
      longitude: 75.7873,
      distanceRadiusCheckedM: 500,
      isWithinGeofence: true,
      verificationStatus: 'verified',
      approvalStatus: 'pending_discussion',
      status: 'pending',
      stocks: [],
      discussions: [],
    ),
    AgentModel(
      id: 102,
      agentCode: 'AGT-002',
      shopName: 'Kailash Fashion Hub',
      ownerName: 'Kailash Jain',
      phone: '+91 9829022222',
      address: 'Dargah Bazar, Ajmer',
      city: 'Ajmer',
      latitude: 26.4499,
      longitude: 74.6399,
      distanceRadiusCheckedM: 500,
      isWithinGeofence: false,
      verificationStatus: 'verified',
      approvalStatus: 'rejected',
      status: 'rejected',
      adminRemark: 'Outside assigned distributor territory. Please re-assign to Ajmer team.',
      stocks: [],
      discussions: [],
    ),
  ];

  @override
  Future<List<AgentModel>> getAgents() async => mockVisits;

  @override
  Future<List<TrackingSessionModel>> getTrackingSessions() async => [];
}

void main() {
  testWidgets('MarketVisitHubScreen opens Tap Your Visit with live map & form below map', (tester) async {
    final fakeApi = _FakeVisitApiService();
    final provider = DistributorProvider(api: fakeApi);

    await tester.pumpWidget(
      ChangeNotifierProvider.value(
        value: provider,
        child: const MaterialApp(
          home: Scaffold(body: MarketVisitHubScreen()),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Market Visit'), findsOneWidget);
    expect(find.text('TAP YOUR VISIT'), findsOneWidget);
    expect(find.text('SEE YOUR VISIT'), findsOneWidget);

    // Tap on "TAP YOUR VISIT"
    await tester.ensureVisible(find.text('TAP YOUR VISIT'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('TAP YOUR VISIT'));
    await tester.pumpAndSettle();

    expect(find.byType(GpsNavigateScreen), findsOneWidget);
    expect(find.text('GPS NAVIGATE'), findsOneWidget);

    // Ensure CONTINUE VISIT is visible on screen before tapping
    await tester.ensureVisible(find.text('CONTINUE VISIT'));
    await tester.pumpAndSettle();

    // Tap CONTINUE VISIT on Green/Yellow status
    await tester.tap(find.text('CONTINUE VISIT'));
    await tester.pumpAndSettle();

    // Verify multi-step wizard opens at Step 2 (NEXT: SHOP & CUSTOMER DETAILS)
    expect(find.byType(RetailerVisitWizardScreen), findsOneWidget);
    expect(find.text('NEXT: SHOP & CUSTOMER DETAILS'), findsOneWidget);
    expect(find.text('Fill shop and customer details'), findsOneWidget);
    expect(find.text('AADHAAR NUMBER (OPTIONAL)'), findsOneWidget);
    expect(find.text('CONTINUE'), findsOneWidget);
  });

  testWidgets('See Your Visit screen displays visits, Green/Yellow marks and Admin Remark alert', (tester) async {
    final fakeApi = _FakeVisitApiService();
    final provider = DistributorProvider(api: fakeApi);
    provider.user = DistributorUser(
      id: 1,
      name: 'Test Distributor',
      email: 'dist@redyon.com',
      role: 'distributor',
    );
    provider.agents = fakeApi.mockVisits;

    await tester.pumpWidget(
      ChangeNotifierProvider.value(
        value: provider,
        child: const MaterialApp(
          home: Scaffold(body: MarketVisitHubScreen()),
        ),
      ),
    );
    await tester.pumpAndSettle();

    // Scroll to and tap on "SEE YOUR VISIT"
    await tester.ensureVisible(find.text('SEE YOUR VISIT'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('SEE YOUR VISIT'));
    await tester.pumpAndSettle();

    // Verify Header Stats & Visits
    expect(find.text('See Your Visit'), findsOneWidget);
    expect(find.text('Jaipur Trendz'), findsOneWidget);
    expect(find.text('Kailash Fashion Hub'), findsOneWidget);

    // Verify Green Mark & Yellow Mark
    expect(find.text('Green Mark (In Area)'), findsOneWidget);
    expect(find.text('Yellow Mark (Out of Area)'), findsOneWidget);

    // Verify Admin Remark Notification Alert for rejected visit
    expect(find.text('Visit Rejected by Admin'), findsOneWidget);
    expect(
      find.text('Remark: "Outside assigned distributor territory. Please re-assign to Ajmer team."'),
      findsOneWidget,
    );

    // Verify "View" button is present on both cards
    expect(find.text('View'), findsNWidgets(2));

    // Test Search input: type "Kailash" to filter
    await tester.enterText(find.byType(TextField).first, 'Kailash');
    await tester.pumpAndSettle();

    expect(find.text('Kailash Fashion Hub'), findsOneWidget);
    expect(find.text('Jaipur Trendz'), findsNothing);

    // Clear search
    await tester.enterText(find.byType(TextField).first, '');
    await tester.pumpAndSettle();
    expect(find.text('Jaipur Trendz'), findsOneWidget);
    expect(find.text('Kailash Fashion Hub'), findsOneWidget);

    // Test Bottom Filter Sheet: tap filter icon button
    await tester.tap(find.byTooltip('Filter Visits'));
    await tester.pumpAndSettle();

    // Verify Bottom Filter Sheet options are shown (without Rejected)
    expect(find.text('Filters'), findsOneWidget);
    expect(find.text('VISIT STATUS'), findsOneWidget);
    expect(find.text('DATE FILTER'), findsOneWidget);
    expect(find.text('🔴 Rejected Visit'), findsNothing);

    // Select "🟡 Conflict Visit" in bottom sheet
    await tester.tap(find.descendant(of: find.byType(BottomSheet), matching: find.text('🟡 Conflict Visit')));
    await tester.pumpAndSettle();

    // Tap "Apply" to close bottom sheet and wait for skeleton timer
    await tester.tap(find.text('Apply'));
    await tester.pump(const Duration(milliseconds: 350));
    await tester.pumpAndSettle();

    // Verify only pending visit is displayed
    expect(find.text('Jaipur Trendz'), findsOneWidget);
    expect(find.text('Kailash Fashion Hub'), findsNothing);

    // Tap "Reset All"
    await tester.tap(find.text('Reset All'));
    await tester.pumpAndSettle();
    expect(find.text('Jaipur Trendz'), findsOneWidget);
    expect(find.text('Kailash Fashion Hub'), findsOneWidget);

    // Test "View" Button: tap View on the rejected visit card to slide up Modal Bottom Sheet
    await tester.tap(find.text('View').last);
    await tester.pumpAndSettle();

    // Verify Slide-Up Modal Bottom Sheet details
    expect(find.text('Shop & Agent Details'), findsOneWidget);
    expect(find.text('Owner / Agent'), findsOneWidget);

    // Scroll down inside bottom sheet
    await tester.drag(find.text('Shop & Agent Details'), const Offset(0, -300));
    await tester.pumpAndSettle();

    expect(find.text('Live Location & Geofence'), findsOneWidget);

    // Close Modal Bottom Sheet via close icon
    await tester.tap(find.byIcon(Icons.close_rounded));
    await tester.pumpAndSettle();
    expect(find.text('Shop & Agent Details'), findsNothing);
  });
}
