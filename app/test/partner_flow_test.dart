import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:max_mix_app/models/distributor_models.dart';
import 'package:max_mix_app/providers/distributor_provider.dart';
import 'package:max_mix_app/screens/agents_list_screen.dart';
import 'package:max_mix_app/screens/partner_hub_screen.dart';
import 'package:max_mix_app/services/distributor_api_service.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

class _FakeApiService extends DistributorApiService {
  final AgentModel Function(int id, String type) onConvert;
  _FakeApiService(this.onConvert);

  @override
  Future<AgentModel> convertAgentToPartner(int agentId, {String partnerType = 'Partner'}) async {
    return onConvert(agentId, partnerType);
  }
}

void main() {
  testWidgets('PartnerHub -> BecomeFamily -> AddPartner -> Congratulations flow', (tester) async {
    SharedPreferences.setMockInitialValues({});

    late DistributorProvider provider;
    final fakeApi = _FakeApiService((id, type) {
      return provider.agents.first.copyWith(
        isPartner: true,
        partnerCode: 'RPF00001',
        partnerType: type,
        partnerAddedAt: DateTime.now(),
      );
    });
    provider = DistributorProvider(api: fakeApi);
    provider.agents = [
      AgentModel(
        id: 1,
        agentCode: 'DIST-AG-01',
        shopName: 'Sharma Garments',
        ownerName: 'Rakesh Sharma',
        phone: '9876543210',
        address: 'Shop No. 12, Andheri East',
        city: 'Mumbai',
        state: 'Maharashtra',
        latitude: 19.1136,
        longitude: 72.8697,
        distanceRadiusCheckedM: 500,
        isWithinGeofence: true,
        verificationStatus: 'verified',
        approvalStatus: 'approved',
        status: 'approved',
        isPartner: false,
        createdAt: DateTime.now(),
        stocks: const [],
        discussions: const [],
      ),
    ];

    // Before adding partner, AgentsListScreen (See Your Family / Partners) should be empty
    expect(provider.partners.length, 0);
    expect(provider.visitOnlyShops.length, 1);

    await tester.pumpWidget(
      ChangeNotifierProvider<DistributorProvider>.value(
        value: provider,
        child: const MaterialApp(
          home: Scaffold(
            body: PartnerHubScreen(),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    // 1. PartnerHubScreen shows 01 BECOME FAMILY, 02 SEE YOUR FAMILY, 03 FEEDBACK & REVIEW FORM FAMILY
    expect(find.text('BECOME FAMILY'), findsOneWidget);
    expect(find.text('SEE YOUR FAMILY'), findsOneWidget);
    expect(find.text('FEEDBACK & REVIEW FROM FAMILY'), findsOneWidget);

    // Tap 01 BECOME FAMILY
    await tester.tap(find.text('BECOME FAMILY'));
    await tester.pumpAndSettle();

    // 2. BecomeFamilyScreen shows the green visit with location & compact + ADD PARTNER
    expect(find.text('Sharma Garments'), findsOneWidget);
    expect(find.text('Mumbai, Maharashtra'), findsOneWidget);
    expect(find.text('ADD PARTNER'), findsOneWidget);

    // Tap ADD PARTNER
    await tester.tap(find.text('ADD PARTNER'));
    await tester.pumpAndSettle();

    // 3. AddPartnerDetailScreen shows details & ADD PARTNER button
    expect(find.text('BUSINESS INFORMATION'), findsOneWidget);
    expect(find.text('NOTES'), findsOneWidget);
    expect(find.text('ADD PARTNER'), findsNWidgets(2)); // header + bottom button

    await tester.tap(find.byType(ElevatedButton));
    await tester.pump(const Duration(milliseconds: 500));
    await tester.pumpAndSettle();

    // 4. PartnerAddedSuccessScreen shows Congratulations! and Partner ID RPF00001
    expect(find.text('Congratulations!'), findsOneWidget);
    expect(find.text('Partner added successfully'), findsOneWidget);
    expect(find.text('RPF00001'), findsOneWidget);
    expect(find.text('DOWNLOAD CERTIFICATE'), findsOneWidget);
    expect(find.text('MAKE ORDER'), findsOneWidget);

    // Now provider.partners has 1 partner and visitOnlyShops has 0
    expect(provider.partners.length, 1);
    expect(provider.visitOnlyShops.length, 0);

    // Verify AgentsListScreen now shows Sharma Garments as a Verified Partner
    await tester.pumpWidget(
      ChangeNotifierProvider<DistributorProvider>.value(
        value: provider,
        child: const MaterialApp(
          home: Scaffold(
            body: AgentsListScreen(initialFilter: 'green'),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Sharma Garments'), findsOneWidget);
  });
}
