import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:max_mix_app/main.dart';
import 'package:max_mix_app/models/distributor_models.dart';
import 'package:max_mix_app/providers/distributor_provider.dart';
import 'package:max_mix_app/screens/main_shell_screen.dart';
import 'package:max_mix_app/screens/splash_screen.dart';
import 'package:provider/provider.dart';

void main() {
  testWidgets('RedyonApp smoke test', (WidgetTester tester) async {
    await tester.pumpWidget(const RedyonApp());
    expect(find.byType(SplashScreen), findsOneWidget);
  });

  testWidgets('MainShellScreen renders center-raised footer and full user profile view', (WidgetTester tester) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final provider = DistributorProvider()
      ..isInitialized = true
      ..user = DistributorUser(
        id: 4,
        name: 'Rahul Sharma',
        email: 'rahul@redyon.com',
        phone: '+91 9876500101',
        role: 'distributor',
        distributorCode: 'RD-DIST-01',
        territoryName: 'Jaipur Central',
        effectiveRadiusM: 500,
        isVerified: true,
      )
      ..agents = [
        AgentModel(
          id: 1,
          agentCode: 'AGT-1001',
          shopName: 'Urban Threadz Apparel',
          ownerName: 'Rohan Joshi',
          phone: '+91 9829011223',
          address: 'MI Road',
          city: 'Jaipur',
          latitude: 26.9124,
          longitude: 75.7873,
          distanceRadiusCheckedM: 500,
          verificationStatus: 'verified',
          approvalStatus: 'approved',
          stocks: [],
          discussions: [],
        ),
      ]
      ..summary = FieldSummaryModel(
        minDistanceM: 500,
        totalDistanceKm: 18.4,
        totalSessions: 4,
        agentsTotal: 3,
        agentsGreen: 2,
        agentsYellow: 1,
        agentsRejected: 0,
        distributorStockUnits: 327,
        agentStockUnits: 98,
        stockValueWholesale: 218400,
        stockMovementsCount: 15,
        ordersTotal: 5,
        ordersPaid: 3,
        ordersPending: 2,
        ordersTotalValue: 82840,
        ordersPaidValue: 57190,
        ordersPendingValue: 25650,
        recentOrders: [
          OrderSummaryModel(
            id: 1,
            orderNumber: 'MM-ORD-1001',
            customerName: 'Urban Threadz Apparel',
            totalAmount: 24750,
            status: 'delivered',
            paymentMethod: 'UPI Paid',
          ),
          OrderSummaryModel(
            id: 2,
            orderNumber: 'MM-ORD-1004',
            customerName: 'Metro Street Wear',
            totalAmount: 16200,
            status: 'out_for_delivery',
            paymentMethod: 'Credit / COD',
          ),
        ],
      );

    await tester.pumpWidget(
      ChangeNotifierProvider<DistributorProvider>.value(
        value: provider,
        child: const MaterialApp(home: MainShellScreen()),
      ),
    );
    await tester.pumpAndSettle();

    // Restored 6-card Image Reference Dashboard + Clean Header (no ID badge)
    expect(find.text('ID: RD-DIST-01'), findsNothing);
    expect(find.text('Market Visit'), findsOneWidget);
    expect(find.text('Order Book'), findsOneWidget);
    expect(find.text('REDYON Order'), findsOneWidget);
    expect(find.text('Feedback'), findsOneWidget);
    expect(find.text('Performance'), findsOneWidget);

    // Footer navigation items: Visit | Partner | [HOME] | Order | Setting
    expect(find.text('Visit'), findsOneWidget);
    expect(find.text('Partner'), findsOneWidget);
    expect(find.text('Add Partner'), findsOneWidget);
    expect(find.text('Order'), findsOneWidget);
    expect(find.text('Setting'), findsOneWidget);

    // Tap Visit footer icon -> opens Market Visit Hub with 4 boxes
    await tester.tap(find.text('Visit'));
    await tester.pumpAndSettle();
    expect(find.text('TAP YOUR VISIT'), findsOneWidget);
    expect(find.text('MARKETING PLAN'), findsOneWidget);
    expect(find.text('SEE YOUR VISIT'), findsOneWidget);
    expect(find.text('MY RATING'), findsOneWidget);

    // Tap Setting footer icon -> opens Settings + Profile banner -> opens full User Profile
    await tester.tap(find.text('Setting'));
    await tester.pumpAndSettle();
    expect(find.text('Backend Server Connection'), findsNothing);
    expect(find.text('Change Password'), findsOneWidget);
    expect(find.text('Geofence Separation Rule'), findsOneWidget);

    await tester.tap(find.text('Rahul Sharma'));
    await tester.pumpAndSettle();
    expect(find.text('rahul@redyon.com'), findsOneWidget);
    expect(find.text('+91 9876500101'), findsOneWidget);
    expect(find.text('RD-DIST-01'), findsOneWidget);
    expect(find.text('Urban Threadz Apparel'), findsNothing);
    expect(find.text('Contact Admin / Support'), findsOneWidget);

    await tester.drag(find.byType(ListView).first, const Offset(0, -400));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Contact Admin / Support'));
    await tester.pumpAndSettle();
    expect(find.text('Help & Support'), findsOneWidget);
    expect(find.text('WhatsApp Support'), findsOneWidget);
    expect(find.text('Email Support'), findsOneWidget);
  });

  testWidgets('Dashboard renders Welcome message and User Management 2-menu section', (WidgetTester tester) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final provider = DistributorProvider()
      ..isInitialized = true
      ..user = DistributorUser(
        id: 4,
        name: 'Rahul Sharma',
        email: 'rahul@redyon.com',
        phone: '+91 9876500101',
        role: 'distributor',
        distributorCode: 'RD-DIST-01',
        territoryName: 'Jaipur Central',
        effectiveRadiusM: 500,
        isVerified: true,
      )
      ..managedUsers = [
        ManagedUser(
          id: 4,
          name: 'Rahul Sharma',
          email: 'rahul@redyon.com',
          phone: '+91 9876500101',
          role: 'distributor',
          distributorCode: 'RD-DIST-01',
          territoryName: 'Jaipur Central',
          isActive: true,
          agentsCount: 3,
          ordersCount: 5,
        ),
        ManagedUser(
          id: 5,
          name: 'Vikram Rathore',
          email: 'vikram@redyon.com',
          phone: '+91 9876500102',
          role: 'distributor',
          distributorCode: 'RD-DIST-02',
          territoryName: 'Jaipur South',
          isActive: true,
          agentsCount: 2,
          ordersCount: 4,
        ),
      ];

    await tester.pumpWidget(
      ChangeNotifierProvider<DistributorProvider>.value(
        value: provider,
        child: const MaterialApp(home: MainShellScreen()),
      ),
    );
    await tester.pumpAndSettle();

    // 1. Search bar and Banner slider are present, Welcome & User Management are removed
    expect(find.text('Search'), findsOneWidget);
    expect(find.text('Welcome back,'), findsNothing);
    expect(find.text('User Management'), findsNothing);
    expect(find.text('Distributors & Team Controls'), findsNothing);
  });
}
