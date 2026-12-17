import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:latlong2/latlong.dart';
import 'package:max_mix_app/models/distributor_models.dart';
import 'package:max_mix_app/providers/distributor_provider.dart';
import 'package:max_mix_app/screens/gps_navigate_screen.dart';
import 'package:max_mix_app/services/distributor_api_service.dart';
import 'package:provider/provider.dart';

class _MockGpsApiService extends DistributorApiService {
  DistanceCheckResult nextResult;

  _MockGpsApiService(this.nextResult);

  @override
  Future<DistanceCheckResult> checkDistance(double lat, double lng) async {
    return nextResult;
  }

  @override
  Future<List<AgentModel>> getAgents() async => [];

  @override
  Future<List<TrackingSessionModel>> getTrackingSessions() async => [];
}

void main() {
  testWidgets('GpsNavigateScreen displays GREEN state with LOCATION ACCESS OKAY and active CONTINUE VISIT button', (tester) async {
    final mockResult = DistanceCheckResult(
      minDistanceM: 500,
      isClear: true,
      verificationBadge: 'green',
      status: 'green',
      canContinue: true,
      message: 'Location Access Okay. You are in the correct visit radius.',
      isWithinTerritory: true,
    );

    final fakeApi = _MockGpsApiService(mockResult);
    final provider = DistributorProvider(api: fakeApi);
    provider.user = DistributorUser(
      id: 1,
      name: 'Redyon Distributor',
      email: 'dist@redyon.com',
      role: 'distributor',
      latitude: 26.9124,
      longitude: 75.7873,
      radiusKm: 50.0,
    );

    await tester.pumpWidget(
      ChangeNotifierProvider<DistributorProvider>.value(
        value: provider,
        child: const MaterialApp(
          home: GpsNavigateScreen(
            initialPosition: LatLng(26.9124, 75.7873),
          ),
        ),
      ),
    );

    await tester.pumpAndSettle();

    // Verify Title
    expect(find.text('GPS NAVIGATE'), findsOneWidget);
    expect(find.text('redyon'), findsOneWidget);

    // Verify Green Status Headlines
    expect(find.text('LOCATION ACCESS OKAY'), findsOneWidget);
    expect(find.textContaining('You are in the correct visit radius'), findsOneWidget);

    // Verify Visit Radius Information metrics
    expect(find.text('VISIT RADIUS INFORMATION'), findsOneWidget);
    expect(find.text('500 Meters'), findsOneWidget);
    expect(find.text('Within Range'), findsOneWidget);

    // Verify CONTINUE VISIT Button is visible and enabled
    expect(find.text('CONTINUE VISIT'), findsOneWidget);
  });

  testWidgets('GpsNavigateScreen displays YELLOW state when inside territory but nearby retailer within 500m (CONTINUE VISIT is allowed)', (tester) async {
    final mockResult = DistanceCheckResult(
      minDistanceM: 500,
      isClear: false,
      verificationBadge: 'yellow',
      status: 'yellow',
      canContinue: true,
      message: 'Nearby retailer within 320m (Royal Fashion Hub).',
      isWithinTerritory: true,
      conflictShopName: 'Royal Fashion Hub',
      conflictDistanceM: 320.0,
    );

    final fakeApi = _MockGpsApiService(mockResult);
    final provider = DistributorProvider(api: fakeApi);
    provider.user = DistributorUser(
      id: 1,
      name: 'Redyon Distributor',
      email: 'dist@redyon.com',
      role: 'distributor',
      latitude: 26.9124,
      longitude: 75.7873,
      radiusKm: 50.0,
    );

    await tester.pumpWidget(
      ChangeNotifierProvider<DistributorProvider>.value(
        value: provider,
        child: const MaterialApp(
          home: GpsNavigateScreen(
            initialPosition: LatLng(26.9124, 75.7873),
          ),
        ),
      ),
    );

    await tester.pumpAndSettle();

    // Verify Yellow Warning Status
    expect(find.text('NEARBY PARTNER WITHIN 500M'), findsOneWidget);
    expect(find.text('Nearby Alert'), findsOneWidget);
    expect(find.text('320 Meters'), findsOneWidget);

    // Verify CONTINUE VISIT Button is still available
    expect(find.text('CONTINUE VISIT'), findsOneWidget);
  });

  testWidgets('GpsNavigateScreen displays RED state when outside territory and HIDES CONTINUE VISIT button', (tester) async {
    final mockResult = DistanceCheckResult(
      minDistanceM: 500,
      isClear: true,
      verificationBadge: 'red',
      status: 'red',
      canContinue: false,
      message: 'This retailer is not in your area.',
      isWithinTerritory: false,
    );

    final fakeApi = _MockGpsApiService(mockResult);
    final provider = DistributorProvider(api: fakeApi);
    provider.user = DistributorUser(
      id: 1,
      name: 'Redyon Distributor',
      email: 'dist@redyon.com',
      role: 'distributor',
      latitude: 26.9124,
      longitude: 75.7873,
      radiusKm: 10.0,
    );

    await tester.pumpWidget(
      ChangeNotifierProvider<DistributorProvider>.value(
        value: provider,
        child: const MaterialApp(
          home: GpsNavigateScreen(
            initialPosition: LatLng(28.6139, 77.2090), // Far outside Jaipur territory (Delhi)
          ),
        ),
      ),
    );

    await tester.pumpAndSettle();

    // Verify Red Status Headline & Alert
    expect(find.text('OUTSIDE ASSIGNED TERRITORY'), findsOneWidget);
    expect(find.textContaining('This partner is not in your area'), findsWidgets);
    expect(find.text('Out of Area'), findsOneWidget);

    // Verify CONTINUE VISIT Button is NOT shown and Red BACK Button is shown!
    expect(find.text('CONTINUE VISIT'), findsNothing);
    expect(find.text('BACK'), findsOneWidget);
  });

  testWidgets('GpsNavigateScreen hides search bar, extra cards, and numbered polygon badges (1-4)', (tester) async {
    final polygon = [
      {'lat': 26.92, 'lng': 75.78},
      {'lat': 26.92, 'lng': 75.80},
      {'lat': 26.90, 'lng': 75.80},
      {'lat': 26.90, 'lng': 75.78},
    ];
    final mockResult = DistanceCheckResult(
      minDistanceM: 500,
      isClear: true,
      verificationBadge: 'green',
      status: 'green',
      canContinue: true,
      message: 'Location Access Okay.',
      isWithinTerritory: true,
      coveragePolygon: polygon,
    );

    final fakeApi = _MockGpsApiService(mockResult);
    final provider = DistributorProvider(api: fakeApi);
    provider.user = DistributorUser(
      id: 1,
      name: 'Redyon Distributor',
      email: 'dist@redyon.com',
      role: 'distributor',
      latitude: 26.9124,
      longitude: 75.7873,
      radiusKm: 50.0,
      coveragePolygon: polygon,
    );

    await tester.pumpWidget(
      ChangeNotifierProvider<DistributorProvider>.value(
        value: provider,
        child: const MaterialApp(
          home: GpsNavigateScreen(
            initialPosition: LatLng(26.9124, 75.7873),
          ),
        ),
      ),
    );

    await tester.pumpAndSettle();

    // Search bar & extra UI elements must NOT be present
    expect(find.byIcon(Icons.search_rounded), findsNothing);
    expect(find.text('ASSIGNED DRAWN AREA'), findsNothing);
    expect(find.text('Territory'), findsNothing);
    expect(find.text('Main Pin'), findsNothing);

    // Numbered vertex badges (1, 2, 3, 4) must NOT be present on drawn polygon
    expect(find.text('1'), findsNothing);
    expect(find.text('2'), findsNothing);
    expect(find.text('3'), findsNothing);
    expect(find.text('4'), findsNothing);

    // Core reference UI elements are present (ALLOWED RADIUS card removed from map)
    expect(find.text('ALLOWED RADIUS'), findsNothing);
    expect(find.text('In Range (500m)'), findsOneWidget);
    expect(find.text('LOCATION ACCESS OKAY'), findsOneWidget);
    expect(find.text('CONTINUE VISIT'), findsOneWidget);
  });

  testWidgets('GpsNavigateScreen removes +/- zoom & location buttons, displays EXPAND IN KM and toggles full screen', (tester) async {
    final mockResult = DistanceCheckResult(
      minDistanceM: 500,
      isClear: true,
      verificationBadge: 'green',
      status: 'green',
      canContinue: true,
      message: 'Location Access Okay.',
      isWithinTerritory: true,
      hubRadiusKm: 50.0,
    );

    final fakeApi = _MockGpsApiService(mockResult);
    final provider = DistributorProvider(api: fakeApi);
    provider.user = DistributorUser(
      id: 1,
      name: 'Redyon Distributor',
      email: 'dist@redyon.com',
      role: 'distributor',
      latitude: 26.9124,
      longitude: 75.7873,
      radiusKm: 50.0,
    );

    await tester.pumpWidget(
      ChangeNotifierProvider<DistributorProvider>.value(
        value: provider,
        child: const MaterialApp(
          home: GpsNavigateScreen(
            initialPosition: LatLng(26.9124, 75.7873),
          ),
        ),
      ),
    );

    await tester.pumpAndSettle();

    // 1. Verify +/- zoom controls on map are NOT present
    expect(find.byIcon(Icons.add), findsNothing);
    expect(find.byIcon(Icons.remove), findsNothing);

    // 2. Verify simple Expand button is present
    expect(find.text('Expand'), findsOneWidget);

    // 3. Tap Expand -> switches to Fullscreen mode
    await tester.tap(find.text('Expand'));
    await tester.pumpAndSettle();

    // In Fullscreen mode: COLLAPSE button is visible
    expect(find.text('COLLAPSE'), findsOneWidget);
    expect(find.text('TERRITORY: 50 KM COVERAGE'), findsOneWidget);
    expect(find.text('Expand'), findsNothing);

    // 4. Tap COLLAPSE -> switches back to split mode
    await tester.tap(find.text('COLLAPSE'));
    await tester.pumpAndSettle();

    expect(find.text('Expand'), findsOneWidget);
    expect(find.text('COLLAPSE'), findsNothing);
  });
}
