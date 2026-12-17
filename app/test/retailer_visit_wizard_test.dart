import 'dart:convert';
import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:latlong2/latlong.dart';
import 'package:provider/provider.dart';

import 'package:max_mix_app/models/distributor_models.dart';
import 'package:max_mix_app/providers/distributor_provider.dart';
import 'package:max_mix_app/screens/retailer_visit_wizard_screen.dart';
import 'package:max_mix_app/services/distributor_api_service.dart';

class _MockWizardApiService extends DistributorApiService {
  @override
  Future<(AgentModel, String)> submitAgent({
    required String shopName,
    required String ownerName,
    String? aadhaarNumber,
    required String phone,
    String? secondaryPhone,
    String? email,
    required String address,
    String? addressLine2,
    required String city,
    String? pincode,
    String? district,
    String? state,
    String? gstNumber,
    String? panNumber,
    required double latitude,
    required double longitude,
    int? trackingSessionId,
    String? initialNote,
    Uint8List? photoBytes,
    String? photoFilename,
    Uint8List? insidePhotoBytes,
    String? insidePhotoFilename,
    Uint8List? selfieBytes,
    String? selfieFilename,
  }) async {
    final agent = AgentModel(
      id: 999,
      agentCode: 'DIST-AG-01',
      serialNumber1: 'DIST-AG-01',
      serialNumber2: 'DIST-AG-02',
      shopName: shopName,
      ownerName: ownerName,
      aadhaarNumber: aadhaarNumber,
      phone: phone,
      secondaryPhone: secondaryPhone,
      email: email,
      address: address,
      addressLine2: addressLine2,
      city: city,
      district: district,
      state: state,
      pincode: pincode,
      gstNumber: gstNumber,
      panNumber: panNumber,
      latitude: latitude,
      longitude: longitude,
      distanceRadiusCheckedM: 500,
      isWithinGeofence: true,
      verificationStatus: 'verified',
      approvalStatus: 'approved',
      status: 'approved',
      stocks: [],
      discussions: [],
    );
    return (agent, 'Retailer successfully auto-verified and approved!');
  }
}

void main() {
  testWidgets('RetailerVisitWizardScreen completes all steps 1 to 5 to success screen', (tester) async {
    final fakeApi = _MockWizardApiService();
    final provider = DistributorProvider(api: fakeApi);

    await tester.pumpWidget(
      ChangeNotifierProvider.value(
        value: provider,
        child: MaterialApp(
          home: RetailerVisitWizardScreen(
            initialLocation: const LatLng(26.9124, 75.7873),
            initialAddress: 'Shop 12, Johari Bazar',
            initialCity: 'Jaipur',
            initialDistrict: 'Jaipur',
            initialState: 'Rajasthan',
            initialPincode: '302003',
            initialOutsidePhotoBytes: base64Decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='),
            initialInsidePhotoBytes: base64Decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='),
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    // STEP 2 (Wizard Step 0): SHOP & CUSTOMER DETAILS
    expect(find.text('NEXT: SHOP & CUSTOMER DETAILS'), findsOneWidget);
    expect(find.text('Fill shop and customer details'), findsOneWidget);
    expect(find.text('SHOP NAME'), findsOneWidget);
    expect(find.text('CUSTOMER NAME'), findsOneWidget);
    expect(find.text('AADHAAR NUMBER (OPTIONAL)'), findsOneWidget);

    // Enter Shop Name & Customer Name
    await tester.enterText(find.widgetWithText(TextFormField, 'Enter shop name'), 'Sharma Garments');
    await tester.enterText(find.widgetWithText(TextFormField, 'Enter customer name'), 'Rajesh Sharma');
    await tester.enterText(find.widgetWithText(TextFormField, 'Enter Aadhaar number (optional)'), '123456789012');
    await tester.pumpAndSettle();

    // Click CONTINUE -> should go to Step 3 (Shop Photos)
    await tester.tap(find.text('CONTINUE'));
    await tester.pumpAndSettle();

    // STEP 3 (Wizard Step 1): SHOP PHOTOS
    expect(find.text('NEXT: SHOP PHOTOS'), findsOneWidget);
    expect(find.text('Upload shop photos'), findsOneWidget);
    expect(find.text('1. SHOP OUTSIDE PHOTO'), findsOneWidget);
    expect(find.text('2. SHOP INSIDE PHOTO'), findsOneWidget);
    expect(find.text('TIPS'), findsNWidgets(2));

    // Click CONTINUE -> should go to Step 4 (Contact & Address)
    await tester.tap(find.text('CONTINUE'));
    await tester.pumpAndSettle();

    // STEP 4 (Wizard Step 2): CONTACT & ADDRESS
    expect(find.text('NEXT: CONTACT & ADDRESS'), findsOneWidget);
    expect(find.text('PRIMARY PHONE NUMBER'), findsOneWidget);
    expect(find.text('EMAIL ADDRESS (OPTIONAL)'), findsOneWidget);
    expect(find.text('SHOP ADDRESS LINE 1'), findsOneWidget);

    // Enter Phone number & Email
    await tester.enterText(find.widgetWithText(TextFormField, 'Enter 10-digit mobile number'), '9829012345');
    await tester.enterText(find.widgetWithText(TextFormField, 'Enter email address (optional)'), 'sharma@example.com');
    await tester.pumpAndSettle();

    // Click CONTINUE -> should go to Step 5 (Tax Details)
    await tester.tap(find.text('CONTINUE'));
    await tester.pumpAndSettle();

    // STEP 5 (Wizard Step 3): TAX DETAILS
    expect(find.text('NEXT: TAX DETAILS'), findsOneWidget);
    expect(find.text('1. DO YOU HAVE GST NO?'), findsOneWidget);
    expect(find.text('GST NUMBER '), findsOneWidget);
    expect(find.text('PAN NUMBER (OPTIONAL)'), findsOneWidget);

    // Enter GST
    await tester.enterText(find.widgetWithText(TextFormField, 'Enter GST number'), '27ABCDE1234F1Z5');
    await tester.pumpAndSettle();

    // Click CONTINUE -> should go to Step 6 (Finish & Review)
    await tester.tap(find.text('CONTINUE'));
    await tester.pumpAndSettle();

    // STEP 6 (Wizard Step 4): REVIEW & FINISH
    expect(find.text('REVIEW & FINISH'), findsOneWidget);
    expect(find.text('Review your visit details'), findsOneWidget);
    expect(find.text('VISIT SUMMARY'), findsOneWidget);
    expect(find.text('EDIT ALL'), findsOneWidget);
    expect(find.text('GPS NAVIGATE'), findsOneWidget);
    expect(find.text('SHOP & CUSTOMER DETAILS'), findsOneWidget);
    expect(find.text('SHOP PHOTOS'), findsOneWidget);
    expect(find.text('CONTACT & ADDRESS'), findsOneWidget);
    expect(find.text('TAX DETAILS'), findsOneWidget);
    expect(find.text('Ready to Submit'), findsOneWidget);
    expect(find.text('SUBMIT VISIT'), findsOneWidget);

    // Click SUBMIT VISIT
    await tester.tap(find.text('SUBMIT VISIT'));
    await tester.pumpAndSettle();

    // STEP 7 (Wizard Step 5): FINISH (Success Screen)
    expect(find.text('FINISH'), findsOneWidget);
    expect(find.text('Visit Completed\nSuccessfully!'), findsOneWidget);
    expect(find.text('Thank you!'), findsOneWidget);
    expect(find.text('Sharma Garments'), findsOneWidget);
    expect(find.text('VISIT NO.'), findsOneWidget);
    expect(find.text('DIST-AG-01'), findsOneWidget);
    expect(find.text('SERIAL NO. 1'), findsNothing);
    expect(find.text('SERIAL NO. 2'), findsNothing);
    expect(find.text('ADD ANOTHER'), findsOneWidget);
    expect(find.text('VISIT HISTORY'), findsOneWidget);
    expect(find.text('BACK TO DASHBOARD'), findsOneWidget);
  });
}
